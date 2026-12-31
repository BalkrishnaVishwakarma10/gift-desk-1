<?php

declare(strict_types=1);

namespace App\Models;

use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalVisit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

final class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
        'date_of_birth',
        'joining_date',
        'emergency_contact',
        'is_active',
        'profile_image',
        'last_login_at',
        'last_login_ip',
        'warehouse',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'date_of_birth' => 'date',
            'joining_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public const ROLE_ADMIN = 'admin';
    public const ROLE_BACK_OFFICE = 'back_office';
    public const ROLE_FIELD_STAFF = 'field_staff';

    protected $attributes = [
        'role' => self::ROLE_ADMIN,
        'is_active' => true,
    ];

    public static function generateEmployeeId(string $prefix = 'EMP'): string
    {
        $maxNum = 0;
        $existingIds = self::query()
            ->whereNotNull('employee_id')
            ->where('employee_id', 'like', $prefix.'-%')
            ->pluck('employee_id');

        foreach ($existingIds as $id) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $id, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNumber = $maxNum + 1;
        do {
            $code = sprintf('%s-%04d', $prefix, $nextNumber);
            $exists = self::query()->where('employee_id', $code)->exists();
            $nextNumber++;
        } while ($exists);

        return $code;
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function assignedRentalSites(): HasMany
    {
        return $this->hasMany(RentalSite::class, 'assigned_staff_id');
    }

    public function assignedRentalVisits(): HasMany
    {
        return $this->hasMany(RentalVisit::class, 'assigned_staff_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isBackOffice(): bool
    {
        return $this->role === self::ROLE_BACK_OFFICE;
    }

    public function isFieldStaff(): bool
    {
        return $this->role === self::ROLE_FIELD_STAFF;
    }

    public function canManageOffice(): bool
    {
        return $this->isAdmin() || $this->isBackOffice();
    }
}
