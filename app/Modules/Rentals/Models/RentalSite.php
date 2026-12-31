<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Models;

use App\Models\Project;
use App\Models\User;
use App\Modules\Rentals\Database\Factories\RentalSiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

final class RentalSite extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_PROSPECT = 'prospect';
    public const STATUS_HOLD = 'hold';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    // Backward-compatibility aliases
    public const STATUS_PAUSED = 'hold';
    public const STATUS_CLOSED = 'completed';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_PROSPECT => 'Prospect',
        self::STATUS_HOLD => 'Hold',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const FREQ_NONE = 'none';
    public const FREQ_WEEKLY = 'weekly';
    public const FREQ_BI_WEEKLY = 'bi_weekly';
    public const FREQ_MONTHLY = 'monthly';
    public const FREQ_CUSTOM = 'custom';

    public const FREQUENCIES = [
        self::FREQ_NONE => 'No auto-schedule',
        self::FREQ_WEEKLY => 'Weekly (7 days)',
        self::FREQ_BI_WEEKLY => 'Bi-weekly (14 days)',
        self::FREQ_MONTHLY => 'Monthly (30 days)',
        self::FREQ_CUSTOM => 'Custom interval (days)',
    ];

    public const SITE_MODES = [
        'full_rental' => 'Full Rental (Plants + Pots + Care)',
        'buy_maintenance' => 'Buy + Maintenance',
        'maintenance_only' => 'Maintenance Only',
        'trial' => 'Trial / Demo',
    ];

    protected $table = 'rental_sites';

    protected $fillable = [
        'site_code',
        'project_id',
        'company_name',
        'site_name',
        'status',
        'site_mode',
        'contact_name',
        'contact_phone',
        'contact_alternate_phone',
        'contact_email',
        'address',
        'city',
        'pincode',
        'map_link',
        'assigned_staff_id',
        'assigned_staff_ids',
        'total_plants',
        'total_pots',
        'plant_items',
        'pot_items',
        'plant_details',
        'pot_details',
        'monthly_rent',
        'contract_start_date',
        'contract_end_date',
        'po_number',
        'po_date',
        'gst_number',
        'contract_doc_path',
        'contract_doc_name',
        'visit_frequency',
        'visit_interval_days',
        'next_visit_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_plants' => 'integer',
            'total_pots' => 'integer',
            'monthly_rent' => 'decimal:2',
            'contract_start_date' => 'date',
            'contract_end_date' => 'date',
            'po_date' => 'date',
            'visit_interval_days' => 'integer',
            'next_visit_date' => 'date',
            'assigned_staff_ids' => 'array',
            'plant_items' => 'array',
            'pot_items' => 'array',
        ];
    }

    protected static function newFactory(): RentalSiteFactory
    {
        return RentalSiteFactory::new();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(RentalVisit::class, 'rental_site_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(RentalSiteTransaction::class, 'rental_site_id');
    }

    public function expenses(): HasMany
    {
        return $this->transactions()->where('type', RentalSiteTransaction::TYPE_EXPENSE);
    }

    public function incomes(): HasMany
    {
        return $this->transactions()->where('type', RentalSiteTransaction::TYPE_INCOME);
    }

    public function getFinancialBreakdown(): array
    {
        $rows = $this->transactions()
            ->selectRaw('type, category, SUM(amount) as total_amount, COUNT(*) as entries_count')
            ->groupBy('type', 'category')
            ->get();

        $expenseTotals = [];
        $incomeTotals = [];
        $totalExpense = 0.0;
        $totalIncome = 0.0;

        foreach ($rows as $row) {
            $amt = (float) $row->total_amount;
            $cnt = (int) $row->entries_count;
            if ($row->type === RentalSiteTransaction::TYPE_EXPENSE) {
                $expenseTotals[$row->category] = ['amount' => $amt, 'count' => $cnt];
                $totalExpense += $amt;
            } else {
                $incomeTotals[$row->category] = ['amount' => $amt, 'count' => $cnt];
                $totalIncome += $amt;
            }
        }

        $expenseBreakdown = [];
        foreach (RentalSiteTransaction::EXPENSE_CATEGORIES as $key => $label) {
            $amt = $expenseTotals[$key]['amount'] ?? 0.0;
            $cnt = $expenseTotals[$key]['count'] ?? 0;
            $expenseBreakdown[] = [
                'key' => $key,
                'label' => $label,
                'color' => RentalSiteTransaction::EXPENSE_COLORS[$key] ?? '#475569',
                'amount' => $amt,
                'count' => $cnt,
                'percent' => $totalExpense > 0 ? round(($amt / $totalExpense) * 100, 1) : 0.0,
            ];
        }

        $incomeBreakdown = [];
        foreach (RentalSiteTransaction::INCOME_CATEGORIES as $key => $label) {
            $amt = $incomeTotals[$key]['amount'] ?? 0.0;
            $cnt = $incomeTotals[$key]['count'] ?? 0;
            $incomeBreakdown[] = [
                'key' => $key,
                'label' => $label,
                'amount' => $amt,
                'count' => $cnt,
                'percent' => $totalIncome > 0 ? round(($amt / $totalIncome) * 100, 1) : 0.0,
            ];
        }

        return [
            'total_expense' => $totalExpense,
            'total_income' => $totalIncome,
            'net_profit' => $totalIncome - $totalExpense,
            'expense_breakdown' => $expenseBreakdown,
            'income_breakdown' => $incomeBreakdown,
        ];
    }

    public function latestVisit(): HasOne
    {
        return $this->hasOne(RentalVisit::class, 'rental_site_id')->latestOfMany('scheduled_date');
    }

    public function intervalDays(): ?int
    {
        return match ($this->visit_frequency) {
            self::FREQ_WEEKLY => 7,
            self::FREQ_BI_WEEKLY => 14,
            self::FREQ_MONTHLY => 30,
            self::FREQ_CUSTOM => $this->visit_interval_days && $this->visit_interval_days > 0
                ? $this->visit_interval_days
                : null,
            default => null,
        };
    }

    public function calculateNextVisitDate(?Carbon $from = null): ?Carbon
    {
        $days = $this->intervalDays();
        if ($days === null) {
            return null;
        }

        return ($from ? $from->copy() : now())->addDays($days)->startOfDay();
    }

    public static function generateSiteCode(): string
    {
        $lastId = (int) (self::withTrashed()->max('id') ?? 0);
        $nextNumber = $lastId + 1;

        do {
            $code = sprintf('RS-%04d', $nextNumber);
            $exists = self::withTrashed()->where('site_code', $code)->exists();
            $nextNumber++;
        } while ($exists);

        return $code;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getSiteModeLabelAttribute(): ?string
    {
        if (! $this->site_mode) {
            return null;
        }

        return self::SITE_MODES[$this->site_mode] ?? ucfirst(str_replace('_', ' ', $this->site_mode));
    }

    public function getSelectedStaffIdsAttribute(): array
    {
        if (is_array($this->assigned_staff_ids) && ! empty($this->assigned_staff_ids)) {
            return array_values(array_unique(array_map('intval', $this->assigned_staff_ids)));
        }

        return $this->assigned_staff_id ? [(int) $this->assigned_staff_id] : [];
    }

    public function getAssignedStaffNamesAttribute(): array
    {
        $ids = $this->selected_staff_ids;
        if (empty($ids)) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->orderBy('name')->pluck('name')->all();
    }

    public function getFrequencyLabelAttribute(): string
    {
        if ($this->visit_frequency === self::FREQ_CUSTOM && $this->visit_interval_days) {
            return "Every {$this->visit_interval_days} days";
        }

        return self::FREQUENCIES[$this->visit_frequency] ?? ucfirst(str_replace('_', ' ', (string) $this->visit_frequency));
    }

    public function getFullAddressAttribute(): string
    {
        return collect([$this->address, $this->city, $this->pincode])
            ->filter(fn (?string $part): bool => filled($part))
            ->implode(', ');
    }
}
