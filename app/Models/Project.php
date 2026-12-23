<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'vehicle',
    'restoration_guy',
    'agreed_amount',
    'cash_on_hand',
    'cash_to_load',
    'notes',
    'is_active',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    public const DEFAULT_PUBLIC_LINK_DAYS = 7;

    /**
     * @var array<int, string>
     */
    public const PUBLIC_LINK_EXPIRY_OPTIONS = [
        1 => '1 day',
        3 => '3 days',
        7 => '7 days',
        30 => '30 days',
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            if (blank($project->public_token)) {
                $project->public_token = static::generatePublicToken();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'agreed_amount' => 'decimal:2',
            'cash_on_hand' => 'decimal:2',
            'cash_to_load' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public static function generatePublicToken(): string
    {
        return Str::lower(Str::random(40));
    }

    public function ensurePublicToken(): string
    {
        if (filled($this->public_token)) {
            return $this->public_token;
        }

        $this->forceFill([
            'public_token' => static::generatePublicToken(),
        ])->saveQuietly();

        return $this->public_token;
    }

    /**
     * Time-limited signed public share URL. Expires after the given days or timestamp.
     */
    public function temporaryPublicUrl(DateTimeInterface|int|null $expiresAt = null): string
    {
        $this->ensurePublicToken();

        if (is_int($expiresAt)) {
            $expiresAt = now()->addDays($expiresAt);
        }

        $expiresAt ??= now()->addDays(self::DEFAULT_PUBLIC_LINK_DAYS);

        return URL::temporarySignedRoute(
            'projects.public',
            $expiresAt,
            ['project' => $this->public_token],
        );
    }

    public function publicUrl(int $days = self::DEFAULT_PUBLIC_LINK_DAYS): string
    {
        return $this->temporaryPublicUrl($days);
    }

    public function refreshPublicToken(): string
    {
        $this->forceFill([
            'public_token' => static::generatePublicToken(),
        ])->saveQuietly();

        return $this->public_token;
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function billItems(): HasManyThrough
    {
        return $this->hasManyThrough(BillItem::class, Bill::class);
    }

    public function restorationPayments(): HasMany
    {
        return $this->hasMany(RestorationPayment::class);
    }

    public function grossTotal(): float
    {
        return BillItem::totalFor($this->billItems());
    }

    public function returnedTotal(): float
    {
        return BillItem::totalFor($this->billItems()->returned());
    }

    public function waivedTotal(): float
    {
        return BillItem::totalFor($this->billItems()->waived());
    }

    public function chargeableTotal(): float
    {
        return BillItem::totalFor($this->billItems()->active());
    }

    public function refundedByRestorationGuyTotal(): float
    {
        return BillItem::totalFor($this->billItems()->refundedByRestorationGuy());
    }

    public function availableCash(): float
    {
        return (float) ($this->cash_on_hand ?? 0) + (float) ($this->cash_to_load ?? 0);
    }

    /**
     * Parts / labor still claimed from the guy:
     * not returned, and not marked as "I pay" (decided to pay myself).
     */
    public function claimedPartsLaborTotal(): float
    {
        return $this->chargeableTotal();
    }

    /**
     * @deprecated Use claimedPartsLaborTotal(); kept for existing call sites.
     */
    public function spentByMeTotal(): float
    {
        return $this->claimedPartsLaborTotal();
    }

    /**
     * Already paid toward the agreed total:
     * advances/payments to the guy + parts/labor bought and not returned.
     * Items marked I pay stay out, because those are personal spend.
     */
    public function alreadyPaidTotal(): float
    {
        return $this->paidToRestorationGuyTotal() + $this->claimedPartsLaborTotal();
    }

    /**
     * Remaining of the agreed total after already paid.
     * Returned parts/labor increase this again, because that cash came back.
     */
    public function haveToPayTotal(): ?float
    {
        if ($this->agreed_amount === null) {
            return null;
        }

        return max(0.0, (float) $this->agreed_amount - $this->alreadyPaidTotal());
    }

    /**
     * Everything already counting toward the agreed budget:
     * already paid + cash on hand + loan / cash to load.
     */
    public function budgetCoveredTotal(): float
    {
        return $this->alreadyPaidTotal() + $this->availableCash();
    }

    /**
     * Extra cash still needed so covered total reaches the agreed amount.
     */
    public function cashStillNeeded(): ?float
    {
        if ($this->agreed_amount === null) {
            return null;
        }

        return max(0.0, (float) $this->agreed_amount - $this->budgetCoveredTotal());
    }

    public function cashSurplus(): ?float
    {
        if ($this->agreed_amount === null) {
            return null;
        }

        return max(0.0, $this->budgetCoveredTotal() - (float) $this->agreed_amount);
    }

    public function paidToRestorationGuyTotal(): float
    {
        return (float) $this->restorationPayments()->sum('amount');
    }

    /**
     * What is left to pay the guy after cash already paid to him
     * and parts/labor already charged to him.
     */
    public function stillOwedToRestorationGuy(): ?float
    {
        if ($this->agreed_amount === null) {
            return null;
        }

        return $this->haveToPayTotal();
    }
}
