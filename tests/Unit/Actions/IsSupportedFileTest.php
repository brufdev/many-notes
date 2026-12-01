<?php

declare(strict_types=1);

use App\Actions\IsSupportedFile;

it('detects supported files', function (string $fileName, ?string $mimeType, ?string $content): void {
    expect(app(IsSupportedFile::class)->handle($fileName, $mimeType, $content))->toBeTrue();
})->with([
    'note' => ['Plan.md', 'text/plain', 'plan'],
    'empty note' => ['Plan.md', 'application/x-empty', ''],
    'note checked before the content is read' => ['Plan.md', null, null],
    'image' => ['photo.png', 'image/png', null],
    'name checked before the content is read' => ['photo.png', null, null],
    'upper-case extension' => ['photo.PNG', 'image/png', null],
]);

it('detects unsupported files', function (string $fileName, ?string $mimeType, ?string $content): void {
    expect(app(IsSupportedFile::class)->handle($fileName, $mimeType, $content))->toBeFalse();
})->with([
    'unsupported extension' => ['Board.canvas', null, null],
    'no extension' => ['README', null, null],
    'content that does not match the extension' => ['photo.png', 'text/html', null],
    'note that is not UTF-8' => ['Plan.md', 'application/octet-stream', "\xFF\xFEplan"],
    'note with null bytes' => ['Plan.md', 'application/octet-stream', "p\0l\0a\0n\0"],
]);
