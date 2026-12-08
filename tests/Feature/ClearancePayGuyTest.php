<?php

use App\Enums\PaymentMethod;
use App\Filament\Pages\ExpenseReport;
use App\Models\Project;
use App\Models\RestorationPayment;
use App\Models\User;
use Livewire\Livewire;

it('records a payment from clearance and lists it under payments to guy', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create([
        'agreed_amount' => 100000,
        'is_active' => true,
    ]);

    Livewire::actingAs($user)
        ->test(ExpenseReport::class, ['project_id' => $project->id])
        ->callAction('payGuy', data: [
            'amount' => 25000,
            'method' => PaymentMethod::Cash->value,
            'paid_on' => now()->toDateString(),
            'notes' => 'Advance from clearance',
        ])
        ->assertHasNoActionErrors();

    expect(RestorationPayment::query()->where('project_id', $project->id)->count())->toBe(1)
        ->and($project->fresh()->paidToRestorationGuyTotal())->toBe(25000.0);

    Livewire::actingAs($user)
        ->test(ExpenseReport::class, ['project_id' => $project->id])
        ->assertSee('Payments to guy')
        ->assertSee('25,000.00')
        ->assertSee('Advance from clearance');
});
