<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Database\Factories;

use App\Modules\Rentals\Models\RentalSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalSite>
 */
final class RentalSiteFactory extends Factory
{
    protected $model = RentalSite::class;

    public function definition(): array
    {
        return [
            'site_code' => 'RS-'.fake()->unique()->numerify('####'),
            'company_name' => fake()->company(),
            'site_name' => fake()->randomElement(['HQ - Floor 1', 'Baner Office', 'Main Reception', 'Wing B']),
            'status' => RentalSite::STATUS_ACTIVE,
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->numerify('98########'),
            'contact_email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => 'Pune',
            'pincode' => '411045',
            'total_plants' => fake()->numberBetween(10, 80),
            'monthly_rent' => fake()->randomFloat(2, 5000, 45000),
            'contract_start_date' => now()->subMonths(2)->toDateString(),
            'contract_end_date' => now()->addMonths(10)->toDateString(),
            'visit_frequency' => RentalSite::FREQ_WEEKLY,
            'next_visit_date' => now()->addDays(7)->toDateString(),
            'notes' => null,
        ];
    }
}
