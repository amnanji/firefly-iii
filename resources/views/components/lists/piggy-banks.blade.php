
@foreach($piggyBanks as $objectGroupOrder => $objectGroup)
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="card mb-2">
                <x-elements.card-header-with-menu :cardTitle="$objectGroup['object_group_title']" :route="route('piggy-banks.create') . '?_from=' . urlencode($FF3_FROM) . '&object_group_id=' . $objectGroup['object_group_id']" :linkTitle="__('firefly.create_new_piggy_bank')" />
                <div class="card-body p-0 bf-pg-box">

<table class="table table-hover piggy-sortable bf-pg-list">
    <thead>
    <tr>
        <th class="bf-pg-grip">&nbsp;</th>
        <th class="d-lg-none bf-pg-mobile"></th> {{-- mobile handlers --}}
        <th class="bf-pg-name">{{ __('firefly.piggy_bank') }}</th>
        <th class="bf-pg-saved text-end">{{ __('firefly.saved_so_far') }}</th>
        <th class="d-none d-lg-table-cell bf-pg-remove"></th>
        <th class="d-none d-lg-table-cell bf-pg-progress">{{ __('firefly.bf_progress') }}</th>
        <th class="d-none d-lg-table-cell bf-pg-add"></th>
        <th class="bf-pg-target text-end">{{ __('firefly.target_amount') }}</th>
        <th class="bf-pg-left text-end d-none d-lg-table-cell">{{ __('firefly.left_to_save') }}</th>
        <th class="bf-pg-month text-end d-none d-xxl-table-cell">{{ __('firefly.suggested_savings_per_month') }}</th>
        <th class="bf-pg-actions">&nbsp;</th>
    </tr>
    </thead>
    @if(count($objectGroup['piggy_banks']) > 0)
    <tbody class="piggy-connected-list" @if(0 !== $objectGroupOrder)data-title="{{ $objectGroup['object_group_title'] }}"@else data-title=""@endif>
    @foreach($objectGroup['piggy_banks'] as $piggy)
    <tr class="piggy-sortable" data-id="{{ $piggy['id'] }}" data-name="{{ $piggy['name'] }}" data-order="{{ $piggy['order'] }}">
        <td class="bf-pg-grip">
            <a class="btn btn-outline-secondary btn-sm bi bi-list piggy-handle"></a>
            <span class="loadSpin"></span>
        </td>
        <td class="d-lg-none bf-pg-mobile"> <!-- mobile buttons -->
            <div class="btn-group btn-group-sm">
                <a href="{{ route('piggy-banks.remove-money-mobile', $piggy['id']) }}" class="btn btn-outline-danger btn-sm" aria-label="{{ __('firefly.bf_remove_money') }}"><span class="bi bi-dash" aria-hidden="true"></span></a>
                <a href="{{ route('piggy-banks.add-money-mobile', $piggy['id']) }}" class="btn btn-outline-success btn-sm" aria-label="{{ __('firefly.bf_add_money') }}"><span class="bi bi-plus" aria-hidden="true"></span></a>
            </div>
        </td>
        <td class="bf-pg-name">
            <a href="{{ route('piggy-banks.show', $piggy['id']) }}" title="{{ $piggy['name'] }}">{{ $piggy['name'] }}</a>
            @if(count($piggy['attachments']) > 0)
                <span class="bi bi-paperclip"></span>
            @endif
        </td>
        <td class="bf-pg-saved text-end piggySaved">
            <span class="bf-pg-label">{{ __('firefly.saved_so_far') }}</span>
                    <span title="{{ __('firefly.saved_so_far') }}" class="text-end">
                        {!! format_amount_by_symbol($piggy['current_amount'],$piggy['currency_symbol'],$piggy['currency_decimal_places']) !!}
                        @if($convertToPrimary and $piggy['currency_id'] !== $primaryCurrency->id && null !== $piggy['pc_current_amount'])
                            ({!! format_amount_by_symbol($piggy['pc_current_amount'],$primaryCurrency->symbol,$primaryCurrency->decimal_places) !!})
                        @endif
                    </span>
        </td>
        <td class="d-none d-lg-table-cell bf-pg-remove">
            @if($piggy['current_amount'] > 0)
            <a href="{{ route('piggy-banks.remove-money', $piggy['id']) }}" class="btn btn-outline-secondary btn-sm removeMoney" data-id="{{ $piggy['id'] }}" aria-label="{{ __('firefly.bf_remove_money') }}">
                <span data-id="{{ $piggy['id'] }}" class="bi bi-dash"></span></a>
            @endif
        </td>

        <td class="d-none d-lg-table-cell piggyBar bf-pg-progress">
            @if(null !== $piggy['percentage'])
                @php $share = min(100, max(0, (int) round($piggy['percentage']))); @endphp
                <div class="bf-pg-bar @if(100 === $share) is-done @endif" role="progressbar" aria-valuenow="{{ $share }}" aria-valuemin="0" aria-valuemax="100"
                     aria-label="{{ $piggy['name'] }}">
                    <div style="width: {{ $share }}%"></div>
                </div>
                <small>{{ $share }}%</small>
            @endif
        </td>


        <td class="d-none d-lg-table-cell bf-pg-add">
            @if($piggy['left_to_save'] > 0 || null === $piggy['left_to_save'])
            <a href="{{ route('piggy-banks.add-money', $piggy['id']) }}" class="btn btn-outline-secondary btn-sm addMoney" data-id="{{ $piggy['id'] }}" aria-label="{{ __('firefly.bf_add_money') }}">
                <span data-id="{{ $piggy['id'] }}" class="b bi-plus"></span></a>
            @endif
        </td>
        <td class="bf-pg-target text-end">
            @if(null !== $piggy['target_amount'] && 0 !== $piggy['target_amount'])
            <span class="bf-pg-label">{{ __('firefly.target_amount') }}</span>
            <span title="{{ __('firefly.target_amount') }}">{!! format_amount_by_symbol($piggy['target_amount'],$piggy['currency_symbol'],$piggy['currency_decimal_places']) !!}</span>
            @if($convertToPrimary && $piggy['currency_id'] !== $primaryCurrency->id && null !== $piggy['pc_target_amount'])
            (<span title="{{ __('firefly.target_amount') }}">{!! format_amount_by_symbol($piggy['pc_target_amount'],$primaryCurrency->symbol, $primaryCurrency->decimal_places)  !!}</span>)
            @endif
            @endif
        </td>
        <td class="bf-pg-left text-end d-none d-lg-table-cell">
            @if($piggy['left_to_save'] > 0)
            <span class="bf-pg-label">{{ __('firefly.left_to_save') }}</span>
            <span title="{{ __('firefly.left_to_save') }}">{!! format_amount_by_symbol($piggy['left_to_save'],$piggy['currency_symbol'],$piggy['currency_decimal_places']) !!}</span>
                @if($convertToPrimary && $piggy['currency_id'] !== $primaryCurrency->id && null !== $piggy['pc_left_to_save'])
            (<span title="{{ __('firefly.left_to_save') }}">{!! format_amount_by_symbol($piggy['pc_left_to_save'], $primaryCurrency->symbol,$primaryCurrency->decimal_places) !!}</span>)
            @endif
            @endif
        </td>
        <td class="bf-pg-month text-end d-none d-xxl-table-cell">
            @if(null !== $piggy['target_date'] && null !== $piggy['save_per_month'])
            <span class="bf-pg-label">{{ __('firefly.suggested_savings_per_month') }}</span>
            {!! format_amount_by_symbol($piggy['save_per_month'], $piggy['currency_symbol'], $piggy['currency_decimal_places']) !!}
                @if($convertToPrimary && $piggy['currency_id'] !== $primaryCurrency->id && null !== $piggy['pc_save_per_month'])
            ({!! format_amount_by_symbol($piggy['pc_save_per_month'], $primaryCurrency->symbol, $primaryCurrency->decimal_places) !!})
            @endif
            @endif
        </td>
        <td class="bf-pg-actions text-end">
            <div class="dropdown">
                <button class="btn btn-sm bf-pg-more" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('firefly.actions') }}">
                    <span class="bi bi-three-dots" aria-hidden="true"></span>
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="{{ route('piggy-banks.edit', $piggy['id']) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                    <li><a class="dropdown-item text-danger" href="{{ route('piggy-banks.delete', $piggy['id']) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                </ul>
            </div>
        </td>
    </tr>
    @endforeach
    <tr class="bf-pg-totals">
        <td class="bf-pg-grip">&nbsp;</td> {{-- handle --}}
        <td class="d-lg-none bf-pg-mobile">&nbsp;</td> {{-- mobile buttons --}}
        <td class="bf-pg-name">{{ __('firefly.sum') }}</td> {{-- title --}}
        <td class="bf-pg-saved text-end">
            <span class="bf-pg-label">{{ __('firefly.saved_so_far') }}</span>
            @foreach($objectGroup['sums'] as $sum)
            {!! format_amount_by_symbol($sum['saved'], $sum['currency_symbol'], $sum['currency_decimal_places']) !!}<br />
            @endforeach
        </td>
        <td class="d-none d-lg-table-cell bf-pg-gap">&nbsp;</td> {{-- remove money --}}
        <td class="d-none d-lg-table-cell bf-pg-gap">&nbsp;</td> {{-- progress --}}
        <td class="d-none d-lg-table-cell bf-pg-gap">&nbsp;</td> {{-- add money --}}
        <td class="bf-pg-target text-end">
            <span class="bf-pg-label">{{ __('firefly.target_amount') }}</span>
            @foreach($objectGroup['sums'] as $sum)
            {!! format_amount_by_symbol($sum['target'], $sum['currency_symbol'], $sum['currency_decimal_places']) !!}<br />
            @endforeach
        </td>
        <td class="bf-pg-left text-end d-none d-lg-table-cell">
            <span class="bf-pg-label">{{ __('firefly.left_to_save') }}</span>
            @foreach($objectGroup['sums'] as $sum)
            {!! format_amount_by_symbol($sum['left_to_save'], $sum['currency_symbol'], $sum['currency_decimal_places']) !!}<br />
            @endforeach
        </td>
        <td class="bf-pg-month text-end d-none d-xxl-table-cell">
            <span class="bf-pg-label">{{ __('firefly.suggested_savings_per_month') }}</span>
            @foreach($objectGroup['sums'] as $sum)
            {!! format_amount_by_symbol($sum['save_per_month'], $sum['currency_symbol'], $sum['currency_decimal_places']) !!}<br />
            @endforeach
        </td>
        <td class="bf-pg-gap">&nbsp;</td> {{-- normal buttons --}}

    </tr>
    </tbody>
    @endif
</table>
                </div>
                <x-elements.card-footer-with-menu :route="route('piggy-banks.create') . '?_from=' . urlencode($FF3_FROM) . '&object_group_id=' . $objectGroup['object_group_id']" :linkTitle="__('firefly.create_new_piggy_bank')" />
            </div>
        </div>
    </div>

@endforeach
