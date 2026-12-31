<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Database\Factories;

use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalSiteTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalSiteTransaction>
 */
final class RentalSiteTransactionFactory extends Factory
{
    protected $model = RentalSiteTransaction::class;

    public function definition(): array
    {
        return [
            'rental_site_id' => RentalSite::factory(),
            'type' => RentalSiteTransaction::TYPE_EXPENSE,
            'category' => 'plants',
            'title' => 'Areca Palms',
            'quantity' => 10,
            'unit_rate' => 250,
            'amount' => 2500,
            'transaction_date' => today()->toDateString(),
            'party_name' => 'Green Nursery',
            'reference' => null,
            'notes' => null,
        ];
    }
}
