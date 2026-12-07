<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\GetAvailableVaultNodeName;
use App\Actions\UpdateVaultNode;
use App\Http\Requests\MoveVaultNodeRequest;
use App\Models\User;
use App\Models\Vault;
use App\Models\VaultNode;
use App\ViewModels\VaultNodeViewModel;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final readonly class VaultNodeMoveController
{
    public function __invoke(
        MoveVaultNodeRequest $request,
        Vault $vault,
        VaultNode $node,
        #[CurrentUser] User $user,
    ): JsonResponse {
        abort_unless($user->can('update', $vault), 403);

        /** @var array{ parent_id: int|null } $data */
        $data = $request->validated();

        abort_if($node->id === $data['parent_id'], 422, 'A node cannot be its own parent');

        if ($data['parent_id']) {
            $parent = $vault->nodes()->where('id', $data['parent_id'])->first();

            abort_if(!$parent, 404, 'Parent node not found');

            abort_if($parent->is_file, 422, 'Parent node cannot be a file');

            abort_if(
                $node->descendants()->whereKey($parent->id)->exists(),
                422,
                'A folder cannot move into its own subfolder',
            );
        }

        // Generate a new filename if it already exists in the destination folder
        $name = app(GetAvailableVaultNodeName::class)->handle(
            $vault,
            $data['parent_id'],
            $node->is_file,
            $node->name,
            $node->extension,
            $node->id,
        );

        $updatedNode = app(UpdateVaultNode::class)->handle($node, [
            'parent_id' => $data['parent_id'],
            'name' => $name,
        ]);

        return response()->json([
            'data' => VaultNodeViewModel::fromModel($updatedNode),
        ]);
    }
}
