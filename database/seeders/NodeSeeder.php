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

        /** @var list<array{
         *     name: string,
         *     pic_url: string,
         *     node_type?: string,
         *     department?: ?string,
         *     room_name?: ?string,
         *     teacher_name?: ?string,
         *     dialogue_text?: ?string,
         *     start?: bool,
         *     forward?: ?string,
         *     back?: ?string,
         *     left?: ?string,
         *     right?: ?string
         * }> $entries */
        $entries = json_decode(File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);

        if ($entries === []) {
            return;
        }

        DB::transaction(function () use ($entries): void {
            Node::query()->where('start', true)->update(['start' => false]);

            /** @var array<string, Node> $nodesByName */
            $nodesByName = [];

            foreach ($entries as $index => $entry) {
                $nodesByName[$entry['name']] = Node::updateOrCreate(
                    ['name' => $entry['name']],
                    [
                        'pic_url' => $entry['pic_url'],
                        'node_type' => $entry['node_type'] ?? 'hallway',
                        'department' => $entry['department'] ?? null,
                        'room_name' => $entry['room_name'] ?? null,
                        'teacher_name' => $entry['teacher_name'] ?? null,
                        'dialogue_text' => $entry['dialogue_text'] ?? null,
                        'start' => (bool) ($entry['start'] ?? ($index === 0)),
                    ],
                );
            }

            foreach ($entries as $entry) {
                $node = $nodesByName[$entry['name']];
                $node->forward_id = isset($entry['forward']) ? ($nodesByName[$entry['forward']]->id ?? null) : null;
                $node->back_id = isset($entry['back']) ? ($nodesByName[$entry['back']]->id ?? null) : null;
                $node->left_id = isset($entry['left']) ? ($nodesByName[$entry['left']]->id ?? null) : null;
                $node->right_id = isset($entry['right']) ? ($nodesByName[$entry['right']]->id ?? null) : null;
                $node->save();
            }
        });

        Cache::forget(Node::GRAPH_CACHE_KEY);
    }
}
