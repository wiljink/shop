<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = fake()->unique()->company();

        return [
            'name' => $company,
            'email' => 'sales@'.str($company)->slug().'.test',
            'phone' => '+63 9'.fake()->numerify('## ### ####'),
        ];
    }
}
