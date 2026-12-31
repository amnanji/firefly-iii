@extends('layout.v3.session')
@section('content')
    @php
        $count = count($journals);
    @endphp
    <form method="POST" action="{{ route('transactions.bulk.update') }}" accept-charset="UTF-8" class="bf-be" id="update" x-data="edit" data-ff-done>
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input name="_from" type="hidden" value="{{ $from }}">
        @foreach($journals as $journal)
            <input type="hidden" name="journals[]" value="{{ $journal['transaction_journal_id'] }}">
        @endforeach

        <p class="bf-be-intro">{{ __('firefly.mass_bulk_journals_explain') }}</p>

        <div class="bf-be-layout">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ trans_choice('firefly.bulk_selected', $count, ['count' => $count]) }}</h3>
                </div>
                <div class="card-body">
                    <table class="table bf-be-list">
                        <thead>
                        <tr>
                            <th>{{ trans('list.description') }}</th>
                            <th class="text-end">{{ trans('list.amount') }}</th>
                            <th>{{ trans('list.category') }}</th>
                            <th>{{ trans('list.budget') }}</th>
                            <th>{{ trans('list.tags') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($journals as $journal)
                            @php
                                $tagNames = [];
                                foreach ($journal['tags'] as $tag) {
                                    if (0 !== $tag['id']) {
                                        $tagNames[] = $tag['name'];
                                    }
                                }
                            @endphp
                            <tr data-category="{{ $journal['category_name'] }}" data-budget="{{ $journal['budget_name'] }}" data-tags="{{ json_encode($tagNames) }}" data-withdrawal="{{ 'Withdrawal' === $journal['transaction_type_type'] ? '1' : '0' }}">
                                <td class="bf-be-name">
                                    <a href="{{ route('transactions.show', [$journal['transaction_group_id']]) }}">{{ $journal['description'] }}</a>
                                    <span class="bf-be-date">{{ $journal['date']->isoFormat($monthAndDayFormat) }}</span>
                                    <span class="bf-be-split d-none" data-group="{{ $journal['transaction_group_id'] }}" title="{{ __('firefly.part_of_split') }}"><span class="bi bi-exclamation-triangle" aria-hidden="true"></span> {{ __('firefly.bulk_part_of_split') }}</span>
                                </td>
                                <td class="bf-be-amount text-end">
                                    @if('Deposit' === $journal['transaction_type_type'])
                                        {!! format_amount_by_symbol($journal['amount']*-1, $journal['currency_symbol'], $journal['currency_decimal_places']) !!}
                                        @if(null != $journal['foreign_amount'])
                                            <span class="bf-be-foreign">({!! format_amount_by_symbol($journal['foreign_amount']*-1, $journal['foreign_currency_symbol'], $journal['foreign_currency_decimal_places']) !!})</span>
                                        @endif
                                    @elseif('Transfer' === $journal['transaction_type_type'])
                                        <span class="text-info money-transfer">
                                            {!! format_amount_by_symbol($journal['amount']*-1, $journal['currency_symbol'], $journal['currency_decimal_places'], false) !!}
                                            @if(null != $journal['foreign_amount'])
                                                <span class="bf-be-foreign">({!! format_amount_by_symbol($journal['foreign_amount']*-1, $journal['foreign_currency_symbol'], $journal['foreign_currency_decimal_places'], false) !!})</span>
                                            @endif
                                        </span>
                                    @else
                                        {!! format_amount_by_symbol($journal['amount'], $journal['currency_symbol'], $journal['currency_decimal_places']) !!}
                                        @if(null != $journal['foreign_amount'])
                                            <span class="bf-be-foreign">({!! format_amount_by_symbol($journal['foreign_amount'], $journal['foreign_currency_symbol'], $journal['foreign_currency_decimal_places']) !!})</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="bf-be-category" data-label="{{ trans('list.category') }}">{{ $journal['category_name'] }}</td>
                                <td class="bf-be-budget" data-label="{{ trans('list.budget') }}">{{ $journal['budget_name'] }}</td>
                                <td class="bf-be-tags" data-label="{{ trans('list.tags') }}">{{ implode(', ', $tagNames) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card bf-be-change">
                <div class="card-header">
                    <h3 class="card-title">{{ trans_choice('firefly.bulk_change_for', $count, ['count' => $count]) }}</h3>
                </div>
                <div class="card-body">
                    <fieldset>
                        <legend>{{ trans('list.category') }}</legend>
                        <div class="btn-group flex-wrap">
                            @foreach(['keep', 'set', 'clear'] as $mode)
                                <input type="radio" class="btn-check" name="category_mode" id="category_{{ $mode }}" value="{{ $mode }}" autocomplete="off" @checked('keep' === $mode)>
                                <label class="btn btn-sm btn-outline-secondary" for="category_{{ $mode }}">{{ __('firefly.bulk_mode_'.$mode) }}</label>
                            @endforeach
                        </div>
                        <div class="bf-be-value d-none" data-for="category" data-when="set">
                            <input class="form-control ac-category" name="category" autocomplete="off" type="text" value="" spellcheck="false" aria-label="{{ __('firefly.bulk_new_category') }}">
                        </div>
                        <p class="form-text">{{ __('firefly.bulk_category_help') }}</p>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('list.budget') }}</legend>
                        <div class="btn-group flex-wrap">
                            @foreach(['keep', 'set', 'clear'] as $mode)
                                <input type="radio" class="btn-check" name="budget_mode" id="budget_{{ $mode }}" value="{{ $mode }}" autocomplete="off" @checked('keep' === $mode)>
                                <label class="btn btn-sm btn-outline-secondary" for="budget_{{ $mode }}">{{ __('firefly.bulk_mode_'.$mode) }}</label>
                            @endforeach
                        </div>
                        <div class="bf-be-value d-none" data-for="budget" data-when="set">
                            <select class="form-select" name="budget_choice" aria-label="{{ __('firefly.bulk_new_budget') }}">
                                @foreach($budgetList as $id => $budget)
                                    <option value="{{ $id }}">{{ $budget }}</option>
                                @endforeach
                            </select>
                        </div>
                        <p class="form-text">{{ __('firefly.bulk_budget_help') }}</p>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('list.tags') }}</legend>
                        <div class="btn-group flex-wrap">
                            @foreach(['keep', 'add', 'replace', 'clear'] as $mode)
                                <input type="radio" class="btn-check" name="tags_mode" id="tags_{{ $mode }}" value="{{ $mode }}" autocomplete="off" @checked('keep' === $mode)>
                                <label class="btn btn-sm btn-outline-secondary" for="tags_{{ $mode }}">{{ __('firefly.bulk_mode_'.$mode) }}</label>
                            @endforeach
                        </div>
                        <div class="bf-be-value d-none" data-for="tags" data-when="add replace">
                            <select class="form-select ac-tags" name="tags[]" multiple aria-label="{{ trans('list.tags') }}">
                                <option value="">{{ __('firefly.select_tag') }}</option>
                            </select>
                        </div>
                        <p class="form-text">{{ __('firefly.bulk_tags_help') }}</p>
                    </fieldset>

                    {{-- what the controller reads --}}
                    <input type="hidden" name="ignore_category" value="1">
                    <input type="hidden" name="ignore_budget" value="1">
                    <input type="hidden" name="budget_id" value="0">
                    <input type="hidden" name="tags_action" value="no_nothing">

                    <p class="bf-be-summary" aria-live="polite"
                       data-nothing="{{ __('firefly.bulk_nothing') }}"
                       data-summary-one="{{ trans_choice('firefly.bulk_summary', 1, ['count' => 1]) }}"
                       data-summary-many="{{ trans_choice('firefly.bulk_summary', 2, ['count' => '%count%']) }}"
                       data-no-effect="{{ __('firefly.bulk_no_effect') }}"
                       data-set-category="{{ __('firefly.bulk_will_set_category') }}"
                       data-clear-category="{{ __('firefly.bulk_will_clear_category') }}"
                       data-set-budget="{{ __('firefly.bulk_will_set_budget') }}"
                       data-clear-budget="{{ __('firefly.bulk_will_clear_budget') }}"
                       data-add-tags="{{ __('firefly.bulk_will_add_tags') }}"
                       data-replace-tags="{{ __('firefly.bulk_will_replace_tags') }}"
                       data-remove-tags="{{ __('firefly.bulk_will_remove_tags') }}">{{ __('firefly.bulk_nothing') }}</p>

                    <div class="bf-be-buttons">
                        <a href="{{ route('index') }}" class="btn btn-outline-secondary" data-ff-cancel>{{ trans('form.cancel') }}</a>
                        <button type="submit" class="btn btn-primary" disabled
                                data-none="{{ __('firefly.bulk_update_none') }}"
                                data-update-one="{{ trans_choice('firefly.bulk_update_button', 1, ['count' => 1]) }}"
                                data-update-many="{{ trans_choice('firefly.bulk_update_button', 2, ['count' => '%count%']) }}">{{ __('firefly.bulk_update_none') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/transactions/bulk-edit.js'])
@endsection
