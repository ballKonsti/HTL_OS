<?php

use App\Models\Node;
use Database\Seeders\NodeSeeder;

test('node seeder seeds school graph with resolved directional links and is idempotent', function () {
    $this->seed(NodeSeeder::class);

    $entrance = Node::query()->where('name', 'eg-eingang')->firstOrFail();
    $aula = Node::query()->where('name', 'eg-aula')->firstOrFail();
    $stairwell = Node::query()->where('name', 'stiegenhaus-mitte')->firstOrFail();
    $bunker = Node::query()->where('name', 'bunker-eingang')->firstOrFail();

    expect($entrance->start)->toBeTrue()
        ->and($entrance->forward_id)->toBe($aula->id)
        ->and($stairwell->node_type)->toBe('stairwell')
        ->and($stairwell->left_id)->not->toBeNull()
        ->and($stairwell->right_id)->not->toBeNull()
        ->and($bunker->node_type)->toBe('bunker');

    $countBefore = Node::query()->count();

    $this->seed(NodeSeeder::class);

    expect(Node::query()->count())->toBe($countBefore)
        ->and(Node::query()->where('start', true)->count())->toBe(1);
});
