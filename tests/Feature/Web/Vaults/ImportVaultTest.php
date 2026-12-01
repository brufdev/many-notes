<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\GetPathFromUser;
use App\Actions\GetPathFromVault;
use App\Actions\GetPathFromVaultNode;
use App\Models\Scopes\SupportedVaultNodeScope;
use App\Models\User;
use App\Models\VaultNode;
use App\Services\UploadLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** @return list<string> */
function importedVaultPaths(User $user): array
{
    return $user->vaults()->firstOrFail()->nodes()->get()
        ->map(fn(VaultNode $node): string => $node->fullPath() . ($node->is_file ? ".{$node->extension}" : '/'))
        ->sort()
        ->values()
        ->all();
}

/** @return list<string> */
function importedVaultFiles(User $user): array
{
    return $user->vaults()->firstOrFail()->nodes()
        ->withoutGlobalScope(SupportedVaultNodeScope::class)
        ->where('is_file', true)
        ->get()
        ->map(function (VaultNode $node): string {
            $extension = $node->extension === null ? '' : ".{$node->extension}";

            return "{$node->type()->value}:{$node->fullPath()}{$extension}";
        })
        ->sort()
        ->values()
        ->all();
}

it('imports a zip file', function (): void {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create('test.zip');

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(1);
    expect($vaults->first()->name)->toBe('test');
    $path = app(GetPathFromVault::class)->handle($vaults->first());
    expect(Storage::disk('local')->exists($path))->toBeTrue();
});

it('sanitizes the vault name taken from the zip file name', function (string $fileName, string $vaultName): void {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create($fileName);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(1);
    expect($vaults->first()->name)->toBe($vaultName);
    $path = app(GetPathFromVault::class)->handle($vaults->first());
    expect($path)->toBe('vaults/' . $user->id . '/' . $vaultName . '/');
    expect(Storage::disk('local')->exists($path))->toBeTrue();
})->with([
    'parent directory' => ['...zip', 'Imported vault'],
    'leading dot' => ['.backup.zip', 'backup'],
    'link characters' => ['Ideas #1.zip', 'Ideas -1'],
    'reserved name' => ['CON.zip', 'CON_'],
]);

it('handles name collisions when importing a vault with an existing name', function (): void {
    $getPathFromVault = app(GetPathFromVault::class);

    $user = User::factory()->create();
    $vaultName = fake()->words(3, true);
    app(CreateVault::class)->handle($user, ['name' => $vaultName]);
    $file = UploadedFile::fake()->create($vaultName . '.zip');

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(2);
    expect($vaults->get(0)->name)->toBe($vaultName);
    expect($vaults->get(1)->name)->toBe($vaultName . '-1');
    $path = $getPathFromVault->handle($vaults->get(0));
    expect(Storage::disk('local')->exists($path))->toBeTrue();
    $path = $getPathFromVault->handle($vaults->get(1));
    expect(Storage::disk('local')->exists($path))->toBeTrue();
});

it('handles name collisions when importing a vault with a name existing in multiple vaults', function (): void {
    $createVault = app(CreateVault::class);

    $user = User::factory()->create();
    $vaultName = fake()->words(3, true);
    $createVault->handle($user, ['name' => $vaultName]);
    $createVault->handle($user, ['name' => $vaultName]);
    $file = UploadedFile::fake()->create($vaultName . '.zip');

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(3);
    expect($vaults->get(0)->name)->toBe($vaultName);
    expect($vaults->get(1)->name)->toBe($vaultName . '-1');
    expect($vaults->get(2)->name)->toBe($vaultName . '-2');
});

it('suffixes the vault name when it is a case variant of an existing name', function (): void {
    $user = User::factory()->create();
    app(CreateVault::class)->handle($user, ['name' => 'secrets']);
    $file = UploadedFile::fake()->create('Secrets.zip');

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    expect($user->vaults()->pluck('name')->all())->toBe(['secrets', 'Secrets-1']);
});

