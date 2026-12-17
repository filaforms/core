<?php

declare(strict_types=1);

namespace FilaForms\Core\Contracts;

/**
 * Interface for resolving user options for IN_APP notifications
 *
 * Provides efficient user search and label resolution for the
 * notification user selection dropdown in the admin interface.
 */
interface UserNotificationResolver
{
    /**
     * Search for users based on query string
     *
     * Performs efficient database search and returns limited results
     * for use with searchable select components.
     *
     * @param  string  $query  Search term to filter users
     * @param  int  $limit  Maximum number of results to return
     * @return array<int|string, string> Array of user options (id => label)
     */
    public function searchUsers(string $query, int $limit = 50): array;

    /**
     * Get display label for a specific user
     *
     * Used to resolve labels for already-selected users.
     *
     * @param  int|string  $userId  User identifier
     * @return string|null User display label or null if not found
     */
    public function getUserLabel(int|string $userId): ?string;
}
