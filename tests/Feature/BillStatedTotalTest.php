<?php

use App\Enums\BillItemStatus;
use App\Filament\Widgets\ExpenseStatsOverview;
use App\Filament\Widgets\MismatchedBillTotals;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Project;
use App\Models\User;
use Livewire\Livewire;

it('uses the items sum as the bill total when no printed total is set', function () {
    $bill = Bill::factory()->create([
        'stated_total' => null,
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 2,
        'unit_price' => 1500,
        'status' => BillItemStatus::Active,
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 500,
        'status' => BillItemStatus::Active,
    ]);

    expect($bill->grossTotal())->toBe(3500.0)
        ->and($bill->effectiveTotal())->toBe(3500.0)
        ->and($bill->hasStatedTotalMismatch())->toBeFalse();
});

it('flags a mismatch when the printed total differs from the items sum', function () {
    $bill = Bill::factory()->create([
        'stated_total' => 4000,
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 3500,
        'status' => BillItemStatus::Active,
    ]);

    expect($bill->effectiveTotal())->toBe(4000.0)
        ->and($bill->hasStatedTotalMismatch())->toBeTrue()
        ->and(Bill::query()->statedTotalMismatched()->pluck('id'))->toContain($bill->id);
});

it('does not flag matching printed totals as mismatched', function () {
    $bill = Bill::factory()->create([
        'stated_total' => 3500,
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 3500,
        'status' => BillItemStatus::Active,
    ]);

    expect($bill->hasStatedTotalMismatch())->toBeFalse()
        ->and(Bill::query()->statedTotalMismatched()->pluck('id'))->not->toContain($bill->id);
});

it('lists mismatched bills on the dashboard warning card', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create(['name' => 'Jeep Restomod']);

    $mismatched = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Parts World',
        'stated_total' => 9999,
    ]);

    BillItem::factory()->create([
        'bill_id' => $mismatched->id,
        'quantity' => 1,
        'unit_price' => 1000,
        'status' => BillItemStatus::Active,
    ]);

    $matching = Bill::factory()->create([
        'project_id' => $project->id,
        'vendor' => 'Paint Shop',
        'stated_total' => 500,
    ]);

    BillItem::factory()->create([
        'bill_id' => $matching->id,
        'quantity' => 1,
        'unit_price' => 500,
        'status' => BillItemStatus::Active,
    ]);

    expect(MismatchedBillTotals::canView())->toBeTrue();

    Livewire::actingAs($user)
        ->test(MismatchedBillTotals::class)
        ->assertSuccessful()
        ->assertSee('Bills not matching')
        ->assertSee('Parts World')
        ->assertDontSee('Paint Shop');

    Livewire::actingAs($user)
        ->test(ExpenseStatsOverview::class)
        ->assertSuccessful()
        ->assertSee('Bills not matching')
        ->assertSee('1');
});

it('shows the mismatch warning on the bill view page', function () {
    $user = User::factory()->create();
    $bill = Bill::factory()->create([
        'vendor' => 'Auto Parts Hub',
        'stated_total' => 8000,
    ]);

    BillItem::factory()->create([
        'bill_id' => $bill->id,
        'quantity' => 1,
        'unit_price' => 5000,
        'status' => BillItemStatus::Active,
    ]);

    $this->actingAs($user)
        ->get('/admin/bills/'.$bill->id)
        ->assertOk()
        ->assertSee('does not match items')
        ->assertSee('5,000.00');
});
