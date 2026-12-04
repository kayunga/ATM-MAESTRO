<?php

use App\Models\Bank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows admins to add a bank with a custom name', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post('/banks', [
            'name' => 'Community Savings Cooperative',
            'short_code' => 'CSC',
        ])
        ->assertRedirect();

    expect(Bank::where('short_code', 'CSC')->firstOrFail()->name)
        ->toBe('Community Savings Cooperative');
});
