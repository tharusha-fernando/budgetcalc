<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bills\BillResource;
use App\Models\Bill;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MismatchedBillTotals extends TableWidget
{
    protected static ?int $sort = -2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Bills not matching';

    public static function canView(): bool
    {
        return Bill::query()->statedTotalMismatched()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Bill::query()
                    ->statedTotalMismatched()
                    ->with('project')
                    ->latest('bill_date'),
            )
            ->heading('Bills not matching')
            ->description('Printed bill total differs from the sum of items.')
            ->emptyStateHeading('No mismatched bills')
            ->columns([
                TextColumn::make('project.name')
                    ->label('Project')
                    ->searchable(),
                TextColumn::make('vendor')
                    ->label('Vendor')
                    ->searchable(),
                TextColumn::make('bill_number')
                    ->label('Bill #')
                    ->placeholder('—'),
                TextColumn::make('stated_total')
                    ->label('Printed total')
                    ->money('INR')
                    ->color('danger')
                    ->icon(Heroicon::ExclamationTriangle)
                    ->iconColor('danger'),
                TextColumn::make('items_total')
                    ->label('Items sum')
                    ->money('INR')
                    ->state(fn (Bill $record): float => $record->grossTotal()),
                TextColumn::make('difference')
                    ->label('Difference')
                    ->money('INR')
                    ->color('danger')
                    ->state(fn (Bill $record): float => round((float) $record->stated_total - $record->grossTotal(), 2)),
            ])
            ->paginated(false)
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Bill $record): string => BillResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
