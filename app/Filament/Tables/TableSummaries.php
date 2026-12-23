<?php

namespace App\Filament\Tables;

use App\Enums\BillItemStatus;
use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Project;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Illuminate\Database\Query\Builder as QueryBuilder;

class TableSummaries
{
    /**
     * @return list<Summarizer>
     */
    public static function billItemLineTotals(): array
    {
        return [
            self::billItemLineTotal('total', 'Total'),
            self::billItemLineTotal('charge_guy', 'Charge guy', BillItemStatus::Active),
            self::billItemLineTotal('returned', 'Returned', BillItemStatus::Returned),
            self::billItemLineTotal('i_pay', 'I pay', BillItemStatus::Waived),
        ];
    }

    /**
     * @return list<Count>
     */
    public static function billItemCounts(): array
    {
        return [
            Count::make('items')->label('Items'),
            Count::make('charge_guy_count')
                ->label('Charge guy')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('status', BillItemStatus::Active->value)),
            Count::make('returned_count')
                ->label('Returned')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('status', BillItemStatus::Returned->value)),
            Count::make('i_pay_count')
                ->label('I pay')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('status', BillItemStatus::Waived->value)),
        ];
    }

    public static function missingFiles(string $id = 'missing_files'): Summarizer
    {
        return Summarizer::make($id)
            ->label('No files')
            ->numeric()
            ->using(function (QueryBuilder $query): int {
                return (clone $query)
                    ->reorder()
                    ->where(function (QueryBuilder $query): void {
                        $query->whereNull('attachments')
                            ->orWhere('attachments', '[]')
                            ->orWhere('attachments', '');
                    })
                    ->count();
            });
    }

    /**
     * @return list<Summarizer>
     */
    public static function billTotals(): array
    {
        return [
            self::billAmount('bill_total', 'Bill total', fn (iterable $ids): float => self::sumEffectiveBillTotals($ids)),
            self::billAmount('charge_guy', 'Charge guy', fn (iterable $ids): float => self::sumBillItems($ids, BillItemStatus::Active)),
            self::billAmount('returned', 'Returned', fn (iterable $ids): float => self::sumBillItems($ids, BillItemStatus::Returned)),
            self::billAmount('i_pay', 'I pay', fn (iterable $ids): float => self::sumBillItems($ids, BillItemStatus::Waived)),
        ];
    }

    /**
     * @return list<Summarizer>
     */
    public static function billCounts(): array
    {
        return [
            Summarizer::make('bill_count')
                ->label('Bills')
                ->numeric()
                ->using(fn (QueryBuilder $query): int => (clone $query)->reorder()->count()),
            Summarizer::make('item_count')
                ->label('Items')
                ->numeric()
                ->using(function (QueryBuilder $query): int {
                    return BillItem::query()
                        ->whereIn('bill_id', self::ids($query))
                        ->count();
                }),
            Summarizer::make('mismatch_count')
                ->label('Not matching')
                ->numeric()
                ->using(function (QueryBuilder $query): int {
                    return Bill::query()
                        ->whereIn('id', self::ids($query))
                        ->statedTotalMismatched()
                        ->count();
                }),
        ];
    }

    /**
     * @return list<Sum>
     */
    public static function paymentTotals(): array
    {
        return [
            Sum::make('total_paid')
                ->money('INR')
                ->label('Total paid'),
            Sum::make('cash_paid')
                ->money('INR')
                ->label('Cash')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('method', PaymentMethod::Cash->value)),
            Sum::make('upi_paid')
                ->money('INR')
                ->label('UPI')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('method', PaymentMethod::Upi->value)),
            Sum::make('bank_paid')
                ->money('INR')
                ->label('Bank transfer')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('method', PaymentMethod::Bank->value)),
            Sum::make('other_paid')
                ->money('INR')
                ->label('Other')
                ->query(fn (QueryBuilder $query): QueryBuilder => $query->where('method', PaymentMethod::Other->value)),
        ];
    }

    public static function paymentCount(): Count
    {
        return Count::make('payment_count')->label('Payments');
    }

    /**
     * @return list<Sum|Summarizer>
     */
    public static function projectTotals(): array
    {
        return [
            Sum::make('agreed_total')
                ->money('INR')
                ->label('Agreed'),
            Summarizer::make('project_charge_guy')
                ->label('Charge guy')
                ->money('INR')
                ->using(function (QueryBuilder $query): float {
                    $total = 0.0;

                    foreach (Project::query()->whereIn('id', self::ids($query))->get() as $project) {
                        $total += $project->chargeableTotal();
                    }

                    return $total;
                }),
            Summarizer::make('project_count')
                ->label('Projects')
                ->numeric()
                ->using(fn (QueryBuilder $query): int => count(self::ids($query))),
        ];
    }

    private static function billItemLineTotal(string $id, string $label, ?BillItemStatus $status = null): Summarizer
    {
        return Summarizer::make($id)
            ->label($label)
            ->money('INR')
            ->using(function (QueryBuilder $query) use ($status): float {
                $query = (clone $query)->reorder();

                if ($status instanceof BillItemStatus) {
                    $query->where('status', $status->value);
                }

                return (float) $query
                    ->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as aggregate')
                    ->value('aggregate');
            });
    }

    /**
     * @param  callable(list<int|string>): float  $totalUsing
     */
    private static function billAmount(string $id, string $label, callable $totalUsing): Summarizer
    {
        return Summarizer::make($id)
            ->label($label)
            ->money('INR')
            ->using(fn (QueryBuilder $query): float => $totalUsing(self::ids($query)));
    }

    /**
     * @param  iterable<int, int|string>  $billIds
     */
    private static function sumEffectiveBillTotals(iterable $billIds): float
    {
        $total = 0.0;

        foreach (Bill::query()->whereIn('id', $billIds)->with('items')->get() as $bill) {
            $total += $bill->effectiveTotal();
        }

        return $total;
    }

    /**
     * @param  iterable<int, int|string>  $billIds
     */
    private static function sumBillItems(iterable $billIds, BillItemStatus $status): float
    {
        return BillItem::totalFor(
            BillItem::query()
                ->whereIn('bill_id', $billIds)
                ->where('status', $status),
        );
    }

    /**
     * @return list<int|string>
     */
    private static function ids(QueryBuilder $query): array
    {
        return (clone $query)->reorder()->pluck('id')->all();
    }
}
