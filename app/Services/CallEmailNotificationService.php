<?php

namespace App\Services;

use App\Mail\CallEventMail;
use App\Models\Call;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CallEmailNotificationService
{
    public function callCreated(Call $call): void
    {
        $this->sendToDepartment($call, 'created');
    }

    public function callAssigned(Call $call): void
    {
        $call->loadMissing(['atm.bank', 'engineer.user']);

        $this->sendToDepartment($call, 'assigned');

        $email = $call->engineer?->email ?: $call->engineer?->user?->email;
        if (! $email) {
            Log::warning('Assigned engineer has no email address.', ['call_id' => $call->id]);

            return;
        }

        Mail::to($email)->send(new CallEventMail($call, 'assigned'));
    }

    public function callReturned(Call $call): void
    {
        $this->sendToDepartment($call, 'returned');
    }

    public function callUnassigned(Call $call): void
    {
        $this->sendToDepartment($call, 'unassigned');
    }

    public function slaReminder(Call $call): void
    {
        $this->sendToDepartment($call, 'sla_reminder');
    }

    private function sendToDepartment(Call $call, string $event): void
    {
        $call->loadMissing(['atm.bank', 'engineer']);

        Mail::to(config('atm.department_email'))->send(new CallEventMail($call, $event));
    }
}
