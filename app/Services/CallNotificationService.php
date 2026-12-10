<?php

namespace App\Services;

use App\Mail\CallEventMail;
use App\Models\Call;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CallNotificationService
{
    public function created(Call $call): void
    {
        $this->sendToDepartment($call, 'New call logged');

        if ($call->assigned_engineer_id) {
            $this->sendToEngineer($call, 'Call assigned');
        }
    }

    public function assigned(Call $call): void
    {
        $this->sendToDepartment($call, 'Call assigned');
        $this->sendToEngineer($call, 'Call assigned');
    }

    public function unassigned(Call $call, ?string $previousEngineer = null): void
    {
        $this->sendToDepartment($call, 'Call returned / unassigned', $previousEngineer);
    }

    public function slaReminder(Call $call): void
    {
        $this->sendToDepartment($call, 'SLA reminder: 30 minutes remaining');
    }

    private function sendToDepartment(Call $call, string $event, ?string $previousEngineer = null): void
    {
        Mail::to(config('mail.department_address'))
            ->send(new CallEventMail($this->prepare($call), $event, $previousEngineer));
    }

    private function sendToEngineer(Call $call, string $event): void
    {
        $call->loadMissing(['engineer.user']);
        $address = $call->engineer?->email ?: $call->engineer?->user?->email;

        if (!$address) {
            Log::warning('Call assignment email skipped because the assigned engineer has no email address.', [
                'call_id' => $call->id,
                'engineer_id' => $call->assigned_engineer_id,
            ]);

            return;
        }

        Mail::to($address)->send(new CallEventMail($this->prepare($call), $event));
    }

    private function prepare(Call $call): Call
    {
        return $call->loadMissing(['atm.bank', 'engineer', 'assignedBy']);
    }
}
