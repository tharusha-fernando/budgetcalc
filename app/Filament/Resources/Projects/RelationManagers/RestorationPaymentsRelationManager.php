<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\PaymentMethod;
use App\Filament\Forms\Components\AttachmentsUpload;
use App\Filament\Tables\TableSummaries;
use App\Models\Project;
use App\Models\RestorationPayment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RestorationPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'restorationPayments';

    protected static ?string $title = 'Payments to guy';

    protected static ?string $recordTitleAttribute = 'amount';

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if (! $ownerRecord instanceof Project) {
            return null;
        }

        $count = $ownerRecord->restorationPayments()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->prefix('₹')
                    ->minValue(0.01),
                Select::make('method')
                    ->options(PaymentMethod::class)
                    ->default(PaymentMethod::Cash)
                    ->required(),
                DatePicker::make('paid_on')
                    ->label('Paid on')
                    ->required()
                    ->default(now()),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
                AttachmentsUpload::make(directory: 'payments/attachments')
                    ->helperText('Payment proof photos or PDFs. Tap the pencil on a photo to crop it. On your phone, tap browse → Take Photo (or gallery). Multiple files OK.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('amount')
            ->columns([
                TextColumn::make('paid_on')
                    ->label('Paid on')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->money('INR')
                    ->sortable()
                    ->summarize(TableSummaries::paymentTotals()),
                TextColumn::make('method')
                    ->badge()
                    ->summarize(TableSummaries::paymentCount()),
                TextColumn::make('notes')
                    ->placeholder('—')
                    ->wrap()
                    ->limit(40),
                TextColumn::make('attachments_count')
                    ->label('Files')
                    ->state(fn (RestorationPayment $record): int => count($record->attachments ?? []))
                    ->alignEnd()
                    ->summarize(TableSummaries::missingFiles('payment_missing_files')),
            ])
            ->defaultSort('paid_on', 'desc')
            ->filters([
                SelectFilter::make('method')
                    ->options(PaymentMethod::class),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Record payment')
                    ->modalHeading('Record payment to restoration guy'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
