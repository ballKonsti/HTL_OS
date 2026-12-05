<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NodeResource;
use App\Models\Node;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class NodeController extends Controller
{
    public function index(): JsonResponse
    {
        $nodes = Cache::rememberForever(
            Node::GRAPH_CACHE_KEY,
            fn (): array => NodeResource::collection(Node::orderBy('id')->get())->resolve(),
        );

        return response()->json(['data' => $nodes]);
    }

    public function show(Node $node): NodeResource
    {
        return new NodeResource($node);
    }
}
