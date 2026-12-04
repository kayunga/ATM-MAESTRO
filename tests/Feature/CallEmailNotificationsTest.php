<?php

use App\Mail\CallEventMail;
use App\Models\Atm;
use App\Models\Bank;
use App\Models\Call;
use App\Models\Engineer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['atm.department_email' => 'kayungaxl@gmail.com']);

    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->engineerUser = User::factory()->create(['email' => 'engineer@example.com']);
    $this->engineer = Engineer::create([
        'name' => 'Test Engineer',
        'email' => 'engineer@example.com',
        'region' => 'Lusaka',
        'user_id' => $this->engineerUser->id,
    ]);

    $bank = Bank::create(['name' => 'Example Bank', 'short_code' => 'EX']);
    $this->atm = Atm::create([
        'terminal_id' => 'ATM-100',
        'model' => 'NCR 6684',
        'location' => 'Lusaka',
        'bank_id' => $bank->id,
    ]);
});

it('emails the assigned engineer and the department with call details', function () {
    Mail::fake();

    $this->actingAs($this->admin)
        ->postJson('/calls', [
            'atm_id' => $this->atm->id,
            'call_type' => 'new',
            'priority' => 'high',
            'fault_description' => 'Card reader is not responding',
            'assigned_engineer_id' => $this->engineer->id,
        ])
        ->assertCreated();

    Mail::assertSent(CallEventMail::class, 2);
    Mail::assertSent(CallEventMail::class, function (CallEventMail $mail): bool {
        $body = $mail->render();

        return $mail->event === 'assigned'
            && $mail->hasTo('engineer@example.com')
            && str_contains($body, 'Example Bank - ATM-100')
            && str_contains($body, 'Card reader is not responding')
            && str_contains($body, 'High')
            && str_contains($body, 'Test Engineer');
    });
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) => $mail->event === 'assigned'
        && $mail->hasTo('kayungaxl@gmail.com'));
});

it('emails the department when a new call is logged without an assigned engineer', function () {
    Mail::fake();

    $this->actingAs($this->admin)
        ->postJson('/calls', [
            'atm_id' => $this->atm->id,
            'call_type' => 'new',
            'priority' => 'medium',
            'fault_description' => 'Receipt printer is offline',
        ])
        ->assertCreated();

    Mail::assertSent(CallEventMail::class, 1);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) => $mail->event === 'created'
        && $mail->hasTo('kayungaxl@gmail.com')
        && str_contains($mail->render(), 'Engineer assigned: Unassigned'));
});

it('notifies the department when an engineer returns a call', function () {
    Mail::fake();

    $call = Call::create([
        'atm_id' => $this->atm->id,
        'assigned_engineer_id' => $this->engineer->id,
        'call_type' => 'new',
        'status' => 'assigned',
        'priority' => 'medium',
        'fault_description' => 'Cash dispenser jammed',
        'sla_breach_at' => now()->addHours(3),
    ]);

    $this->actingAs($this->engineerUser)
        ->postJson("/engineer/calls/{$call->id}/return")
        ->assertOk();

    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) => $mail->event === 'returned'
        && $mail->hasTo('kayungaxl@gmail.com'));
});

it('notifies the department when an admin unassigns a call', function () {
    Mail::fake();

    $call = Call::create([
        'atm_id' => $this->atm->id,
        'assigned_engineer_id' => $this->engineer->id,
        'call_type' => 'new',
        'status' => 'assigned',
        'priority' => 'medium',
        'fault_description' => 'Cash dispenser jammed',
        'sla_breach_at' => now()->addHours(3),
    ]);

    $this->actingAs($this->admin)
        ->putJson("/calls/{$call->id}", ['assigned_engineer_id' => null])
        ->assertOk()
        ->assertJsonPath('status', 'pending');
    expect($call->fresh()->assigned_engineer_id)->toBeNull();

    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) => $mail->event === 'unassigned'
        && $mail->hasTo('kayungaxl@gmail.com'));
});

it('sends one department reminder when an open call is 30 minutes from its SLA deadline', function () {
    Mail::fake();
    $this->travelTo(now()->startOfMinute());

    $call = Call::create([
        'atm_id' => $this->atm->id,
        'call_type' => 'new',
        'status' => 'pending',
        'priority' => 'high',
        'fault_description' => 'Cash dispenser jammed',
        'sla_breach_at' => now()->addMinutes(30)->addSeconds(25),
    ]);

    Artisan::call('calls:send-sla-reminders');
    Artisan::call('calls:send-sla-reminders');

    Mail::assertSent(CallEventMail::class, 1);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) => $mail->event === 'sla_reminder'
        && $mail->hasTo('kayungaxl@gmail.com'));
    expect($call->fresh()->sla_reminder_sent_at)->not->toBeNull();
});
