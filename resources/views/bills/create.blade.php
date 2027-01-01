@extends('layout.v3.session')
@section('content')

    <form data-ff-done="bill" data-ff-land="answer" x-data="index" method="POST" action="{{ route('subscriptions.store') }}" accept-charset="UTF-8" class="form-horizontal bf-fs" id="store" enctype="multipart/form-data">
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input type="hidden" name="_from" value="{{ $from }}" />

        @include('form.sheet.top', ['cancel' => route('subscriptions.index'), 'save' => __('firefly.store_new_bill')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_subscription') }}</h3>
                {!! ExpandedForm::text('name') !!}
                {!! CurrencyForm::currencyList('transaction_currency_id', $primaryCurrency->id) !!}
                {!! ExpandedForm::amountNoCurrency('amount_min') !!}
                {!! ExpandedForm::amountNoCurrency('amount_max') !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_when') }}</h3>
                {!! ExpandedForm::date('date', date('Y-m-d')) !!}
                {!! ExpandedForm::select('repeat_freq', $periods, 'monthly') !!}
                {!! ExpandedForm::integer('skip', 0, ['helpText' => trans('firefly.skip_help_text')]) !!}
                {!! ExpandedForm::date('bill_end_date', null, ['helpText' => trans('firefly.bill_end_date_help')]) !!}
                {!! ExpandedForm::date('extension_date', null, ['helpText' => trans('firefly.bill_extension_date_help')]) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', null, ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('create','bill') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('subscriptions.index'), 'save' => __('firefly.store_new_bill')])
    </form>

@endsection

@section('scripts')
    @vite(['js/pages/generic.js'])
     <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/object-groups/ac.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
