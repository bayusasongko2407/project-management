<?php

namespace App\Engineering;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class ProcurementFollowUpReminders
{
    public function __construct(private ProcurementAging $aging) {}

    public function sendDue(?CarbonInterface $asOf = null): int
    {
        if (! app()->environment(['local', 'testing']) || ! config('engineering.workflow_enabled')) {
            return 0;
        }

        $cutoff = ($asOf ?? now('Asia/Jakarta'))->copy()->setTimezone('Asia/Jakarta');
        $created = 0;

        User::permission('notifications.own')->permission('procurement.follow_up')
            ->where('active', true)->orderBy('id')->chunkById(100, function ($users) use ($cutoff, &$created): void {
                foreach ($users as $user) {
                    if (! ProcurementAging::canView($user)) {
                        continue;
                    }

                    $rows = $this->aging->query($user, $cutoff, ['follow_up' => 'due'])
                        ->select('id', 'next_follow_up_date')->orderBy('id')->cursor();
                    $batch = [];
                    foreach ($rows as $row) {
                        $batch[] = [
                            'user_id' => $user->id,
                            'spp_id' => $row->id,
                            'event_key' => 'procurement_follow_up_due:spp:'.$row->id.':'.$row->next_follow_up_date,
                            'follow_up_date' => $row->next_follow_up_date,
                            'created_at' => now(),
                        ];
                        if (count($batch) === 250) {
                            $created += DB::table('engineering_notifications')->insertOrIgnore($batch);
                            $batch = [];
                        }
                    }
                    if ($batch !== []) {
                        $created += DB::table('engineering_notifications')->insertOrIgnore($batch);
                    }
                }
            });

        return $created;
    }
}
