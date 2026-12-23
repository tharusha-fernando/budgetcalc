<?php

use App\Enums\BillItemStatus;
use App\Enums\PaymentMethod;
use App\Enums\RefundedBy;
use App\Filament\Resources\BillItems\Pages\ListBillItems;
use App\Filament\Resources\Bills\Pages\ListBills;
use App\Filament\Resources\Bills\Pages\ViewBill;
use App\Filament\Resources\Bills\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\BillItemsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\BillsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\RestorationPaymentsRelationManager;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Project;
use App\Models\RestorationPayment;
use App\Models\User;
use Livewire\Livewire;

it('shows charge guy returned and i pay totals on the project items table', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $bill = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Summary Parts',
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'description' => 'Active radiator',
        'quantity' => 1,
        'unit_price' => 5000,
        'status' => BillItemStatus::Active,
        'attachments' => [],
    ]);

    BillItem::factory()->returned()->create([
        'bill_id' => $bill->id,
        'description' => 'Returned hose',
        'quantity' => 2,
        'unit_price' => 1000,
        'refunded_by' => RefundedBy::RestorationGuy,
        'attachments' => ['bill-items/attachments/hose.jpg'],
    ]);

    BillItem::factory()->waived()->create([
        'bill_id' => $bill->id,
        'description' => 'Personal polish',
        'quantity' => 1,
        'unit_price' => 500,
        'attachments' => [],
    ]);

    Livewire::actingAs($user)
        ->test(BillItemsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ViewProject::class,
        ])
        ->assertSuccessful()
        ->assertSee('Total')
        ->assertSee('Charge guy')
        ->assertSee('Returned')
        ->assertSee('I pay')
        ->assertSee('No files')
        ->assertSee('7,500.00')
        ->assertSee('5,000.00')
        ->assertSee('2,000.00')
        ->assertSee('500.00');
});

it('keeps project item summaries in scope when a bill filter is applied', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $keptBill = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Kept Store',
    ]);
    $otherBill = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Other Store',
    ]);

    $keptItem = BillItem::factory()->create([
        'bill_id' => $keptBill->id,
        'description' => 'Kept gasket',
        'quantity' => 1,
        'unit_price' => 1200,
        'status' => BillItemStatus::Active,
    ]);
    $otherItem = BillItem::factory()->create([
        'bill_id' => $otherBill->id,
        'description' => 'Other lamp',
        'quantity' => 1,
        'unit_price' => 3400,
        'status' => BillItemStatus::Active,
    ]);

    Livewire::actingAs($user)
        ->test(BillItemsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ViewProject::class,
        ])
        ->assertSee('4,600.00')
        ->filterTable('bill_id', $keptBill->id)
        ->assertCanSeeTableRecords([$keptItem])
        ->assertCanNotSeeTableRecords([$otherItem])
        ->assertSee('1,200.00')
        ->assertDontSee('4,600.00');
});

it('shows status totals on a bill items table', function () {
    $user = User::factory()->create();
    $bill = Bill::factory()->create(['vendor' => 'Bill View Store']);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 800,
        'status' => BillItemStatus::Active,
    ]);
    BillItem::factory()->waived()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 200,
    ]);

    Livewire::actingAs($user)
        ->test(ItemsRelationManager::class, [
            'ownerRecord' => $bill,
            'pageClass' => ViewBill::class,
        ])
        ->assertSuccessful()
        ->assertSee('Total')
        ->assertSee('Charge guy')
        ->assertSee('I pay')
        ->assertSee('1,000.00')
        ->assertSee('800.00')
        ->assertSee('200.00');
});

it('shows status totals on the all items table', function () {
    $user = User::factory()->create();
    $bill = Bill::factory()->create();

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 1500,
        'status' => BillItemStatus::Active,
        'attachments' => [],
    ]);
    BillItem::factory()->returned()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 250,
        'refunded_by' => RefundedBy::Store,
    ]);

    Livewire::actingAs($user)
        ->test(ListBillItems::class)
        ->assertSuccessful()
        ->assertSee('Total')
        ->assertSee('Charge guy')
        ->assertSee('Returned')
        ->assertSee('1,750.00')
        ->assertSee('1,500.00')
        ->assertSee('250.00');
});

