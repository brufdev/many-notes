<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Concerns\UserEmailValidationRules;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Email;
use Illuminate\Validation\Rules\Unique;

final class UpdateUserRequest extends FormRequest
{
    use UserEmailValidationRules;

    /** @return array<string, list<string|Unique|Email>> */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'email' => $this->userEmailRules($user->id),
        ];
    }
}
