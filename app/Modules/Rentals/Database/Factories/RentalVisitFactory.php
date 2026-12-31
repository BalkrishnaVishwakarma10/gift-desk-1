<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Database\Factories;

use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalVisit>
 */
final class RentalVisitFactory extends Factory
{
    protected $model = RentalVisit::class;

    public function definition(): array
    {
        return [
            'rental_site_id' => RentalSite::factory(),
            'visit_type' => RentalVisit::TYPE_MAINTENANCE,
            'status' => RentalVisit::STATUS_SCHEDULED,
            'scheduled_date' => today()->toDateString(),
            'scheduled_time_slot' => '10:00 AM - 12:00 PM',
            'plants_replaced' => 0,
            'plants_added' => 0,
            'plants_removed' => 0,
        ];
    }
}
