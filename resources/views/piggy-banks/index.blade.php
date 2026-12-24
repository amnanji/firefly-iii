@extends('layout.v3.session')
@section('content')
    @if(0 === count($piggyBanks))
        <x-empty-page :route="route('piggy-banks.create')" type="piggies" object-type="default" />
    @endif
    @if(count($piggyBanks) > 0)
        {{-- what is put aside, and what is still to go towards the targets, per currency --}}
        @php
            $totals = [];
            foreach (collect($piggyBanks)->flatMap(fn (array $group) => array_values($group['sums'])) as $sum) {
                $totals[$sum['currency_id']] ??= ['symbol' => $sum['currency_symbol'], 'places' => $sum['currency_decimal_places'], 'saved' => '0', 'left' => '0'];
                $totals[$sum['currency_id']]['saved'] = bcadd($totals[$sum['currency_id']]['saved'], $sum['saved'], 12);
                $totals[$sum['currency_id']]['left']  = bcadd($totals[$sum['currency_id']]['left'], $sum['left_to_save'], 12);
            }
        @endphp
        <div class="bf-pg-summary">
            @foreach($totals as $total)
                <p>{!! __(1 === bccomp($total['left'], '0', 12) ? 'firefly.bf_piggy_summary' : 'firefly.bf_piggy_summary_saved', [
                    'saved' => format_amount_by_symbol($total['saved'], $total['symbol'], $total['places'], false),
                    'left'  => format_amount_by_symbol($total['left'], $total['symbol'], $total['places'], false),
                ]) !!}</p>
            @endforeach
        </div>
        <x-lists.piggy-banks :piggyBanks="$piggyBanks" />
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12">
                <div class="card mb-2">
                    <div class="card-header">
                        <h3 class="card-title">{{ __('firefly.account_status') }}</h3>
                    </div>
                    <div class="card-body p-0 bf-pg-box">
                        <table class="table table-hover bf-pg-accounts" id="accountStatus">
                            <thead>
                            <tr>
                                <th>{{ __('firefly.account') }}</th>
                                <th class="text-end">{{ __('firefly.balance') }}</th>
                                <th class="text-end">{{ __('firefly.left_for_piggy_banks') }}</th>
                                <th class="text-end">{{ __('firefly.sum_of_piggy_banks') }}</th>
                                <th class="text-end">{{ __('firefly.saved_so_far') }}</th>
                                <th class="text-end">{{ __('firefly.left_to_save') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($accounts as $id => $info)
                                <tr>
                                    <td class="bf-pg-account"><a href="{{ route('accounts.show', $id) }}" title="{{ $info['name'] }}">{{ $info['name'] }}</a></td>
                                    <td class="text-end">
                                        <span class="bf-pg-label">{{ __('firefly.balance') }}</span>
                                        {!! format_amount_by_symbol($info['current_balance'],$info['currency_symbol'],$info['currency_decimal_places']) !!}
                                    </td>
                                    <td class="text-end">
                                        <span class="bf-pg-label">{{ __('firefly.left_for_piggy_banks') }}</span>
                                        {!! format_amount_by_symbol($info['left'],$info['currency_symbol'],$info['currency_decimal_places']) !!}
                                    </td>
                                    <td class="text-end">
                                        <span class="bf-pg-label">{{ __('firefly.sum_of_piggy_banks') }}</span>
                                        {!! format_amount_by_symbol($info['target'],$info['currency_symbol'],$info['currency_decimal_places']) !!}
                                    </td>
                                    <td class="text-end">
                                        <span class="bf-pg-label">{{ __('firefly.saved_so_far') }}</span>
                                        {!! format_amount_by_symbol($info['saved'],$info['currency_symbol'],$info['currency_decimal_places']) !!}
                                    </td>
                                    <td class="text-end">
                                        <span class="bf-pg-label">{{ __('firefly.left_to_save') }}</span>
                                        {!! format_amount_by_symbol($info['to_save'],$info['currency_symbol'],$info['currency_decimal_places']) !!}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
    <script src="v1/js/lib/jquery-ui.min.js?v={{ $FF_BUILD_TIME }}" type="text/javascript" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/piggy-banks/index.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
