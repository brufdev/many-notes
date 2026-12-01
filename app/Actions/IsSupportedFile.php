<?php

declare(strict_types=1);

namespace App\Actions;

use App\Services\VaultFile;
use App\Services\VaultFiles\Types\Note;

final readonly class IsSupportedFile
{
    public function handle(string $fileName, ?string $mimeType = null, ?string $content = null): bool
    {
        $extension = mb_strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($extension, VaultFile::extensions(), true)) {
            return false;
        }

        if (in_array($extension, Note::extensions(), true)) {
            return $content === null || (mb_check_encoding($content, 'UTF-8') && !str_contains($content, "\0"));
        }

        return $mimeType === null || VaultFile::validate($extension, $mimeType);
    }
}
