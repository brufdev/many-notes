<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\IsLocalAuthEnabled;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class PasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $isLocalAuthEnabled = app(IsLocalAuthEnabled::class);

        return $isLocalAuthEnabled->handle();
    }

    /** @return array<string, array<int, string|Password>> */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'current_password' => $user->password === null ? [] : ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ];
    }
}
