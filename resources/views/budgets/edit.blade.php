@extends('layout.v3.session')
@section('content')
    <form data-ff-done="budget" data-ff-land="answer" method="post" action="{{ route('budgets.update',$budget->id) }}" class="form-horizontal bf-fs" accept-charset="UTF-8"
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input type="hidden" name="id" value="{{ $budget->id }}"/>
        @include('form.sheet.top', ['cancel' => route('budgets.index'), 'save' => __('firefly.update_budget')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_budget') }}</h3>
                {!! ExpandedForm::text('name', $budget->name) !!}
                {!! ExpandedForm::checkbox('active', 1) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_auto_budget') }}</h3>
                {!! ExpandedForm::select('auto_budget_type', $autoBudgetTypes, $autoBudget?->auto_budget_type) !!}
                {!! CurrencyForm::currencyList('auto_budget_currency_id', $autoBudget?->transaction_currency_id) !!}
                {!! ExpandedForm::amountNoCurrency('auto_budget_amount', $preFilled['auto_budget_amount'] ?? '') !!}
                {!! ExpandedForm::select('auto_budget_period', $autoBudgetPeriods, $autoBudget?->period) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_notes_files') }}</h3>
                {!! ExpandedForm::textarea('notes', $preFilled['notes'], ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('update','budget') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('budgets.index'), 'save' => __('firefly.update_budget')])
    </form>

@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
     <script src="v1/js/ff/budgets/edit.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
