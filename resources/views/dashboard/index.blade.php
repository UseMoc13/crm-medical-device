@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

@php
    use Illuminate\Support\Facades\Storage;
@endphp

<div class="page-head dash-adaptive-heading">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, {{ auth()->user()?->name ?? 'Team member' }}. Here is your accessible CRM workspace.</p>
    </div>
    <div class="dash-head-controls">
        @if($dashboardFinanceFilter)
            <form method="GET" action="{{ route('dashboard') }}" class="dash-period-form">
                <label for="dashInvoicePeriod">Invoice period</label>
                <select id="dashInvoicePeriod" name="invoice_period">
                    @foreach(\App\Services\CrmDashboardPeriod::LABELS as $key => $label)
                        <option value="{{ $key }}" @selected($dashboardPeriod['key'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="dash-head-button">Apply</button>
            </form>
        @endif
        <button type="button" id="dashCustomizeToggle" class="dash-head-button dash-customize-toggle"
                aria-expanded="false" aria-controls="dashCustomizePanel">
            Customize Dashboard
        </button>
    </div>
</div>

<div id="dashCustomizePanel" class="dash-customize-panel" hidden>
    <div class="dash-customize-intro">
        <div>
            <strong>Choose dashboard sections</strong>
            <p>Choose your sections and their positions. Recommended defaults follow your current permissions and active work; your own saved layout stays unchanged until you reset it.</p>
        </div>
        <div class="dash-customize-tools">
            <button type="button" id="dashWidgetShowAll">Show all</button>
            <button type="button" id="dashWidgetHideAll">Hide all</button>
            <button type="button" id="dashWidgetReset" title="Restore the recommended sections, positions, and order">Use Recommended</button>
        </div>
    </div>
    <div class="dash-customize-choices" aria-label="Available dashboard sections">
        @foreach($dashboardWidgetOptions as $id => $option)
            <div class="dash-widget-choice" data-choice-id="{{ $id }}">
                <label class="dash-widget-choice-main" for="dashChoice_{{ $id }}">
                    <input id="dashChoice_{{ $id }}" type="checkbox" class="dash-widget-checkbox" value="{{ $id }}"
                           data-default-visible="{{ $option['default'] ? '1' : '0' }}">
                    <span>
                        <strong>{{ $option['label'] }}</strong>
                        <small>{{ $option['description'] }}</small>
                        @if($option['default'])
                            <small class="dash-recommended-label">Recommended</small>
                        @endif
                    </span>
                </label>
                <div class="dash-widget-placement-tools">
                    <label for="dashPlacement_{{ $id }}" class="dash-placement-label">Position</label>
                    <select id="dashPlacement_{{ $id }}" class="dash-widget-placement" data-widget-id="{{ $id }}"
                            aria-label="Position for {{ $option['label'] }}">
                        <option value="auto">Auto</option>
                        <option value="left">Left</option>
                        <option value="right">Right</option>
                        <option value="full" @selected($id === 'kpi_cards')>Full width</option>
                    </select>
                    <button type="button" class="dash-widget-move" data-move="-1" data-widget-id="{{ $id }}"
                            aria-label="Move {{ $option['label'] }} up" title="Move up">↑</button>
                    <button type="button" class="dash-widget-move" data-move="1" data-widget-id="{{ $id }}"
                            aria-label="Move {{ $option['label'] }} down" title="Move down">↓</button>
                </div>
            </div>
        @endforeach
    </div>
    <p id="dashCustomizeFeedback" class="dash-customize-feedback" role="status" aria-live="polite"></p>
</div>


{{-- Progressive enhancement: old columns remain functional if JS is disabled.
     D7 moves authorized widgets into this flexible layout, preserving DOM nodes. --}}
<div id="dashFlexibleLayout" class="dash-flexible-layout" hidden aria-label="Personalized dashboard layout"></div>

{{-- D1: Cards are built from permitted personal work or explicitly scoped metrics. --}}
@if(!empty($dashboardKpis))
    <div class="dash-kpi-grid dash-widget" data-dash-widget="kpi_cards" aria-label="Your dashboard indicators">
        @foreach($dashboardKpis as $metric)
            <a href="{{ route($metric['route']) }}" class="card dash-kpi-card">
                <span class="dash-kpi-label">{{ $metric['label'] }}</span>
                <strong class="dash-kpi-value">{{ $metric['value'] }}</strong>
                <small class="dash-kpi-hint">{{ $metric['hint'] }}</small>
            </a>
        @endforeach
    </div>
@else
    <div class="card dash-empty-metrics">
        Dashboard statistics are not available for your current permissions or data scope.
        You can still use your authorized modules below.
    </div>
@endif

{{-- D1: Single permission-adaptive workspace, regardless of role names. --}}
<div class="dash-layout">
    <div class="dash-primary-stack">
        {{-- D4: Operational alerts and personal assignments share one Action Center.
             No alerts means "not visible or zero", NOT proof of no company-wide issues. --}}
        <section class="card dash-widget" data-dash-widget="action_center" aria-labelledby="dash-action-center-title">
            <div class="card-head">
                <h3 id="dash-action-center-title">Action Center</h3>
                <span class="dash-section-subtitle">Alerts and your assigned work</span>
            </div>
            <div class="card-body dash-action-center">
                @if(!empty($dashboardAlerts))
                    <div class="dash-action-group" role="group" aria-labelledby="dash-alerts-title">
                        <div class="dash-action-group-head">
                            <h4 id="dash-alerts-title">Priority Alerts</h4>
                            <small>Based on accessible CRM metrics</small>
                        </div>
                        <div class="dash-alert-list">
                            @foreach($dashboardAlerts as $alert)
                                <a href="{{ route($alert['route']) }}"
                                   class="dash-alert-link dash-alert-{{ $alert['severity'] }}">
                                    <span class="dash-alert-indicator" aria-hidden="true">!</span>
                                    <span class="dash-alert-content">
                                        <strong>{{ $alert['label'] }}</strong>
                                        <small>{{ $alert['detail'] }}</small>
                                    </span>
                                    <span class="dash-alert-value">{{ $alert['value'] }}</span>
                                    <span class="dash-alert-arrow" aria-hidden="true">›</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($dashboardWork))
                    <div class="dash-action-group" role="group" aria-labelledby="dash-my-work-title">
                        <div class="dash-action-group-head">
                            <h4 id="dash-my-work-title">My Work</h4>
                            <small>Assigned or owned by you</small>
                        </div>
                        @foreach($dashboardWork as $item)
                            <a class="dash-work-item" href="{{ route($item['route'], $item['record_id']) }}">
                                <span class="dash-work-main">
                                    <strong>{{ $item['title'] }}</strong>
                                    <span class="dash-work-meta">
                                        <small>{{ $item['kind'] }}</small>
                                        @if(($item['display_date'] ?? '') !== '')
                                            <small>{{ $item['date_label'] }}: {{ $item['display_date'] }}</small>
                                        @endif
                                    </span>
                                </span>
                                <span class="dash-work-badges">
                                    @if(($item['priority'] ?? '') !== '')
                                        <span class="dash-work-priority">{{ ucfirst($item['priority']) }}</span>
                                    @endif
                                    @if($item['status'] !== '')
                                        <span class="dash-work-status">{{ str_replace('_', ' ', $item['status']) }}</span>
                                    @endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                @elseif(empty($dashboardAlerts))
                    <div class="empty">
                        No personal tasks or accessible priority alerts to display.
                        Use Quick Actions to open your authorized modules.
                    </div>
                @endif
            </div>
        </section>

        <section class="card dash-widget" data-dash-widget="quick_actions" aria-labelledby="dash-quick-actions-title">
            <div class="card-head">
                <h3 id="dash-quick-actions-title">Quick Actions</h3>
                <span class="dash-section-subtitle">Relevant authorized modules</span>
            </div>
            <div class="card-body">
                @if(!empty($dashboardLinks))
                    <nav class="dash-quick-grid" aria-label="Authorized CRM shortcuts">
                        @foreach($dashboardLinks as $action)
                            <a class="dash-quick-link" href="{{ route($action['route']) }}">
                                <span>{{ $action['label'] }}</span><span aria-hidden="true">›</span>
                            </a>
                        @endforeach
                    </nav>
                @else
                    <div class="empty">No shortcuts available for your current permissions.</div>
                @endif
            </div>
        </section>

        @if(!empty($dashboardPersonalBreakdown))
            <section class="card dash-widget" data-dash-widget="workload_overview" aria-labelledby="dash-workload-title">
                <div class="card-head">
                    <h3 id="dash-workload-title">My Workload Overview</h3>
                    <span class="dash-section-subtitle">Owned and assigned to this account</span>
                </div>
                <div class="card-body">
                    <div class="dash-workload-list">
                        @foreach($dashboardPersonalBreakdown as $personal)
                            <a class="dash-workload-item" href="{{ route($personal['route']) }}">
                                <span>{{ $personal['label'] }}</span>
                                <strong>{{ $personal['value'] }}</strong>
                            </a>
                        @endforeach
                    </div>
                    <p class="dash-secondary-note">Personal counts only. They do not include other users' assignments.</p>
                </div>
            </section>
        @endif

        @if(!empty($dashboardModuleDirectory))
            <section class="card dash-widget" data-dash-widget="module_directory" aria-labelledby="dash-modules-title">
                <div class="card-head">
                    <h3 id="dash-modules-title">Module Directory</h3>
                    <span class="dash-section-subtitle">All available authorized shortcuts</span>
                </div>
                <div class="card-body">
                    <nav class="dash-module-list" aria-label="Permitted CRM modules">
                        @foreach($dashboardModuleDirectory as $module)
                            <a href="{{ route($module['route']) }}" class="dash-module-link">
                                {{ $module['label'] }} <span aria-hidden="true">›</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
            </section>
        @endif

        @if(!empty($dashboardAllKpis))
            <section class="card dash-widget" data-dash-widget="all_kpis" aria-labelledby="dash-library-title">
                <div class="card-head">
                    <h3 id="dash-library-title">KPI Library</h3>
                    <span class="dash-section-subtitle">All scoped and personal metrics available to you</span>
                </div>
                <div class="card-body">
                    <div class="dash-library-grid">
                        @foreach($dashboardAllKpis as $metric)
                            <a href="{{ route($metric['route']) }}" class="dash-library-item">
                                <span>{{ $metric['label'] }}</span>
                                <strong>{{ $metric['value'] }}</strong>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if(!empty($dashboardFinance))
            <section class="card dash-widget" data-dash-widget="finance_chart" aria-labelledby="dash-finance-title">
                <div class="card-head">
                    <h3 id="dash-finance-title">Finance Breakdown</h3>
                    <span class="dash-section-subtitle">{{ $dashboardPeriod['label'] }}</span>
                </div>
                <div class="card-body">
                        {{-- Only shown when all four finance metrics are explicitly visible. --}}
                        <div class="dash-finance-visual">
                            <div class="dash-finance-visual-head">
                                <strong>Invoice Status Breakdown</strong>
                                <small>Sent and paid invoices · {{ $dashboardPeriod['label'] }}</small>
                            </div>
                            <div class="dash-finance-mode-controls" role="group" aria-label="Finance chart display">
                                <button type="button" id="dashFinanceStackedBtn" aria-pressed="true">Stacked</button>
                                <button type="button" id="dashFinanceDonutBtn" aria-pressed="false">Donut</button>
                            </div>
                            <div class="dash-finance-stacked-view">
                            <div class="dash-finance-track"
                                 role="img"
                                 aria-label="Paid {{ $dashboardFinance['paid_percent'] }} percent; outstanding {{ $dashboardFinance['outstanding_percent'] }} percent">
                                <span class="dash-finance-paid" style="width: {{ $dashboardFinance['paid_percent'] }}%"></span>
                                <span class="dash-finance-outstanding" style="width: {{ $dashboardFinance['outstanding_percent'] }}%"></span>
                            </div>
                            <div class="dash-finance-legend">
                                <div>
                                    <span class="dash-finance-dot dash-finance-dot-paid" aria-hidden="true"></span>
                                    Paid <strong>{{ $dashboardFinance['display']['paid'] }}</strong>
                                </div>
                                <div>
                                    <span class="dash-finance-dot dash-finance-dot-outstanding" aria-hidden="true"></span>
                                    Outstanding <strong>{{ $dashboardFinance['display']['outstanding'] }}</strong>
                                </div>
                            </div>
                            </div>
                            <div class="dash-finance-donut-view" hidden>
                                <div class="dash-finance-donut"
                                     role="img"
                                     aria-label="Paid {{ $dashboardFinance['paid_percent'] }} percent and outstanding {{ $dashboardFinance['outstanding_percent'] }} percent"
                                     style="--dash-paid-share: {{ number_format($dashboardFinance['paid_percent'], 1, '.', '') }}%">
                                    <div class="dash-finance-donut-center">
                                        <small>Total invoiced</small>
                                        <strong>{{ $dashboardFinance['display']['invoiced'] }}</strong>
                                    </div>
                                </div>
                                <div class="dash-finance-donut-legend">
                                    <div><span class="dash-finance-dot dash-finance-dot-paid"></span>
                                        Paid {{ $dashboardFinance['paid_percent'] }}%</div>
                                    <div><span class="dash-finance-dot dash-finance-dot-outstanding"></span>
                                        Outstanding {{ $dashboardFinance['outstanding_percent'] }}%</div>
                                </div>
                            </div>
                            <div class="dash-finance-overdue">
                                <span>Of outstanding, {{ $dashboardFinance['overdue_percent'] }}% is overdue</span>
                                <strong>{{ $dashboardFinance['display']['overdue'] }}</strong>
                            </div>
                        </div>

                </div>
            </section>
        @endif

        @if(!empty($dashboardCountCharts))
            <section class="card dash-widget" data-dash-widget="count_chart" aria-labelledby="dash-count-chart-title">
                <div class="card-head dash-chart-header">
                    <h3 id="dash-count-chart-title">Metrics Chart</h3>
                    <label class="dash-chart-selector-label" for="dashChartCategory">
                        Category
                        <select id="dashChartCategory">
                            @foreach($dashboardCountCharts as $groupId => $group)
                                <option value="{{ $groupId }}">{{ $group['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="card-body">
                    @foreach($dashboardCountCharts as $groupId => $group)
                        <div class="dash-count-group" data-count-group="{{ $groupId }}" @unless($loop->first) hidden @endunless>
                            <div class="dash-count-bar-list" role="list" aria-label="{{ $group['label'] }} comparison">
                                @foreach($group['items'] as $item)
                                    <div class="dash-count-row" role="listitem">
                                        <div class="dash-count-row-label">
                                            <span>{{ $item['label'] }}</span>
                                            <strong>{{ number_format($item['value'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="dash-count-track" aria-hidden="true">
                                            <div class="dash-count-fill" style="width: {{ number_format($item['width'], 1, '.', '') }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <p class="dash-chart-note">{{ $group['caption'] }} Bar lengths are relative to the largest value in this chart, not totals.</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- D8: Each optional chart uses only the authorized/scoped view model. --}}
        @if(isset($dashboardVisualizations['sales_comparison']))
            <section class="card dash-widget" data-dash-widget="sales_comparison" aria-labelledby="dash-sales-bars-title">
                <div class="card-head">
                    <h3 id="dash-sales-bars-title">Customer & Sales Comparison</h3>
                    <span class="dash-section-subtitle">Current accessible counts</span>
                </div>
                <div class="card-body">
                    <div class="dash-vertical-bars" role="list" aria-label="Customer and sales count comparison">
                        @foreach($dashboardVisualizations['sales_comparison']['items'] as $item)
                            <div class="dash-vertical-item" role="listitem"
                                 aria-label="{{ $item['label'] }}: {{ number_format($item['value'], 0, ',', '.') }}">
                                <strong>{{ number_format($item['value'], 0, ',', '.') }}</strong>
                                <div class="dash-vertical-track" aria-hidden="true">
                                    <div class="dash-vertical-fill" style="height: {{ number_format($item['height'], 1, '.', '') }}%"></div>
                                </div>
                                <span>{{ $item['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="dash-chart-note">{{ $dashboardVisualizations['sales_comparison']['caption'] }} Bar heights are relative to the largest value shown.</p>
                </div>
            </section>
        @endif

        @if(isset($dashboardVisualizations['operations_comparison']))
            <section class="card dash-widget" data-dash-widget="operations_comparison" aria-labelledby="dash-operations-dot-title">
                <div class="card-head">
                    <h3 id="dash-operations-dot-title">Operational Snapshot</h3>
                    <span class="dash-section-subtitle">Comparative indicators</span>
                </div>
                <div class="card-body">
                    <div class="dash-operations-dots" role="list" aria-label="Operational indicator dot chart">
                        @foreach($dashboardVisualizations['operations_comparison']['items'] as $item)
                            <div class="dash-operations-dot-row" role="listitem"
                                 aria-label="{{ $item['label'] }}: {{ number_format($item['value'], 0, ',', '.') }}">
                                <div class="dash-operations-dot-heading">
                                    <span>{{ $item['label'] }}</span>
                                    <strong>{{ number_format($item['value'], 0, ',', '.') }}</strong>
                                </div>
                                <div class="dash-dot-track" aria-hidden="true">
                                    <div class="dash-dot-progress" style="width: {{ number_format($item['height'], 1, '.', '') }}%">
                                        <span class="dash-dot-marker"></span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="dash-chart-note">{{ $dashboardVisualizations['operations_comparison']['caption'] }} Dot positions are relative to the largest count displayed.</p>
                </div>
            </section>
        @endif

        @if(isset($dashboardVisualizations['workload_donut']))
            <section class="card dash-widget" data-dash-widget="workload_donut" aria-labelledby="dash-workload-donut-title">
                <div class="card-head">
                    <h3 id="dash-workload-donut-title">My Workload Composition</h3>
                    <span class="dash-section-subtitle">Only your assigned work</span>
                </div>
                <div class="card-body">
                    <div class="dash-workload-visual">
                        <div class="dash-workload-donut"
                             style="background: {{ $dashboardVisualizations['workload_donut']['gradient'] }}"
                             role="img"
                             aria-label="{{ number_format($dashboardVisualizations['workload_donut']['total'], 0, ',', '.') }} total personal assignments distributed across work types">
                            <div class="dash-workload-donut-center">
                                <strong>{{ number_format($dashboardVisualizations['workload_donut']['total'], 0, ',', '.') }}</strong>
                                <small>Assignments</small>
                            </div>
                        </div>
                        <div class="dash-workload-legend">
                            @foreach($dashboardVisualizations['workload_donut']['items'] as $item)
                                <div class="dash-workload-legend-item">
                                    <span class="dash-workload-legend-color" style="background-color: {{ $item['color'] }}" aria-hidden="true"></span>
                                    <span>{{ $item['label'] }}</span>
                                    <strong>{{ $item['count'] }} ({{ number_format($item['percent'], 1, ',', '.') }}%)</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <p class="dash-chart-note">{{ $dashboardVisualizations['workload_donut']['caption'] }}</p>
                </div>
            </section>
        @endif

        @if(isset($dashboardVisualizations['collection_gauge']))
            <section class="card dash-widget" data-dash-widget="collection_gauge" aria-labelledby="dash-collection-title">
                <div class="card-head">
                    <h3 id="dash-collection-title">Invoice Collection Rate</h3>
                    <span class="dash-section-subtitle">{{ $dashboardPeriod['label'] }}</span>
                </div>
                <div class="card-body">
                    <div class="dash-collection-visual">
                        <div class="dash-collection-gauge"
                             style="--dash-gauge-percent: {{ number_format($dashboardVisualizations['collection_gauge']['percent'], 1, '.', '') }}%"
                             role="img"
                             aria-label="{{ number_format($dashboardVisualizations['collection_gauge']['percent'], 1, ',', '.') }} percent of invoiced value paid">
                            <div class="dash-collection-gauge-center">
                                <strong>{{ number_format($dashboardVisualizations['collection_gauge']['percent'], 1, ',', '.') }}%</strong>
                                <small>Paid</small>
                            </div>
                        </div>
                        <div class="dash-collection-totals">
                            <div><small>Paid amount</small><strong>{{ $dashboardVisualizations['collection_gauge']['paid'] }}</strong></div>
                            <div><small>Total invoiced</small><strong>{{ $dashboardVisualizations['collection_gauge']['invoiced'] }}</strong></div>
                        </div>
                    </div>
                    <p class="dash-chart-note">{{ $dashboardVisualizations['collection_gauge']['caption'] }}</p>
                </div>
            </section>
        @endif

        @if(!empty($salesCards))
            <section class="card dash-widget" data-dash-widget="operational_overview" aria-labelledby="dash-overview-title">
                <div class="card-head"><h3 id="dash-overview-title">Operational Overview</h3></div>
                <div class="card-body">
                    <div class="dash-a763-sales" role="list" aria-label="Authorized operational indicators">
                        @foreach($salesCards as $sale)
                            <div class="dash-a763-metric" role="listitem">
                                <div class="dash-a763-metric-label">{{ $sale['label'] }}</div>
                                <strong class="dash-a763-metric-value">{{ $sale['value'] }}</strong>
                                <small class="dash-a763-metric-hint">{{ $sale['hint'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </div>

    {{-- =====================================================
         ANNOUNCEMENT SLIDER
    ====================================================== --}}

    <div class="dash-side-stack">

        <div
            class="card dash-announcements dash-widget"
            data-dash-widget="announcements"
            id="dashAnnouncementSlider"
            role="region"
            aria-roledescription="carousel"
            aria-label="Latest announcements"
            tabindex="0"
        >

            <div class="card-head dash-announcements-head">

                <h3>
                    Latest Announcements
                </h3>

                <a
                    href="{{ route('announcements.index') }}"
                    class="btn"
                >
                    View All →
                </a>

            </div>

            <div class="card-body dash-announcements-body">

                @if($latestAnnouncements->isEmpty())

                    <div class="empty">
                        No announcements have been published yet.
                    </div>

                @else

                    <div class="dash-slider-viewport">

                        <div class="dash-slider-track" id="dashSliderTrack">

                            @foreach($latestAnnouncements as $announcement)

                                @php
                                    $thumbnailUrl = null;

                                    if (
                                        $announcement->thumbnail_path
                                        && Storage::disk('public')->exists($announcement->thumbnail_path)
                                    ) {
                                        $thumbnailUrl = '/storage/' . ltrim($announcement->thumbnail_path, '/');
                                    }
                                @endphp

                                <a
                                    href="{{ route('announcements.show', $announcement) }}"
                                    class="dash-slide"
                                    role="group"
                                    aria-roledescription="slide"
                                    aria-label="{{ $loop->iteration }} of {{ $loop->count }}: {{ $announcement->title }}"
                                >

                                    <span class="dash-slide-media {{ $thumbnailUrl ? '' : 'is-placeholder' }}">
                                        @if($thumbnailUrl)
                                            <img
                                                src="{{ $thumbnailUrl }}"
                                                alt=""
                                                loading="lazy"
                                            >
                                        @else
                                            ▤
                                        @endif
                                    </span>

                                    <span class="dash-slide-content">

                                        <span class="dash-slide-meta">

                                            @if($announcement->is_pinned)
                                                <span class="dash-pinned">📌 Pinned</span>
                                            @endif

                                            @if($announcement->category)
                                                <span class="dash-category">{{ $announcement->category }}</span>
                                            @endif

                                            <span class="dash-date">
                                                {{ $announcement->published_at?->format('d M Y') ?? '' }}
                                            </span>

                                        </span>

                                        <strong class="dash-slide-title">
                                            {{ $announcement->title }}
                                        </strong>

                                    </span>

                                </a>

                            @endforeach

                        </div>

                    </div>

                    @if($latestAnnouncements->count() > 1)

                        <div class="dash-slider-controls">

                            <button
                                type="button"
                                class="dash-slider-arrow"
                                id="dashSliderPrev"
                                aria-label="Previous announcement"
                            >
                                ‹
                            </button>

                            <div class="dash-slider-dots">
                                @foreach($latestAnnouncements as $announcement)
                                    <button
                                        type="button"
                                        class="dash-slider-dot {{ $loop->first ? 'active' : '' }}"
                                        data-slide="{{ $loop->index }}"
                                        aria-label="Go to announcement {{ $loop->iteration }}"
                                    ></button>
                                @endforeach
                            </div>

                            <button
                                type="button"
                                class="dash-slider-arrow"
                                id="dashSliderNext"
                                aria-label="Next announcement"
                            >
                                ›
                            </button>

                        </div>

                    @endif

                @endif

            </div>

        </div>


    {{-- =====================================================
         RECENT ACTIVITIES
    ====================================================== --}}

    @if(isset($dashboardWidgetOptions['recent_activities']))
    <div class="card dash-recent-activities dash-widget" data-dash-widget="recent_activities">

        <div class="card-head">

            <h3>
                Recent Activities
            </h3>

        </div>

        <div class="card-body">

            @if($recentActivities->isEmpty())

                <div class="empty">
                    No recent activities.
                </div>

            @else

                <div class="list">

                    @foreach($recentActivities as $activity)

                        <div class="list-item">

                            <div>

                                <strong>
                                    {{ $activity->title ?? 'Activity' }}
                                </strong>

                                <small>
                                    {{ $activity->description ?? '' }}
                                </small>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        </div>

    </div>
    @endif

    </div>

</div>

<div id="dashAllSectionsHidden" class="card dash-all-hidden" hidden>
    All available dashboard sections are hidden. Use <strong>Customize Dashboard</strong> to show them again.
</div>

<style>
    .dash-announcements:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(43, 167, 160, .18);
    }

    .dash-announcements-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
    }

    .dash-announcements-head h3 {
        margin: 0;
    }

    .dash-side-stack {
        display: flex;
        flex-direction: column;
        gap: 16px;
        min-width: 0;
    }

    .dash-announcements-head .btn {
        flex-shrink: 0;
        white-space: nowrap;
    }

    .dash-announcements-body {
        padding-top: 14px;
        padding-bottom: 14px;
    }

    .dash-announcements-body .empty {
        padding: 18px 10px;
    }

    .dash-slider-viewport {
        overflow: hidden;
        border: 1px solid #e5e9f0;
        border-radius: 10px;
        background: #fff;
    }

    .dash-slider-track {
        display: flex;
        transition: transform .4s ease;
        will-change: transform;
    }

    .dash-slide {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 0 0 100%;
        min-width: 0;
        box-sizing: border-box;
        padding: 12px;
        color: inherit;
        text-decoration: none;
        transition: background .18s ease;
    }

    .dash-slide:hover {
        background: #f8fafc;
    }

    .dash-slide:focus-visible {
        outline: 2px solid #2ba7a0;
        outline-offset: -2px;
    }

    .dash-slide-media {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 76px;
        width: 76px;
        height: 56px;
        overflow: hidden;
        border-radius: 8px;
        background: #f1f5f9;
    }

    .dash-slide-media img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .dash-slide-media.is-placeholder {
        background: linear-gradient(135deg, #edf3fb, #e3f4f0);
        color: #2ba7a0;
        font-size: 24px;
    }

    .dash-slide-content {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    .dash-slide-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        font-size: 11px;
    }

    .dash-pinned {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 7px;
        border-radius: 5px;
        background: #fff4df;
        color: #986416;
        font-weight: 600;
    }

    .dash-category {
        max-width: 180px;
        padding: 3px 7px;
        overflow: hidden;
        border-radius: 5px;
        background: #eaf7f3;
        color: #167d70;
        font-weight: 600;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dash-date {
        color: #8a94a6;
    }

    .dash-slide-title {
        display: -webkit-box;
        overflow: hidden;
        color: #17284f;
        font-size: 13px;
        line-height: 1.45;
        overflow-wrap: anywhere;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    .dash-slide:hover .dash-slide-title {
        color: #2ba7a0;
    }

    .dash-slider-controls {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin-top: 12px;
    }

    .dash-slider-arrow {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        padding: 0 0 2px;
        border: 1px solid #d9dee8;
        border-radius: 50%;
        background: #fff;
        color: #17284f;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        transition: border-color .18s ease, color .18s ease;
    }

    .dash-slider-arrow:hover {
        border-color: #2ba7a0;
        color: #2ba7a0;
    }

    .dash-slider-dots {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .dash-slider-dot {
        width: 7px;
        height: 7px;
        padding: 0;
        border: 0;
        border-radius: 999px;
        background: #cfd6e2;
        cursor: pointer;
        transition: width .2s ease, background .2s ease;
    }

    .dash-slider-dot.active {
        width: 20px;
        background: #2ba7a0;
    }

    @media (prefers-reduced-motion: reduce) {
        .dash-slider-track {
            transition: none;
        }
    }
    /* A7.6.3: isolated sales KPI grid; announcement slider remains unchanged. */
    .dash-a763-sales { display:grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap:12px; }
    .dash-a763-metric { display:flex; flex-direction:column; gap:5px; min-width:0; padding:14px; border:1px solid #e5e9f0; border-radius:10px; background:#fbfcfe; }
    .dash-a763-metric-label { color:#64748b; font-size:12px; font-weight:600; }
    .dash-a763-metric-value { color:#17284f; font-size:20px; font-weight:700; overflow-wrap:anywhere; font-variant-numeric:tabular-nums; }
    .dash-a763-metric-hint { color:#7e899b; font-size:11px; line-height:1.5; }
    @media (max-width:640px) { .dash-a763-sales { grid-template-columns:1fr; } }

    /* D4 finance distribution: uses scoped, source-validated aggregate ratios. */
    .dash-finance-visual { margin-bottom:16px; padding:14px; border:1px solid #e5eaf2; background:#fbfcfe; border-radius:10px; }
    .dash-finance-visual-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:5px; margin-bottom:12px; }
    .dash-finance-visual-head strong { font-size:12px; color:#17284f; }
    .dash-finance-visual-head small { font-size:11px; color:#64748b; }
    .dash-finance-track { display:flex; height:12px; border-radius:99px; background:#e5e9f0; overflow:hidden; }
    .dash-finance-paid { display:block; height:100%; background:#14957e; }
    .dash-finance-outstanding { display:block; height:100%; background:#e9aa53; }
    .dash-finance-legend { display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px 16px; margin-top:12px; }
    .dash-finance-legend > div { display:flex; align-items:center; flex-wrap:wrap; gap:5px; color:#64748b; font-size:11px; }
    .dash-finance-legend strong { color:#17284f; font-size:11px; }
    .dash-finance-dot { width:8px; height:8px; border-radius:50%; display:inline-block; }
    .dash-finance-dot-paid { background:#14957e; }
    .dash-finance-dot-outstanding { background:#e9aa53; }
    .dash-finance-overdue { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:6px; margin-top:12px; padding-top:10px; border-top:1px solid #e5e9f0; color:#9c5925; font-size:11px; }
    .dash-finance-overdue strong { font-size:12px; }

    /* D4 Action Center: compact operational indicators; no new data fetches. */
    .dash-action-center { display:flex; flex-direction:column; gap:16px; }
    .dash-action-group + .dash-action-group { border-top:1px solid #e5e9f0; padding-top:16px; }
    .dash-action-group-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:10px; }
    .dash-action-group-head h4 { font-size:12px; color:#17284f; margin:0; }
    .dash-action-group-head small { font-size:11px; color:#64748b; }
    .dash-alert-list { display:flex; flex-direction:column; gap:9px; }
    .dash-alert-link { display:flex; align-items:center; gap:10px; padding:12px; border:1px solid #e5e9f0; background:#fcfdfe; border-radius:10px; text-decoration:none; color:#17284f; min-width:0; }
    .dash-alert-link:hover { border-color:#2ba7a0; background:#f6fbfa; }
    .dash-alert-link:focus-visible { outline:2px solid #2ba7a0; outline-offset:2px; }
    .dash-alert-indicator { flex:0 0 23px; width:23px; height:23px; display:grid; place-items:center; border-radius:50%; background:#fff1db; color:#99610b; font-weight:800; font-size:12px; }
    .dash-alert-urgent .dash-alert-indicator { background:#fff0ef; color:#b13e3e; }
    .dash-alert-content { display:flex; flex:1; flex-direction:column; gap:4px; min-width:0; }
    .dash-alert-content strong { font-size:12px; line-height:1.4; }
    .dash-alert-content small { color:#64748b; line-height:1.4; font-size:11px; }
    .dash-alert-value { flex:0 1 auto; min-width:0; color:#17284f; font-size:14px; font-weight:750; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .dash-alert-arrow { font-size:18px; color:#64748b; }
    @media (max-width:590px) {
        .dash-action-group-head { align-items:flex-start; flex-direction:column; gap:3px; }
        .dash-alert-link { flex-wrap:wrap; }
        .dash-alert-content { min-width:calc(100% - 45px); }
        .dash-alert-value { margin-left:33px; }
    }

    /* D3: concise, accessible task context without cross-module joins. */
    .dash-work-meta { display:flex; flex-wrap:wrap; gap:5px 12px; color:#76869a; }
    .dash-work-meta small { font-size:11px; line-height:1.5; }
    .dash-work-badges { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:6px; flex-shrink:0; }
    .dash-work-priority { border-radius:999px; padding:5px 9px; color:#90560d; background:#fff5e5; font-size:11px; white-space:nowrap; }
    @media (max-width:560px) { .dash-work-badges { justify-content:flex-start; } }

    /* D2: keep activity title and supporting description readable on separate lines. */
    .dash-recent-activities .list-item > div { min-width:0; }
    .dash-recent-activities .list-item strong { display:block; font-size:13px; line-height:1.5; overflow-wrap:anywhere; }
    .dash-recent-activities .list-item small { display:-webkit-box; margin-top:5px; line-height:1.5; color:#64748b; overflow:hidden; overflow-wrap:anywhere; -webkit-box-orient:vertical; -webkit-line-clamp:2; }
    /* D1 adaptive dashboard: contained styles; sidebar/layout remain unchanged. */
    .dash-adaptive-heading p { max-width: 700px; }
    .dash-kpi-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; }
    .dash-kpi-card { display:flex; flex-direction:column; align-items:flex-start; gap:7px; padding:18px; min-width:0; color:inherit; text-decoration:none; transition:border-color .18s, transform .18s; }
    .dash-kpi-card:hover { border-color:#2ba7a0; transform:translateY(-2px); }
    .dash-kpi-card:focus-visible,.dash-work-item:focus-visible,.dash-quick-link:focus-visible { outline:2px solid #2ba7a0; outline-offset:2px; }
    .dash-kpi-label { font-size:12px; font-weight:600; color:#64748b; }
    .dash-kpi-value { font-size:27px; font-weight:800; line-height:1.2; font-variant-numeric:tabular-nums; color:#182640; overflow-wrap:anywhere; }
    .dash-kpi-hint { font-size:11px; color:#198b72; }
    .dash-empty-metrics { padding:16px; color:#65768b; }
    .dash-layout { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(0,1fr); gap:16px; align-items:start; margin-top:16px; }
    .dash-primary-stack { display:flex; flex-direction:column; gap:16px; min-width:0; }
    .dash-section-subtitle { font-size:11px; color:#64748b; }
    .dash-work-item { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:13px 4px; border-bottom:1px solid #e5eaf2; color:inherit; text-decoration:none; }
    .dash-work-item:last-child { border-bottom:0; }
    .dash-work-item:hover { background:#f8fbfc; }
    .dash-work-main { display:flex; flex-direction:column; gap:4px; min-width:0; }
    .dash-work-main strong { color:#17284f; font-size:13px; overflow-wrap:anywhere; }
    .dash-work-main small { color:#76869a; font-size:11px; }
    .dash-work-status { border-radius:999px; padding:5px 9px; background:#edf5f5; color:#167e72; white-space:nowrap; font-size:11px; text-transform:capitalize; }
    .dash-quick-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .dash-quick-link { display:flex; justify-content:space-between; align-items:center; gap:8px; border:1px solid #e3e9f1; border-radius:9px; background:#fbfcfe; color:#17284f; text-decoration:none; font-size:12px; font-weight:600; padding:12px; }
    .dash-quick-link:hover { border-color:#2ba7a0; background:#f1fbf8; }
    @media (max-width:1190px) { .dash-kpi-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:950px) { .dash-layout { grid-template-columns:minmax(0,1fr); } }
    @media (max-width:560px) { .dash-kpi-grid,.dash-quick-grid { grid-template-columns:1fr; } .dash-work-item { align-items:flex-start; flex-direction:column; } .dash-kpi-value { font-size:24px; } }
    @media (prefers-reduced-motion:reduce) { .dash-kpi-card { transition:none; } }

    /* D6: Finance breakdown supports both genuine share-based representations. */
    .dash-finance-mode-controls { display:flex; gap:6px; margin-bottom:13px; }
    .dash-finance-mode-controls button { padding:6px 11px; border-radius:7px; background:#fff;
        border:1px solid #dce4ec; color:#64748b; font-size:11px; cursor:pointer; }
    .dash-finance-mode-controls button[aria-pressed="true"] { color:#0b796b; background:#eaf7f3; border-color:#77bbae; font-weight:700; }
    .dash-finance-mode-controls button:focus-visible { outline:2px solid #2ba7a0; outline-offset:2px; }
    .dash-finance-donut-view[hidden] { display:none !important; }
    .dash-finance-stacked-view[hidden] { display:none !important; }
    .dash-finance-donut-view { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:18px; padding:8px 0; }
    .dash-finance-donut { width:158px; height:158px; border-radius:50%; display:grid; place-items:center;
        background:conic-gradient(#14957e 0 var(--dash-paid-share), #e9aa53 var(--dash-paid-share) 100%);
        position:relative; flex:0 0 auto; }
    .dash-finance-donut::before { content:''; background:#fff; border-radius:50%; position:absolute; inset:23px; }
    .dash-finance-donut-center { position:relative; z-index:1; display:flex; flex-direction:column; align-items:center; gap:5px; text-align:center; }
    .dash-finance-donut-center small { font-size:10px; color:#64748b; }
    .dash-finance-donut-center strong { font-size:12px; color:#17284f; overflow-wrap:anywhere; }
    .dash-finance-donut-legend { display:flex; flex-direction:column; gap:13px; }
    .dash-finance-donut-legend > div { display:flex; align-items:center; gap:7px; color:#52617a; font-size:12px; }

    /* D6: Account-specific, browser-local dashboard customization. */
    .dash-widget[hidden], .dash-customize-panel[hidden], .dash-count-group[hidden], .dash-all-hidden[hidden] {
        display:none !important;
    }
    .dash-head-controls { display:flex; align-items:flex-end; justify-content:flex-end; gap:10px; flex-wrap:wrap; }
    .dash-period-form { display:flex; align-items:flex-end; gap:7px; flex-wrap:wrap; }
    .dash-period-form label { font-size:11px; font-weight:600; color:#64748b; align-self:center; }
    .dash-period-form select,.dash-chart-selector-label select {
        background:#fff; color:#17284f; border:1px solid #d7e1eb; padding:9px 10px;
        border-radius:9px; font:inherit; font-size:12px; min-height:36px;
    }
    .dash-head-button { min-height:36px; padding:8px 13px; background:#fff; border:1px solid #d7e1eb;
        border-radius:9px; color:#17284f; cursor:pointer; font:inherit; font-size:12px; font-weight:650; }
    .dash-head-button:hover,.dash-head-button:focus-visible { border-color:#2ba7a0; background:#f3fbf9; }
    .dash-customize-toggle { background:#172b50; color:#fff; border-color:#172b50; }
    .dash-customize-toggle:hover,.dash-customize-toggle:focus-visible { background:#23436b; color:#fff; }
    .dash-customize-panel { margin:0 0 18px; padding:17px; border:1px solid #d9e5ed; background:#fff;
        border-radius:12px; box-shadow:0 8px 24px rgba(23,40,79,.05); }
    .dash-customize-intro { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:14px; }
    .dash-customize-intro strong { color:#17284f; font-size:13px; }
    .dash-customize-intro p { color:#64748b; font-size:11px; margin:5px 0 0; }
    .dash-customize-tools { display:flex; flex-wrap:wrap; gap:6px; }
    .dash-customize-tools button { border:1px solid #d9e2eb; padding:7px 10px; border-radius:8px; background:#f9fbfd;
        font-size:11px; color:#17284f; cursor:pointer; }
    .dash-customize-tools button:hover { border-color:#2ba7a0; }
    .dash-customize-choices { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
    .dash-widget-choice { display:flex; align-items:center; gap:10px; min-width:0; cursor:pointer;
        border:1px solid #e3eaf1; border-radius:9px; background:#fbfcfe; padding:10px; }
    .dash-widget-choice:focus-within { border-color:#2ba7a0; box-shadow:0 0 0 2px rgba(43,167,160,.12); }
    .dash-widget-choice input { accent-color:#168c79; width:16px; height:16px; flex:0 0 auto; }
    .dash-widget-choice span { display:flex; flex-direction:column; min-width:0; gap:3px; }
    .dash-widget-choice strong { font-size:12px; color:#17284f; }
    .dash-widget-choice small { font-size:10px; color:#64748b; line-height:1.4; }
    .dash-customize-feedback { font-size:11px; color:#238367; margin:11px 0 0; min-height:1.3em; }
    .dash-all-hidden { padding:20px; margin-top:14px; text-align:center; font-size:12px; color:#64748b; }
    .dash-chart-header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .dash-chart-selector-label { display:flex; align-items:center; gap:7px; color:#64748b; font-size:11px; }
    .dash-count-bar-list { display:flex; flex-direction:column; gap:15px; }
    .dash-count-row-label { display:flex; justify-content:space-between; gap:8px; font-size:12px; color:#51627d; margin-bottom:6px; }
    .dash-count-row-label strong { color:#17284f; font-variant-numeric:tabular-nums; }
    .dash-count-track { height:12px; background:#eaf0f4; border-radius:10px; overflow:hidden; }
    .dash-count-fill { height:100%; border-radius:10px; background:linear-gradient(90deg,#195684,#21a48d); }
    .dash-chart-note { font-size:11px; color:#7c8ca1; line-height:1.55; margin:14px 0 0; }
    .dash-layout.is-one-column { grid-template-columns:minmax(0,1fr); }
    .dash-layout.is-one-column .dash-primary-stack,
    .dash-layout.is-one-column .dash-side-stack { max-width:none; }
    .dash-head-button:focus-visible,.dash-period-form select:focus-visible,
    .dash-chart-selector-label select:focus-visible,.dash-customize-tools button:focus-visible {
        outline:2px solid #2ba7a0; outline-offset:2px;
    }
    @media(max-width:1150px) { .dash-customize-choices { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:760px) { .dash-customize-choices { grid-template-columns:1fr; } .dash-head-controls { justify-content:flex-start; } }
    @media(max-width:560px) {
        .dash-period-form { width:100%; }
        .dash-period-form select { flex:1; }
        .dash-customize-toggle { flex:1; }
        .dash-chart-header { align-items:flex-start; }
    }

    /* D7 — Fluid KPI cards and green interaction theme. The visual shell,
       sidebar, and existing CRM design tokens are otherwise left untouched. */
    .dash-adaptive-heading,.dash-customize-panel,.dash-flexible-layout { --green:#15966f; }
    .dash-kpi-grid {
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));
        grid-auto-flow:row;
        width:100%;
        min-width:0;
        gap:14px;
    }
    .dash-kpi-card { min-width:0; height:100%; box-sizing:border-box; }
    .dash-kpi-value { overflow-wrap:anywhere; }
    .dash-flexible-layout { display:flex; flex-direction:column; align-items:stretch; gap:16px; width:100%; min-width:0; margin-top:16px; }
    .dash-flexible-layout[hidden],.dash-layout[hidden] { display:none !important; }
    .dash-layout-band { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; width:100%; align-items:start; min-width:0; }
    .dash-layout-band.is-single { grid-template-columns:minmax(0,1fr); }
    .dash-fluid-column { display:flex; flex-direction:column; gap:16px; min-width:0; }
    .dash-fluid-column:empty { display:none; }
    .dash-flexible-layout > .dash-widget { width:100%; min-width:0; box-sizing:border-box; }
    .dash-fluid-column > .dash-widget { width:100%; min-width:0; box-sizing:border-box; }
    .dash-widget-choice { display:flex; flex-direction:column; gap:10px; align-items:stretch; }
    .dash-widget-choice-main { display:flex; align-items:center; gap:10px; cursor:pointer; width:100%; }
    .dash-widget-choice-main span { min-width:0; flex:1; }
    .dash-widget-placement-tools { display:flex; align-items:center; flex-wrap:wrap; gap:7px; padding-top:8px; border-top:1px solid #e8edf2; }
    .dash-placement-label { font-size:11px; color:#64748b; }
    .dash-widget-placement {
        min-width:92px; flex:1; min-height:32px; border:1px solid #d7e1eb; border-radius:7px;
        padding:5px 8px; font:inherit; font-size:11px; color:#17284f; background:#fff;
    }
    .dash-widget-move {
        width:32px; height:32px; border:1px solid #cadfd6; border-radius:7px;
        background:#eaf7f1; color:#117953; cursor:pointer; font-size:16px; font-weight:700;
    }
    .dash-widget-move:hover { background:var(--green); border-color:var(--green); color:#fff; }
    .dash-widget-move:focus-visible,.dash-widget-placement:focus-visible {
        outline:2px solid var(--green); outline-offset:2px;
    }
    .dash-head-button,.dash-customize-toggle,.dash-customize-tools button,
    .dash-finance-mode-controls button[aria-pressed="true"] {
        background:var(--green); border-color:var(--green); color:#fff;
    }
    .dash-head-button:hover,.dash-head-button:focus-visible,
    .dash-customize-toggle:hover,.dash-customize-toggle:focus-visible,
    .dash-customize-tools button:hover {
        background:#107b59; border-color:#107b59; color:#fff;
    }
    .dash-customize-panel { --green:#15966f; }
    .dash-widget-checkbox { accent-color:var(--green); }
    .dash-customize-tools button { font-weight:650; }
    .dash-count-fill { background:var(--green); }
    .dash-announcements-head .btn { background:var(--green, #15966f); border-color:var(--green, #15966f); color:#fff; }
    .dash-announcements-head .btn:hover { background:#107b59; border-color:#107b59; color:#fff; }

    /* New read-only, permission-scoped sections */
    .dash-workload-list,.dash-module-list,.dash-library-grid { display:grid; gap:9px; }
    .dash-module-list { grid-template-columns:repeat(auto-fit,minmax(min(100%,175px),1fr)); }
    .dash-library-grid { grid-template-columns:repeat(auto-fit,minmax(min(100%,185px),1fr)); }
    .dash-workload-item,.dash-module-link,.dash-library-item {
        min-width:0; display:flex; justify-content:space-between; align-items:center; gap:10px;
        text-decoration:none; color:#17284f; border:1px solid #e3eaf1;
        border-radius:9px; background:#fbfcfe; padding:12px; font-size:12px;
    }
    .dash-workload-item:hover,.dash-module-link:hover,.dash-library-item:hover {
        border-color:var(--green,#15966f); background:#f3fbf6;
    }
    .dash-workload-item:focus-visible,.dash-module-link:focus-visible,.dash-library-item:focus-visible {
        outline:2px solid var(--green,#15966f); outline-offset:2px;
    }
    .dash-workload-item strong,.dash-library-item strong { color:#17284f; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
    .dash-module-link span { color:var(--green,#15966f); font-size:16px; }
    .dash-library-item { flex-direction:column; align-items:flex-start; }
    .dash-library-item strong { font-size:19px; }
    .dash-secondary-note { color:#7b899a; font-size:11px; margin:12px 0 0; line-height:1.5; }

    @media (max-width:970px) {
        .dash-layout-band,.dash-layout-band.is-single { grid-template-columns:minmax(0,1fr); }
        .dash-flexible-layout { gap:12px; }
        .dash-fluid-column { gap:12px; }
        .dash-kpi-grid { grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr)); }
    }
    @media (max-width:560px) {
        .dash-kpi-grid { grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr)); }
        .dash-widget-placement-tools { gap:5px; }
        .dash-widget-choice { padding:10px; }
        .dash-head-controls { width:100%; }
    }

    /* D8: Four read-only, permission-scoped visualizations. No chart library. */
    .dash-vertical-bars {
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(min(100%,115px),1fr));
        min-height:230px;
        align-items:end;
        gap:16px;
        width:100%;
    }
    .dash-vertical-item {
        display:flex;
        flex-direction:column;
        gap:7px;
        align-items:center;
        min-width:0;
        text-align:center;
        color:#62718a;
        font-size:11px;
    }
    .dash-vertical-item > strong {
        color:#17284f;
        font-size:14px;
        font-weight:750;
        font-variant-numeric:tabular-nums;
    }
    .dash-vertical-track {
        display:flex;
        align-items:flex-end;
        width:min(100%,92px);
        height:154px;
        padding:0;
        background:#edf3f3;
        border-radius:9px 9px 5px 5px;
        overflow:hidden;
    }
    .dash-vertical-fill {
        display:block;
        width:100%;
        min-height:0;
        background:linear-gradient(180deg,#32ad8a,var(--green,#15966f));
        border-radius:9px 9px 3px 3px;
        transition:height .25s ease;
    }
    .dash-vertical-item > span {
        line-height:1.45;
        min-height:31px;
        overflow-wrap:anywhere;
    }

    .dash-operations-dots {
        display:flex;
        flex-direction:column;
        gap:17px;
        padding:4px 0 5px;
    }
    .dash-operations-dot-row { min-width:0; }
    .dash-operations-dot-heading {
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:7px;
        margin-bottom:9px;
        color:#65768b;
        font-size:12px;
    }
    .dash-operations-dot-heading strong {
        color:#17284f;
        font-variant-numeric:tabular-nums;
    }
    .dash-dot-track {
        height:5px;
        background:#e8eff0;
        border-radius:999px;
        position:relative;
        margin:0 9px;
    }
    .dash-dot-progress {
        height:100%;
        border-radius:999px;
        background:rgba(21,150,111,.24);
        position:relative;
        max-width:100%;
    }
    .dash-dot-marker {
        position:absolute;
        right:-6px;
        top:50%;
        width:13px;
        height:13px;
        transform:translateY(-50%);
        border:3px solid white;
        background:var(--green,#15966f);
        border-radius:50%;
        box-shadow:0 0 0 1px rgba(21,150,111,.35);
        box-sizing:border-box;
    }

    .dash-workload-visual,.dash-collection-visual {
        display:flex;
        align-items:center;
        gap:22px;
        justify-content:center;
        flex-wrap:wrap;
        padding:5px 0 6px;
        min-width:0;
    }
    .dash-workload-donut,.dash-collection-gauge {
        flex:0 0 auto;
        width:172px;
        height:172px;
        border-radius:50%;
        display:grid;
        place-items:center;
        position:relative;
        max-width:100%;
    }
    .dash-workload-donut::before,.dash-collection-gauge::before {
        content:'';
        position:absolute;
        inset:27px;
        border-radius:50%;
        background:#fff;
    }
    .dash-workload-donut-center,.dash-collection-gauge-center {
        position:relative;
        z-index:1;
        display:flex;
        flex-direction:column;
        gap:4px;
        align-items:center;
        text-align:center;
    }
    .dash-workload-donut-center strong,.dash-collection-gauge-center strong {
        font-size:27px;
        color:#17284f;
        line-height:1.1;
        font-weight:800;
        font-variant-numeric:tabular-nums;
    }
    .dash-workload-donut-center small,.dash-collection-gauge-center small {
        color:#72829a;
        font-size:11px;
    }
    .dash-workload-legend {
        display:flex;
        flex:1 1 190px;
        flex-direction:column;
        gap:9px;
        min-width:0;
    }
    .dash-workload-legend-item {
        display:grid;
        grid-template-columns:10px minmax(0,1fr) auto;
        align-items:center;
        gap:8px;
        font-size:11px;
        color:#62718a;
    }
    .dash-workload-legend-item strong {
        color:#17284f;
        font-variant-numeric:tabular-nums;
        font-size:11px;
        white-space:nowrap;
    }
    .dash-workload-legend-color {
        width:10px;
        height:10px;
        border-radius:50%;
    }

    .dash-collection-gauge {
        background:conic-gradient(
            var(--green,#15966f) 0 var(--dash-gauge-percent),
            #e2e9ef var(--dash-gauge-percent) 100%
        );
    }
    .dash-collection-totals {
        flex:1 1 170px;
        display:flex;
        flex-direction:column;
        min-width:0;
        gap:10px;
    }
    .dash-collection-totals > div {
        display:flex;
        flex-direction:column;
        gap:5px;
        border:1px solid #e4eaf0;
        border-radius:9px;
        padding:11px;
        background:#f9fbfc;
    }
    .dash-collection-totals small {
        font-size:11px;
        color:#72829a;
    }
    .dash-collection-totals strong {
        font-size:15px;
        color:#17284f;
        font-variant-numeric:tabular-nums;
        overflow-wrap:anywhere;
    }
    @media(max-width:580px) {
        .dash-vertical-bars { grid-template-columns:repeat(auto-fit,minmax(min(100%,95px),1fr)); gap:10px; }
        .dash-vertical-track { height:136px; }
        .dash-workload-visual,.dash-collection-visual { gap:15px; }
        .dash-workload-donut,.dash-collection-gauge { width:148px; height:148px; }
        .dash-workload-donut::before,.dash-collection-gauge::before { inset:24px; }
    }
    @media(prefers-reduced-motion:reduce) {
        .dash-vertical-fill { transition:none; }
    }
    /* D9 — Compact recommended layout guidance. */
    .dash-recommended-label { display:inline-flex; align-items:center; align-self:flex-start;
        font-size:10px; font-weight:700; color:#15966f; line-height:1.35; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const slider = document.getElementById('dashAnnouncementSlider');
    const track = document.getElementById('dashSliderTrack');

    if (!slider || !track) {
        return;
    }

    const slides = Array.from(track.children);
    const total = slides.length;

    if (total < 2) {
        return;
    }

    const dots = Array.from(slider.querySelectorAll('.dash-slider-dot'));
    const AUTOPLAY_MS = 5000;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let current = 0;
    let timer = null;
    let startX = null;
    let deltaX = 0;

    function goTo(index) {
        current = (index + total) % total;

        track.style.transform = 'translateX(-' + (current * 100) + '%)';

        dots.forEach(function (dot, position) {
            dot.classList.toggle('active', position === current);
        });

        slides.forEach(function (slide, position) {
            slide.tabIndex = position === current ? 0 : -1;
            slide.setAttribute('aria-hidden', position === current ? 'false' : 'true');
        });
    }

    function stop() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    function start() {
        stop();

        if (reduceMotion) {
            return;
        }

        timer = setInterval(function () {
            goTo(current + 1);
        }, AUTOPLAY_MS);
    }

    document.getElementById('dashSliderPrev').addEventListener('click', function () {
        goTo(current - 1);
        start();
    });

    document.getElementById('dashSliderNext').addEventListener('click', function () {
        goTo(current + 1);
        start();
    });

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            goTo(Number(dot.dataset.slide));
            start();
        });
    });

    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', start);

    slider.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') {
            goTo(current - 1);
        } else if (event.key === 'ArrowRight') {
            goTo(current + 1);
        }
    });

    slider.addEventListener('touchstart', function (event) {
        startX = event.touches[0].clientX;
        deltaX = 0;
        stop();
    }, { passive: true });

    slider.addEventListener('touchmove', function (event) {
        if (startX !== null) {
            deltaX = event.touches[0].clientX - startX;
        }
    }, { passive: true });

    slider.addEventListener('touchend', function () {
        if (Math.abs(deltaX) > 50) {
            goTo(deltaX < 0 ? current + 1 : current - 1);
        }

        startX = null;
        deltaX = 0;
        start();
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });

    goTo(0);
    start();
});
</script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    // D7 keeps the D6 storage key and the previously saved visibility choices.
    // The server exclusively defines eligible widgets; this client script
    // may arrange them but can never reveal unauthorized source data.
    const toggle = document.getElementById('dashCustomizeToggle');
    const panel = document.getElementById('dashCustomizePanel');
    const feedback = document.getElementById('dashCustomizeFeedback');
    const choiceArea = document.querySelector('.dash-customize-choices');
    const checkboxes = Array.from(document.querySelectorAll('.dash-widget-checkbox'));
    const targets = new Map(Array.from(document.querySelectorAll('[data-dash-widget]'))
        .map(function (node) { return [node.dataset.dashWidget, node]; }));
    const available = new Set(checkboxes.map(function (input) { return input.value; }));
    const defaults = new Set(checkboxes.filter(function (input) {
        return input.dataset.defaultVisible === '1';
    }).map(function (input) { return input.value; }));
    const defaultOrder = checkboxes.map(function (input) { return input.value; });
    const storageKey = 'crm.dashboard.widgets.v1:' + @json(hash('sha256', (string) auth()->id()));

    let stored = null;
    try {
        const raw = window.localStorage.getItem(storageKey);
        const parsed = raw ? JSON.parse(raw) : null;
        if (parsed && Array.isArray(parsed.visible) && Array.isArray(parsed.known)) {
            stored = parsed;
        }
    } catch (_) {
        // Works during this page view when browser storage is blocked.
    }

    const known = new Set(stored ? stored.known.filter(function (id) {
        return typeof id === 'string';
    }) : []);
    const visible = new Set(stored ? stored.visible.filter(function (id) {
        return typeof id === 'string';
    }) : []);
    available.forEach(function (id) {
        if (!known.has(id) && defaults.has(id)) visible.add(id);
        known.add(id);
    });

    const allowedPositions = new Set(['auto', 'left', 'right', 'full']);
    const positions = {};
    const storedPositions = (stored && stored.positions && typeof stored.positions === 'object' && !Array.isArray(stored.positions))
        ? stored.positions : {};
    available.forEach(function (id) {
        const storedPosition = storedPositions[id];
        positions[id] = allowedPositions.has(storedPosition)
            ? storedPosition : (id === 'kpi_cards' ? 'full' : 'auto');
    });

    const savedOrder = (stored && Array.isArray(stored.order)) ? stored.order : [];
    const order = [];
    savedOrder.concat(defaultOrder).forEach(function (id) {
        if (typeof id === 'string' && available.has(id) && !order.includes(id)) {
            order.push(id);
        }
    });

    const groupSelect = document.getElementById('dashChartCategory');
    const chartGroups = Array.from(document.querySelectorAll('[data-count-group]'));
    let financeMode = (stored && stored.financeMode === 'donut') ? 'donut' : 'stacked';
    let chosenGroup = (stored && typeof stored.chartGroup === 'string') ? stored.chartGroup : '';
    if (groupSelect && Array.from(groupSelect.options).some(function (option) {
        return option.value === chosenGroup;
    })) groupSelect.value = chosenGroup;
    if (groupSelect) chosenGroup = groupSelect.value;

    const flexible = document.getElementById('dashFlexibleLayout');
    const legacy = document.querySelector('.dash-layout');
    const compactViewport = window.matchMedia('(max-width: 970px)');
    let previousCompact = compactViewport.matches;
    let resizeTask = null;

    function save() {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify({
                known: Array.from(known),
                visible: Array.from(visible),
                chartGroup: chosenGroup,
                financeMode: financeMode,
                order: order.slice(),
                positions: positions
            }));
            if (feedback) feedback.textContent = 'Dashboard layout saved for this account in this browser.';
        } catch (_) {
            if (feedback) feedback.textContent = 'Layout updated; browser storage is unavailable.';
        }
    }

    function renderFinance() {
        const stacked = document.querySelector('.dash-finance-stacked-view');
        const donut = document.querySelector('.dash-finance-donut-view');
        if (!stacked || !donut) return;
        stacked.hidden = financeMode !== 'stacked';
        donut.hidden = financeMode !== 'donut';
        const stackedButton = document.getElementById('dashFinanceStackedBtn');
        const donutButton = document.getElementById('dashFinanceDonutBtn');
        if (stackedButton) stackedButton.setAttribute('aria-pressed', financeMode === 'stacked' ? 'true' : 'false');
        if (donutButton) donutButton.setAttribute('aria-pressed', financeMode === 'donut' ? 'true' : 'false');
    }

    function makeBand() {
        const band = document.createElement('div');
        band.className = 'dash-layout-band';
        const left = document.createElement('div');
        left.className = 'dash-fluid-column';
        const right = document.createElement('div');
        right.className = 'dash-fluid-column';
        band.append(left, right);
        flexible.appendChild(band);
        return {band:band, left:left, right:right};
    }

    function mountFlexibleLayout() {
        if (!flexible) return;
        // Keep actual widget nodes, event listeners and live carousel state.
        // No client-provided identifier is used to generate HTML or a route.
        flexible.replaceChildren();
        flexible.hidden = false;
        let activeBand = null;
        const narrow = compactViewport.matches;
        order.forEach(function (id) {
            const widget = targets.get(id);
            if (!widget || !visible.has(id)) return;
            widget.hidden = false;
            const position = positions[id] || 'auto';

            if (position === 'full') {
                activeBand = null;
                flexible.appendChild(widget);
                return;
            }
            if (narrow) {
                // Preserve the user's exact ordering on small screens.
                activeBand = null;
                flexible.appendChild(widget);
                return;
            }

            if (!activeBand) activeBand = makeBand();
            let column;
            if (position === 'left') column = activeBand.left;
            else if (position === 'right') column = activeBand.right;
            else {
                // Auto placement chooses the shortest current column, so
                // a long panel does not strand the opposite side empty.
                column = activeBand.left.offsetHeight <= activeBand.right.offsetHeight
                    ? activeBand.left : activeBand.right;
            }
            column.appendChild(widget);
        });
        Array.from(flexible.children).forEach(function (node) {
            if (!node.classList.contains('dash-layout-band')) return;
            const columns = node.querySelectorAll('.dash-fluid-column');
            if (columns.length === 2 && (!columns[0].children.length || !columns[1].children.length)) {
                node.classList.add('is-single');
            }
        });
        // Old stacks are only fallback markup for JavaScript-disabled clients.
        if (legacy) legacy.hidden = true;
    }

    function renderChoices() {
        if (choiceArea) {
            order.forEach(function (id) {
                const element = Array.from(choiceArea.children).find(function (node) {
                    return node.dataset.choiceId === id;
                });
                if (element) choiceArea.appendChild(element);
            });
        }
        checkboxes.forEach(function (input) {
            input.checked = visible.has(input.value);
        });
        document.querySelectorAll('.dash-widget-placement').forEach(function (select) {
            select.value = positions[select.dataset.widgetId] || 'auto';
        });
        document.querySelectorAll('.dash-widget-move').forEach(function (button) {
            const index = order.indexOf(button.dataset.widgetId);
            button.disabled = Number(button.dataset.move) < 0 ? index <= 0 : index >= order.length - 1;
        });
    }

    function render() {
        renderFinance();
        targets.forEach(function (widget, id) {
            widget.hidden = !visible.has(id);
        });
        renderChoices();
        mountFlexibleLayout();
        const empty = document.getElementById('dashAllSectionsHidden');
        if (empty) {
            empty.hidden = !Array.from(targets.values()).every(function (node) {
                return node.hidden;
            });
        }
        if (groupSelect) {
            chartGroups.forEach(function (node) {
                node.hidden = node.dataset.countGroup !== groupSelect.value;
            });
        }
    }

    if (toggle && panel) {
        toggle.addEventListener('click', function () {
            panel.hidden = !panel.hidden;
            toggle.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
            if (!panel.hidden && checkboxes.length) checkboxes[0].focus();
        });
    }

    checkboxes.forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.checked) visible.add(input.value);
            else visible.delete(input.value);
            render();
            save();
        });
    });

    document.querySelectorAll('.dash-widget-placement').forEach(function (select) {
        select.addEventListener('change', function () {
            const id = select.dataset.widgetId;
            if (!available.has(id) || !allowedPositions.has(select.value)) return;
            positions[id] = select.value;
            render();
            save();
        });
    });

    document.querySelectorAll('.dash-widget-move').forEach(function (button) {
        button.addEventListener('click', function () {
            const id = button.dataset.widgetId;
            const current = order.indexOf(id);
            const target = current + Number(button.dataset.move);
            if (current < 0 || target < 0 || target >= order.length) return;
            [order[current], order[target]] = [order[target], order[current]];
            render();
            save();
            // Restore keyboard focus after moving the customize row.
            button.focus();
        });
    });

    [
        ['dashWidgetShowAll', function () { available.forEach(function (id) { visible.add(id); }); }],
        ['dashWidgetHideAll', function () { available.forEach(function (id) { visible.delete(id); }); }],
        ['dashWidgetReset', function () {
            available.forEach(function (id) { visible.delete(id); });
            defaults.forEach(function (id) { visible.add(id); });
            order.splice(0, order.length, ...defaultOrder);
            available.forEach(function (id) {
                positions[id] = id === 'kpi_cards' ? 'full' : 'auto';
            });
        }]
    ].forEach(function (entry) {
        const button = document.getElementById(entry[0]);
        if (button) button.addEventListener('click', function () {
            entry[1]();
            render();
            save();
        });
    });

    if (groupSelect) {
        groupSelect.addEventListener('change', function () {
            chosenGroup = groupSelect.value;
            render();
            save();
        });
    }

    [['dashFinanceStackedBtn', 'stacked'], ['dashFinanceDonutBtn', 'donut']].forEach(function (entry) {
        const button = document.getElementById(entry[0]);
        if (button) button.addEventListener('click', function () {
            financeMode = entry[1];
            renderFinance();
            save();
        });
    });

    // Reflow when width changes enough to alter column heights or the mobile
    // breakpoint. Avoid duplicate widgets or losing hidden section preferences.
    window.addEventListener('resize', function () {
        if (resizeTask) window.clearTimeout(resizeTask);
        resizeTask = window.setTimeout(function () {
            previousCompact = compactViewport.matches;
            mountFlexibleLayout();
        }, 150);
    });
    render();
});
</script>

@endsection