it('suffixes the vault name when a folder without a vault has it', function (): void {
    $user = User::factory()->create();
    Storage::disk('local')->put(app(GetPathFromUser::class)->handle($user) . 'Secrets/old.md', 'old');
    $zip = createZipUpload(['note.md' => 'new']);
    $file = new UploadedFile($zip->getRealPath(), 'Secrets.zip', 'application/zip', null, true);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vault = $user->vaults()->firstOrFail();
    expect($vault->name)->toBe('Secrets-1');
    expect(Storage::disk('local')->allFiles(app(GetPathFromVault::class)->handle($vault)))
        ->toBe(['vaults/' . $user->id . '/Secrets-1/note.md']);
    expect(Storage::disk('local')->get(app(GetPathFromUser::class)->handle($user) . 'Secrets/old.md'))->toBe('old');
});

it('imports a zip file with files and folders', function (): void {
    $getPathFromVaultNode = app(GetPathFromVaultNode::class);

    $user = User::factory()->create();
    $file = createZipUpload([
        fake()->words(3, true) . '.sh' => fake()->paragraph(),
        'Notes' => null,
        'Notes/' . fake()->words(3, true) . '.md' => fake()->paragraph(),
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(1);
    $nodes = $vaults->first()->nodes()->get();
    expect($nodes->count())->toBe(2);
    $path = $getPathFromVaultNode->handle($nodes->get(0));
    expect(Storage::disk('local')->exists($path))->toBeTrue();
    $path = $getPathFromVaultNode->handle($nodes->get(1));
    expect(Storage::disk('local')->exists($path))->toBeTrue();
});

it('imports files whose folders have no entry in the zip', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload(['Notes/Daily/Plan.md' => 'plan']);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['Notes/', 'Notes/Daily/', 'Notes/Daily/Plan.md']);
    $path = app(GetPathFromVault::class)->handle($user->vaults()->first()) . 'Notes/Daily/Plan.md';
    expect(Storage::disk('local')->get($path))->toBe('plan');
});

it('imports files listed before their folder', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload(['Notes/Plan.md' => 'plan', 'Notes' => null]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['Notes/', 'Notes/Plan.md']);
});

