<?php

namespace App\Engineering;

use App\Models\EngineeringTask;

final class PhysicalProgress
{
    public static function units(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(?int $units): ?string
    {
        return $units === null ? null : sprintf('%s%d.%02d', $units < 0 ? '-' : '', intdiv(abs($units), 100), abs($units) % 100);
    }

    public static function project(int $projectId): ?int
    {
        $summary = EngineeringTask::query()->where('project_id', $projectId)
            ->selectRaw('SUM(weight_units) AS total_weight, SUM(weight_units * COALESCE(verified_units, 0)) AS weighted')
            ->first();

        return self::average((int) $summary->total_weight, (int) $summary->weighted);
    }

    public static function lockedProject(int $projectId): ?int
    {
        $weight = 0;
        $weighted = 0;
        foreach (EngineeringTask::query()->where('project_id', $projectId)->lockForUpdate()->cursor() as $task) {
            $weight += $task->weight_units;
            $weighted += $task->weight_units * ($task->verified_units ?? 0);
        }

        return self::average($weight, $weighted);
    }

    private static function average(int $weight, int $weighted): ?int
    {
        return $weight === 0 ? null : intdiv($weighted + intdiv($weight, 2), $weight);
    }
}
