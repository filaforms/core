<?php

declare(strict_types=1);

namespace FilaForms\Core\Services;

use FilaForms\Core\Contracts\UserNotificationResolver;
use FilaForms\Core\Support\Utils;
use Illuminate\Database\Eloquent\Model;

/**
 * Default implementation of user notification resolver
 *
 * Provides efficient user search with sensible defaults.
 * Uses dynamic primary key detection and rescue() for error handling
 * to prevent admin interface failures.
 */
final class DefaultUserNotificationResolver implements UserNotificationResolver
{
    /**
     * Fields to search when filtering users
     *
     * @var array<string>
     */
    private const array SEARCH_FIELDS = ['name'];

    /**
     * Fields to select for efficiency
     *
     * @var array<string>
     */
    private const array SELECT_FIELDS = ['name'];

    /**
     * Search for users based on query string
     *
     * @param  string  $query  Search term to filter users
     * @param  int  $limit  Maximum number of results to return
     * @return array<int|string, string> Array of user options (id => label)
     */
    public function searchUsers(string $query, int $limit = 50): array
    {
        return rescue(
            function () use ($query, $limit): array {
                $userModel = $this->getUserModel();
                $keyName = $userModel->getKeyName();

                return $userModel::query()
                    ->select(array_unique(array_merge([$keyName], self::SELECT_FIELDS)))
                    ->when(! in_array(trim($query), ['', '0'], true), function (mixed $builder) use ($query): void {
                        $builder->whereAny(self::SEARCH_FIELDS, 'like', sprintf('%%%s%%', $query));
                    })
                    ->limit($limit)
                    ->pluck('name', $keyName)
                    ->toArray();
            },
            [],
            report: false
        );
    }

    /**
     * Get display label for a specific user
     *
     * @param  int|string  $userId  User identifier
     * @return string|null User display label or null if not found
     */
    public function getUserLabel(int|string $userId): ?string
    {
        return rescue(
            function () use ($userId): ?string {
                $userModel = $this->getUserModel();

                return $userModel::query()
                    ->where($userModel->getKeyName(), $userId)
                    ->value('name');
            },
            null,
            report: false
        );
    }

    /**
     * Get the user model instance
     */
    private function getUserModel(): Model
    {
        $modelClass = Utils::getUserModel();

        return new $modelClass;
    }
}