it('normalizes the paths of zip entries', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload([
        'Notes\\Plan.md' => 'plan',
        './Ideas.md' => 'ideas',
        'Daily//Today.md' => 'today',
        '/Archive/Old.md' => 'old',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe([
        'Archive/',
        'Archive/Old.md',
        'Daily/',
        'Daily/Today.md',
        'Ideas.md',
        'Notes/',
        'Notes/Plan.md',
    ]);
});

it('skips zip entries that leave the vault', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload([
        '../Escape.md' => 'escape',
        'Notes/../../Escape.md' => 'escape',
        'Notes\\..\\..\\Escape.md' => 'escape',
        'Plan.md' => 'plan',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['Plan.md']);
});

it('skips junk entries added by operating systems', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload([
        '__MACOSX' => null,
        '__MACOSX/Notes' => null,
        '__MACOSX/Notes/._Plan.md' => 'junk',
        'Notes/._Plan.md' => 'junk',
        'Notes/.DS_Store' => 'junk',
        'Notes/Thumbs.db' => 'junk',
        'Notes/desktop.ini' => 'junk',
        'Notes/Plan.md' => 'plan',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['Notes/', 'Notes/Plan.md']);
});

it('keeps hidden zip entries on disk and unsupported ones as hidden nodes', function (): void {
    $user = User::factory()->create();
    $hiddenFiles = [
        '.obsidian/app.json' => '{}',
        'Notes/.trash/Old.md' => 'old',
    ];
    $unsupportedFiles = [
        'Attachments/data.json' => '[]',
        'Board.canvas' => '{"nodes":[]}',
        'README' => 'readme',
        'photo.png' => '<html></html>',
        'todo.txt' => 'todo',
    ];
    $file = createZipUpload([
        '.obsidian/plugins/' => null,
        ...$hiddenFiles,
        ...$unsupportedFiles,
        'Notes/Plan.md' => 'plan',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    $vault = $user->vaults()->firstOrFail();
    expect(importedVaultPaths($user))->toBe(['Attachments/', 'Notes/', 'Notes/Plan.md']);
    expect(importedVaultFiles($user))->toBe([
        'note:Notes/Plan.md',
        'other:Attachments/data.json',
        'other:Board.canvas',
        'other:README',
        'other:photo.png',
        'other:todo.txt',
    ]);
    $vaultPath = app(GetPathFromVault::class)->handle($vault);
    expect(Storage::disk('local')->path($vaultPath . '.obsidian/plugins'))->toBeDirectory();

    foreach ([...$hiddenFiles, ...$unsupportedFiles] as $path => $content) {
        expect(Storage::disk('local')->get($vaultPath . $path))->toBe($content);
    }
});

it('imports zip entries as notes by their text', function (): void {
    $user = User::factory()->create();
    $notes = [
        'Empty.md' => '',
        'Data.md' => '{"a":1}',
        'Script.md' => "#!/bin/sh\necho",
    ];
    $unsupportedNotes = [
        'Binary.md' => "\xFF\xFEplan",
        'Wide.md' => "p\0l\0a\0n\0",
    ];
    $file = createZipUpload([...$notes, ...$unsupportedNotes]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    $vault = $user->vaults()->firstOrFail();
    expect(importedVaultFiles($user))->toBe([
        'note:Data.md',
        'note:Empty.md',
        'note:Script.md',
        'other:Binary.md',
        'other:Wide.md',
    ]);
    expect($vault->nodes()->pluck('content', 'name')->all())->toBe([
        'Empty' => '',
        'Data' => '{"a":1}',
        'Script' => "#!/bin/sh\necho",
    ]);
    $vaultPath = app(GetPathFromVault::class)->handle($vault);

    foreach ([...$notes, ...$unsupportedNotes] as $path => $content) {
        expect(Storage::disk('local')->get($vaultPath . $path))->toBe($content);
    }
});

it('lower-cases the extensions of zip entries', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload([
        'Attachments/photo.JPG' => "\xFF\xD8\xFF\xE0jpeg",
        'Board.CANVAS' => '{"nodes":[]}',
        'Note.MD' => '#plan ![photo](/Attachments/photo.JPG)',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    $vault = $user->vaults()->firstOrFail();
    expect(importedVaultFiles($user))->toBe([
        'image:Attachments/photo.jpg',
        'note:Note.md',
        'other:Board.canvas',
    ]);
    $note = $vault->nodes()->where('extension', 'md')->firstOrFail();
    expect($note->content)->toBe('#plan ![photo](/Attachments/photo.JPG)');
    expect($note->tags()->pluck('name')->all())->toBe(['plan']);
    expect($note->links()->pluck('name')->all())->toBe(['photo']);
    $vaultPath = app(GetPathFromVault::class)->handle($vault);
    expect(Storage::disk('local')->get($vaultPath . 'Attachments/photo.jpg'))->toBe("\xFF\xD8\xFF\xE0jpeg");
    expect(Storage::disk('local')->get($vaultPath . 'Board.canvas'))->toBe('{"nodes":[]}');
});

it('suffixes zip entries whose names only differ in the case of the extension', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload([
        'photo.jpg' => "\xFF\xD8\xFF\xE0lower",
        'photo.JPG' => "\xFF\xD8\xFF\xE0upper",
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['photo-1.jpg', 'photo.jpg']);
});

it('skips zip entries whose names cannot be stored', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload([
        "Plan\t.md" => 'tab',
        str_repeat('a', 253) . '.md' => 'too long',
        "Notes\n/Plan.md" => 'line feed',
        'Plan.md' => 'plan',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['Plan.md']);
});

it('imports zip entries whose names have Unicode format characters', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload(["\u{1F468}\u{200D}\u{1F4BB} Work/co\u{00AD}operate.md" => 'plan']);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe([
        "\u{1F468}\u{200D}\u{1F4BB} Work/",
        "\u{1F468}\u{200D}\u{1F4BB} Work/co\u{00AD}operate.md",
    ]);
    $path = app(GetPathFromVault::class)->handle($user->vaults()->first())
        . "\u{1F468}\u{200D}\u{1F4BB} Work/co\u{00AD}operate.md";
    expect(Storage::disk('local')->get($path))->toBe('plan');
});

it('creates links when importing a vault', function (): void {
    $user = User::factory()->create();
    $firstNodeName = fake()->words(3, true);
    $secondNodeName = fake()->words(3, true);
    $file = createZipUpload([
        $firstNodeName . '.md' => '[link](/' . $secondNodeName . '.md)',
        $secondNodeName . '.md' => '[link](/' . $firstNodeName . '.md)',
    ]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(1);
    $nodes = $vaults->first()->nodes()->get();
    expect($nodes->count())->toBe(2);
    expect($nodes->get(0)->links()->count())->toBe(1);
    expect($nodes->get(1)->links()->count())->toBe(1);
});

it('creates tags when importing a vault', function (): void {
    $user = User::factory()->create();
    $file = createZipUpload(['note.md' => '#tag1 ' . fake()->paragraph() . ' #tag2']);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file]);

    $vaults = $user->vaults()->get();
    expect($vaults->count())->toBe(1);
    $nodes = $vaults->first()->nodes()->get();
    expect($nodes->count())->toBe(1);
    expect($nodes->first()->tags()->count())->toBe(2);
});

it('does not import a zip file larger than the upload limit', function (): void {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create(
        'test.zip',
        UploadLimit::kilobytes() + 1,
        'application/zip',
    );

    $response = $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file], ['Accept' => 'application/json']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('file');
    expect($user->vaults()->count())->toBe(0);
});

it('does not import a zip file larger than the unzipped size limit', function (): void {
    config()->set('settings.import.max_unzipped_size', '1K');
    $user = User::factory()->create();
    $file = createZipUpload(['Plan.md' => str_repeat('a', 1025)]);

    $response = $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file], ['Accept' => 'application/json']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['file' => 'The unzipped vault must be smaller than 1 KB.']);
    expect($user->vaults()->count())->toBe(0);
});

