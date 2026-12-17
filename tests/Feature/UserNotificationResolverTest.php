<?php

declare(strict_types=1);

use FilaForms\Core\Contracts\UserNotificationResolver;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ListForms;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Schemas\FormSchema;
use FilaForms\Core\Services\DefaultUserNotificationResolver;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

mutates(DefaultUserNotificationResolver::class);

uses(RefreshDatabase::class);

describe('Default User Notification Resolver', function (): void {
    beforeEach(function (): void {
        $this->resolver = new DefaultUserNotificationResolver;
    });

    it('searches users and returns id => name pairs', function (): void {
        // Create test users
        $user1 = User::factory()->create(['name' => 'John Doe']);
        $user2 = User::factory()->create(['name' => 'Jane Smith']);

        $results = $this->resolver->searchUsers('', 10);

        expect($results)->toBeArray()
            ->and($results)->toHaveKey($user1->id)
            ->and($results)->toHaveKey($user2->id)
            ->and($results[$user1->id])->toBe('John Doe')
            ->and($results[$user2->id])->toBe('Jane Smith');
    });

    it('filters users by search query', function (): void {
        User::factory()->create(['name' => 'John Doe']);
        $jane = User::factory()->create(['name' => 'Jane Smith']);

        $results = $this->resolver->searchUsers('Jane', 10);

        expect($results)->toBeArray()
            ->and($results)->toHaveCount(1)
            ->and($results)->toHaveKey($jane->id)
            ->and($results[$jane->id])->toBe('Jane Smith');
    });

    it('respects search limit', function (): void {
        User::factory()->count(10)->create();

        $results = $this->resolver->searchUsers('', 3);

        expect($results)->toBeArray()
            ->and($results)->toHaveCount(3);
    });

    it('returns user label for specific user', function (): void {
        $user = User::factory()->create(['name' => 'John Doe']);

        $label = $this->resolver->getUserLabel($user->id);

        expect($label)->toBe('John Doe');
    });

    it('returns null for non-existent user', function (): void {
        $label = $this->resolver->getUserLabel(999);

        expect($label)->toBeNull();
    });

    it('handles database errors gracefully using rescue function', function (): void {
        // Mock config to return non-existent model class
        config(['auth.providers.users.model' => 'App\\Models\\NonExistentUser']);

        $results = $this->resolver->searchUsers('test', 10);
        $label = $this->resolver->getUserLabel(1);

        expect($results)->toBeArray()
            ->and($results)->toBeEmpty()
            ->and($label)->toBeNull();
    });
});

describe('Service Container Integration', function (): void {
    it('resolves the default implementation from container', function (): void {
        $resolver = app(UserNotificationResolver::class);

        expect($resolver)->toBeInstanceOf(DefaultUserNotificationResolver::class)
            ->and($resolver)->toBeInstanceOf(UserNotificationResolver::class);
    });

    it('allows custom resolver binding in service container', function (): void {
        // Create a custom resolver for testing
        $customResolver = new class implements UserNotificationResolver
        {
            public function searchUsers(string $query, int $limit = 50): array
            {
                return [1 => 'Custom User 1', 2 => 'Custom User 2'];
            }

            public function getUserLabel(int|string $userId): ?string
            {
                return match ($userId) {
                    1 => 'Custom User 1',
                    2 => 'Custom User 2',
                    default => null,
                };
            }
        };

        // Bind custom resolver
        app()->bind(UserNotificationResolver::class, fn (): UserNotificationResolver => $customResolver);

        $resolver = app(UserNotificationResolver::class);
        $results = $resolver->searchUsers('', 10);
        $label = $resolver->getUserLabel(1);

        expect($resolver)->toBe($customResolver)
            ->and($results)->toBe([1 => 'Custom User 1', 2 => 'Custom User 2'])
            ->and($label)->toBe('Custom User 1');
    });
});

describe('FormSchema Integration', function (): void {
    beforeEach(function (): void {
        $this->users = User::factory()->count(3)->create();
        $this->user = $this->users->first();
        $this->actingAs($this->user);

        // Reset to default resolver
        app()->bind(UserNotificationResolver::class, DefaultUserNotificationResolver::class);
    });

    it('uses resolver in FormSchema searchUsers method', function (): void {
        $searchClosure = FormSchema::searchUsers();
        $results = $searchClosure('');

        expect($results)->toBeArray()
            ->and($results)->toHaveCount(3);

        // Verify all created users are in results
        foreach ($this->users as $user) {
            expect($results)->toHaveKey($user->id)
                ->and($results[$user->id])->toBe($user->name);
        }
    });

    it('uses resolver in FormSchema getUserLabel method', function (): void {
        $testUser = $this->users->first();

        $labelClosure = FormSchema::getUserLabel();
        $label = $labelClosure($testUser->id);

        expect($label)->toBe($testUser->name);
    });

    it('works with custom resolver in FormSchema context', function (): void {
        // Create custom resolver that returns formatted user options
        $customResolver = new class implements UserNotificationResolver
        {
            public function searchUsers(string $query, int $limit = 50): array
            {
                $users = User::query()->get();

                return $users->mapWithKeys(function (User $user): array {
                    return [$user->id => sprintf('%s <%s>', $user->name, $user->email)];
                })->toArray();
            }

            public function getUserLabel(int|string $userId): ?string
            {
                $user = User::find($userId);

                return $user ? sprintf('%s <%s>', $user->name, $user->email) : null;
            }
        };

        // Bind custom resolver
        app()->bind(UserNotificationResolver::class, fn (): UserNotificationResolver => $customResolver);

        $searchClosure = FormSchema::searchUsers();
        $results = $searchClosure('');

        expect($results)->toBeArray();

        // Verify custom formatting
        foreach ($this->users as $user) {
            expect($results)->toHaveKey($user->id)
                ->and($results[$user->id])->toBe(sprintf('%s <%s>', $user->name, $user->email));
        }
    });
});

