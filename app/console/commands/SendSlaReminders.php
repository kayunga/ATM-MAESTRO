<?php

namespace App\Console\Commands;

use App\Models\Call;
use App\Services\CallNotificationService;
use Illuminate\Console\Command;

class SendSlaReminders extends Command
{
    protected $signature = 'calls:send-sla-reminders';

    protected $description = 'Email call reminders 30 minutes before the SLA deadline';

    public function handle(CallNotificationService $notifications): int
    {
        $windowStart = now()->addMinutes(30);
        $windowEnd = now()->addMinutes(31);
        $sentCount = 0;

        Call::query()
            ->whereNotNull('sla_breach_at')
            ->whereBetween('sla_breach_at', [$windowStart, $windowEnd])
            ->whereNull('sla_reminder_sent_at')
            ->where('status', '!=', 'resolved')
            ->with(['atm.bank', 'engineer'])
            ->chunkById(100, function ($calls) use ($notifications, &$sentCount): void {
                foreach ($calls as $call) {
                    $notifications->slaReminder($call);
                    $call->update(['sla_reminder_sent_at' => now()]);
                    $sentCount++;
                }
            });

        $this->info("Sent {$sentCount} SLA reminder(s).");

        return self::SUCCESS;
    }
}
