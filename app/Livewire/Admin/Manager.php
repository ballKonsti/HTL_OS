<?php

namespace App\Livewire\Admin;

use App\Models\Node;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Manager extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $photo = null;

    public ?string $forward_id = null;

    public ?string $back_id = null;

    public ?string $right_id = null;

    public ?string $left_id = null;

    public string $name = '';

    public ?int $editingId = null;

    public ?string $existingPicUrl = null;

    public bool $start = false;

    public string $node_type = 'hallway';

    public ?string $department = null;

    public ?string $room_name = null;

    public ?string $teacher_name = null;

    public ?string $dialogue_text = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $project_images = [];

    /** @var array<int, string> */
    public array $existingProjectImages = [];

    protected function rules(): array
    {
        $directionRules = [
            'nullable',
            'string',
            'exists:nodes,name',
            Rule::notIn(filled($this->name) ? [$this->name] : []),
        ];

        return [
            'photo' => [
                Rule::requiredIf($this->editingId === null),
                'nullable',
                'image',
                'max:51200',
            ],
            'forward_id' => $directionRules,
            'back_id' => $directionRules,
            'right_id' => $directionRules,
            'left_id' => $directionRules,
            'name' => [
                'required',
                'alpha_dash',
                'max:50',
                Rule::unique('nodes', 'name')->ignore($this->editingId),
            ],
            'node_type' => ['required', 'string', Rule::in(['hallway', 'room', 'stairwell', 'bunker'])],
            'department' => ['nullable', 'string', 'max:100'],
            'room_name' => ['nullable', 'string', 'max:100'],
            'teacher_name' => ['nullable', 'string', 'max:100'],
            'dialogue_text' => ['nullable', 'string', 'max:2000'],
            'project_images' => ['nullable', 'array'],
            'project_images.*' => ['image', 'max:51200'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();

        $directions = [
            'forward_id' => $this->forward_id,
            'back_id' => $this->back_id,
            'left_id' => $this->left_id,
            'right_id' => $this->right_id,
        ];

        $directionIds = $this->resolveNodeIds(array_values($directions));

        foreach ($directions as $field => $targetName) {
            if (blank($targetName)) {
                continue;
            }

            if (! array_key_exists($targetName, $directionIds)) {
                $this->addError($field, 'Node does not exist.');

                return;
            }

            if ($this->editingId !== null && $directionIds[$targetName] === $this->editingId) {
                $this->addError($field, 'A node cannot link to itself.');

                return;
            }
        }

        $node = $this->editingId ? Node::findOrFail($this->editingId) : new Node;
        $replacedPhoto = null;

        if ($this->photo) {
            $replacedPhoto = $node->pic_url;
            $node->pic_url = $this->photo->store('pictures', 'public');
        }

        $node->forward_id = $directionIds[$this->forward_id] ?? null;
        $node->back_id = $directionIds[$this->back_id] ?? null;
        $node->left_id = $directionIds[$this->left_id] ?? null;
        $node->right_id = $directionIds[$this->right_id] ?? null;
        $node->name = $validated['name'];
        $node->node_type = $validated['node_type'];
        $node->department = filled($validated['department'] ?? null) ? $validated['department'] : null;
        $node->room_name = filled($validated['room_name'] ?? null) ? $validated['room_name'] : null;
        $node->teacher_name = filled($validated['teacher_name'] ?? null) ? $validated['teacher_name'] : null;
        $node->dialogue_text = filled($validated['dialogue_text'] ?? null) ? $validated['dialogue_text'] : null;

        if ($this->project_images !== []) {
            $storedProjectImages = array_map(
                fn (TemporaryUploadedFile $file): string => $file->store('pictures/projects', 'public'),
                $this->project_images,
            );
            $node->project_images = array_values(array_merge($this->existingProjectImages, $storedProjectImages));
        }

        $node->save();

        if ($replacedPhoto && $replacedPhoto !== $node->pic_url) {
            Storage::disk('public')->delete($replacedPhoto);
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $node = Node::with([
            'forward:id,name',
            'back:id,name',
            'left:id,name',
            'right:id,name',
        ])->findOrFail($id);

        $this->start = (bool) $node->start;
        $this->editingId = $node->id;
        $this->existingPicUrl = $node->pic_url;
        $this->name = $node->name;
        $this->node_type = $node->node_type ?: 'hallway';
        $this->department = $node->department;
        $this->room_name = $node->room_name;
        $this->teacher_name = $node->teacher_name;
        $this->dialogue_text = $node->dialogue_text;
        $this->existingProjectImages = array_values(array_filter($node->project_images ?? [], is_string(...)));
        $this->forward_id = $node->forward?->name;
        $this->back_id = $node->back?->name;
        $this->left_id = $node->left?->name;
        $this->right_id = $node->right?->name;
        $this->reset(['photo', 'project_images']);
        $this->resetValidation();
    }

    /**
     * @param  array<int, ?string>  $names
     * @return array<string, int>
     */
    private function resolveNodeIds(array $names): array
    {
        $filtered = array_values(array_unique(array_filter($names, filled(...))));

        if ($filtered === []) {
            return [];
        }

        return Node::query()
            ->whereIn('name', $filtered)
            ->pluck('id', 'name')
            ->all();
    }

    public function loadNext(): void
    {
        $nextNode = Node::query()
            ->when(
                $this->editingId !== null,
                fn ($query) => $query->where('id', '>', $this->editingId),
            )
            ->orderBy('id')
            ->first();

        if ($nextNode) {
            $this->edit($nextNode->id);
        } else {
            $this->resetForm();
        }
    }

    public function saveStart(): void
    {
        if ($this->editingId === null) {
            return;
        }

        $node = Node::findOrFail($this->editingId);
        $isCurrentlyStart = (bool) $node->start;

        DB::transaction(function () use ($node, $isCurrentlyStart): void {
            if ($isCurrentlyStart) {
                $node->start = false;
                $node->save();

                return;
            }

            Node::query()->where('start', true)->update(['start' => false]);

            $node->start = true;
            $node->save();
        });

        $this->start = ! $isCurrentlyStart;
    }

    public function deleteNode(int $id): void
    {
        $node = Node::findOrFail($id);
        $picUrl = $node->pic_url;

        $node->delete();

        if (filled($picUrl)) {
            Storage::disk('public')->delete($picUrl);
        }

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    private function resetForm(): void
    {
        $this->reset([
            'photo',
            'forward_id',
            'back_id',
            'right_id',
            'left_id',
            'name',
            'editingId',
            'existingPicUrl',
            'start',
            'node_type',
            'department',
            'room_name',
            'teacher_name',
            'dialogue_text',
            'project_images',
            'existingProjectImages',
        ]);
        $this->resetValidation();
    }

    public function render(): View
    {
        $previewUrl = match (true) {
            (bool) $this->photo?->isPreviewable() => $this->photo->temporaryUrl(),
            filled($this->existingPicUrl) => Storage::disk('public')->url($this->existingPicUrl),
            default => null,
        };

        return view('admin-dashboard', [
            'nodes' => Node::query()
                ->select(['id', 'name', 'pic_url', 'start'])
                ->orderBy('id')
                ->get(),
            'previewUrl' => $previewUrl,
            'start' => $this->start,
            'editingId' => $this->editingId,
        ])->layout('layouts::admin');
    }
}
