<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        $setting = self::query()->where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function setValue(string $key, ?string $value, ?string $group = null): self
    {
        return self::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group_name' => $group,
                'updated_by' => auth()->id(),
            ]
        );
    }
}
