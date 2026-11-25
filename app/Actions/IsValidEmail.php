<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Email;

final readonly class IsValidEmail
{
    public function handle(?string $email): bool
    {
        return Validator::make(['email' => $email], ['email' => ['required', Email::default()]])->passes();
    }
}
