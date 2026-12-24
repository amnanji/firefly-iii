@extends('layout.v3.session')
@section('content')

    @php
        $hasPeriods = is_countable($periods) && count($periods) > 0;
        // Keep the dates in the tab links only when the address has them, so the period picker still works.
        // The route hands these over as date objects; the address needs plain days.
        $dates      = collect(['start_date', 'end_date'])->map(fn ($key) => request()->route($key)?->format('Y-m-d'))->filter()->values()->all();
        // "Show all" and the create form know "transfer", and the create form has no "all".
        $createType = match ($objectType) {
            'transfers' => 'transfer',
            'all'       => 'withdrawal',
            default     => $objectType,
        };
    @endphp
    <div class="bf-tx-filter">
        <nav class="bf-tx-segments" aria-label="{{ __('firefly.bf_show') }}">
            @foreach(['all' => 'bf_tab_all', 'withdrawal' => 'bf_tab_spending', 'deposit' => 'bf_tab_income', 'transfers' => 'bf_tab_transfers'] as $type => $label)
                @php $current = $type === $objectType || ('transfers' === $type && 'transfer' === $objectType); @endphp
                <a href="{{ $hasPeriods ? route('transactions.index', [$type, ...$dates]) : route('transactions.index.all', ['transfers' === $type ? 'transfer' : $type]) }}"
                   @if($current) class="active" aria-current="page" @endif>{{ __('firefly.'.$label) }}</a>
            @endforeach
        </nav>
        <div class="bf-tx-summary">
            <span class="bf-tx-count">{{ trans_choice('firefly.bf_transaction_count', $groups->total()) }}</span>
            <a href="{{ route('transactions.create', [$createType]) }}" class="btn btn-sm btn-outline-success">
                <span class="bi bi-plus-circle" aria-hidden="true"></span> {{ __('firefly.create_new_transaction') }}
            </a>
        </div>
    </div>

    {{-- list with journals --}}
    <div class="card mb-3">
        <div class="card-body p-0">
            <x-lists.groups-large :groups="$groups" :account="null" :show-category="true" :show-budget="true" />
        </div>
        <div class="card-footer">
            {{-- links for other views --}}
            <span class="bi bi-calendar"></span>
            @if($hasPeriods)
                <a href="{{ route('transactions.index.all', [$objectType]) }}">{{ __('firefly.show_all_no_filter') }}</a>
            @else
                <a href="{{ route('transactions.index', [$objectType]) }}">{{ __('firefly.show_the_current_period_and_overview') }}</a>
            @endif
        </div>
    </div>

    @if(is_countable($periods) && count($periods) > 0)
        <div class="row">
            {{-- for withdrawals, deposits and transfers --}}
            <div class="col-lg-4 col-md-6 col-12">
                <div class="card mb-2">
                    <div class="card-header">
                        <h3 class="card-title">{{ __('firefly.categories') }}</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="category_chart" class="medium-chart" height="250"></canvas>
                    </div>
                </div>
            </div>
            {{-- only for withdrawals --}}
            @if('withdrawal' === $objectType)
                <div class="col-lg-4 col-md-6 col-12">
                    <div class="card mb-2">
                        <div class="card-header">
                            <h3 class="card-title">{{ __('firefly.budgets') }}</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="budget_chart" class="medium-chart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            @endif
            @if('withdrawal' !== $objectType)
                <div class="col-lg-4 col-md-6 col-12">
                    <div class="card mb-2">
                        <div class="card-header with-border">
                            <h3 class="card-title">{{ __('firefly.all_source_accounts') }}</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="source_chart" class="medium-chart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            @endif
            {{-- for all --}}
            <div class="col-lg-4 col-md-6 col-12">
                <div class="card mb-2">
                    <div class="card-header with-border">
                        <h3 class="card-title">{{ __('firefly.all_destination_accounts') }}</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="destination_chart" class="medium-chart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- earlier periods --}}
    @if($hasPeriods)
        <div class="bf-tx-periods">
            <x-lists.periods :periods="$periods" />
        </div>
    @endif

@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
    {{--  required for groups.twig --}}
     <script nonce="{{ $JS_NONCE }}">
        var showAll = @if(is_countable($periods) && count($periods) > 0) false @else true @endif;
        var categoryChartUrl = '{{ route('chart.transactions.categories', [$objectType, $start->format('Y-m-d'), $end->format('Y-m-d')]) }}';
        var budgetChartUrl = '{{ route('chart.transactions.budgets', [$start->format('Y-m-d'), $end->format('Y-m-d')]) }}';
        var destinationChartUrl = '{{ route('chart.transactions.destinationAccounts', [$objectType, $start->format('Y-m-d'), $end->format('Y-m-d')]) }}';
        var sourceChartUrl = '{{ route('chart.transactions.sourceAccounts', [$objectType, $start->format('Y-m-d'), $end->format('Y-m-d')]) }}';

    </script>
     <script src="v1/js/lib/Chart.bundle.min.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/lib/chartjs-plugin-annotation.min.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/charts.defaults.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/charts.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>

     <script src="v1/js/ff/transactions/index.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>

@endsection