it('does not import a zip file whose declared sizes are wrong', function (int $declaredSize): void {
    $user = User::factory()->create();
    $file = createZipUpload(['data.json' => str_repeat('a', 100_000)]);
    $zip = (string) file_get_contents($file->getRealPath());

    // Overwrite the size in the local header and the central directory
    $localHeader = (int) mb_strpos($zip, "PK\x03\x04", 0, '8bit');
    $centralDirectory = (int) mb_strpos($zip, "PK\x01\x02", 0, '8bit');
    $zip = substr_replace($zip, pack('V', $declaredSize), $localHeader + 22, 4);
    $zip = substr_replace($zip, pack('V', $declaredSize), $centralDirectory + 24, 4);
    file_put_contents($file->getRealPath(), $zip);

    $response = $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file], ['Accept' => 'application/json']);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['file' => 'The zip file is damaged.']);
    expect($user->vaults()->count())->toBe(0);
})->with(['smaller' => 10, 'larger' => 200_000]);

it('imports a zip file that is exactly at the unzipped size limit', function (): void {
    config()->set('settings.import.max_unzipped_size', '1K');
    $user = User::factory()->create();
    $file = createZipUpload(['Plan.md' => str_repeat('a', 1024)]);

    $this->actingAs($user)
        ->post(route('vaults.import'), ['file' => $file])
        ->assertOk();

    expect(importedVaultPaths($user))->toBe(['Plan.md']);
});
