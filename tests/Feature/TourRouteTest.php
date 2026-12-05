<?php

test('threejs tour route renders canvas and all required tour hooks', function () {
    $this->get(route('tour'))
        ->assertOk()
        ->assertSee('id="tour-canvas"', false)
        ->assertSee('id="hud-location"', false)
        ->assertSee('id="hud-hint"', false)
        ->assertSee('id="enter-prompt"', false)
        ->assertSee('id="stairwell-menu"', false)
        ->assertSee('id="bunker-unlock"', false)
        ->assertSee('id="room-view"', false);
});
