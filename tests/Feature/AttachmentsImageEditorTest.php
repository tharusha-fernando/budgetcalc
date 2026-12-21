<?php

use App\Filament\Resources\Bills\Pages\EditBill;
use App\Filament\Resources\Bills\RelationManagers\ItemsRelationManager;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('keeps existing bill attachments when the bill is saved without editing files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = 'bills/attachments/existing-receipt.jpg';
    Storage::disk('public')->put($existingPath, 'original-bytes');

    $bill = Bill::factory()->create([
        'notes' => 'Original notes',
        'attachments' => [$existingPath],
    ]);

    Livewire::actingAs($user)
        ->test(EditBill::class, ['record' => $bill->getKey()])
        ->fillForm([
            'notes' => 'Updated notes only',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $bill->refresh();

    expect($bill->notes)->toBe('Updated notes only')
        ->and($bill->attachments)->toBe([$existingPath]);

    Storage::disk('public')->assertExists($existingPath);
    expect(Storage::disk('public')->get($existingPath))->toBe('original-bytes');
});

it('still accepts a pdf bill attachment after the image editor is enabled', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $bill = Bill::factory()->create([
        'attachments' => [],
    ]);

    $pdf = UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf');

    Livewire::actingAs($user)
        ->test(EditBill::class, ['record' => $bill->getKey()])
        ->fillForm([
            'attachments' => [$pdf],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $bill->refresh();

    expect($bill->attachments)->toBeArray()
        ->and($bill->attachments)->toHaveCount(1);

    Storage::disk('public')->assertExists($bill->attachments[0]);
});

it('keeps existing item photos when the item is saved without editing files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $bill = Bill::factory()->create();
    $existingPath = 'bill-items/attachments/existing-item.jpg';
    Storage::disk('public')->put($existingPath, 'item-original-bytes');

    $item = BillItem::factory()->create([
        'bill_id' => $bill->id,
        'description' => 'Brake pads',
        'attachments' => [$existingPath],
    ]);

    Livewire::actingAs($user)
        ->test(ItemsRelationManager::class, [
            'ownerRecord' => $bill,
            'pageClass' => EditBill::class,
        ])
        ->callTableAction('edit', $item, data: [
            'description' => 'Brake pads front',
            'category' => $item->category->value,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'notes' => $item->notes,
        ])
        ->assertHasNoTableActionErrors();

    $item->refresh();

    expect($item->description)->toBe('Brake pads front')
        ->and($item->attachments)->toBe([$existingPath]);

    Storage::disk('public')->assertExists($existingPath);
    expect(Storage::disk('public')->get($existingPath))->toBe('item-original-bytes');
});
