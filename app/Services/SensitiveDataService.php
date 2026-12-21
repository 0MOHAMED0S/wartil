<?php

namespace App\Services;

use App\Models\User;

class SensitiveDataService
{
    public const DEFAULT_PLACEHOLDER = 'محجوب';

    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    /**
     * @return list<string>
     */
    public function hiddenFields(?User $user): array
    {
        return $this->permissionService->hiddenFieldsFor($user);
    }

    public function isHidden(?User $user, string $field): bool
    {
        if ($this->permissionService->isOwner($user)) {
            return false;
        }

        return in_array($field, $this->hiddenFields($user), true);
    }

    public function mask(?User $user, string $field, mixed $value, string $placeholder = self::DEFAULT_PLACEHOLDER): mixed
    {
        if ($this->isHidden($user, $field)) {
            return $placeholder;
        }

        return $value;
    }

    public function maskOrNull(?User $user, string $field, mixed $value): mixed
    {
        if ($this->isHidden($user, $field)) {
            return null;
        }

        return $value;
    }
}
