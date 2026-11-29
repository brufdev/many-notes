<?php

declare(strict_types=1);

use App\Enums\UserRole;

dataset('unauthorized user managers', [
    'a non-admin' => [UserRole::USER, UserRole::USER],
    'an admin on the super admin' => [UserRole::ADMIN, UserRole::SUPER_ADMIN],
]);
