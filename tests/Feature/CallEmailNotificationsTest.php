<?php

use App\Mail\CallEventMail;
use App\Models\Atm;
use App\Models\Bank;
use App\Models\Call;
use App\Models\Engineer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bank = Bank::create(['name' => 'Example Bank', 'short_code' => 'EX']);
    $this->atm = Atm::create([
        'terminal_id' => 'ATM-100',
        'model' => 'NCR 6684',
        'location' => 'Lusaka',
        'bank_id' => $this->bank->id,
    ]);
});

it('emails the assigned engineer and the department with call details', function () {
    Mail::fake();
    $engineer = Engineer::create([
        'name' => 'Assigned Engineer',
        'email' => 'engineer@example.com',
        'region' => 'Lusaka',
    ]);
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);

    $this->postJson('/calls', [
        'atm_id' => $this->atm->id,
        'call_type' => 'new',
        'priority' => 'high',
        'fault_description' => 'Card reader is not responding.',
        'assigned_engineer_id' => $engineer->id,
    ])->assertCreated();

    Mail::assertSent(CallEventMail::class, 2);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'New call logged'
        && $mail->hasTo('kayungaxl@gmail.com')
        && str_contains($mail->render(), 'Example Bank - ATM-100')
        && str_contains($mail->render(), 'Card reader is not responding.')
        && str_contains($mail->render(), 'High')
        && str_contains($mail->render(), 'Assigned Engineer')
    );
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'Call assigned'
        && $mail->hasTo('engineer@example.com')
    );
});

it('emails an engineer and the department when an engineer claims a call', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'engineer@example.com']);
    $engineer = Engineer::create([
        'user_id' => $user->id,
        'name' => 'Claiming Engineer',
        'region' => 'Lusaka',
    ]);
    $call = Call::create([
        'atm_id' => $this->atm->id,
        'status' => 'pending',
        'priority' => 'low',
        'fault_description' => 'ATM screen is blank.',
    ]);
    Sanctum::actingAs($user);

    $this->postJson("/api/engineer/calls/{$call->id}/assign")
        ->assertOk();

    Mail::assertSent(CallEventMail::class, 2);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'Call assigned'
        && $mail->hasTo('engineer@example.com')
        && str_contains($mail->render(), 'Example Bank - ATM-100')
        && str_contains($mail->render(), 'Claiming Engineer')
    );
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'Call assigned'
        && $mail->hasTo('kayungaxl@gmail.com')
    );
});

it('emails the department when an engineer returns their assigned call', function () {
    Mail::fake();
    $user = User::factory()->create();
    $engineer = Engineer::create([
        'user_id' => $user->id,
        'name' => 'Returning Engineer',
        'email' => 'engineer@example.com',
        'region' => 'Lusaka',
    ]);
    $call = Call::create([
        'atm_id' => $this->atm->id,
        'assigned_engineer_id' => $engineer->id,
        'status' => 'assigned',
        'priority' => 'medium',
        'fault_description' => 'Cash dispenser jammed.',
    ]);
    Sanctum::actingAs($user);

    $this->postJson("/api/engineer/calls/{$call->id}/return")
        ->assertOk();

    expect($call->fresh()->assigned_engineer_id)->toBeNull()
        ->and($call->fresh()->status)->toBe('pending');
    Mail::assertSent(CallEventMail::class, 1);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'Call returned / unassigned'
        && $mail->hasTo('kayungaxl@gmail.com')
        && $mail->previousEngineer === 'Returning Engineer'
    );
});

it('emails the department when an administrator unassigns a call', function () {
    Mail::fake();
    $engineer = Engineer::create([
        'name' => 'Former Engineer',
        'region' => 'Lusaka',
    ]);
    $call = Call::create([
        'atm_id' => $this->atm->id,
        'assigned_engineer_id' => $engineer->id,
        'status' => 'assigned',
        'fault_description' => 'Receipt printer is offline.',
    ]);
    $this->actingAs(User::factory()->create(['is_admin' => true]));

    $this->putJson("/calls/{$call->id}", ['assigned_engineer_id' => null])
        ->assertOk();

    Mail::assertSent(CallEventMail::class, 1);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'Call returned / unassigned'
        && $mail->previousEngineer === 'Former Engineer'
    );
});

it('sends each SLA reminder once when a call is 30 minutes from its deadline', function () {
    Mail::fake();
    $this->travelTo(now()->startOfMinute());
    $call = Call::create([
        'atm_id' => $this->atm->id,
        'status' => 'pending',
        'priority' => 'high',
        'fault_description' => 'ATM is not powering on.',
        'sla_breach_at' => now()->addMinutes(30),
    ]);

    $this->artisan('calls:send-sla-reminders')->assertSuccessful();
    $this->artisan('calls:send-sla-reminders')->assertSuccessful();

    Mail::assertSent(CallEventMail::class, 1);
    Mail::assertSent(CallEventMail::class, fn (CallEventMail $mail) =>
        $mail->event === 'SLA reminder: 30 minutes remaining'
        && $mail->hasTo('kayungaxl@gmail.com')
    );
    expect($call->fresh()->sla_reminder_sent_at)->not->toBeNull();
});
