<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Email;
use Illuminate\Validation\Rules\Unique;

trait UserEmailValidationRules
{
    /** @return list<string|Unique|Email> */
    private function userEmailRules(int $userId): array
    {
        return [
            'required',
            'string',
            'max:255',
            'lowercase',
            Email::default(),
            Rule::unique('users', 'email')->ignore($userId),
        ];
    }
}
