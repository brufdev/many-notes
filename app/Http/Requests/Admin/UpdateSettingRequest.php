<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateSettingRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'registration' => ['sometimes', 'boolean'],
            'auto_update_check' => ['sometimes', 'boolean'],
        ];
    }
}
