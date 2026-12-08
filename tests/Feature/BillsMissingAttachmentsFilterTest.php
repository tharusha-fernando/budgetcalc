<?php

use App\Filament\Resources\Bills\Pages\ListBills;
use App\Models\Bill;
use App\Models\User;
use Livewire\Livewire;

it('scopes bills that have no attachments', function () {
    $missing = Bill::factory()->create([
        'vendor' => 'No Files Store',
        'attachments' => [],
    ]);

    $nullAttachments = Bill::factory()->create([
        'vendor' => 'Null Files Store',
        'attachments' => null,
    ]);

    $withFiles = Bill::factory()->create([
        'vendor' => 'Has Files Store',
        'attachments' => ['bills/attachments/receipt.jpg'],
    ]);

    expect(Bill::query()->withoutAttachments()->pluck('id'))
        ->toContain($missing->id, $nullAttachments->id)
        ->not->toContain($withFiles->id)
        ->and(Bill::query()->withAttachments()->pluck('id'))
        ->toContain($withFiles->id)
        ->not->toContain($missing->id, $nullAttachments->id)
        ->and($missing->hasAttachments())->toBeFalse()
        ->and($withFiles->hasAttachments())->toBeTrue();
});

it('filters the bills table to bills with no attachment', function () {
    $user = User::factory()->create();

    $missing = Bill::factory()->create([
        'vendor' => 'Missing Attachment Vendor',
        'attachments' => [],
    ]);

    $withFiles = Bill::factory()->create([
        'vendor' => 'Has Attachment Vendor',
        'attachments' => ['bills/attachments/proof.png'],
    ]);

    Livewire::actingAs($user)
        ->test(ListBills::class)
        ->assertCanSeeTableRecords([$missing, $withFiles])
        ->filterTable('attachments', false)
        ->assertCanSeeTableRecords([$missing])
        ->assertCanNotSeeTableRecords([$withFiles])
        ->filterTable('attachments', true)
        ->assertCanSeeTableRecords([$withFiles])
        ->assertCanNotSeeTableRecords([$missing]);
});
