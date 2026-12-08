<?php

namespace App\Filament\Forms\Components;

use App\Models\Bill;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class BillStatedTotalInput
{
    public static function make(string $name = 'stated_total'): TextInput
    {
        return TextInput::make($name)
            ->label('Printed bill total')
            ->numeric()
            ->prefix('₹')
            ->live(onBlur: true)
            ->placeholder(function (?Model $record): ?string {
                $bill = self::bill($record);

                if (! $bill) {
                    return null;
                }

                $itemsTotal = $bill->grossTotal();

                if ($itemsTotal <= 0) {
                    return null;
                }

                return number_format($itemsTotal, 2, '.', '');
            })
            ->hint(function (Get $get, ?Model $record) use ($name): ?string {
                return self::isMismatch($get($name), $record)
                    ? 'NOT MATCHING'
                    : null;
            })
            ->hintColor('danger')
            ->hintIcon(function (Get $get, ?Model $record) use ($name): ?Heroicon {
                return self::isMismatch($get($name), $record)
                    ? Heroicon::ExclamationTriangle
                    : null;
            })
            ->helperText(function (Get $get, ?Model $record) use ($name): string|HtmlString {
                if (self::isMismatch($get($name), $record)) {
                    $itemsTotal = number_format(self::bill($record)?->grossTotal() ?? 0, 2);

                    return new HtmlString(
                        '<span class="text-base font-bold text-danger-600 dark:text-danger-400">'
                        .'Printed total does not match items sum ₹'.$itemsTotal
                        .'</span>',
                    );
                }

                return 'Leave blank to use the sum of items automatically. Enter the paper total only to cross-check.';
            });
    }

    private static function isMismatch(mixed $statedTotal, ?Model $record): bool
    {
        $bill = self::bill($record);

        if (! $bill || $statedTotal === null || $statedTotal === '') {
            return false;
        }

        return abs((float) $statedTotal - $bill->grossTotal()) >= 0.01;
    }

    private static function bill(?Model $record): ?Bill
    {
        return $record instanceof Bill ? $record : null;
    }
}
