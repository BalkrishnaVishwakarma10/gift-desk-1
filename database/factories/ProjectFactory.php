<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
final class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('-6 months', '-1 month');

        return [
            'name' => $this->faker->company() . ' ' . $this->faker->randomElement(['Orders', 'Fulfilment', 'Retail', 'Wholesale']),
            'code' => strtoupper($this->faker->unique()->bothify('PRJ-###??')),
            'client_name' => $this->faker->company(),
            'client_email' => $this->faker->companyEmail(),
            'client_phone' => $this->faker->numerify('98########'),
            'client_alternate_phone' => $this->faker->boolean(40) ? $this->faker->numerify('97########') : null,
            'description' => $this->faker->sentence(12),
            'status' => $this->faker->randomElement(['active', 'active', 'active', 'on_hold', 'completed']),
            'start_date' => $start,
            'end_date' => $this->faker->boolean(30) ? $this->faker->dateTimeBetween($start, '+3 months') : null,
            'notes' => $this->faker->boolean(40) ? $this->faker->sentence(8) : null,
        ];
    }
}
