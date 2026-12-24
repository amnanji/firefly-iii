@php
    $useBalance = (bool) get_app_configuration('use_running_balance', true);
    $showMeta   = $showCategory || $showBudget;
    $columns    = 6 + ($showMeta ? 1 : 0) + ($useBalance ? 1 : 0);
    $day        = null;
@endphp
<div class="bf-tx-box">
<table class="table table-hover bf-tx-list">
    <thead>
    <tr class="bf-tx-tools">
        <td colspan="{{ $columns }}">
            <div class="bf-tx-tools-row">
                <label class="bf-tx-all">
                    <input id="list_ALL" value="1" name="select-all" type="checkbox" class="select-all form-check-input"/>
                    {{ __('firefly.bf_select_all') }}
                </label>
                <div class="action-menu d-none">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="top_action_menu" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('firefly.actions') }}<span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="top_action_menu">
                        <li><a data-from="{{ $FF3_FROM }}" href="#" class="dropdown-item mass-edit"><span class="bi bi-pencil"></span> <span class="txt">{{ __('firefly.mass_edit') }}</span></a></li>
                        <li><a data-from="{{ $FF3_FROM }}" href="#" class="dropdown-item bulk-edit"><span class="bi bi-pencil-square"></span> <span class="txt">{{ __('firefly.bulk_edit') }}</span></a></li>
                        <li><a data-from="{{ $FF3_FROM }}" href="#" class="dropdown-item mass-delete"><span class="bi bi-trash"></span> <span class="txt">{{ __('firefly.mass_delete') }}</span></a></li>
                    </ul>
                </div>
                <div class="bf-tx-pages">
                    @if(method_exists($groups, 'links'))
                        {{ $groups->links('pagination.bootstrap-4') }}
                    @endif
                </div>
            </div>
        </td>
    </tr>
    <tr class="bf-tx-head">
        <th></th>
        <th>{{ trans('list.date') }}</th>
        <th>{{ trans('list.description') }}</th>
        @if($showMeta)
            <th>{{ $showCategory ? trans('list.category') : trans('list.budget') }}</th>
        @endif
        <th>{{ trans('list.account') }}</th>
        <th class="text-end">{{ trans('list.amount') }}</th>
        @if($useBalance)
            <th class="text-end">{{ trans('list.running_balance') }}</th>
        @endif
        <th></th>
    </tr>
    </thead>
    <tbody>
    @foreach($groups as $group)
        @php $first = collect($group['transactions'])->first(); @endphp
        {{-- Phones list the transactions under their day. --}}
        @if($first['date']->format('Y-m-d') !== $day)
            @php $day = $first['date']->format('Y-m-d'); @endphp
            <tr class="bf-tx-day">
                <th colspan="{{ $columns }}">{{ $first['date']->isoFormat($monthAndDayFormat) }}</th>
            </tr>
        @endif
        @if($group['count'] > 1)
        <tr class="bf-tx-split">
            <td class="bf-tx-check"></td>
            <td class="bf-tx-date"></td>
            <td class="bf-tx-desc">
                <a href="{{ route('transactions.show', [$group['id']]) }}" title="{{ $group['title'] }}">{{ $group['title'] }}</a>
            </td>
            @if($showMeta)
                <td class="bf-tx-meta"></td>
            @endif
            <td class="bf-tx-account"></td>
            <td class="bf-tx-amount">
                {{-- Total amount of all journals in the group. --}}
                @foreach($group['sums'] as $sum)
                    @if('Deposit' === $group['transaction_type'])
                        {!! format_amount_by_symbol($sum['amount']*-1, $sum['currency_symbol'], $sum['currency_decimal_places']) !!}
                        @if($convertToPrimary && 0.0 !== (float)$sum['pc_amount'] && $primaryCurrency->id !== $sum['currency_id'])
                            (~ {!! format_amount_by_symbol($sum['pc_amount']*-1, $primaryCurrency->symbol, $primaryCurrency->decimal_places) !!})@endif{{ $loop->index !== count($group['sums'])-1 ? ',' : '' }}
                    @elseif('Transfer' === $group['transaction_type'])
                        <span class="text-info money-transfer">
                        {!! format_amount_by_symbol($sum['amount']*-1, $sum['currency_symbol'], $sum['currency_decimal_places'], false) !!}
                        @if($convertToPrimary && 0 !== $sum['pc_amount'] && $primaryCurrency->id !== $sum['currency_id'])
                            (~ {!! format_amount_by_symbol($sum['pc_amount']*-1, $primaryCurrency->symbol, $primaryCurrency->decimal_places) !!})@endif{{ $loop->index !== count($group['sums'])-1 ? ',' : '' }}
                        </span>
                    @else
                        {!! format_amount_by_symbol($sum['amount'], $sum['currency_symbol'], $sum['currency_decimal_places']) !!}
                        @if($convertToPrimary && 0 !== $sum['pc_amount'] && $primaryCurrency->id !== $sum['currency_id'])
                            (~ {!! format_amount_by_symbol($sum['pc_amount'], $primaryCurrency->symbol, $primaryCurrency->decimal_places) !!})@endif{{ $loop->index !== count($group['sums'])-1 ? ',' : '' }}
                   @endif
                @endforeach
            </td>
            @if($useBalance)
                <td class="bf-tx-balance"></td>
            @endif
            <td class="bf-tx-actions">
                <button class="btn btn-sm bf-tx-more dropdown-toggle" type="button" id="group_menu_{{ $group['id'] }}" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="{{ __('firefly.actions') }}" title="{{ __('firefly.actions') }}"><span class="bi bi-three-dots" aria-hidden="true"></span></button>
                <ul class="dropdown-menu" aria-labelledby="group_menu_{{ $group['id'] }}">
                    <li><a class="dropdown-item" href="{{ route('transactions.edit', [$group['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('transactions.delete', [$group['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="text-danger bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                    <li><a class="dropdown-item clone-transaction" data-from="{{ $FF3_FROM }}" href="#" data-id="{{ $group['id'] }}"><span class="bi bi-copy"></span> {{ __('firefly.clone') }}</a></li>
                    <li><a class="dropdown-item clone-transaction-and-edit" data-from="{{ $FF3_FROM }}" href="#" data-id="{{ $group['id'] }}"><span class="bi bi-copy"></span> {{ __('firefly.clone_and_edit') }}</a></li>
                </ul>
            </td>
        </tr>
        @endif
        @foreach($group['transactions'] as $transaction)
        <tr class="bf-tx-row @if($group['count'] > 1) bf-tx-part @endif" data-date="{{ $transaction['date']->format('Y-m-d') }}" data-count="{{ $group['count'] }}" data-id="{{ $group['id'] }}">
            <td class="bf-tx-check">
                @if(!in_array($transaction['transaction_type_type'], ['Reconciliation', 'Opening balance', 'Liability credit'], true))
                    <input id="list_{{ $transaction['transaction_journal_id'] }}"
                           value="{{ $transaction['transaction_journal_id'] }}"
                           name="journals[{{ $transaction['transaction_journal_id'] }}]"
                           type="checkbox" class="mass-select form-check-input"
                           aria-label="{{ __('firefly.bf_select') }}: {{ $transaction['description'] }}"
                           data-value="{{ $transaction['transaction_journal_id'] }}"/>
                @endif
            </td>
            <td class="bf-tx-date">{{ $transaction['date']->isoFormat($monthAndDayFormat) }}</td>
            <td class="bf-tx-desc">
                <x-elements.transaction-type-icon :type="$transaction['transaction_type_type']" />
                @if($transaction['reconciled'])
                    <span class="bi bi-check"></span>
                @endif
                @if(count($transaction['attachments']) > 0)
                    <span class="bi bi-paperclip"></span>
                @endif
                @if(1 === $group['count'])
                    <a href="{{ route('transactions.show', [$group['id']]) }}" title="{{ $transaction['description'] }}">{{ $transaction['description'] }}</a>
                @else
                    {{ $transaction['description'] }}
                @endif
            </td>
            @if($showMeta)
                <td class="bf-tx-meta">
                    @if($showCategory && null !== $transaction['category_id'])
                        <a href="{{ route('categories.show', [$transaction['category_id']]) }}" title="{{ trans('list.category') }}: {{ $transaction['category_name'] }}">{{ $transaction['category_name'] }}</a>
                    @endif
                    @if($showBudget && null !== $transaction['budget_id'])
                        <a class="bf-tx-sub" href="{{ route('budgets.show', [$transaction['budget_id']]) }}" title="{{ trans('list.budget') }}: {{ $transaction['budget_name'] }}"><span class="bi bi-pie-chart" aria-hidden="true"></span> {{ $transaction['budget_name'] }}</a>
                    @endif
                </td>
            @endif
            <td class="bf-tx-account">
                <span class="bf-tx-from"><span class="visually-hidden">{{ trans('list.source_account') }}: </span>
            @if('Cash account' === $transaction['source_account_type'])
                <span class="text-success">({{ __('firefly.cash') }})</span>
            @else
            <a href="{{ route('accounts.show', [$transaction['source_account_id'] ?? 1]) }}"
               title="{{ $transaction['source_account_iban'] ?? $transaction['source_account_name'] }}">{{ $transaction['source_account_name'] }}</a>
            @endif
                </span>
                <span class="bf-tx-sub bf-tx-to"><span class="visually-hidden">{{ trans('list.destination_account') }}: </span>
                    <span aria-hidden="true">→</span>
            @if('Cash account' == $transaction['destination_account_type'])
                <span class="text-success">({{ __('firefly.cash') }})</span>
            @else
                <a href="{{ route('accounts.show', [$transaction['destination_account_id'] ?? 1]) }}" title="{{ $transaction['destination_account_iban'] ?? $transaction['destination_account_name'] }}">{{ $transaction['destination_account_name'] }}</a>
            @endif
                </span>
            </td>
            <td class="bf-tx-amount">
            <x-elements.transaction-amount
                :type="$transaction['transaction_type_type']"
                :amount="['amount' => $transaction['amount'], 'currency_id' => $transaction['currency_id'], 'currency_symbol' => $transaction['currency_symbol'], 'currency_decimal_places' => $transaction['currency_decimal_places']]"
                :foreign="['amount' => $transaction['foreign_amount'],'currency_id' => $transaction['foreign_currency_id'], 'currency_symbol' => $transaction['foreign_currency_symbol'], 'currency_decimal_places' => $transaction['foreign_currency_decimal_places']]"
                :account="$account ?? null"
                :pc-amount="$transaction['pc_amount']"
                :source-account="['type' => $transaction['source_account_type'], 'id' => $transaction['source_account_id']]"
            />
            </td>
            @if($useBalance)
                <td class="bf-tx-balance">
            <x-elements.transaction-running-balance
                :balance-dirty="($transaction['source_balance_dirty'] ?? false) || ($transaction['destination_balance_dirty'] ?? false)"
                :currency="['symbol' => $transaction['currency_symbol'],'decimal_places' => $transaction['currency_decimal_places']]"
                :foreign="['id' => $transaction['foreign_currency_id'], 'symbol' => $transaction['foreign_currency_symbol'], 'decimal_places' => $transaction['foreign_currency_decimal_places']]"
                :type="$transaction['transaction_type_type']"
                :account="$account ?? null"
                :source="['id' => $transaction['source_account_id'], 'balance_after' => $transaction['source_balance_after'], 'type' => $transaction['source_account_type']]"
                :destination="['id' => $transaction['destination_account_id'], 'balance_after' => $transaction['destination_balance_after'], 'type' => $transaction['destination_account_type']]"
            />
                </td>
            @endif
            <td class="bf-tx-actions">
                @if(1 === $group['count'])
                <button class="btn btn-sm bf-tx-more dropdown-toggle" type="button" id="journal_menu_{{ $transaction['transaction_journal_id'] }}" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="{{ __('firefly.actions') }}" title="{{ __('firefly.actions') }}"><span class="bi bi-three-dots" aria-hidden="true"></span></button>
                <ul class="dropdown-menu" aria-labelledby="journal_menu_{{ $transaction['transaction_journal_id'] }}">
                    <li><a class="dropdown-item" href="{{ route('transactions.edit', [$group['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                    @if($transaction['transaction_type_type'] !== 'Opening balance' && $transaction['transaction_type_type'] !== 'Liability credit')
                        <li><a class="dropdown-item" href="{{ route('transactions.delete', [$group['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="text-danger bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                    @endif
                    @if($transaction['transaction_type_type'] !== 'Reconciliation' and $transaction['transaction_type_type'] !== 'Opening balance' and $transaction['transaction_type_type'] !== 'Liability credit')
                        <li><a class="dropdown-item clone-transaction" data-from="{{ $FF3_FROM }}" href="#" data-id="{{ $group['id'] }}"><span class="bi bi-copy"></span> {{ __('firefly.clone') }}</a></li>
                        <li><a class="dropdown-item clone-transaction-and-edit" data-from="{{ $FF3_FROM }}" href="#" data-id="{{ $group['id'] }}"><span class="bi bi-copy"></span> {{ __('firefly.clone_and_edit') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('rules.create-from-journal', [$transaction['transaction_journal_id']]) }}"><span class="bi bi-shuffle"></span> {{ __('firefly.create_rule_from_transaction') }}</a></li>
                    @endif
                </ul>
                @endif
            </td>
        </tr>
        @endforeach
    @endforeach
    </tbody>
    <tfoot>
    <tr class="bf-tx-tools">
        <td colspan="{{ $columns }}">
            <div class="bf-tx-tools-row">
                <label class="bf-tx-all">
                    <input id="list_ALL_bottom" value="1" name="select-all" type="checkbox" class="select-all form-check-input"/>
                    {{ __('firefly.bf_select_all') }}
                </label>
                <div class="action-menu d-none">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="bottom_action_menu" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('firefly.actions') }}<span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="bottom_action_menu">
                        <li><a data-from="{{ $FF3_FROM }}" href="#" class="dropdown-item mass-edit"><span class="bi bi-pencil"></span> <span class="txt">{{ __('firefly.mass_edit') }}</span></a></li>
                        <li><a data-from="{{ $FF3_FROM }}" href="#" class="dropdown-item bulk-edit"><span class="bi bi-pencil-square"></span> <span class="txt">{{ __('firefly.bulk_edit') }}</span></a></li>
                        <li><a data-from="{{ $FF3_FROM }}" href="#" class="dropdown-item mass-delete"><span class="bi bi-trash"></span> <span class="txt">{{ __('firefly.mass_delete') }}</span></a></li>
                    </ul>
                </div>
                <div class="bf-tx-pages">
                    @if(method_exists($groups, 'links'))
                        {{ $groups->links('pagination.bootstrap-4') }}
                    @endif
                </div>
            </div>
        </td>
    </tr>
    </tfoot>
</table>
</div>
@section('scripts')
@parent
{{--  required for groups.twig --}}

<script nonce="{{ $JS_NONCE }}">
    var cloneGroupUrl = '{{ route('transactions.clone') }}';
    var cloneAndEditUrl = '{{ route('transactions.clone') }}?redirect=edit';
</script>
<script src="v1/js/ff/list/groups.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>

@endsection
