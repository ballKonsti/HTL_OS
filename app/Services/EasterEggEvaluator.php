<?php

namespace App\Services;

use App\Models\EasterEgg;
use App\Models\Node;
use Illuminate\Support\Collection;

class EasterEggEvaluator
{
    /** @var list<string> */
    public const array REQUIRED_DEPARTMENTS = [
        'Informatik',
        'Bautechnik',
        'Elektrotechnik',
        'Innenarchitektur',
        'Medientechnik',
        'Netzwerktechnik',
    ];

    /**
     * Evaluate all active easter eggs against the given visited node names.
     *
     * @param  iterable<int, EasterEgg>  $eggs
     * @param  array<int, string>  $visitedNames
     * @return list<string>
     */
    public function unlockedNames(iterable $eggs, array $visitedNames): array
    {
        $normalizedNames = array_values(array_unique(array_filter($visitedNames, is_string(...))));

        if ($normalizedNames === []) {
            return [];
        }

        /** @var Collection<int, Node> $visitedNodes */
        $visitedNodes = Node::query()
            ->whereIn('name', $normalizedNames)
            ->get(['name', 'department']);

        $validNames = $visitedNodes->pluck('name')->all();
        $visitedDepartments = $visitedNodes
            ->pluck('department')
            ->filter(filled(...))
            ->unique()
            ->values()
            ->all();

        $unlocked = [];

        foreach ($eggs as $egg) {
            if ($this->isUnlocked($egg, $validNames, $visitedDepartments)) {
                $unlocked[] = $egg->name;
            }
        }

        return $unlocked;
    }

    /**
     * Determine whether a single easter egg is unlocked.
     *
     * @param  list<string>  $validNames
     * @param  list<string>  $visitedDepartments
     */
    public function isUnlocked(EasterEgg $egg, array $validNames, array $visitedDepartments): bool
    {
        if (! $egg->active) {
            return false;
        }

        $condition = $egg->condition ?? [];
        $type = $condition['type'] ?? null;

        return match ($type) {
            'all_departments' => $this->hasAllDepartments(
                $visitedDepartments,
                $condition['departments'] ?? self::REQUIRED_DEPARTMENTS,
            ),
            'visited' => $this->hasVisitedAll(
                $validNames,
                $condition['nodes'] ?? [],
            ),
            'count' => count($validNames) >= (int) ($condition['min'] ?? 1),
            default => false,
        };
    }

    /**
     * @param  list<string>  $visitedDepartments
     * @param  array<int, string>  $requiredDepartments
     */
    private function hasAllDepartments(array $visitedDepartments, array $requiredDepartments): bool
    {
        if ($requiredDepartments === []) {
            return false;
        }

        return array_diff($requiredDepartments, $visitedDepartments) === [];
    }

    /**
     * @param  list<string>  $validNames
     * @param  array<int, string>  $requiredNodes
     */
    private function hasVisitedAll(array $validNames, array $requiredNodes): bool
    {
        if ($requiredNodes === []) {
            return false;
        }

        return array_diff($requiredNodes, $validNames) === [];
    }
}
