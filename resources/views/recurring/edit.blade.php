@extends('layout.v3.session')
@section('content')

    <form data-ff-done="recurring" data-ff-land="answer" method="post" action="{{ route('recurring.update', $recurrence->id) }}" class="form-horizontal bf-rf bf-rec"
          accept-charset="UTF-8"
          enctype="multipart/form-data" x-data="edit">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input type="hidden" name="transaction_type" value="{{ $preFilled['transaction_type'] }}"/>
        <input type="hidden" name="id" value="{{ $array['id'] }}"/>
        @include('form.sheet.top', ['cancel' => route('recurring.index'), 'save' => __('firefly.update_recurrence')])
        @include('recurring.partials.sentence')

        <div class="bf-rf-layout">
            <div class="bf-rf-main">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><span class="bf-rf-step">1</span>{{ __('firefly.rec_step_transaction') }}</h3>
                    </div>
                    <div class="card-body bf-rec-grid">
                        <div class="bf-rec-wide" id="transaction_type_holder">
                            <span class="bf-rec-label">{{ trans('form.transaction_type') }}</span>
                            <div class="bf-rec-seg" role="group" aria-label="{{ trans('form.transaction_type') }}">
                                <button type="button" class="btn btn-secondary switch-button" data-value="withdrawal">{{ __('firefly.withdrawal') }}</button>
                                <button type="button" class="btn btn-secondary switch-button" data-value="deposit">{{ __('firefly.deposit') }}</button>
                                <button type="button" class="btn btn-secondary switch-button" data-value="transfer">{{ __('firefly.transfer') }}</button>
                            </div>
                        </div>
                        {!! CurrencyForm::currencyList('transaction_currency_id', $array['transactions'][0]['currency_id']) !!}
                        {!! ExpandedForm::amountNoCurrency('amount', $array['transactions'][0]['amount']) !!}
                        {!! AccountForm::longAccountList('source_id', $array['transactions'][0]['source_id'], ['label' => trans('form.asset_source_account')]) !!}
                        {!! AccountForm::activeDepositDestinations('deposit_source_id', $preFilled['deposit_source_id'], ['label' => trans('form.deposit_source_id')]) !!}
                        {!! AccountForm::longAccountList('destination_id', $array['transactions'][0]['destination_id'], ['label' => trans('form.asset_destination_account')]) !!}
                        {!! AccountForm::activeWithdrawalDestinations('withdrawal_destination_id', $preFilled['withdrawal_destination_id'], ['label' => trans('form.withdrawal_destination_id')]) !!}
                        <div class="bf-rec-wide">{!! ExpandedForm::text('transaction_description', $array['transactions'][0]['description']) !!}</div>
                        <h4 class="bf-rec-sub bf-rec-wide">{{ __('firefly.rec_foreign') }}</h4>
                        {!! CurrencyForm::currencyListEmpty('foreign_currency_id', $array['transactions'][0]['foreign_currency_id']) !!}
                        {!! ExpandedForm::amountNoCurrency('foreign_amount', $array['transactions'][0]['foreign_amount']) !!}
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><span class="bf-rf-step">2</span>{{ __('firefly.rec_step_often') }}</h3>
                    </div>
                    <div class="card-body bf-rec-grid">
                        {!! ExpandedForm::date('first_date',$array['first_date'], ['helpText' => trans('firefly.help_first_date_no_past')]) !!}
                        {!! ExpandedForm::select('repetition_type', [], null, ['helpText' => trans('firefly.change_date_other_options')]) !!}
                        {!! ExpandedForm::integer('skip', $array['repetitions'][0]['skip'], ['helpText' => trans('firefly.skip_help_text')]) !!}
                        {!! ExpandedForm::select('weekend', $weekendResponses, $array['repetitions'][0]['weekend'], ['helpText' => trans('firefly.help_weekend')]) !!}
                        <div class="bf-rec-wide bf-rec-ends">
                            <span class="bf-rec-label">{{ trans('form.repetition_end') }}</span>
                            <div class="bf-rec-seg" role="group" aria-label="{{ trans('form.repetition_end') }}">
                                @foreach($repetitionEnds as $value => $label)
                                    <button type="button" class="btn btn-secondary bf-rec-end" data-value="{{ $value }}">{{ $label }}</button>
                                @endforeach
                            </div>
                            {!! ExpandedForm::select('repetition_end', $repetitionEnds, $repetitionEnd) !!}
                        </div>
                        {!! ExpandedForm::date('repeat_until',$array['repeat_until']) !!}
                        {!! ExpandedForm::integer('repetitions', $array['nr_of_repetitions']) !!}
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><span class="bf-rf-step">3</span>{{ __('firefly.rec_step_name') }}</h3>
                    </div>
                    <div class="card-body bf-rec-grid">
                        <div class="bf-rec-wide">
                            {!! ExpandedForm::text('title', $array['title']) !!}
                            {!! ExpandedForm::textarea('recurring_description',$array['description']) !!}
                        </div>
                        @if(count($budgets) > 0)
                            {!! ExpandedForm::select('budget_id', $budgets, $array['transactions'][0]['budget_id']) !!}
                        @else
                            {!! ExpandedForm::select('budget_id', $budgets, $array['transactions'][0]['budget_id'], ['helpText' => trans('firefly.no_budget_pointer', ['link' => route('budgets.index')])]) !!}
                        @endif
                        {!! ExpandedForm::text('category',$array['transactions'][0]['category_name']) !!}
                        @if(count($bills) > 0)
                            {!! ExpandedForm::select('bill_id', $bills, $array['transactions'][0]['subscription_id']) !!}
                        @else
                            {!! ExpandedForm::select('bill_id', $bills, $array['transactions'][0]['subscription_id'], ['helpText' => trans('firefly.no_bill_pointer', ['link' => route('subscriptions.index')])]) !!}
                        @endif
                        {!! ExpandedForm::multiSelect('tags', $array['transactions'][0]['tags'],$array['transactions'][0]['tags']) !!}
                        {!! PiggyBankForm::piggyBankList('piggy_bank_id',$array['transactions'][0]['piggy_bank_id'])  !!}
                        <div class="bf-rec-wide">{!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple','helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}</div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><span class="bf-rf-step">4</span>{{ __('firefly.rec_step_switches') }}</h3>
                    </div>
                    <div class="card-body bf-rec-grid">
                        <div class="bf-rec-wide">
                            {!! ExpandedForm::checkbox('active', 1, $preFilled['active']) !!}
                            {!! ExpandedForm::checkbox('apply_rules', 1, $preFilled['apply_rules']) !!}
                            {!! ExpandedForm::optionsList('update','recurrence') !!}
                        </div>
                    </div>
                </div>
            </div>
            @include('recurring.partials.next-dates')
        </div>

        @include('form.sheet.bottom', ['cancel' => route('recurring.index'), 'save' => __('firefly.update_recurrence')])
    </form>

    {{-- calendar modal --}}
    <div class="modal fade" id="calendarModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('firefly.recurring_calendar_view') }}</h5>
                </div>
                <div class="modal-body">
                    <div id="recurring_calendar"  class="calendar-display">

                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" id="repetitionType" value="{{ $currentRepType}}" />
    <input type="hidden" id="suggestUrl" value = "{{ route('recurring.suggest') }}" />
    <input type="hidden" id="eventsUrl" value = "{{ route('recurring.events') }}" />
@endsection
@section('scripts')
    @vite(['js/pages/recurring/edit.js'])
@endsection

@section('styles')
@endsection
