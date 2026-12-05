<?php

namespace Database\Seeders;

use App\Models\Node;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class NodeSeeder extends Seeder
{
    /**
     * Seed the ordered tour nodes from the generated manifest.
     */
    public function run(): void
    {
        $manifestPath = database_path('seeders/data/nodes_manifest.json');

        if (! File::exists($manifestPath)) {
            throw new RuntimeException("Manifest file not found at {$manifestPath}");
        }

        /** @var list<array{name: string, pic_url: string, node_type: string, room_name: ?string}> $entries */
        $entries = json_decode(File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);

        if ($entries === []) {
            return;
        }

        DB::transaction(function () use ($entries): void {
            Node::query()->where('start', true)->update(['start' => false]);

            /** @var list<Node> $createdNodes */
            $createdNodes = [];

            foreach ($entries as $index => $entry) {
                $createdNodes[] = Node::updateOrCreate(
                    ['name' => $entry['name']],
                    [
                        'pic_url' => $entry['pic_url'],
                        'node_type' => $entry['node_type'],
                        'room_name' => $entry['room_name'],
                        'start' => $index === 0,
                    ],
                );
            }

            $total = count($createdNodes);

            foreach ($createdNodes as $index => $node) {
                $node->back_id = $index > 0 ? $createdNodes[$index - 1]->id : null;
                $node->forward_id = $index < $total - 1 ? $createdNodes[$index + 1]->id : null;
                $node->save();
            }
        });

        Cache::forget(Node::GRAPH_CACHE_KEY);
    }
}
