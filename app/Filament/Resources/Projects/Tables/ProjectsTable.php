<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Filament\Tables\TableSummaries;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vehicle')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('restoration_guy')
                    ->label('Restoration guy')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('agreed_amount')
                    ->money('INR')
                    ->placeholder('—')
                    ->summarize(TableSummaries::projectTotals()),
                TextColumn::make('cash_plan')
                    ->label('Cash plan')
                    ->money('INR')
                    ->state(function (Project $record): ?float {
                        $needed = $record->cashStillNeeded();

                        if ($needed === null) {
                            return null;
                        }

                        return $needed > 0 ? $needed : $record->cashSurplus();
                    })
                    ->placeholder('—')
                    ->description(fn (Project $record): ?string => match (true) {
                        $record->cashStillNeeded() === null => null,
                        ($record->cashStillNeeded() ?? 0) > 0 => 'Short',
                        default => 'Surplus',
                    })
                    ->color(fn (Project $record): string => ($record->cashStillNeeded() ?? 0) > 0 ? 'danger' : 'success')
                    ->weight('bold'),
                TextColumn::make('chargeable_total')
                    ->label('Chargeable')
                    ->money('INR')
                    ->state(fn (Project $record): float => $record->chargeableTotal()),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                Action::make('getPublicLink')
                    ->label('Public link')
                    ->icon(Heroicon::OutlinedLink)
                    ->modalHeading('Get time-limited public link')
                    ->modalSubmitActionLabel('Create link')
                    ->schema([
                        Select::make('expires_in_days')
                            ->label('Link expires after')
                            ->options(Project::PUBLIC_LINK_EXPIRY_OPTIONS)
                            ->default((string) Project::DEFAULT_PUBLIC_LINK_DAYS)
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (Project $record, array $data): void {
                        $days = (int) $data['expires_in_days'];
                        $url = $record->temporaryPublicUrl($days);
                        $expiresLabel = Project::PUBLIC_LINK_EXPIRY_OPTIONS[$days] ?? "{$days} days";

                        Notification::make()
                            ->title('Public link ready')
                            ->body(new HtmlString(
                                '<div class="space-y-2 text-sm">'
                                .'<div>Expires in <strong>'.e($expiresLabel).'</strong>.</div>'
                                .'<div class="break-all font-mono text-xs">'.e($url).'</div>'
                                .'<div><a href="'.e($url).'" target="_blank" rel="noopener" class="underline">Open link</a></div>'
                                .'</div>',
                            ))
                            ->success()
                            ->persistent()
                            ->send();
                    }),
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
