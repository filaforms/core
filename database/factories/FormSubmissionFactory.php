<?php

declare(strict_types=1);

namespace FilaForms\Core\Database\Factories;

use FilaForms\Core\Data\Submission\SubmissionMetadata;
use FilaForms\Core\FilaForms;
use Illuminate\Database\Eloquent\Factories\Factory;

class FormSubmissionFactory extends Factory
{
    /**
     * Get the model name dynamically from the FilaForms facade
     */
    public function modelName(): string
    {
        return FilaForms::submissionModel();
    }

    public function definition(): array
    {
        return [
            'form_id' => FilaForms::formModel()::factory(),
            'user_id' => null, // Can be set when needed
            'data' => [
                'custom_fields' => [
                    'name' => $this->faker->name(),
                    'email' => $this->faker->email(),
                    'message' => $this->faker->paragraph(),
                ],
            ],
        ];
    }

    public function withUser(int $userId): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $userId,
        ]);
    }

    public function withCustomData(array $data): static
    {
        return $this->state(fn (array $attributes): array => [
            'data' => $data,
        ]);
    }

    public function withMetadata(): static
    {
        return $this->state(fn (array $attributes): array => [
            'metadata' => new SubmissionMetadata(
                referrer: $this->faker->url(),
                ipAddress: $this->faker->randomElement([
                    $this->faker->ipv4(),
                    $this->faker->ipv6(),
                ]),
                userAgent: $this->faker->userAgent(),
            ),
        ]);
    }
}
