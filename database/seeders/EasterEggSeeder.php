<?php

namespace Database\Seeders;

use App\Models\EasterEgg;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class EasterEggSeeder extends Seeder
{
    /**
     * Seed the default easter eggs.
     */
    public function run(): void
    {
        EasterEgg::updateOrCreate(
            ['name' => 'bunker'],
            [
                'condition' => ['type' => 'all_departments'],
                'reveal' => ['node' => 'bunker-eingang'],
                'teaser' => 'Besuche alle Abteilungen, um den geheimen Bunker zu öffnen.',
                'active' => true,
            ],
        );

        Cache::forget(EasterEgg::EGGS_CACHE_KEY);
    }
}
