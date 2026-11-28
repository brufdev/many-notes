<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRequest;
use App\Models\User;
use App\ViewModels\UserViewModel;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

final readonly class PasswordController
{
    public function update(PasswordRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $user->update([
            'password' => Hash::make($request->safe()->string('password')->toString()),
            'password_verified_at' => now(),
        ]);

        return response()->json([
            'user' => UserViewModel::fromModel($user)->toArray(),
        ]);
    }
}
