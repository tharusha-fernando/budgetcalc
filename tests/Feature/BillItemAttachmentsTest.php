<?php

use App\Filament\Resources\Bills\Pages\EditBill;
use App\Filament\Resources\Bills\RelationManagers\ItemsRelationManager;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('stores multiple receipt photos when editing a bill item', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $bill = Bill::factory()->create();
    $item = BillItem::factory()->create([
        'bill_id' => $bill->id,
        'description' => 'Brake pads',
    ]);

    $photos = [
        UploadedFile::fake()->image('receipt-front.jpg'),
        UploadedFile::fake()->image('receipt-back.png'),
    ];

    Livewire::actingAs($user)
        ->test(ItemsRelationManager::class, [
            'ownerRecord' => $bill,
            'pageClass' => EditBill::class,
        ])
        ->callTableAction('edit', $item, data: [
            'description' => 'Brake pads',
            'category' => $item->category->value,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'notes' => $item->notes,
            'attachments' => $photos,
        ])
        ->assertHasNoTableActionErrors();

    $item->refresh();

    expect($item->attachments)->toBeArray()
        ->and($item->attachments)->toHaveCount(2);

    foreach ($item->attachments as $path) {
        Storage::disk('public')->assertExists($path);
    }
});
