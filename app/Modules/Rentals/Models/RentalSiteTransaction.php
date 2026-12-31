<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Models;

use App\Models\User;
use App\Modules\Rentals\Database\Factories\RentalSiteTransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class RentalSiteTransaction extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_EXPENSE = 'expense';
    public const TYPE_INCOME = 'income';

    public const TYPES = [
        self::TYPE_EXPENSE => 'Expense',
        self::TYPE_INCOME => 'Income',
    ];

    public const EXPENSE_CATEGORIES = [
        'plants' => 'Plants',
        'pots' => 'Pots',
        'transport' => 'Transport',
        'soil' => 'Soil & Media',
        'fertilizer' => 'Fertilizer & Care',
        'labour' => 'Labour',
        'other' => 'Other Expense',
    ];

    public const INCOME_CATEGORIES = [
        'monthly_rent' => 'Monthly Rent',
        'setup_fee' => 'Setup / Installation Fee',
        'security_deposit' => 'Security Deposit',
        'replacement_charge' => 'Replacement Charge',
        'other' => 'Other Income',
    ];

    public const EXPENSE_COLORS = [
        'plants' => '#2f6d4f',
        'pots' => '#b45309',
        'transport' => '#1d4ed8',
        'soil' => '#78350f',
        'fertilizer' => '#0f766e',
        'labour' => '#6d28d9',
        'other' => '#475569',
    ];

    protected $table = 'rental_site_transactions';

    protected $fillable = [
        'rental_site_id',
        'type',
        'category',
        'title',
        'quantity',
        'unit_rate',
        'amount',
        'transaction_date',
        'party_name',
        'reference',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    protected static function newFactory(): RentalSiteTransactionFactory
    {
        return RentalSiteTransactionFactory::new();
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(RentalSite::class, 'rental_site_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeExpenses(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_EXPENSE);
    }

    public function scopeIncomes(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_INCOME);
    }

    public function getCategoryLabelAttribute(): string
    {
        if ($this->type === self::TYPE_INCOME) {
            return self::INCOME_CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category));
        }

        return self::EXPENSE_CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function getCategoryColorAttribute(): string
    {
        if ($this->type === self::TYPE_INCOME) {
            return '#1f7a4c';
        }

        return self::EXPENSE_COLORS[$this->category] ?? '#475569';
    }

    public static function categoriesFor(string $type): array
    {
        return $type === self::TYPE_INCOME
            ? self::INCOME_CATEGORIES
            : self::EXPENSE_CATEGORIES;
    }
}
