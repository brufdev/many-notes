<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\OAuthLinkLifetime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class StoreOAuthLinkTokenRequest extends FormRequest
{
    /** @return array<string, array<int, string|Enum>> */
    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', 'max:255', 'lowercase'],
            'lifetime' => ['required', 'integer', Rule::enum(OAuthLinkLifetime::class)],
        ];
    }
}
