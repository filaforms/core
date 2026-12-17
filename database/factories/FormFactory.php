<?php

declare(strict_types=1);

namespace FilaForms\Core\Database\Factories;

use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Data\Experience\NotificationConfigData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\FilaForms;
use Illuminate\Database\Eloquent\Factories\Factory;

class FormFactory extends Factory
{
    /**
     * Get the model name dynamically from the FilaForms facade
     */
    public function modelName(): string
    {
        return FilaForms::formModel();
    }

    public function definition(): array
    {
        $name = implode(' ', fake()->words(3));
        $userModel = config('auth.providers.users.model', 'App\\Models\\User');

        return [
            'user_id' => $userModel::factory(),
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'description' => fake()->optional()->sentence(),
            'active' => fake()->boolean(90),
            'starts_at' => null,  // Forms available by default
            'ends_at' => null,
            'settings' => FormSettingsData::createDefault(),
            'form_schema' => FormSchemaData::createEmpty(),
            'notification_config' => NotificationConfigData::from([
                'enabled' => fake()->boolean(30),
                'channels' => [],
                'adminEmails' => [],
            ]),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'active' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'active' => false,
        ]);
    }
}
