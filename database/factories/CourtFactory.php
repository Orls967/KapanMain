<?php

namespace Database\Factories;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Court>
 */
class CourtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sportType = fake()->randomElement(['futsal', 'badminton', 'mini_soccer']);

        $priceBySport = [
            'badminton' => fake()->randomElement([50000, 60000, 75000]),
            'futsal' => fake()->randomElement([120000, 150000, 175000]),
            'mini_soccer' => fake()->randomElement([300000, 350000, 400000]),
        ];

        return [
            'venue_id' => Venue::factory(),
            'name' => 'Lapangan '.strtoupper(fake()->bothify('?#')),
            'sport_type' => $sportType,
            'price_per_hour' => $priceBySport[$sportType],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}

