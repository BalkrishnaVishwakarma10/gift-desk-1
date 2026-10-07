<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Listeners\LogAuthenticationActivity;
use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\ShipmentLog;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\ProjectRepository;
use App\Services\ActivityLogs\ActivityLogService;
use App\Services\Auth\AuthService;
use App\Services\Contracts\ActivityLogServiceInterface;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\Contracts\DashboardServiceInterface;
use App\Services\Contracts\DocumentServiceInterface;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Contracts\ProjectServiceInterface;
use App\Services\Contracts\ShipmentServiceInterface;
use App\Services\Dashboard\DashboardService;
use App\Services\Documents\DocumentService;
use App\Services\Logging\ActivityLogger;
use App\Services\Manifest\ManifestService;
use App\Services\Orders\OrderService;
use App\Services\Project\ProjectService;
use App\Services\Shipment\ShipmentService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProjectRepositoryInterface::class, ProjectRepository::class);
        $this->app->bind(ProjectServiceInterface::class, ProjectService::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(OrderServiceInterface::class, OrderService::class);
        $this->app->bind(ShipmentServiceInterface::class, ShipmentService::class);
        $this->app->bind(DocumentServiceInterface::class, DocumentService::class);
        $this->app->bind(DashboardServiceInterface::class, DashboardService::class);
        $this->app->bind(ActivityLogServiceInterface::class, ActivityLogService::class);
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(ManifestServiceInterface::class, ManifestService::class);
    }

    public function boot(): void
    {
        // 0. Disable PCRE JIT to avoid memory allocation restrictions in hardened server environments (DomPDF)
        @ini_set('pcre.jit', '0');

        // 1. Register Auth Event Subscriber
        Event::subscribe(LogAuthenticationActivity::class);

        // 2. Register dynamic model auditing
        $this->registerAuditing();

        // 3. Register global View Composer for active project
        \Illuminate\Support\Facades\View::composer('layouts.app', static function ($view): void {
            $activeProjectId = session('active_project_id');
            $activeProject = null;

            if ($activeProjectId) {
                $activeProject = Project::find($activeProjectId);
                if (! $activeProject) {
                    session()->forget('active_project_id');
                }
            }

            $view->with('activeProject', $activeProject);
        });
    }

    private function registerAuditing(): void
    {
        $models = [
            User::class => 'users',
            Project::class => 'projects',
            Order::class => 'orders',
            Warehouse::class => 'warehouses',
            Manifest::class => 'manifests',
            ShipmentLog::class => 'shipments',
            Setting::class => 'settings',
        ];

        // Resolve logger class when app is ready
        $this->app->booted(function () use ($models): void {
            $logger = $this->app->make(ActivityLogger::class);

            foreach ($models as $modelClass => $module) {
                // Created event listener
                $modelClass::created(static function ($model) use ($logger, $module): void {
                    if (! ActivityLogger::isAuditingEnabled()) {
                        return;
                    }

                    if ($model instanceof Setting && $model->key === 'courier_partners') {
                        self::auditCourierPartnersCreate((string) ($model->value ?? '[]'), $logger, $model);
                        return;
                    }

                    $attributes = $model->getAttributes();
                    foreach ($attributes as $k => $v) {
                        if (is_string($v) && (str_starts_with(trim($v), '[') || str_starts_with(trim($v), '{'))) {
                            $decoded = json_decode($v, true);
                            if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                                $attributes[$k] = $decoded;
                            }
                        }
                    }
                    foreach (['password', 'remember_token'] as $hide) {
                        if (array_key_exists($hide, $attributes)) {
                            $attributes[$hide] = '[HIDDEN]';
                        }
                    }
                    $recordName = match (true) {
                        $model instanceof Order => $model->order_number,
                        $model instanceof Project => $model->name,
                        $model instanceof User => $model->name,
                        $model instanceof Manifest => 'Manifest #'.$model->id,
                        $model instanceof Warehouse => $model->name ?: $model->warehouse_id,
                        $model instanceof Setting => $model->key,
                        $model instanceof ShipmentLog => $model->tracking_number ?: ($model->order ? 'Order #'.$model->order->order_number : 'Shipment #'.$model->id),
                        default => (string) $model->getKey(),
                    };
                    $meta = [
                        'id' => $model->getKey(),
                        'record_id' => $model->getKey(),
                        'record_name' => $recordName,
                    ];
                    if ($model instanceof Project) {
                        $meta['project_id'] = $model->id;
                        $meta['code'] = $model->code;
                    } elseif ($model instanceof Order) {
                        $meta['order_id'] = $model->id;
                        $meta['project_id'] = $model->project_id;
                        $meta['order_number'] = $model->order_number;
                        if (! empty($model->shipment_status)) {
                            $meta['shipment_status'] = $model->shipment_status;
                        }
                        if (! empty($model->courier_name)) {
                            $meta['courier_name'] = $model->courier_name;
                        }
                        if (! empty($model->awb_number)) {
                            $meta['awb_number'] = $model->awb_number;
                        }
                    } elseif ($model instanceof ShipmentLog) {
                        $meta['order_id'] = $model->order_id;
                        $meta['shipment_status'] = $model->shipment_status;
                        $meta['courier_name'] = $model->courier_name;
                        $meta['awb_number'] = $model->tracking_number;
                    }

                    $logger->record(
                        module: $module,
                        action: 'create',
                        previousValue: [],
                        newValue: $attributes,
                        status: 'success',
                        metadata: $meta
                    );
                });

                // Updated event listener
                $modelClass::updated(static function ($model) use ($logger, $module): void {
                    if (! ActivityLogger::isAuditingEnabled()) {
                        return;
                    }

                    $dirty = $model->getDirty();
                    if (empty($dirty)) {
                        return;
                    }

                    if ($model instanceof Setting && $model->key === 'courier_partners') {
                        self::auditCourierPartnersUpdate(
                            (string) ($model->getOriginal('value') ?? '[]'),
                            (string) ($model->value ?? '[]'),
                            $logger,
                            $model
                        );
                        return;
                    }

                    // For user updates, only log if name, email, password, or role changed
                    if ($model instanceof User) {
                        $trackedUserFields = ['name', 'email', 'password', 'role'];
                        $hasTrackedChanges = false;
                        foreach ($trackedUserFields as $field) {
                            if (array_key_exists($field, $dirty)) {
                                $hasTrackedChanges = true;
                                break;
                            }
                        }
                        if (! $hasTrackedChanges) {
                            return;
                        }
                    }

                    // For order updates, capture ONLY: name, contact, address-related fields, and order date
                    if ($model instanceof Order) {
                        $trackedOrderFields = [
                            'customer_name',
                            'customer_phone',
                            'alternate_phone',
                            'customer_email',
                            'shipping_address',
                            'billing_address',
                            'address_line1',
                            'address_line2',
                            'landmark',
                            'city',
                            'pincode',
                            'order_date',
                            'target_date',
                            'dob',
                        ];

                        $filteredDirty = [];
                        foreach ($trackedOrderFields as $field) {
                            if (array_key_exists($field, $dirty)) {
                                $filteredDirty[$field] = $dirty[$field];
                            }
                        }

                        if (empty($filteredDirty)) {
                            return;
                        }

                        $dirty = $filteredDirty;
                    }

                    // For shipment log updates: only capture human-meaningful fields, never raw API response dumps
                    if ($model instanceof ShipmentLog) {
                        $trackedShipmentFields = ['shipment_status', 'tracking_number', 'courier_name', 'remarks'];
                        $filteredDirty = [];
                        foreach ($trackedShipmentFields as $field) {
                            if (array_key_exists($field, $dirty)) {
                                $filteredDirty[$field] = $dirty[$field];
                            }
                        }
                        if (empty($filteredDirty)) {
                            return;
                        }
                        $dirty = $filteredDirty;
                    }

                    $previous = [];
                    $new = [];
                    foreach ($dirty as $key => $value) {
                        $originalVal = $model->getOriginal($key);
                        if (in_array($key, ['password', 'remember_token'])) {
                            $previous[$key] = '[HIDDEN]';
                            $new[$key] = '[HIDDEN]';
                        } else {
                            if (is_string($originalVal) && (str_starts_with(trim($originalVal), '[') || str_starts_with(trim($originalVal), '{'))) {
                                $decoded = json_decode($originalVal, true);
                                $originalVal = (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) ? $decoded : $originalVal;
                            }
                            if (is_string($value) && (str_starts_with(trim($value), '[') || str_starts_with(trim($value), '{'))) {
                                $decoded = json_decode($value, true);
                                $value = (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) ? $decoded : $value;
                            }

                            $previous[$key] = $originalVal;
                            $new[$key] = $value;
                        }
                    }

                    // If only updated_at is updated, bypass to avoid noise
                    if (count($new) === 1 && array_key_exists('updated_at', $new)) {
                        return;
                    }

                    // Map custom action names
                    $action = 'update';
                    if ($model instanceof Manifest && array_key_exists('status', $new)) {
                        $status = $new['status'];
                        if ($status === 'manifested') {
                            $action = 'manifest';
                        } elseif ($status === 'cancelled') {
                            $action = 'cancel';
                        }
                    }

                    $recordName = match (true) {
                        $model instanceof Order => $model->order_number,
                        $model instanceof Project => $model->name,
                        $model instanceof User => $model->name,
                        $model instanceof Manifest => 'Manifest #'.$model->id,
                        $model instanceof Warehouse => $model->name ?: $model->warehouse_id,
                        $model instanceof Setting => $model->key,
                        $model instanceof ShipmentLog => $model->tracking_number ?: ($model->order ? 'Order #'.$model->order->order_number : 'Shipment #'.$model->id),
                        default => (string) $model->getKey(),
                    };

                    $meta = [
                        'id' => $model->getKey(),
                        'record_id' => $model->getKey(),
                        'record_name' => $recordName,
                    ];
                    if ($model instanceof Project) {
                        $meta['project_id'] = $model->id;
                        $meta['code'] = $model->code;
                    } elseif ($model instanceof Order) {
                        $meta['order_id'] = $model->id;
                        $meta['project_id'] = $model->project_id;
                        $meta['order_number'] = $model->order_number;
                        if (! empty($model->shipment_status)) {
                            $meta['shipment_status'] = $model->shipment_status;
                        }
                        if (! empty($model->courier_name)) {
                            $meta['courier_name'] = $model->courier_name;
                        }
                        if (! empty($model->awb_number)) {
                            $meta['awb_number'] = $model->awb_number;
                        }
                    } elseif ($model instanceof ShipmentLog) {
                        $meta['order_id'] = $model->order_id;
                        $meta['shipment_status'] = $model->shipment_status;
                        $meta['courier_name'] = $model->courier_name;
                        $meta['awb_number'] = $model->tracking_number;
                    }

                    $logger->record(
                        module: $module,
                        action: $action,
                        previousValue: $previous,
                        newValue: $new,
                        status: 'success',
                        metadata: $meta
                    );
                });

                // Deleted event listener
                $modelClass::deleted(static function ($model) use ($logger, $module): void {
                    if (! ActivityLogger::isAuditingEnabled()) {
                        return;
                    }

                    $attributes = $model->getAttributes();
                    foreach (['password', 'remember_token'] as $hide) {
                        if (array_key_exists($hide, $attributes)) {
                            $attributes[$hide] = '[HIDDEN]';
                        }
                    }
                    $recordName = match (true) {
                        $model instanceof Order => $model->order_number,
                        $model instanceof Project => $model->name,
                        $model instanceof User => $model->name,
                        $model instanceof Manifest => 'Manifest #'.$model->id,
                        $model instanceof Warehouse => $model->name ?: $model->warehouse_id,
                        $model instanceof Setting => $model->key,
                        default => (string) $model->getKey(),
                    };
                    $logger->record(
                        module: $module,
                        action: 'delete',
                        previousValue: $attributes,
                        newValue: [],
                        status: 'success',
                        metadata: ['id' => $model->getKey(), 'record_name' => $recordName]
                    );
                });
            }
        });
    }

    private static function auditCourierPartnersCreate(string $newJson, ActivityLogger $logger, Setting $setting): void
    {
        $newList = json_decode($newJson, true) ?: [];
        $sensitiveKeys = ['password', 'secret_key_prod', 'secret_key_beta', 'private_key'];

        if (empty($newList)) {
            return;
        }

        foreach ($newList as $p) {
            $partnerName = $p['name'] ?? 'Unknown Courier';
            $raw = self::extractPartnerValues($p);
            $masked = [];
            foreach ($raw as $k => $v) {
                $isSensitive = in_array($k, $sensitiveKeys, true)
                    || str_contains($k, 'password')
                    || str_contains($k, 'secret_key')
                    || str_contains($k, 'private_key');
                $masked[$k] = $isSensitive ? (! empty($v) ? '[HIDDEN]' : '') : $v;
            }

            $logger->record(
                module: 'settings',
                action: 'create',
                previousValue: [],
                newValue: $masked,
                status: 'success',
                metadata: [
                    'record_id' => $p['id'] ?? null,
                    'record_name' => "Courier: {$partnerName}",
                    'courier_name' => $partnerName,
                    'setting_key' => 'courier_partners',
                    'summary' => "Configured Courier Partner '{$partnerName}'",
                ]
            );
        }
    }

    private static function auditCourierPartnersUpdate(string $oldJson, string $newJson, ActivityLogger $logger, Setting $setting): void
    {
        $oldList = json_decode($oldJson, true) ?: [];
        $newList = json_decode($newJson, true) ?: [];

        $oldMap = [];
        foreach ($oldList as $p) {
            $key = $p['id'] ?? $p['name'] ?? null;
            if ($key) {
                $oldMap[$key] = $p;
            }
        }

        $newMap = [];
        foreach ($newList as $p) {
            $key = $p['id'] ?? $p['name'] ?? null;
            if ($key) {
                $newMap[$key] = $p;
            }
        }

        $sensitiveKeys = ['password', 'secret_key_prod', 'secret_key_beta', 'private_key'];

        foreach ($newMap as $key => $newPartner) {
            $partnerName = $newPartner['name'] ?? 'Unknown Courier';

            if (! isset($oldMap[$key])) {
                $raw = self::extractPartnerValues($newPartner);
                $masked = [];
                foreach ($raw as $k => $v) {
                    $isSensitive = in_array($k, $sensitiveKeys, true)
                        || str_contains($k, 'password')
                        || str_contains($k, 'secret_key')
                        || str_contains($k, 'private_key');
                    $masked[$k] = $isSensitive ? (! empty($v) ? '[HIDDEN]' : '') : $v;
                }

                $logger->record(
                    module: 'settings',
                    action: 'create',
                    previousValue: [],
                    newValue: $masked,
                    status: 'success',
                    metadata: [
                        'record_id' => $newPartner['id'] ?? $key,
                        'record_name' => "Courier: {$partnerName}",
                        'courier_name' => $partnerName,
                        'setting_key' => 'courier_partners',
                        'summary' => "Added new Courier Partner '{$partnerName}'",
                    ]
                );
                continue;
            }

            $oldPartner = $oldMap[$key];
            $oldRaw = self::extractPartnerValues($oldPartner);
            $newRaw = self::extractPartnerValues($newPartner);

            $changedPrev = [];
            $changedNext = [];

            $allFields = array_unique(array_merge(array_keys($oldRaw), array_keys($newRaw)));
            foreach ($allFields as $field) {
                $vOld = $oldRaw[$field] ?? '';
                $vNew = $newRaw[$field] ?? '';

                if (is_numeric($vOld) && is_numeric($vNew)) {
                    if ((float) $vOld === (float) $vNew) {
                        continue;
                    }
                } elseif ($vOld === $vNew) {
                    continue;
                }

                $isSensitive = in_array($field, $sensitiveKeys, true)
                    || str_contains($field, 'password')
                    || str_contains($field, 'secret_key')
                    || str_contains($field, 'private_key');

                if ($isSensitive) {
                    $changedPrev[$field] = ! empty($vOld) ? '[HIDDEN]' : '';
                    $changedNext[$field] = ! empty($vNew) ? '[HIDDEN]' : '';
                } else {
                    $changedPrev[$field] = $vOld;
                    $changedNext[$field] = $vNew;
                }
            }

            if (! empty($changedNext)) {
                $changedFieldCount = count($changedNext);
                $fieldNames = array_map(fn ($f) => self::friendlyPartnerFieldLabel($f), array_keys($changedNext));

                if ($changedFieldCount === 1) {
                    $f = array_key_first($changedNext);
                    $friendlyLabel = self::friendlyPartnerFieldLabel($f);
                    $oldVal = $changedPrev[$f];
                    $newVal = $changedNext[$f];

                    $oldDisp = is_bool($oldVal) ? ($oldVal ? 'Yes' : 'No') : (is_scalar($oldVal) && (string) $oldVal !== '' ? (string) $oldVal : '(empty)');
                    $newDisp = is_bool($newVal) ? ($newVal ? 'Yes' : 'No') : (is_scalar($newVal) && (string) $newVal !== '' ? (string) $newVal : '(empty)');

                    if (in_array($f, $sensitiveKeys, true) || str_contains($f, 'password') || str_contains($f, 'secret_key') || str_contains($f, 'private_key')) {
                        $oldDisp = ! empty($oldRaw[$f]) ? '[HIDDEN]' : '(empty)';
                        $newDisp = ! empty($newRaw[$f]) ? '[HIDDEN]' : '(empty)';
                    }

                    $summary = "Updated Courier Partner '{$partnerName}': changed {$friendlyLabel} from '{$oldDisp}' to '{$newDisp}'";
                } else {
                    $fieldSummary = implode(', ', array_slice($fieldNames, 0, 3));
                    if ($changedFieldCount > 3) {
                        $fieldSummary .= '...';
                    }
                    $summary = "Updated Courier Partner '{$partnerName}' ({$fieldSummary})";
                }

                $logger->record(
                    module: 'settings',
                    action: 'update',
                    previousValue: $changedPrev,
                    newValue: $changedNext,
                    status: 'success',
                    metadata: [
                        'record_id' => $newPartner['id'] ?? $key,
                        'record_name' => "Courier: {$partnerName}",
                        'courier_name' => $partnerName,
                        'setting_key' => 'courier_partners',
                        'summary' => $summary,
                    ]
                );
            }
        }

        foreach ($oldMap as $key => $oldPartner) {
            if (! isset($newMap[$key])) {
                $partnerName = $oldPartner['name'] ?? 'Unknown Courier';
                $oldRaw = self::extractPartnerValues($oldPartner);
                $masked = [];
                foreach ($oldRaw as $k => $v) {
                    $isSensitive = in_array($k, $sensitiveKeys, true)
                        || str_contains($k, 'password')
                        || str_contains($k, 'secret_key')
                        || str_contains($k, 'private_key');
                    $masked[$k] = $isSensitive ? (! empty($v) ? '[HIDDEN]' : '') : $v;
                }

                $logger->record(
                    module: 'settings',
                    action: 'delete',
                    previousValue: $masked,
                    newValue: [],
                    status: 'success',
                    metadata: [
                        'record_id' => $oldPartner['id'] ?? $key,
                        'record_name' => "Courier: {$partnerName}",
                        'courier_name' => $partnerName,
                        'setting_key' => 'courier_partners',
                        'summary' => "Deleted Courier Partner '{$partnerName}'",
                    ]
                );
            }
        }
    }

    private static function extractPartnerValues(array $partner): array
    {
        $flat = [];

        if (isset($partner['is_active'])) {
            $flat['is_active'] = (bool) $partner['is_active'];
        }

        if (isset($partner['active_environment'])) {
            $flat['active_environment'] = (string) $partner['active_environment'];
        }

        foreach (['production', 'test'] as $env) {
            if (isset($partner[$env]) && is_array($partner[$env])) {
                foreach ($partner[$env] as $k => $v) {
                    $flat["{$env}.{$k}"] = $v ?? '';
                }
            }
        }

        $ignore = ['id', 'name', 'apis', 'production', 'test', 'is_active', 'active_environment'];
        foreach ($partner as $k => $v) {
            if (in_array($k, $ignore, true)) {
                continue;
            }
            if (is_scalar($v) || is_null($v)) {
                $flat[$k] = $v ?? '';
            }
        }

        return $flat;
    }

    private static function friendlyPartnerFieldLabel(string $key): string
    {
        if (str_starts_with($key, 'production.')) {
            $sub = substr($key, 11);

            return ucwords(str_replace('_', ' ', $sub)).' (Production)';
        }
        if (str_starts_with($key, 'test.')) {
            $sub = substr($key, 5);

            return ucwords(str_replace('_', ' ', $sub)).' (Test)';
        }
        if ($key === 'is_active') {
            return 'Is Active';
        }
        if ($key === 'active_environment') {
            return 'Active Environment';
        }

        return ucwords(str_replace('_', ' ', $key));
    }
}
