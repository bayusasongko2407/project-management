<?php

namespace App\Engineering;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScheduleBaseline
{
    public static function latest(int $projectId, bool $lock = false): ?object
    {
        return DB::table('engineering_schedule_baselines')->where('project_id', $projectId)
            ->orderByDesc('version')->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    public static function validateCurve(array $points): void
    {
        $previous = null;
        foreach ($points as $index => $point) {
            $units = PhysicalProgress::units($point['percent']);
            if (($previous && ($point['date'] <= $previous['date'] || $units < $previous['units']))
                || ($index === 0 && $units !== 0) || ($index === count($points) - 1 && $units !== 10000)) {
                throw ValidationException::withMessages(['points' => 'Urutkan tanggal dari awal ke akhir dengan progres kumulatif dari 0 hingga 100%.']);
            }
            $previous = ['date' => $point['date'], 'units' => $units];
        }
    }

    public static function planned(array $points, string $today): int
    {
        $previous = $points[0];
        if ($today <= $previous['date']) {
            return 0;
        }
        foreach (array_slice($points, 1) as $point) {
            if ($today <= $point['date']) {
                $start = Carbon::parse($previous['date'], 'UTC');
                $days = (int) $start->diffInDays(Carbon::parse($point['date'], 'UTC'));
                $elapsed = (int) $start->diffInDays(Carbon::parse($today, 'UTC'));
                $from = PhysicalProgress::units($previous['percent']);
                $gain = PhysicalProgress::units($point['percent']) - $from;

                return $from + intdiv($gain * $elapsed + intdiv($days, 2), $days);
            }
            $previous = $point;
        }

        return 10000;
    }
}
