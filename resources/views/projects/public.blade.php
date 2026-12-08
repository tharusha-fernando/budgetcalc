<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $project->name }} · Shared project</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f8f7f4;
            --card: #ffffff;
            --ink: #1c1917;
            --muted: #78716c;
            --line: #e7e5e4;
            --amber: #b45309;
            --amber-soft: #fffbeb;
            --sky: #0369a1;
            --green: #047857;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.45;
        }
        .wrap { width: min(960px, calc(100% - 2rem)); margin: 0 auto; padding: 1.5rem 0 3rem; }
        h1 { margin: 0 0 .35rem; font-size: clamp(1.4rem, 3vw, 1.9rem); }
        h2 { margin: 0 0 .75rem; font-size: .75rem; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
        .meta { color: var(--muted); font-size: .95rem; margin-bottom: 1.25rem; }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 1rem;
            padding: 1rem 1.1rem;
            margin-bottom: 1rem;
        }
        .grid { display: grid; gap: .75rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        @media (min-width: 640px) { .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .stat-label { font-size: .75rem; color: var(--muted); }
        .stat-value { margin-top: .2rem; font-size: 1.15rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .stat-value.amber { color: var(--amber); }
        .stat-value.sky { color: var(--sky); }
        .stat-value.green { color: var(--green); }
        .row {
            display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start;
            padding: .7rem 0; border-top: 1px solid var(--line);
        }
        .row:first-child { border-top: 0; }
        .muted { color: var(--muted); font-size: .85rem; }
        .badge {
            display: inline-block; border-radius: 999px; padding: .1rem .5rem;
            font-size: .7rem; font-weight: 600; background: #f5f5f4; color: #44403c;
        }
        .badge.charge { background: #ecfdf5; color: #047857; }
        .badge.returned { background: #fffbeb; color: #b45309; }
        .badge.waived { background: #f5f5f4; color: #57534e; }
        .attachments { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: .6rem; }
        .attachments a {
            display: block; border: 1px solid var(--line); border-radius: .6rem; overflow: hidden;
            background: #fafaf9; text-decoration: none; color: var(--amber); font-size: .8rem;
        }
        .attachments img { display: block; width: 7.5rem; height: 7.5rem; object-fit: cover; }
        .attachments .file { padding: .55rem .7rem; }
        .empty { color: var(--muted); font-size: .9rem; padding: .4rem 0; }
        .foot { margin-top: 1.5rem; color: var(--muted); font-size: .8rem; text-align: center; }
        .bill-head { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: .5rem; }
        .bill-title { font-weight: 700; }
        table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        th, td { text-align: left; padding: .45rem 0; border-top: 1px solid var(--line); vertical-align: top; }
        th { color: var(--muted); font-weight: 600; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; border-top: 0; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .warn { color: #b91c1c; font-size: .8rem; font-weight: 600; }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="muted" style="margin:0 0 .5rem;">Shared project view · read only</p>
        <h1>{{ $project->name }}</h1>
        <div class="meta">
            @if ($project->vehicle){{ $project->vehicle }}@endif
            @if ($project->vehicle && $project->restoration_guy) · @endif
            @if ($project->restoration_guy)Guy: {{ $project->restoration_guy }}@endif
        </div>

        <section class="card">
            <h2>Settlement with guy</h2>
            <div class="grid grid-4">
                <div>
                    <div class="stat-label">Agreed</div>
                    <div class="stat-value">
                        {{ $project->agreed_amount !== null ? '₹'.number_format((float) $project->agreed_amount, 2) : '—' }}
                    </div>
                </div>
                <div>
                    <div class="stat-label">Paid to guy</div>
                    <div class="stat-value sky">₹{{ number_format($project->paidToRestorationGuyTotal(), 2) }}</div>
                </div>
                <div>
                    <div class="stat-label">Charge guy</div>
                    <div class="stat-value green">₹{{ number_format($project->chargeableTotal(), 2) }}</div>
                </div>
                <div>
                    <div class="stat-label">Still to pay</div>
                    <div class="stat-value amber">
                        {{ $project->stillOwedToRestorationGuy() !== null ? '₹'.number_format($project->stillOwedToRestorationGuy(), 2) : '—' }}
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Payments to guy</h2>
            @forelse ($project->restorationPayments as $payment)
                <div class="row">
                    <div>
                        <div><strong>₹{{ number_format((float) $payment->amount, 2) }}</strong>
                            <span class="muted">· {{ $payment->method?->getLabel() }}</span>
                        </div>
                        <div class="muted">
                            {{ $payment->paid_on?->format('d M Y') }}
                            @if ($payment->notes) · {{ $payment->notes }}@endif
                        </div>
                        @if (count($payment->attachments ?? []) > 0)
                            <div class="attachments">
                                @foreach ($payment->attachments as $path)
                                    @if (is_string($path) && filled($path))
                                        <a href="{{ $attachmentUrl($path) }}" target="_blank" rel="noopener">
                                            @if ($isImagePath($path))
                                                <img src="{{ $attachmentUrl($path) }}" alt="{{ basename($path) }}">
                                            @else
                                                <div class="file">{{ basename($path) }}</div>
                                            @endif
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="empty">No payments recorded yet.</p>
            @endforelse
        </section>

        <section class="card">
            <h2>Purchases summary</h2>
            <div class="grid grid-4">
                <div>
                    <div class="stat-label">Gross</div>
                    <div class="stat-value">₹{{ number_format($project->grossTotal(), 2) }}</div>
                </div>
                <div>
                    <div class="stat-label">Returned</div>
                    <div class="stat-value amber">₹{{ number_format($project->returnedTotal(), 2) }}</div>
                </div>
                <div>
                    <div class="stat-label">I pay</div>
                    <div class="stat-value">₹{{ number_format($project->waivedTotal(), 2) }}</div>
                </div>
                <div>
                    <div class="stat-label">Charge guy</div>
                    <div class="stat-value green">₹{{ number_format($project->chargeableTotal(), 2) }}</div>
                </div>
            </div>
        </section>

        <h2 style="margin-top:1.5rem;">Bills &amp; items</h2>

        @forelse ($project->bills as $bill)
            <section class="card">
                <div class="bill-head">
                    <div>
                        <div class="bill-title">{{ $bill->vendor }}</div>
                        <div class="muted">
                            {{ $bill->bill_date?->format('d M Y') }}
                            @if ($bill->bill_number) · #{{ $bill->bill_number }}@endif
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div class="stat-label">Bill total</div>
                        <div class="stat-value">₹{{ number_format($bill->effectiveTotal(), 2) }}</div>
                        @if ($bill->stated_total === null && $bill->grossTotal() > 0)
                            <div class="muted">From items</div>
                        @endif
                        @if ($bill->hasStatedTotalMismatch())
                            <div class="warn">Printed ₹{{ number_format((float) $bill->stated_total, 2) }} ≠ items ₹{{ number_format($bill->grossTotal(), 2) }}</div>
                        @endif
                    </div>
                </div>

                @if (count($bill->attachments ?? []) > 0)
                    <div class="attachments">
                        @foreach ($bill->attachments as $path)
                            @if (is_string($path) && filled($path))
                                <a href="{{ $attachmentUrl($path) }}" target="_blank" rel="noopener">
                                    @if ($isImagePath($path))
                                        <img src="{{ $attachmentUrl($path) }}" alt="{{ basename($path) }}">
                                    @else
                                        <div class="file">{{ basename($path) }}</div>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if ($bill->items->isEmpty())
                    <p class="empty">No items on this bill.</p>
                @else
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Status</th>
                                <th class="num">Qty</th>
                                <th class="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bill->items as $item)
                                <tr>
                                    <td>
                                        <div>{{ $item->description }}</div>
                                        <div class="muted">{{ $item->category?->getLabel() }}</div>
                                        @if (count($item->attachments ?? []) > 0)
                                            <div class="attachments">
                                                @foreach ($item->attachments as $path)
                                                    @if (is_string($path) && filled($path))
                                                        <a href="{{ $attachmentUrl($path) }}" target="_blank" rel="noopener">
                                                            @if ($isImagePath($path))
                                                                <img src="{{ $attachmentUrl($path) }}" alt="{{ basename($path) }}">
                                                            @else
                                                                <div class="file">{{ basename($path) }}</div>
                                                            @endif
                                                        </a>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span @class([
                                            'badge',
                                            'charge' => $item->status?->value === 'active',
                                            'returned' => $item->status?->value === 'returned',
                                            'waived' => $item->status?->value === 'waived',
                                        ])>
                                            {{ $item->status?->getLabel() }}
                                        </span>
                                    </td>
                                    <td class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                                    <td class="num">₹{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @empty
            <section class="card">
                <p class="empty">No bills yet.</p>
            </section>
        @endforelse

        <p class="foot">Restoration Budget · shared with anyone who has this link</p>
    </div>
</body>
</html>
