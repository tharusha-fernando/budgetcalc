<?php

namespace App\Filament\Resources\Projects\Widgets;

use App\Models\Project;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

class PaymentProgressChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 1;

    #[Locked]
    public ?Model $record = null;

    public function getHeading(): string|Htmlable|null
    {
        return 'Payment progress';
    }

    public function getDescription(): string|Htmlable|null
    {
        $project = $this->project();

        if (! $project) {
            return null;
        }

        $paid = $project->paidToRestorationGuyTotal();
        $agreed = $project->agreed_amount !== null ? (float) $project->agreed_amount : null;

        if ($agreed === null) {
            return 'Paid ₹'.number_format($paid, 2).' · set an agreed amount to track remaining';
        }

        $chargeable = $project->chargeableTotal();
        $remaining = $project->stillOwedToRestorationGuy() ?? 0.0;
        $covered = $paid + $chargeable;
        $percent = $agreed > 0 ? min(100, round(($covered / $agreed) * 100)) : 0;

        return 'Paid ₹'.number_format($paid, 2)
            .' + charge ₹'.number_format($chargeable, 2)
            .' of ₹'.number_format($agreed, 2)
            .' ('.$percent.'%)'
            .' · Still ₹'.number_format($remaining, 2);
    }

    protected function getData(): array
    {
        $project = $this->project();

        if (! $project) {
            return [
                'datasets' => [
                    [
                        'data' => [0],
                        'backgroundColor' => ['#d1d5db'],
                    ],
                ],
                'labels' => ['No project'],
            ];
        }

        $paid = round($project->paidToRestorationGuyTotal(), 2);
        $agreed = $project->agreed_amount !== null ? (float) $project->agreed_amount : null;

        if ($agreed === null) {
            return [
                'datasets' => [
                    [
                        'data' => [$paid > 0 ? $paid : 1],
                        'backgroundColor' => [$paid > 0 ? '#0ea5e9' : '#e5e7eb'],
                    ],
                ],
                'labels' => [$paid > 0 ? 'Paid to guy' : 'No payments yet'],
            ];
        }

        $chargeable = round($project->chargeableTotal(), 2);
        $remaining = round($project->stillOwedToRestorationGuy() ?? 0.0, 2);
        $covered = round($paid + $chargeable, 2);
        $overpaid = round(max(0.0, $covered - $agreed), 2);
        $paidTowardAgreed = round(min($paid, $agreed), 2);
        $chargeTowardAgreed = round(min($chargeable, max(0.0, $agreed - $paidTowardAgreed)), 2);

        if ($overpaid > 0) {
            return [
                'datasets' => [
                    [
                        'data' => array_values(array_filter([
                            $paidTowardAgreed > 0 ? $paidTowardAgreed : null,
                            $chargeTowardAgreed > 0 ? $chargeTowardAgreed : null,
                            $overpaid,
                        ], fn (?float $value): bool => $value !== null)),
                        'backgroundColor' => array_values(array_filter([
                            $paidTowardAgreed > 0 ? '#10b981' : null,
                            $chargeTowardAgreed > 0 ? '#0ea5e9' : null,
                            '#8b5cf6',
                        ], fn (?string $value): bool => $value !== null)),
                    ],
                ],
                'labels' => array_values(array_filter([
                    $paidTowardAgreed > 0 ? 'Paid to guy' : null,
                    $chargeTowardAgreed > 0 ? 'Charge guy' : null,
                    'Covered more than agreed',
                ], fn (?string $value): bool => $value !== null)),
            ];
        }

        if ($paidTowardAgreed <= 0 && $chargeTowardAgreed <= 0 && $remaining <= 0) {
            return [
                'datasets' => [
                    [
                        'data' => [1],
                        'backgroundColor' => ['#e5e7eb'],
                    ],
                ],
                'labels' => ['Nothing settled yet'],
            ];
        }

        return [
            'datasets' => [
                [
                    'data' => array_values(array_filter([
                        $paidTowardAgreed > 0 ? $paidTowardAgreed : null,
                        $chargeTowardAgreed > 0 ? $chargeTowardAgreed : null,
                        $remaining > 0 ? $remaining : null,
                    ], fn (?float $value): bool => $value !== null)),
                    'backgroundColor' => array_values(array_filter([
                        $paidTowardAgreed > 0 ? '#10b981' : null,
                        $chargeTowardAgreed > 0 ? '#0ea5e9' : null,
                        $remaining > 0 ? '#f59e0b' : null,
                    ], fn (?string $value): bool => $value !== null)),
                ],
            ],
            'labels' => array_values(array_filter([
                $paidTowardAgreed > 0 ? 'Paid to guy' : null,
                $chargeTowardAgreed > 0 ? 'Charge guy' : null,
                $remaining > 0 ? 'Still to pay' : null,
            ], fn (?string $value): bool => $value !== null)),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
            'cutout' => '55%',
        ];
    }

    protected function project(): ?Project
    {
        return $this->record instanceof Project ? $this->record : null;
    }
}
