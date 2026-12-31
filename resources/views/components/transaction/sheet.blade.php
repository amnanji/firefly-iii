{{--
    The transaction form as a sheet: one row per field, one column per split.
    Pinned fields are moved to the top by js/pages/transactions/shared/sheet.js.
--}}
@php
    $location = true === get_app_configuration('enable_external_map', false);
    $groups = [
        'amount'   => [
            'description' => [__('firefly.description'), 'description'],
            'amount'      => [__('firefly.amount'), 'amount'],
            'foreign'     => [__('form.foreign_amount'), 'foreign-amount'],
            'reconciled'  => [__('firefly.is_reconciled'), 'reconciled'],
        ],
        'accounts' => [
            'source'      => [__('firefly.source_account'), 'source-account'],
            'destination' => [__('firefly.destination_account'), 'destination-account'],
        ],
        'when'     => [
            'date' => [__('firefly.date'), 'date'],
            'time' => [__('firefly.time'), 'time'],
        ],
        'dates'    => [
            'interest_date' => [__('firefly.pref_optional_tj_interest_date'), 'interest-date'],
            'book_date'     => [__('firefly.pref_optional_tj_book_date'), 'book-date'],
            'process_date'  => [__('firefly.pref_optional_tj_process_date'), 'process-date'],
            'due_date'      => [__('firefly.pref_optional_tj_due_date'), 'due-date'],
            'payment_date'  => [__('firefly.pref_optional_tj_payment_date'), 'payment-date'],
            'invoice_date'  => [__('firefly.pref_optional_tj_invoice_date'), 'invoice-date'],
        ],
        'meta'     => [
            'budget'       => [__('firefly.budget'), 'budget'],
            'category'     => [__('firefly.category'), 'category'],
            'tags'         => [__('firefly.tags'), 'tags'],
            'subscription' => [__('firefly.subscription'), 'subscription'],
            'piggy_bank'   => [__('firefly.piggy_bank'), 'piggy-bank'],
        ],
        'notes'    => [
            'notes'       => [__('firefly.notes'), 'notes'],
            'attachments' => [__('firefly.attachments'), 'attachments'],
        ],
        'refs'     => [
            'internal_reference' => [__('firefly.internal_reference'), 'internal-reference'],
            'external_url'       => [__('firefly.external_url'), 'external-url'],
            'links'              => [__('firefly.journal_links'), 'links'],
        ],
    ];
    if ($location) {
        $groups['refs']['location'] = [__('firefly.location'), 'location'];
    }
@endphp

<template x-if="entries.length > 0 && entries[0].reconciled">
    <div class="alert alert-warning" role="alert">{{ __('firefly.is_reconciled_fields_dropped') }}</div>
</template>

