<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\CreatePasswordResetUrl;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final readonly class PasswordResetTokenController
{
    public function store(
        User $user,
        #[CurrentUser] User $admin,
        CreatePasswordResetUrl $createPasswordResetUrl,
    ): JsonResponse {
        abort_unless($admin->can('manage', $user), 403);

        return response()->json([
            'url' => $createPasswordResetUrl->handle($user),
        ]);
    }
}
