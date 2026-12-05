<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NodeResource;
use App\Models\Node;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class NodeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $nodes = Cache::rememberForever(
            Node::GRAPH_CACHE_KEY,
            fn () => Node::orderBy('id')->get(),
        );

        return NodeResource::collection($nodes);
    }

    public function show(Node $node): NodeResource
    {
        return new NodeResource($node);
    }
}
