<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Vault;
use App\Models\VaultNode;
use App\Services\VaultFiles\Types\Note;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

final readonly class ProcessImportedFile
{
    public function handle(
        Vault $vault,
        ?VaultNode $parent,
        string $fileName,
        string $filePath,
        string $mimeType,
    ): VaultNode {
        $pathInfo = pathinfo($fileName);
        $extension = isset($pathInfo['extension']) ? mb_strtolower($pathInfo['extension']) : null;
        $content = in_array($extension, Note::extensions(), true) ? (string) file_get_contents($filePath) : null;
        $attributes = [
            'parent_id' => $parent?->id,
            'is_file' => true,
            'name' => $pathInfo['filename'],
            'extension' => $extension,
            'content' => $content,
            'is_supported' => app(IsSupportedFile::class)->handle($fileName, $mimeType, $content),
        ];

        $node = app(CreateVaultNode::class)->handle($vault, $attributes);

        if ($content === null) {
            $relativePath = app(GetPathFromVaultNode::class)->handle($node);
            $pathInfo = pathinfo($relativePath);
            $savePath = $pathInfo['dirname'] ?? '';
            $saveName = $pathInfo['basename'];
            Storage::putFileAs($savePath, new File($filePath), $saveName);
        }

        return $node;
    }
}
