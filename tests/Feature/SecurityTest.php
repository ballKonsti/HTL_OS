<?php

use App\Models\Node;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('admin panel escapes malicious script tags in node text fields', function () {
    $user = User::factory()->create();

    Node::query()->create([
        'name' => "<script>alert('XSS')</script>",
        'pic_url' => 'pictures/xss.webp',
        'dialogue_text' => "<script>alert('XSS')</script>",
    ]);

    $this->actingAs($user)
        ->get(route('admin'))
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee("<script>alert('XSS')</script>", false);
});

test('api returns 404 when requesting a nonexistent node', function () {
    $this->getJson(route('api.nodes.show', 999999))
        ->assertNotFound();
});

test('api formats all node image paths as safe storage urls', function () {
    Storage::fake('public');

    $node = Node::query()->create([
        'name' => 'room-101',
        'pic_url' => 'pictures/room.webp',
        'teacher_image' => 'pictures/teacher.webp',
        'project_images' => ['pictures/project-1.webp', 'pictures/project-2.webp'],
    ]);

    $this->getJson(route('api.nodes.show', $node))
        ->assertOk()
        ->assertJsonPath('data.pic_url', '/storage/pictures/room.webp')
        ->assertJsonPath('data.teacher_image', '/storage/pictures/teacher.webp')
        ->assertJsonPath('data.project_images.0', '/storage/pictures/project-1.webp')
        ->assertJsonPath('data.project_images.1', '/storage/pictures/project-2.webp');
});

test('node model ignores unfillable attributes during mass assignment', function () {
    $node = Node::query()->create([
        'name' => 'safe-node',
        'pic_url' => 'pictures/safe.webp',
        'is_admin' => true,
        'role' => 'superuser',
    ]);

    expect($node->getAttributes())
        ->not->toHaveKey('is_admin')
        ->not->toHaveKey('role');
});

test('responses include required security headers', function () {
    $this->get('/')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $this->getJson(route('api.nodes.index'))
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});
