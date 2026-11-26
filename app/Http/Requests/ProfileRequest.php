<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Email;
use Illuminate\Validation\Rules\Unique;

final class ProfileRequest extends FormRequest
{
    /** @return array<string, array<int, string|Unique|Email>> */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'max:255',
                'lowercase',
                $this->input('email') === $user->email ? 'email' : Email::default(),
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];
    }
}