<div class="card bf-sheet-card">
    <div class="card-body">
        @include('partials.form.transaction.transaction-type')
        @include('partials.form.transaction.group-title')

        <div class="bf-sheet-bar">
            {{-- phones show one split at a time --}}
            <div class="bf-split-picker" role="group" aria-label="{{ __('firefly.tx_sheet_splits') }}">
                <template x-for="transaction, index in entries">
                    <button type="button" class="bf-stab" :id="'split-' + index + '-tab'" :data-index="index"
                            :class="splitTabClass(index)" :aria-pressed="index === activeSplit ? 'true' : 'false'"
                            @click="showSplit" x-init="addedSplit()">
                        <b><span x-text="index + 1"></span>. <span x-text="transaction.description || {{ json_encode(__('firefly.tx_sheet_new_split'), JSON_UNESCAPED_UNICODE) }}"></span></b>
                        <span x-text="transaction.amount"></span>
                        <span class="visually-hidden" x-show="splitHasErrors(index)">{{ __('firefly.tx_sheet_has_errors') }}</span>
                    </button>
                </template>
            </div>
            <button type="button" class="btn btn-outline-secondary bf-add-split split_add_btn" @click="addSplit()" :disabled="formStates.isSubmitting">
                <em class="bi bi-plus-lg"></em> {{ __('firefly.tx_sheet_add_split') }}
            </button>
            <span class="bf-total">{{ __('firefly.total') }} <b x-text="parseTotalAmount()"></b></span>
        </div>

        <div class="bf-sheet-scroll" @focusin="revealField" @mousedown="holdPointer" @mouseup.window="releasePointer" @dragend.window="releasePointer">
            <div class="bf-sheet" id="bf-sheet" :style="sheetStyle()" :class="sheetClass()">
                <div class="bf-srow bf-shead" data-row="head">
                    <div class="bf-rl">{{ __('firefly.tx_sheet_field') }}</div>
                    <template x-for="transaction, index in entries">
                        <div class="bf-scell" :class="index === activeSplit ? '' : 'bf-off'">
                            <span class="bf-shead-name"><span x-text="index + 1"></span>. <span x-text="transaction.description || {{ json_encode(__('firefly.tx_sheet_new_split'), JSON_UNESCAPED_UNICODE) }}"></span></span>
                            <template x-if="1 !== entries.length">
                                <button type="button" class="bf-icon-btn" :data-index="index" @click="dropSplit" :disabled="formStates.isSubmitting"
                                        aria-label="{{ __('firefly.transaction_remove_split') }}" title="{{ __('firefly.transaction_remove_split') }}">
                                    <em class="bi bi-trash"></em>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="bf-srow bf-group bf-group-pinned" data-row="group-pinned">
                    <div class="bf-group-title-bar">
                        <span>{{ __('firefly.tx_sheet_pinned') }}</span>
                        <button type="button" class="btn btn-link btn-sm" @click="resetPins()">{{ __('firefly.tx_sheet_reset_pins') }}</button>
                    </div>
                </div>

                @foreach($groups as $group => $fields)
                    <div class="bf-srow bf-group" data-row="group-{{ $group }}" data-group="{{ $group }}" x-show="groupShown('{{ $group }}')">
                        <div class="bf-group-title-bar"><span>{{ __('firefly.tx_sheet_group_' . $group) }}</span></div>
                    </div>
                    @foreach($fields as $field => $definition)
                        <div class="bf-srow bf-field" data-row="{{ $field }}" data-in-group="{{ $group }}" x-show="fieldShown('{{ $field }}')"
                             :class="isPinned('{{ $field }}') ? 'bf-pinned' : ''">
                            <div class="bf-rl {{ ['description' => 'transaction-info', 'amount' => 'amount-info', 'budget' => 'optional-info'][$field] ?? '' }}">
                                @if('foreign' === $field)
                                    <span x-text="'transfer' === groupProperties.transactionType ? {{ json_encode(__('firefly.amount_destination_account'), JSON_UNESCAPED_UNICODE) }} : {{ json_encode($definition[0], JSON_UNESCAPED_UNICODE) }}">{{ $definition[0] }}</span>
                                @else
                                    <span>{{ $definition[0] }}</span>
                                @endif
                                <button type="button" class="bf-icon-btn bf-pin" data-field="{{ $field }}" @click="togglePin"
                                        :aria-pressed="isPinned('{{ $field }}') ? 'true' : 'false'"
                                        aria-label="{{ __('firefly.tx_sheet_pin', ['field' => $definition[0]]) }}"
                                        :title="isPinned('{{ $field }}') ? {{ json_encode(__('firefly.tx_sheet_unpin', ['field' => $definition[0]]), JSON_UNESCAPED_UNICODE) }} : {{ json_encode(__('firefly.tx_sheet_pin', ['field' => $definition[0]]), JSON_UNESCAPED_UNICODE) }}">
                                    <em class="bi" :class="isPinned('{{ $field }}') ? 'bi-pin-angle-fill' : 'bi-pin-angle'"></em>
                                </button>
                            </div>
                            <template x-for="transaction, index in entries">
                                <div class="bf-scell" :class="cellClass('{{ $field }}', index)" x-show="cellShown('{{ $field }}', index)">
                                    <div class="bf-control">
                                        @include('partials.form.transaction.' . $definition[1])
                                    </div>
                                    <template x-if="entries.length > 1 && isShared('{{ $field }}')">
                                        <span class="bf-shared-note">{{ __('firefly.tx_sheet_all_splits') }}</span>
                                    </template>
                                </div>
                            </template>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="card bf-tf-submit">
    <div class="card-body">
        <div class="bf-options">
            @include('partials.form.transaction.submission-options')
        </div>
        <div class="bf-tf-actions">
            <a class="btn btn-outline-secondary" href="{{ url()->previous() }}" data-ff-cancel>{{ __('form.cancel') }}</a>
            <button type="button" class="btn btn-primary" :disabled="formStates.isSubmitting" @click="save()">
                <template x-if="!formStates.isSubmitting">
                    <span>{{ __('firefly.submit') }}</span>
                </template>
                <template x-if="formStates.isSubmitting">
                    <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
                    </div>
                </template>
            </button>
        </div>
    </div>
</div>

<template x-for="transaction, index in entries">
    <div>
        <x-transaction.links-modal/>
    </div>
</template>
