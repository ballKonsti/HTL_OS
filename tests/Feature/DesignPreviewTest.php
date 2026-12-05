<?php

test('design preview page renders all tour component hooks', function () {
    $this->get(route('design.preview'))
        ->assertOk()
        ->assertSee('id="hud-location"', false)
        ->assertSee('id="hud-hint"', false)
        ->assertSee('id="enter-prompt"', false)
        ->assertSee('id="stairwell-menu"', false)
        ->assertSee('data-department="informatik"', false)
        ->assertSee('id="bunker-unlock"', false)
        ->assertSee('id="room-view"', false);
});
