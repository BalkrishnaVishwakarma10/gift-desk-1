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
        // 1. Register Auth Event Subscriber
        Event::subscribe(LogAuthenticationActivity::class);

        // 2. Register dynamic model auditing
        $this->registerAuditing();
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

                    $previous = [];
                    $new = [];
                    foreach ($dirty as $key => $value) {
                        $originalVal = $model->getOriginal($key);
                        if (in_array($key, ['password', 'remember_token'])) {
                            $previous[$key] = '[HIDDEN]';
                            $new[$key] = '[HIDDEN]';
                        } else {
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
                    if ($model instanceof Order && array_key_exists('shipment_status', $new)) {
                        $status = $new['shipment_status'];
                        if ($status === 'booked') {
                            $action = 'booking';
                        } elseif ($status === 'cancelled') {
                            $action = 'cancel';
                        } elseif ($status === 'manifested') {
                            $action = 'manifest';
                        }
                    } elseif ($model instanceof Manifest && array_key_exists('status', $new)) {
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
}
