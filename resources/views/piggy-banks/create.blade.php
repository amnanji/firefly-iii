@extends('layout.v3.session')
@section('content')
    <form data-ff-done="piggy" data-ff-land="answer" method="POST" action="{{ route('piggy-banks.store') }}" accept-charset="UTF-8" class="form-horizontal bf-fs" id="store" enctype="multipart/form-data">
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input type="hidden" name="_from" value="{{ $from }}" />
        @include('form.sheet.top', ['cancel' => route('piggy-banks.index'), 'save' => __('firefly.store_piggy_bank')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_piggy') }}</h3>
                {!! ExpandedForm::text('name') !!}
                {!! ExpandedForm::amountNoCurrency('target_amount') !!}
                {!! CurrencyForm::currencyList('transaction_currency_id', $preFilled['transaction_currency_id'], ['helpText' => __('firefly.piggy_default_currency')]) !!}
                {!! AccountForm::assetLiabilityMultiAccountList('accounts', $preFilled['accounts'] ?? [], ['label' => __('firefly.saveOnAccounts'), 'helpText' => __('firefly.piggy_account_currency_match')]) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_dates') }}</h3>
                {!! ExpandedForm::date('target_date') !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', null, ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('create','piggy bank') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('piggy-banks.index'), 'save' => __('firefly.store_piggy_bank')])
    </form>
@endsection

@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
     <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/object-groups/ac.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection

@section('styles')
@endsection
