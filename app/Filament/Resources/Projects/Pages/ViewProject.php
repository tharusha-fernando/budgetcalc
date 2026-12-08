<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Projects\Widgets\PaymentProgressChart;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('getPublicLink')
                ->label('Get public link')
                ->icon(Heroicon::OutlinedLink)
                ->modalHeading('Get time-limited public link')
                ->modalDescription('Anyone with the link can view bills, items, attachments, and payments to the guy. The link stops working after it expires.')
                ->modalSubmitActionLabel('Create link')
                ->schema([
                    Select::make('expires_in_days')
                        ->label('Link expires after')
                        ->options(Project::PUBLIC_LINK_EXPIRY_OPTIONS)
                        ->default((string) Project::DEFAULT_PUBLIC_LINK_DAYS)
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    $days = (int) $data['expires_in_days'];
                    $url = $this->publicProject()->temporaryPublicUrl($days);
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

                    $this->js('window.open('.json_encode($url).', "_blank")');
                }),
            Action::make('refreshPublicLink')
                ->label('Invalidate old links')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Invalidate all public links?')
                ->modalDescription('Existing share links for this project will stop working immediately. Create a new link afterward.')
                ->modalSubmitActionLabel('Yes, invalidate')
                ->action(function (): void {
                    $this->publicProject()->refreshPublicToken();

                    Notification::make()
                        ->title('Old public links invalidated')
                        ->body('Use Get public link to create a new time-limited URL.')
                        ->success()
                        ->send();
                }),
            EditAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PaymentProgressChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return [
            'md' => 2,
            'xl' => 2,
        ];
    }

    protected function publicProject(): Project
    {
        /** @var Project $project */
        $project = $this->getRecord();

        return $project;
    }
}
