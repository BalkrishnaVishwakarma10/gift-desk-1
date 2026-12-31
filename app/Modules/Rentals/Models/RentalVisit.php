<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Models;

use App\Models\User;
use App\Modules\Rentals\Database\Factories\RentalVisitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class RentalVisit extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_SURVEY = 'survey';
    public const TYPE_MAINTENANCE = 'maintenance';

    public const TYPES = [
        self::TYPE_MAINTENANCE => 'Maintenance',
        self::TYPE_SURVEY => 'Site Survey / Onboarding',
    ];

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_MISSED = 'missed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_MISSED => 'Missed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const DEFAULT_CHECKLIST = [
        'watering_done' => 'Watering done',
        'pruning_cleaning_done' => 'Pruning & leaf cleaning done',
        'fertilizer_pest_check' => 'Fertilizer / pest check done',
        'pots_cleaned' => 'Pots & saucers cleaned',
        'damaged_plants_reported' => 'Damaged plants reported',
    ];

    public const LIGHTING_OPTIONS = [
        'good' => 'Good natural light',
        'moderate' => 'Moderate / indirect light',
        'low' => 'Low light (artificial)',
    ];

    public const AC_OPTIONS = [
        'low' => 'Low AC exposure',
        'moderate' => 'Moderate AC exposure',
        'high' => 'High / direct AC vents',
    ];

    protected $table = 'rental_visits';

    protected $fillable = [
        'rental_site_id',
        'assigned_staff_id',
        'replacement_staff_id',
        'replacement_staff_note',
        'visit_type',
        'status',
        'scheduled_date',
        'scheduled_time_slot',
        'check_in_at',
        'check_out_at',
        'duration_minutes',
        'completed_at',
        'completed_by',
        'checklist',
        'plants_checked',
        'plants_healthy',
        'plants_replaced',
        'plants_added',
        'plants_removed',
        'replacement_notes',
        'visit_notes',
        'survey_details',
        'client_feedback',
        'next_visit_date',
        'next_visit_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'duration_minutes' => 'integer',
            'completed_at' => 'datetime',
            'next_visit_date' => 'date',
            'checklist' => 'array',
            'survey_details' => 'array',
            'plants_checked' => 'integer',
            'plants_healthy' => 'integer',
            'plants_replaced' => 'integer',
            'plants_added' => 'integer',
            'plants_removed' => 'integer',
        ];
    }

    protected static function newFactory(): RentalVisitFactory
    {
        return RentalVisitFactory::new();
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(RentalSite::class, 'rental_site_id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function replacementStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replacement_staff_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function nextVisit(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_visit_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RentalVisitPhoto::class, 'rental_visit_id');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS])
            ->whereDate('scheduled_date', '<', today());
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS])
            ->whereDate('scheduled_date', today());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS])
            ->whereDate('scheduled_date', '>', today());
    }

    public function scopeForStaff(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId): void {
            $q->where('assigned_staff_id', $userId)
                ->orWhere('replacement_staff_id', $userId);
        });
    }

    public function isAssignedTo(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (int) $this->assigned_staff_id === (int) $user->id
            || (int) $this->replacement_staff_id === (int) $user->id;
    }

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS], true)
            && $this->scheduled_date !== null
            && $this->scheduled_date->lt(today());
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->visit_type] ?? ucfirst($this->visit_type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function canBeCompleted(): bool
    {
        return in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS, self::STATUS_MISSED], true);
    }

    public function getDurationFormattedAttribute(): ?string
    {
        $minutes = $this->duration_minutes;

        if ($minutes === null && $this->check_in_at && $this->check_out_at) {
            $minutes = (int) max(0, $this->check_in_at->diffInMinutes($this->check_out_at));
        }

        if ($minutes === null) {
            return null;
        }

        if ($minutes < 60) {
            return $minutes.' '.($minutes === 1 ? 'min' : 'mins');
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($mins === 0) {
            return $hours.' '.($hours === 1 ? 'hr' : 'hrs');
        }

        return $hours.' '.($hours === 1 ? 'hr' : 'hrs').' '.$mins.' '.($mins === 1 ? 'min' : 'mins');
    }
}
