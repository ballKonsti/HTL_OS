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

test('manager updates existing node instead of creating a duplicate in edit mode', function () {
    Storage::fake('public');

    $node = Node::query()->create([
        'name' => 'edv_1',
        'pic_url' => 'pictures/edv_1.webp',
    ]);

    Livewire::test(Manager::class)
        ->call('edit', $node->id)
        ->set('name', 'edv_1_updated')
        ->set('node_type', 'room')
        ->set('department', 'Informatik')
        ->set('room_name', 'EDV-Saal 3')
        ->set('teacher_name', 'Prof. Muster')
        ->set('dialogue_text', 'Willkommen im EDV-Saal.')
        ->set('project_images', [UploadedFile::fake()->image('proj1.jpg')])
        ->call('save')
        ->assertHasNoErrors();

    expect(Node::query()->count())->toBe(1)
        ->and($node->fresh()->name)->toBe('edv_1_updated')
        ->and($node->fresh()->node_type)->toBe('room')
        ->and($node->fresh()->department)->toBe('Informatik')
        ->and($node->fresh()->room_name)->toBe('EDV-Saal 3')
        ->and($node->fresh()->teacher_name)->toBe('Prof. Muster')
        ->and($node->fresh()->dialogue_text)->toBe('Willkommen im EDV-Saal.')
        ->and($node->fresh()->project_images)->toHaveCount(1);
});

test('manager loadNext advances through nodes in id order', function () {
    $first = Node::query()->create(['name' => 'node_a', 'pic_url' => 'pictures/a.webp']);
    $second = Node::query()->create(['name' => 'node_b', 'pic_url' => 'pictures/b.webp']);

    Livewire::test(Manager::class)
        ->call('edit', $first->id)
        ->call('loadNext')
        ->assertSet('editingId', $second->id)
        ->assertSet('name', 'node_b')
        ->call('loadNext')
        ->assertSet('editingId', null);
});