it('shows bill total charge guy returned and mismatch counts on the bills table', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();

    $matching = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Matching Vendor',
        'stated_total' => 3000,
        'attachments' => ['bills/attachments/ok.jpg'],
    ]);
    BillItem::factory()->create([
        'bill_id' => $matching->id,
        'quantity' => 1,
        'unit_price' => 2500,
        'status' => BillItemStatus::Active,
    ]);
    BillItem::factory()->returned()->create([
        'bill_id' => $matching->id,
        'quantity' => 1,
        'unit_price' => 500,
        'refunded_by' => RefundedBy::RestorationGuy,
    ]);

    $blankTotal = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Blank Total Vendor',
        'stated_total' => null,
        'attachments' => [],
    ]);
    BillItem::factory()->waived()->create([
        'bill_id' => $blankTotal->id,
        'quantity' => 1,
        'unit_price' => 400,
    ]);

    $mismatched = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Mismatch Vendor',
        'stated_total' => 900,
        'attachments' => [],
    ]);
    BillItem::factory()->create([
        'bill_id' => $mismatched->id,
        'quantity' => 1,
        'unit_price' => 100,
        'status' => BillItemStatus::Active,
    ]);

    Livewire::actingAs($user)
        ->test(ListBills::class)
        ->assertSuccessful()
        ->assertSee('Bill total')
        ->assertSee('Charge guy')
        ->assertSee('Returned')
        ->assertSee('I pay')
        ->assertSee('No files')
        ->assertSee('Not matching')
        ->assertSee('4,300.00')
        ->assertSee('2,600.00')
        ->assertSee('500.00')
        ->assertSee('400.00');
});

it('shows bill summaries on the project bills table', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $bill = Bill::factory()->create([
        'project_id' => $project->id,
        'stated_total' => null,
        'attachments' => [],
    ]);
    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 1750,
        'status' => BillItemStatus::Active,
    ]);

    Livewire::actingAs($user)
        ->test(BillsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ViewProject::class,
        ])
        ->assertSuccessful()
        ->assertSee('Bill total')
        ->assertSee('Charge guy')
        ->assertSee('1,750.00');
});

it('shows cash upi and payment counts on the payments table', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();

    RestorationPayment::factory()->create([
        'project_id' => $project->id,
        'amount' => 10000,
        'method' => PaymentMethod::Cash,
        'attachments' => ['payments/attachments/cash.jpg'],
    ]);
    RestorationPayment::factory()->create([
        'project_id' => $project->id,
        'amount' => 2500,
        'method' => PaymentMethod::Upi,
        'attachments' => [],
    ]);

    Livewire::actingAs($user)
        ->test(RestorationPaymentsRelationManager::class, [
            'ownerRecord' => $project,
            'pageClass' => ViewProject::class,
        ])
        ->assertSuccessful()
        ->assertSee('Total paid')
        ->assertSee('Cash')
        ->assertSee('UPI')
        ->assertSee('Payments')
        ->assertSee('No files')
        ->assertSee('12,500.00')
        ->assertSee('10,000.00')
        ->assertSee('2,500.00');
});

it('shows agreed and charge guy totals on the projects table', function () {
    $user = User::factory()->create();
    $first = Project::factory()->create([
        'name' => 'First Build',
        'agreed_amount' => 20000,
    ]);
    $second = Project::factory()->create([
        'name' => 'Second Build',
        'agreed_amount' => 5000,
    ]);
    $bill = Bill::factory()->create(['project_id' => $first->id]);
    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 3500,
        'status' => BillItemStatus::Active,
    ]);
    BillItem::factory()->waived()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 900,
    ]);
    $otherBill = Bill::factory()->create(['project_id' => $second->id]);
    BillItem::factory()->create([
        'bill_id' => $otherBill->id,
        'quantity' => 1,
        'unit_price' => 1500,
        'status' => BillItemStatus::Active,
    ]);

    Livewire::actingAs($user)
        ->test(ListProjects::class)
        ->assertSuccessful()
        ->assertSee('Agreed')
        ->assertSee('Charge guy')
        ->assertSee('Projects')
        ->assertSee('25,000.00')
        ->assertSee('5,000.00');
});
