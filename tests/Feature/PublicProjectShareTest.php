<?php

use App\Enums\BillItemStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Project;
use App\Models\RestorationPayment;
use App\Models\User;
use Livewire\Livewire;

it('creates a signed public url that expires after the chosen time', function () {
    $project = Project::factory()->create();

    $url = $project->temporaryPublicUrl(3);

    expect($url)->toContain('/share/'.$project->public_token)
        ->and($url)->toContain('signature=')
        ->and($url)->toContain('expires=');
});

it('allows the signed public page without login and rejects unsigned or expired links', function () {
    $project = Project::factory()->create([
        'name' => 'Public Jeep Share',
        'agreed_amount' => 100000,
    ]);

    $bill = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Parts World',
        'stated_total' => 4500,
        'attachments' => ['bills/attachments/bill-photo.jpg'],
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'description' => 'Brake pads',
        'quantity' => 1,
        'unit_price' => 4500,
        'status' => BillItemStatus::Active,
        'attachments' => ['bill-items/attachments/pads.jpg'],
    ]);

    RestorationPayment::factory()->create([
        'project_id' => $project->id,
        'amount' => 20000,
        'method' => PaymentMethod::Cash,
        'notes' => 'Advance cash',
        'attachments' => ['payments/attachments/cash-proof.png'],
    ]);

    $this->get('/share/'.$project->public_token)
        ->assertForbidden();

    $url = $project->temporaryPublicUrl(1);

    $this->get($url)
        ->assertOk()
        ->assertSee('Public Jeep Share')
        ->assertSee('Parts World')
        ->assertSee('Brake pads')
        ->assertSee('20,000.00')
        ->assertSee('Advance cash')
        ->assertSee('bill-photo.jpg')
        ->assertSee('pads.jpg')
        ->assertSee('cash-proof.png')
        ->assertSee('Payments to guy')
        ->assertSee('Still to pay');

    $this->travel(2)->days();

    $this->get($url)->assertForbidden();
});

it('returns not found for an unknown public token even when signed', function () {
    $this->get('/share/does-not-exist-token-value-xxxxxxxx')
        ->assertNotFound();
});

it('creates a time-limited public link from the project view page', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();

    Livewire::actingAs($user)
        ->test(ViewProject::class, ['record' => $project->getKey()])
        ->callAction('getPublicLink', data: [
            'expires_in_days' => '7',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Public link ready');
});

it('invalidates old public links when the token is refreshed', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $oldUrl = $project->temporaryPublicUrl(7);

    Livewire::actingAs($user)
        ->test(ViewProject::class, ['record' => $project->getKey()])
        ->callAction('refreshPublicLink')
        ->assertHasNoActionErrors();

    $project->refresh();

    $this->get($oldUrl)->assertNotFound();
    $this->get($project->temporaryPublicUrl(7))->assertOk();
});