describe('End-to-End Workflow Testing', function (): void {
    beforeEach(function (): void {
        $this->users = User::factory()->count(5)->create();
        $this->admin = $this->users->first();
        $this->actingAs($this->admin);

        $this->form = Form::factory()->create([
            'user_id' => $this->admin->id,
            'name' => 'Test Notification Form',
            'notification_config' => [
                'enabled' => true,
                'channels' => ['app'],
                'app_notification_users' => [],
            ],
        ]);
    });

    it('displays user options in form admin interface using resolver', function (): void {
        // Test that form creation/editing shows proper user options
        // This tests the full workflow from resolver through FormSchema to UI

        // Test the list page with create action
        $component = Livewire::test(ListForms::class);

        // The component should render without errors
        $component->assertSuccessful();

        // Test that create action can be mounted (uses the form schema)
        $component->mountAction('create');
        $component->assertActionMounted('create');

        // Verify the resolver is being used by checking the service binding
        $resolver = app(UserNotificationResolver::class);
        expect($resolver)->toBeInstanceOf(DefaultUserNotificationResolver::class);

        $userResults = $resolver->searchUsers('', 10);
        expect($userResults)->toHaveCount(5);
    });

    it('supports custom user filtering and formatting in real form workflow', function (): void {
        // Create a custom resolver that filters and formats users
        $customResolver = new class implements UserNotificationResolver
        {
            public function searchUsers(string $query, int $limit = 50): array
            {
                // Only show users with specific criteria
                return User::query()
                    ->where('email', 'like', '%@example.com')
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->mapWithKeys(fn (User $user): array => [$user->id => 'Admin: '.$user->name])
                    ->toArray();
            }

            public function getUserLabel(int|string $userId): ?string
            {
                $user = User::find($userId);

                return $user ? 'Admin: '.$user->name : null;
            }
        };

        // Bind the custom resolver
        app()->bind(UserNotificationResolver::class, fn (): UserNotificationResolver => $customResolver);

        // Test form list page with custom resolver
        $component = Livewire::test(ListForms::class);

        // Component should work with custom resolver
        $component->assertSuccessful();

        // Test that create action can be mounted with custom resolver
        $component->mountAction('create');
        $component->assertActionMounted('create');

        // Verify custom resolver is being used
        $resolver = app(UserNotificationResolver::class);
        $userResults = $resolver->searchUsers('', 10);

        // All options should have the "Admin: " prefix
        foreach ($userResults as $label) {
            expect($label)->toStartWith('Admin: ');
        }
    });
});

describe('Type Safety and Error Handling', function (): void {
    it('maintains type safety with various user data types', function (): void {
        // Test with string IDs (common in some systems)
        $customResolver = new class implements UserNotificationResolver
        {
            public function searchUsers(string $query, int $limit = 50): array
            {
                return [
                    'uuid-1' => 'User One',
                    'uuid-2' => 'User Two',
                    123 => 'User Three', // Mixed types should work
                ];
            }

            public function getUserLabel(int|string $userId): ?string
            {
                return match ($userId) {
                    'uuid-1' => 'User One',
                    'uuid-2' => 'User Two',
                    123 => 'User Three',
                    default => null,
                };
            }
        };

        app()->bind(UserNotificationResolver::class, fn (): UserNotificationResolver => $customResolver);

        $resolver = app(UserNotificationResolver::class);
        $results = $resolver->searchUsers('', 10);

        expect($results)->toHaveKey('uuid-1')
            ->and($results)->toHaveKey('uuid-2')
            ->and($results)->toHaveKey(123)
            ->and($results['uuid-1'])->toBe('User One')
            ->and($results[123])->toBe('User Three');
    });

    it('handles empty results gracefully', function (): void {
        $emptyResolver = new class implements UserNotificationResolver
        {
            public function searchUsers(string $query, int $limit = 50): array
            {
                return [];
            }

            public function getUserLabel(int|string $userId): ?string
            {
                return null;
            }
        };

        app()->bind(UserNotificationResolver::class, fn (): UserNotificationResolver => $emptyResolver);

        // Test FormSchema still works with empty options
        $searchClosure = FormSchema::searchUsers();
        $results = $searchClosure('');

        expect($results)->toBeArray()
            ->and($results)->toBeEmpty();
    });
});
