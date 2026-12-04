<?php

use App\Models\Call;
use App\Services\CallEmailNotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('calls:send-sla-reminders', function (CallEmailNotificationService $notifications) {
    $reminderMinute = now()->addMinutes(30);
    $sent = 0;

    Call::query()
        ->whereNull('sla_reminder_sent_at')
        ->whereNotNull('sla_breach_at')
        ->where('status', '!=', 'resolved')
        ->whereBetween('sla_breach_at', [
            $reminderMinute->copy()->startOfMinute(),
            $reminderMinute->copy()->endOfMinute(),
        ])
        ->with(['atm.bank', 'engineer'])
        ->orderBy('id')
        ->chunkById(100, function ($calls) use ($notifications, &$sent): void {
            foreach ($calls as $call) {
                $notifications->slaReminder($call);
                $call->update(['sla_reminder_sent_at' => now()]);
                $sent++;
            }
        });

    $this->info("Sent {$sent} SLA reminder(s).");
})->purpose('Email the ATM Department 30 minutes before open calls reach their SLA deadline');
