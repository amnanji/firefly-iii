@extends('layout.v3.session')
@section('content')
    <form data-ff-done="budget" data-ff-land="answer" method="POST" action="{{ route('budgets.store') }}" accept-charset="UTF-8" class="form-horizontal bf-fs" id="store" enctype="multipart/form-data">
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input name="active" type="hidden" value="1">

        @include('form.sheet.top', ['cancel' => route('budgets.index'), 'save' => __('firefly.store_new_budget')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_budget') }}</h3>
                {!! ExpandedForm::text('name') !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_auto_budget') }}</h3>
                {!! ExpandedForm::select('auto_budget_type', $autoBudgetTypes, null, ['helpText' => trans('firefly.auto_budget_help')]) !!}
                {!! CurrencyForm::currencyList('auto_budget_currency_id') !!}
                {!! ExpandedForm::amountNoCurrency('auto_budget_amount') !!}
                {!! ExpandedForm::select('auto_budget_period', $autoBudgetPeriods, null) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_files') }}</h3>
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('create','budget') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('budgets.index'), 'save' => __('firefly.store_new_budget')])
    </form>


@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
     <script src="v1/js/ff/budgets/create.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
