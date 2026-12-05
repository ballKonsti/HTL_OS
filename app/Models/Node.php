<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'pic_url',
    'forward_id',
    'back_id',
    'left_id',
    'right_id',
    'node_type',
    'department',
    'room_name',
    'teacher_name',
    'teacher_image',
    'dialogue_text',
    'project_images',
    'name',
    'start',
])]

class Node extends Model
{
    public const string GRAPH_CACHE_KEY = 'nodes.graph.all';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::GRAPH_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::GRAPH_CACHE_KEY));
    }

    protected function casts(): array
    {
        return [
            'project_images' => 'array',
            'start' => 'boolean',
        ];
    }

    public function forward(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'forward_id');
    }

    public function back(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'back_id');
    }

    public function left(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'left_id');
    }

    public function right(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'right_id');
    }
}
