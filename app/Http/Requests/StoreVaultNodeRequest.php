<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use App\Models\Vault;
use App\Rules\FilesystemSafeName;
use App\Rules\VaultSafeName;
use App\Services\VaultFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

final class StoreVaultNodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();

        /** @var Vault $vault */
        $vault = $this->route('vault');

        return $user->can('update', $vault);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Vault $vault */
        $vault = $this->route('vault');

        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('vault_nodes', 'id')
                    ->where('vault_id', $vault->id),
            ],
            'is_file' => [
                'required',
                'boolean',
            ],
            'name' => [
                'bail',
                'required',
                'string',
                new FilesystemSafeName($this->boolean('is_file') ? 'md' : null),
                new VaultSafeName(),
            ],
            'extension' => [
                'nullable',
                'string',
                Rule::in(VaultFile::extensions()),
            ],
        ];
    }

    /** @return array<string, string> */
    #[Override]
    public function messages(): array
    {
        return [
            'name.required' => 'Cannot be empty.',
        ];
    }
}
