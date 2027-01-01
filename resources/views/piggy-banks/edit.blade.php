@extends('layout.v3.session')
@section('content')
    <form data-ff-done="piggy" data-ff-land="answer" method="post" action="{{ route('piggy-banks.update', $piggyBank->id) }}" class="form-horizontal bf-fs"
          accept-charset="UTF-8"
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input type="hidden" name="repeats" value="0"/>
        <input type="hidden" name="id" value="{{ $piggyBank->id }}"/>

        @include('form.sheet.top', ['cancel' => route('piggy-banks.index'), 'save' => __('firefly.update_piggy_button')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_piggy') }}</h3>
                {!! ExpandedForm::text('name') !!}
                {!! ExpandedForm::amountNoCurrency('target_amount') !!}
                {!! CurrencyForm::currencyList('transaction_currency_id', $preFilled['transaction_currency_id'], ['helpText' => __('firefly.piggy_default_currency')]) !!}
                {!! AccountForm::assetLiabilityMultiAccountList('accounts', $preFilled['accounts'] ?? [], ['label' => __('firefly.saveOnAccounts'), 'helpText' => __('firefly.piggy_account_currency_match')]) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_dates') }}</h3>
                {!! ExpandedForm::date('start_date') !!}
                {!! ExpandedForm::date('target_date') !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', null, ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('update','piggy bank') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('piggy-banks.index'), 'save' => __('firefly.update_piggy_button')])
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
     <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/object-groups/ac.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
