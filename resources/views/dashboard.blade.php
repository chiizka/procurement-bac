<x-app-layout>
    @php
        $endUser = $user->isEndUser();
        $shortcut = fn ($stage) => route('dashboard', $period + ['stage' => $stage]).'#worklist';
        $requestsLink = [route('purchase-requests.index'), $endUser ? 'My purchase requests' : 'Open purchase requests', 'folder'];
        $links = match ($user->role) {
            \App\Enums\Role::Admin => [$requestsLink, [route('group-purchase-requests.create'), 'Group PRs', 'layers'], [route('activity-logs.index'), 'Activity Log', 'clock']],
            \App\Enums\Role::Bac => [[$shortcut('Review'), 'Review submitted PRs', 'layers'], $requestsLink, [route('group-purchase-requests.create'), 'Group PRs', 'folder']],
            \App\Enums\Role::Procurement => [$requestsLink, [$shortcut('PO/JO'), 'PO / JO worklist', 'layers'], [$shortcut('Order drafts'), 'Find order drafts', 'document']],
            \App\Enums\Role::EndUser => [[route('purchase-requests.create'), 'New PR', 'plus'], $requestsLink, [$shortcut('Reopened'), 'Requests needing changes', 'layers']],
        };
        $subtitle = match ($user->role) {
            \App\Enums\Role::Admin => 'System-wide procurement activity',
            \App\Enums\Role::Bac => 'PR review and solicitation documents',
            \App\Enums\Role::Procurement => 'Awarded lots and order documents',
            \App\Enums\Role::EndUser => 'Your requests and what happens next',
        };
        $icons = [
            'folder' => 'M3 6h6l2 2h10v11H3z',
            'document' => 'M7 3h7l4 4v14H7zM14 3v5h4M10 12h5m-5 4h5',
            'layers' => 'M5 6h14M5 12h14M5 18h14',
            'clock' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0',
            'plus' => 'M12 5v14M5 12h14',
            'peso' => 'M8 5h5a4 4 0 0 1 0 8H8m0-8v15m-3-11h14m-14 3h14',
        ];
        $workTitle = match ($workFilter) {
            'Review' => 'PRs awaiting review',
            'Order drafts' => 'Order drafts',
            '' => 'Current actions',
            default => $endUser ? $workFilter.' requests' : 'Awaiting '.$workFilter,
        };
        $stateTitle = match ($user->role) {
            \App\Enums\Role::Bac => 'Lots awaiting BAC documents',
            \App\Enums\Role::Procurement => 'Work by order state',
            \App\Enums\Role::EndUser => 'My requests by status',
            default => 'Where lots are waiting',
        };
    @endphp
    <x-slot name="header">
        <div class="dash-head">
            <div>
                <h2>Welcome back{{ filled($user->name) ? ', '.$user->name : '' }}</h2>
                <p>{{ $subtitle }}</p>
            </div>
            <nav class="dash-shortcuts" aria-label="Quick access">
                @foreach ($links as [$url, $label, $icon])
                    <a href="{{ $url }}" class="dash-button {{ $loop->first ? 'dash-selected' : '' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $icons[$icon] }}"/></svg>{{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>
    </x-slot>

    <style>
        .dash-head,.dashboard { color:#152039; }
        .dash-head,.dash-period,.dash-card-heading { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.65rem 1rem; }
        .dash-head p,.dashboard p,.dashboard small { color:#52617a; }
        .dash-head p { margin-top:.2rem; font-size:.875rem; }
        .dash-head > div { min-width:0; overflow-wrap:anywhere; }
        .dash-shortcuts,.dash-controls { display:flex; align-items:center; flex-wrap:wrap; gap:.5rem; }
        .dashboard { max-width:80rem; margin:auto; padding:1.35rem clamp(1rem,3vw,2rem) 2rem; display:grid; gap:1rem; }
        .dash-period h3 { font-size:.95rem; font-weight:700; }
        .dash-period p { font-size:.8rem; }
        .dash-button { display:inline-flex; gap:.45rem; align-items:center; min-height:2.5rem; border:1px solid #d9deeb; border-radius:.5rem; padding:.45rem .75rem; background:white; font-size:.85rem; font-weight:600; color:#302877; }
        .dash-button:hover,.dash-stage:hover { background:#f3f0ff; }
        .dash-selected { background:#efecff; border-color:#c9bdf8; }
        .dash-button:focus-visible { outline:2px solid #4f46e5; outline-offset:2px; }
        .dash-button svg,.dash-icon svg { width:1.1rem; height:1.1rem; fill:none; stroke:currentColor; stroke-width:1.7; stroke-linecap:round; stroke-linejoin:round; }
        .dash-metrics,.dash-charts,.dash-bottom { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1rem; }
        .dash-charts { grid-template-columns:1.1fr 1fr; }
        .dash-bottom { grid-template-columns:1.7fr 1fr; align-items:start; }
        .workspace-content > .dashboard > .dash-charts,
        .workspace-content > .dashboard > .dash-bottom { padding-inline:0; }
        .dash-card,.dash-metric { min-width:0; border:1px solid #dfe4f1; border-radius:.8rem; background:white; overflow:hidden; }
        .dash-card { padding:1rem 1.15rem; }
        .dash-card h3 { font-size:1.05rem; font-weight:700; }
        .dash-card p { font-size:.85rem; margin-top:.2rem; }
        .dash-metric { display:flex; flex-direction:column; justify-content:space-between; }
        .dash-metric dt { padding:1rem 1rem 0; font-size:.85rem; font-weight:600; }
        .dash-metric dd { display:flex; justify-content:space-between; align-items:center; padding:0 1rem .75rem; font-size:clamp(1.45rem,3vw,2rem); font-weight:700; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
        .dash-metric small { padding:.55rem 1rem; background:#f7f8fd; border-top:1px solid #edf0f7; font-size:.75rem; }
        .dash-metric small b { text-transform:uppercase; letter-spacing:.035em; }
        .dash-icon { display:grid; place-items:center; width:2.35rem; height:2.35rem; flex-shrink:0; border-radius:.65rem; background:#e9f8f4; color:#08756b; }
        .dash-metric:first-child .dash-icon { background:#eef2ff; color:#4338ca; }
        .dash-metric:last-child .dash-icon { background:#fff1db; color:#825017; }
        .dash-charts .dash-card { background:linear-gradient(#fbfaff,white 48%); }
        .dash-charts .dash-card:last-child { background:linear-gradient(#f5fafc,white 48%); }
        .dash-stage { display:grid; grid-template-columns:6.5rem minmax(0,1fr) 2rem; align-items:center; gap:.65rem; padding:.35rem .25rem; border-radius:.4rem; font-size:.85rem; }
        .dash-track { height:.5rem; border-radius:1rem; background:#e9edf6; }
        .dash-track span { display:block; height:100%; border-radius:inherit; background:linear-gradient(90deg,#8074ee,#584bd6); }
        .dash-trend { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:.4rem; text-align:center; font-size:.75rem; }
        .dash-trend li { display:flex; flex-direction:column; justify-content:end; align-items:center; height:8.4rem; gap:.25rem; }
        .dash-column { display:block; width:min(2rem,65%); height:calc(var(--dash-bar-height, 5.5rem) * var(--dash-bar-ratio)); border-radius:.3rem .3rem 0 0; background:linear-gradient(#bcb4fb,#e3dfff); }
        .dash-trend li:last-child .dash-column { background:linear-gradient(#776beb,#5748d8); }
        .dash-list { margin-top:.65rem; }
        .dash-list li { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) auto; align-items:center; gap:.65rem; padding:.65rem .35rem; border-top:1px solid #e9edf6; font-size:.85rem; }
        .dash-list .dash-list-heading { background:#f6f7fb; color:#52617a; text-transform:uppercase; font-size:.7rem; letter-spacing:.05em; font-weight:600; }
        .dash-list .dash-list-empty { display:block; }
        .dash-list a:not(.dash-button) { color:#4338aa; font-weight:600; }
        .dash-feed { margin:.65rem 0 0 .35rem; }
        .dash-feed li { position:relative; border-left:2px solid #e5e2fa; padding:0 0 .75rem .8rem; font-size:.85rem; }
        .dash-feed li:last-child { padding-bottom:0; }
        .dash-feed li:before { content:''; position:absolute; left:-.29rem; top:.35rem; width:.45rem; height:.45rem; border-radius:50%; background:#6859de; }
        .dash-feed li:nth-child(2):before { background:#08756b; }
        .dash-feed li:nth-child(3):before { background:#a36117; }
        .dash-feed small { display:block; font-size:.75rem; overflow-wrap:anywhere; }
        @media(max-width:740px){ .dash-metrics,.dash-charts,.dash-bottom{grid-template-columns:minmax(0,1fr)} }
        @media(max-width:540px){.dash-list li{display:flex;flex-wrap:wrap;justify-content:space-between}.dash-list .dash-list-heading{display:none}}

        @media (min-width:64rem) and (min-height:48rem) {
            .workspace > div:has(> .workspace-content > .dashboard) {
                display:flex;
                flex-direction:column;
                height:100dvh;
            }
            .workspace-heading:has(.dash-head) > div { padding-block:.55rem; }
            .workspace-content:has(> .dashboard) { flex:1; min-height:0; padding-bottom:0; }
            .dashboard {
                height:100%;
                grid-template-rows:auto auto auto minmax(10rem,1fr);
                gap:.45rem;
                padding-block:.45rem .6rem;
            }
            .dashboard .dash-button { min-height:2.25rem; }
            .dashboard .dash-card { padding:.55rem .95rem; }
            .dash-metric dt { padding-top:.55rem; }
            .dash-metric dd { padding-bottom:.35rem; font-size:1.65rem; }
            .dash-metric small { padding-block:.3rem; }
            .dash-icon { width:2rem; height:2rem; }
            .dash-stage { padding-block:.17rem; }
            .dash-trend { --dash-bar-height:2.9rem; }
            .dash-trend li { height:4.95rem; }
            .dash-bottom { min-height:0; }
            .dashboard #worklist { height:100%; display:flex; min-height:0; flex-direction:column; }
            #worklist .dash-card-heading,.dash-pagination { flex-shrink:0; }
            #worklist .dash-list {
                min-height:0;
                overflow-y:auto;
                overscroll-behavior-y:contain;
                scrollbar-gutter:stable;
                scroll-padding-top:2rem;
                margin-top:.5rem;
            }
            .dash-list-heading { position:sticky; top:0; z-index:1; }
            .dash-list li { padding-block:.3rem; }
            .dash-pagination { margin-top:.45rem; }
            .dash-feed li { padding-bottom:.25rem; line-height:1.3; }
        }
    </style>

    <div class="dashboard">
        <section class="dash-period" aria-labelledby="reporting-period">
            <div>
                <h3 id="reporting-period">Reporting period</h3>
                <p>Monthly totals use PHT. Open work shows the current queue.</p>
            </div>
            <form action="{{ route('dashboard') }}" class="dash-controls">
                @if ($workFilter !== '')<input type="hidden" name="stage" value="{{ $workFilter }}">@endif
                <a class="dash-button {{ $month ? '' : 'dash-selected' }}" href="{{ route('dashboard', $workFilter === '' ? [] : ['stage' => $workFilter]) }}" @if (! $month) aria-current="true" @endif>All time</a>
                <label for="dashboard-month" class="sr-only">Reporting month</label>
                <input class="dash-button {{ $month ? 'dash-selected' : '' }}" id="dashboard-month" type="month" name="month"
                       value="{{ $month?->format('Y-m') }}" max="{{ $currentMonth->format('Y-m') }}" required
                       onchange="if (this.checkValidity()) this.form.requestSubmit()">
                <noscript><button type="submit" class="dash-button">Apply month</button></noscript>
            </form>
        </section>

        <dl class="dash-metrics">
            @foreach ($metrics as [$value, $label, $scope, $detail])
                <div class="dash-metric" data-scope="{{ $scope }}">
                    <dt>{{ $label }}</dt>
                    <dd>{{ is_numeric($value) ? number_format($value) : $value }}
                        <span class="dash-icon"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $icons[$loop->first ? 'document' : ($loop->last && $user->hasRole(\App\Enums\Role::Admin) ? 'peso' : ($loop->last ? 'clock' : 'layers'))] }}"/></svg></span>
                    </dd>
                    <small><b>{{ $scope }}</b> · {{ $detail }}</small>
                </div>
            @endforeach
        </dl>

        <div class="dash-charts">
            <section class="dash-card" aria-labelledby="workflow-chart-title">
                <h3 id="workflow-chart-title">{{ $stateTitle }}</h3>
                <p>{{ $endUser ? 'Current status of your own requests' : 'Current workload by stage' }}</p>
                @php
                    $chart = $user->hasRole(\App\Enums\Role::Procurement)
                        ? ['To start or view' => $waitingForOrders->count() - $drafts, 'Order drafts' => $drafts]
                        : collect($stageLinks)->mapWithKeys(fn ($stage) => [$stages[$stage] => $counts->get($stage, 0)])->all();
                @endphp
                <ul class="mt-3">
                    @foreach ($chart as $label => $count)
                        <li class="dash-stage">
                            <span>{{ $label }}</span>
                            <span class="dash-track" aria-hidden="true"><span style="width:{{ 100 * $count / max(1, max($chart)) }}%"></span></span>
                            <strong>{{ $count }}</strong>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="dash-card" aria-labelledby="trend-chart-title">
                <h3 id="trend-chart-title">{{ $trendTitle }}</h3>
                <p>Six months ending {{ ($month ?? $currentMonth)->format('F Y') }} · PHT</p>
                <ul class="dash-trend">
                    @foreach ($months as $bar)
                        <li title="{{ $bar['period'] }}">
                            <strong>{{ $bar['count'] }}<span class="sr-only"> in {{ $bar['period'] }}</span></strong>
                            <span class="dash-column" aria-hidden="true" style="--dash-bar-ratio:{{ $bar['count'] / max(1, $months->max('count')) }}"></span>
                            <span aria-hidden="true">{{ $bar['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="dash-bottom">
            <section id="worklist" class="dash-card scroll-mt-6" aria-labelledby="worklist-title">
                <div class="dash-card-heading">
                    <div>
                        <h3 id="worklist-title">{{ $workTitle }}</h3>
                        <p>{{ $worklistSize }} {{ Str::plural('item', $worklistSize) }} · Current work</p>
                    </div>
                    @if ($workFilter !== '')
                        <a class="dash-button" href="{{ route('dashboard', $period).'#worklist' }}">View all actions</a>
                    @endif
                </div>
                <ul class="dash-list">
                    @if ($worklist->isNotEmpty())
                        <li class="dash-list-heading" aria-hidden="true"><span>Purchase request</span><span>Status / date</span><span>Action</span></li>
                    @endif
                    @forelse ($worklist as $entry)
                        <li>
                            <div>
                                <a href="{{ $entry['url'] }}">{{ $entry['lot'] ? 'PR '.$entry['pr'].' · '.$entry['lot'] : $entry['pr'] }}</a>
                            </div>
                            <p>{{ $entry['stage'] === 4 ? 'Submitted' : $stages[$entry['stage']] }} @if ($entry['date']) · {{ $entry['date']->copy()->setTimezone('Asia/Manila')->format('M j, Y') }} PHT @endif</p>
                            <a href="{{ $entry['action'][1] ?? $entry['url'] }}" class="dash-button">{{ $entry['action'][0] ?? ($endUser ? 'View request' : ($entry['stage'] === 4 ? 'Review PR' : 'Open lot documents')) }}</a>
                        </li>
                    @empty
                        <li class="dash-list-empty">No items in this worklist.</li>
                    @endforelse
                </ul>
                @if ($worklist->hasPages())<div class="dash-pagination mt-4">{{ $worklist->links() }}</div>@endif
            </section>

            <section class="dash-card" aria-labelledby="activity-heading">
                <h3 id="activity-heading">Recent activity</h3>
                <p>{{ $endUser ? 'Updates on your own requests' : 'Recent changes in your work area' }}</p>
                <ol class="dash-feed">
                    @forelse ($activity as $event)
                        <li>
                            <strong>{{ $event['action'] }}</strong>
                            @if (filled($event['subject']))<small>{{ $event['subject'] }}</small>@endif
                            <small><b>{{ $event['actor'] }}</b>@if ($event['date']) · <time datetime="{{ $event['date']->toIso8601String() }}">{{ $event['date']->copy()->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT</time>@endif</small>
                        </li>
                    @empty
                        <li>No recent activity to show.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>
