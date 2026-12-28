@extends('layout.v3.session')
@section('content')
    @php
        $text = [];
        foreach ([
            'this_month', 'net_worth', 'accounts', 'budgets', 'subscriptions', 'cash_flow', 'where_it_went', 'money_flow', 'piggy_banks', 'paid_to', 'received_from', 'recent',
            'left_days', 'left_period', 'left_past', 'over_budget', 'spent_period', 'budget_used', 'budget_used_today', 'set_budget', 'see_budgets', 'amount_earned', 'income', 'spent', 'also', 'amount_spent',
            'amount_left', 'over_by', 'all_spent', 'per_day', 'budget_key', 'no_budgets',
            'no_accounts', 'kind_default', 'kind_shared', 'kind_savings', 'kind_card', 'kind_cash', 'kind_liability', 'worth_chart', 'change_1m', 'change_3m', 'change_1y',
            'no_category', 'no_spending', 'no_income', 'no_cash_flow', 'money_in', 'money_out', 'cash_flow_key', 'other_spending', 'kept', 'overspent', 'flow_chart', 'flow_key',
            'no_subscriptions', 'paid_of', 'to_go', 'goals', 'no_piggy_banks', 'no_date', 'reached', 'target_date', 'per_month', 'all_accounts', 'no_transactions', 'load_failed',
        ] as $key) {
            $text[$key] = (string) __('firefly.bf_'.$key);
        }
        $config = [
            'start'    => $start->format('Y-m-d'),
            'end'      => $end->format('Y-m-d'),
            'today'    => $today->format('Y-m-d'),
            'primary'  => $primaryCurrency->code,
            'accounts' => $accounts,
            'text'     => $text,
        ];
    @endphp

    <div x-data="index">
        <div id="bf-dashboard" data-config="{{ json_encode($config) }}">
            <div class="bf-grid">
                @foreach ([
                    // name, width in twelfths, element id the intro tour points at
                    ['this-month', 12, 'box_out_holder'],
                    ['net-worth', 8, 'accounts-chart'],
                    ['accounts', 4, null],
                    ['budgets', 8, null],
                    ['subscriptions', 4, null],
                    ['cash-flow', 8, null],
                    ['where-it-went', 4, null],
                    ['money-flow', 8, null],
                    ['piggy-banks', 4, null],
                    ['paid-to', 6, null],
                    ['received-from', 6, null],
                    ['recent', 12, 'all_transactions'],
                ] as [$card, $width, $anchor])
                    @if ('subscriptions' !== $card || $billCount > 0)
                        <section class="card card-outline bf-card bf-span-{{ $width }}" data-card="{{ $card }}" @if($anchor) id="{{ $anchor }}" @endif>
                            <div class="card-header bf-head">
                                <h2 class="card-title">{{ $text[str_replace('-', '_', $card)] }}</h2>
                                <div class="bf-tools">
                                    @if ('this-month' === $card && $today->between($start, $end))
                                        <span class="bf-muted bf-small">{{ __('firefly.bf_day_of', ['day' => (int) $start->diffInDays($today) + 1, 'days' => (int) $start->diffInDays($end) + 1]) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="spinner-border spinner-border-sm" role="status">
                                    <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
                                </div>
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="modal fade" tabindex="-1" role="dialog" id="wizard_modal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">{{ __('firefly.advanced_options') }}</h4>
                    </div>
                    <div class="modal-body">
                        @foreach (array_filter([
                            'dashboard_account_chart' => __('firefly.bf_show_net_worth'),
                            'dashboard_budget_chart'  => __('firefly.bf_show_budgets'),
                            'dashboard_cash_flow'     => __('firefly.bf_show_cash_flow'),
                            'dashboard_spending'      => __('firefly.bf_show_spending'),
                            'dashboard_sankey_chart'  => __('firefly.bf_show_money_flow'),
                            'dashboard_piggy_banks'   => __('firefly.bf_show_piggy_banks'),
                            // only when there is a Subscriptions card to hide
                            'dashboard_subscriptions' => $billCount > 0 ? __('firefly.bf_show_subscriptions') : null,
                            'dashboard_paid_to'       => __('firefly.bf_show_paid_to'),
                            'dashboard_received_from' => __('firefly.bf_show_received_from'),
                        ]) as $name => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="{{ $name }}" checked>
                                <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{{ trans('firefly.close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    @vite(['js/pages/dashboard/better/index.js'])
@endsection
