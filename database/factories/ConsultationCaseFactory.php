<?php

namespace Database\Factories;

use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultationCase>
 */
class ConsultationCaseFactory extends Factory
{
    protected $model = ConsultationCase::class;

    public function definition(): array
    {
        return [
            'requester_id' => User::factory(),
            'subject' => fake()->sentence(5),
            'question' => fake()->paragraph(),
            'context' => fake()->paragraph(),
            'priority' => 'normal',
            'status' => 'pending',
        ];
    }
}
