<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'name',
    'condition',
    'reveal',
    'teaser',
    'active',
])]
class EasterEgg extends Model
{
    public const string EGGS_CACHE_KEY = 'easter_eggs.public.all';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::EGGS_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::EGGS_CACHE_KEY));
    }

    protected function casts(): array
    {
        return [
            'condition' => 'array',
            'reveal' => 'array',
            'active' => 'boolean',
        ];
    }
}
