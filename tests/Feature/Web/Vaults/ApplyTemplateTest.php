<?php

declare(strict_types=1);

use App\Actions\CreateVault;
use App\Actions\CreateVaultNode;
use App\Actions\GetPathFromVault;
use App\Models\User;
use App\Models\Vault;
use App\Models\VaultNode;
use Illuminate\Support\Facades\Storage;

function createTemplate(Vault $vault, string $content): VaultNode
{
    $folder = app(CreateVaultNode::class)->handle($vault, ['is_file' => false, 'name' => 'Templates']);
    $vault->update(['templates_node_id' => $folder->id]);

    return app(CreateVaultNode::class)->handle($vault, [
        'parent_id' => $folder->id,
        'is_file' => true,
        'name' => 'Template',
        'extension' => 'md',
        'content' => $content,
    ]);
}

it('applies a template to a note', function (string $template, string $expectedContent): void {
    $this->travelTo('2026-11-29 14:30');
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    $templateNode = createTemplate($vault, $template);
    $note = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
        'content' => 'body',
    ]);
    $this->actingAs($user);

    $response = $this->post(
        route('vaults.editor.templates.apply', ['vault' => $vault->id, 'template' => $templateNode->id]),
        ['node_id' => $note->id],
    );

    $response->assertOk();
    expect($note->refresh()->content)->toBe($expectedContent);
    expect(Storage::disk('local')->get(app(GetPathFromVault::class)->handle($vault) . 'Plan.md'))
        ->toBe($expectedContent);
})->with([
    'with a content placeholder' => ["# {{date}} {{time}}\n{{content}}\nend", "# 2026-11-29 14:30\nbody\nend"],
    'without a content placeholder' => ['# {{date}} {{time}}', '# 2026-11-29 14:30' . PHP_EOL . 'body'],
]);

it('records the links and tags of the template', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    $target = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Target',
        'extension' => 'md',
    ]);
    $templateNode = createTemplate($vault, "#daily [target](/Target.md)\n{{content}}");
    $note = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
    ]);
    $this->actingAs($user);

    $response = $this->post(
        route('vaults.editor.templates.apply', ['vault' => $vault->id, 'template' => $templateNode->id]),
        ['node_id' => $note->id],
    );

    $response->assertOk();
    expect($note->tags()->pluck('name')->all())->toBe(['daily']);
    expect($note->links()->pluck('vault_nodes.id')->all())->toBe([$target->id]);
});

it('does not apply a template to an unsupported note', function (): void {
    $user = User::factory()->create();
    $vault = app(CreateVault::class)->handle($user, ['name' => 'Notes']);
    $templateNode = createTemplate($vault, '# Template');
    $note = createUnsupportedNode($vault, 'Plan.md');
    $this->actingAs($user);

    $response = $this->post(
        route('vaults.editor.templates.apply', ['vault' => $vault->id, 'template' => $templateNode->id]),
        ['node_id' => $note->id],
    );

    $response->assertNotFound();
    expect($note->refresh()->content)->toBeNull();
    expect(Storage::disk('local')->get(app(GetPathFromVault::class)->handle($vault) . 'Plan.md'))
        ->toBe('unsupported');
});

it('does not apply a template without permissions', function (): void {
    [$user, $owner] = User::factory()->count(2)->create();
    $vault = app(CreateVault::class)->handle($owner, ['name' => 'Notes']);
    $templateNode = createTemplate($vault, '# Template');
    $note = app(CreateVaultNode::class)->handle($vault, [
        'is_file' => true,
        'name' => 'Plan',
        'extension' => 'md',
        'content' => 'body',
    ]);
    $this->actingAs($user);

    $response = $this->post(
        route('vaults.editor.templates.apply', ['vault' => $vault->id, 'template' => $templateNode->id]),
        ['node_id' => $note->id],
    );

    $response->assertForbidden();
    expect($note->refresh()->content)->toBe('body');
});
