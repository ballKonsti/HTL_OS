<?php

use App\Livewire\Admin\Manager;
use App\Models\Node;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('manager rejects nonexistent forward node names instead of saving null silently', function () {
    Storage::fake('public');

    Livewire::test(Manager::class)
        ->set('name', 'new_node')
        ->set('photo', UploadedFile::fake()->image('node.jpg'))
        ->set('forward_id', 'does_not_exist')
        ->call('save')
        ->assertHasErrors(['forward_id']);

    $this->assertDatabaseMissing('nodes', ['name' => 'new_node']);
});

test('manager prevents a node from linking to itself', function () {
    $node = Node::query()->create([
        'name' => 'hallway_1',
        'pic_url' => 'pictures/hallway_1.webp',
    ]);

    Livewire::test(Manager::class)
        ->call('edit', $node->id)
        ->set('forward_id', 'hallway_1')
        ->call('save')
        ->assertHasErrors(['forward_id']);

    expect($node->fresh()->forward_id)->toBeNull();
});

test('manager prevents a node from linking to its previous name while renaming', function () {
    $node = Node::query()->create([
        'name' => 'hallway_old',
        'pic_url' => 'pictures/hallway_old.webp',
    ]);

    Livewire::test(Manager::class)
        ->call('edit', $node->id)
        ->set('name', 'hallway_new')
        ->set('forward_id', 'hallway_old')
        ->call('save')
        ->assertHasErrors(['forward_id']);

    expect($node->fresh()->name)->toBe('hallway_old')
        ->and($node->fresh()->forward_id)->toBeNull();
});
