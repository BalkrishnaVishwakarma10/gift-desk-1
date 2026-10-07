<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

final class Setting extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'key',
        'value',
        'group_name',
        'updated_by',
    ];

    public static function getValue(string $key, $default = null)
    {
        return Cache::remember("app_setting_{$key}", 3600, function () use ($key, $default) {
            $setting = self::query()->where('key', $key)->first();

            return $setting ? $setting->value : $default;
        });
    }

    public static function setValue(string $key, ?string $value, ?string $group = null): self
    {
        Cache::forget("app_setting_{$key}");

        return self::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group_name' => $group,
                'updated_by' => auth()->id(),
            ]
        );
    }

    public static function getActiveCourierPartner()
    {
        $json = self::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];
        $activePartner = collect($partners)->firstWhere('is_active', true);

        if (! $activePartner) {
            return null;
        }

        if (isset($activePartner['production']) || isset($activePartner['test'])) {
            $env = $activePartner['active_environment'] ?? config('app.courier_default_env', 'production');
            $envSettings = $activePartner[$env] ?? $activePartner['production'] ?? $activePartner['test'] ?? [];

            return array_merge($activePartner, $envSettings, [
                'active_env' => $env,
                'name' => $activePartner['name'],
                'is_active' => true,
                'id' => $activePartner['id'],
            ]);
        }

        return $activePartner;
    }

    public static function getCourierPartner(string $idOrName, ?string $env = null)
    {
        $json = self::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        $cleanSearch = strtolower(str_replace([' ', '-', '_'], '', $idOrName));

        $partner = collect($partners)->first(function ($p) use ($idOrName, $cleanSearch) {
            if (($p['id'] ?? '') === $idOrName) {
                return true;
            }

            $cleanName = strtolower(str_replace([' ', '-', '_'], '', $p['name'] ?? ''));

            return stripos($cleanName, $cleanSearch) !== false || stripos($cleanSearch, $cleanName) !== false;
        });

        if (! $partner) {
            return null;
        }

        if (isset($partner['production']) || isset($partner['test'])) {
            $env = $env ?: ($partner['active_environment'] ?? config('app.courier_default_env', 'production'));
            $envSettings = $partner[$env] ?? $partner['production'] ?? $partner['test'] ?? [];

            return array_merge($partner, $envSettings, [
                'active_env' => $env,
                'name' => $partner['name'],
                'id' => $partner['id'],
            ]);
        }

        return $partner;
    }
}
