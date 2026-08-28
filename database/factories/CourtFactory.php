<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourtFactory extends Factory
{
    protected $model = Court::class;

    public function definition(): array
    {
        return [
            'name'          => 'Court ' . fake()->unique()->numberBetween(1, 99),
            'hourly_rate'   => 350.00,
            'is_active'     => true,
            'display_order' => fake()->numberBetween(1, 10),
            'surface_type'  => 'Pro Cushion Acrylic',
            'is_indoor'     => false,
            'description'   => fake()->sentence(),
        ];
    }
}
