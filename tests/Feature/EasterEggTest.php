<?php

use App\Models\EasterEgg;
use App\Models\Node;
use Database\Seeders\EasterEggSeeder;
use Database\Seeders\NodeSeeder;

test('easter egg unlocks when all departments are visited', function () {
    $this->seed([NodeSeeder::class, EasterEggSeeder::class]);

    $visited = [
        'inf-gang-1',
        'bt-gang-1',
        'et-gang-1',
        'ia-gang-1',
        'mt-gang-1',
        'nt-gang-1',
    ];

    $this->postJson(route('api.eggs.check'), ['visited' => $visited])
        ->assertOk()
        ->assertExactJson(['unlocked' => ['bunker']]);
});

test('easter egg remains locked when one department is missing', function () {
    $this->seed([NodeSeeder::class, EasterEggSeeder::class]);

    $visited = [
        'inf-gang-1',
        'bt-gang-1',
        'et-gang-1',
        'ia-gang-1',
        'mt-gang-1',
    ];

    $this->postJson(route('api.eggs.check'), ['visited' => $visited])
        ->assertOk()
        ->assertExactJson(['unlocked' => []]);
});

test('easter egg check ignores unknown node names', function () {
    $this->seed([NodeSeeder::class, EasterEggSeeder::class]);

    $egg = EasterEgg::query()->create([
        'name' => 'explorer',
        'condition' => ['type' => 'count', 'min' => 2],
        'reveal' => ['node' => 'eg-aula'],
        'active' => true,
    ]);

    $this->postJson(route('api.eggs.check'), [
        'visited' => ['eg-eingang', 'nonexistent-node-1', 'nonexistent-node-2'],
    ])
        ->assertOk()
        ->assertExactJson(['unlocked' => []]);

    expect($egg->exists)->toBeTrue();
});

test('inactive easter eggs never unlock', function () {
    Node::query()->create([
        'name' => 'eg-eingang',
        'pic_url' => 'pictures/eg.webp',
        'department' => 'Informatik',
    ]);

    EasterEgg::query()->create([
        'name' => 'secret-dormant',
        'condition' => ['type' => 'visited', 'nodes' => ['eg-eingang']],
        'reveal' => ['node' => 'bunker-eingang'],
        'active' => false,
    ]);

    $this->postJson(route('api.eggs.check'), ['visited' => ['eg-eingang']])
        ->assertOk()
        ->assertExactJson(['unlocked' => []]);
});

test('public eggs endpoint never exposes condition definitions', function () {
    $this->seed(EasterEggSeeder::class);

    $response = $this->getJson(route('api.eggs.index'))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'bunker')
        ->assertJsonPath('data.0.reveal.node', 'bunker-eingang');

    expect($response->json('data.0'))->not->toHaveKey('condition');
});
