<?php

namespace App\Filament\Resources\Bills\Tables;

use App\Filament\Tables\TableSummaries;
use App\Models\Bill;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BillsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('project.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendor')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bill_number')
                    ->label('Bill #')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('bill_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('stated_total')
                    ->label('Bill total')
                    ->money('INR')
                    ->state(fn (Bill $record): float => $record->effectiveTotal())
                    ->description(fn (Bill $record): ?string => $record->hasStatedTotalMismatch()
                        ? 'Printed ≠ items ₹'.number_format($record->grossTotal(), 2)
                        : ($record->stated_total === null && $record->grossTotal() > 0 ? 'From items' : null))
                    ->color(fn (Bill $record): ?string => $record->hasStatedTotalMismatch() ? 'danger' : null)
                    ->icon(fn (Bill $record): ?Heroicon => $record->hasStatedTotalMismatch()
                        ? Heroicon::ExclamationTriangle
                        : null)
                    ->iconColor('danger')
                    ->summarize(TableSummaries::billTotals()),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items')
                    ->summarize(TableSummaries::billCounts()),
                TextColumn::make('attachments_count')
                    ->label('Files')
                    ->state(fn (Bill $record): int => count($record->attachments ?? []))
                    ->alignEnd()
                    ->summarize(TableSummaries::missingFiles('bills_table_missing_files')),
                TextColumn::make('chargeable_total')
                    ->label('Chargeable')
                    ->money('INR')
                    ->state(fn (Bill $record): float => $record->chargeableTotal())
                    ->sortable(false),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('bill_date', 'desc')
            ->filters([
                SelectFilter::make('project')
                    ->relationship('project', 'name'),
                TernaryFilter::make('attachments')
                    ->label('Attachments')
                    ->placeholder('All bills')
                    ->trueLabel('Has attachment')
                    ->falseLabel('No attachment')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->withAttachments(),
                        false: fn (Builder $query): Builder => $query->withoutAttachments(),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
