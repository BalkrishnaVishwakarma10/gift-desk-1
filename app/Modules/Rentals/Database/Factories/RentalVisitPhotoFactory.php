<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Database\Factories;

use App\Modules\Rentals\Models\RentalVisit;
use App\Modules\Rentals\Models\RentalVisitPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalVisitPhoto>
 */
final class RentalVisitPhotoFactory extends Factory
{
    protected $model = RentalVisitPhoto::class;

    public function definition(): array
    {
        return [
            'rental_visit_id' => RentalVisit::factory(),
            'category' => RentalVisitPhoto::CATEGORY_AFTER,
            'file_path' => 'rental-visits/1/'.fake()->uuid().'.jpg',
            'original_name' => 'photo.jpg',
            'caption' => fake()->sentence(3),
        ];
    }
}
