@extends('layout.v3.session')
@section('content')
    <!-- set location data high up -->
     <script nonce="{{ $JS_NONCE }}">
        var locations = {!! json_encode($locations) !!};
        var mapboxToken = "{{ config('firefly.mapbox_api_key') }}";
    </script>

    <form data-ff-done="account" data-ff-land="answer" method="post" action="{{ route('accounts.update',$account->id) }}" class="form-horizontal bf-fs" x-data="edit"
          accept-charset="UTF-8"
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input type="hidden" name="id" value="{{ $account->id }}"/>
        <input type="hidden" name="objectType" value="{{ $objectType }}"/>

        @include('form.sheet.top', ['cancel' => route('accounts.index', [$objectType]), 'save' => __('firefly.update_' . $objectType . '_account')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('liabilities' === $objectType ? 'firefly.fs_liability' : 'firefly.fs_account') }}</h3>
                {!! ExpandedForm::text('name', $account->name) !!}
                @if($canEditCurrency && (in_array($account->accountType->type, ['Default account','Asset account'], true) || 'liabilities' === $objectType))
                    {!! CurrencyForm::currencyList('currency_id', null, ['helpText' => __('firefly.account_default_currency')]) !!}
                @endif
                @if(!$canEditCurrency && (in_array($account->accountType->type, ['Default account','Asset account'], true) || 'liabilities' === $objectType))
                    <input type="hidden" name="currency_id" value="{{ $currency->id }}"/>
                    {!! ExpandedForm::staticText('currency_id', trans('firefly.account_locked_currency', ['name' => $currency->name])) !!}
                @endif
                @if(in_array($account->accountType->type, ['Default account','Asset account'], true))
                    {!! ExpandedForm::select('account_role', $roles) !!}
                @endif
                @if('liabilities' === $objectType)
                    {!! ExpandedForm::select('liability_type_id', $liabilityTypes) !!}
                    {!! ExpandedForm::select('liability_direction', $liabilityDirections) !!}
                @endif
                {!! ExpandedForm::checkbox('active', 1) !!}
                @if(in_array($account->accountType->type, ['Expense account','Revenue account'], true))
                    {!! ExpandedForm::checkbox('is_payment_processor', 1) !!}
                @endif

                @if('ccAsset' === $preFilled['account_role'])
                    <h3 class="bf-fs-head">{{ __('firefly.credit_card_options') }}</h3>
                    {!! ExpandedForm::select('cc_type', Config::get('firefly.ccTypes')) !!}
                    {!! ExpandedForm::date('cc_monthly_payment_date', null, ['helpText' => trans('firefly.cc_monthly_payment_date_help')]) !!}
                @endif

                @if('liabilities' === $objectType)
                    <h3 class="bf-fs-head">{{ __('firefly.fs_debt') }}</h3>
                    {!! ExpandedForm::amountNoCurrency('opening_balance', null, ['label' => __('firefly.debt_start_amount')]) !!}
                    {!! ExpandedForm::date('opening_balance_date', $preFilled['opening_balance_date'], ['label' => __('firefly.debt_start_date')]) !!}
                    {!! ExpandedForm::percentage('interest') !!}
                    {!! ExpandedForm::select('interest_period', $interestPeriods) !!}
                @elseif(in_array($account->accountType->type, ['Default account','Asset account'], true))
                    <h3 class="bf-fs-head">{{ __('firefly.fs_balance') }}</h3>
                    {!! ExpandedForm::amountNoCurrency('opening_balance', null) !!}
                    {!! ExpandedForm::date('opening_balance_date', $preFilled['opening_balance_date']) !!}
                    {!! ExpandedForm::amountNoCurrency('virtual_balance', null) !!}
                @endif
                @if($showNetWorth)
                    {!! ExpandedForm::checkbox('include_net_worth', 1) !!}
                @endif

                <h3 class="bf-fs-head">{{ __('firefly.fs_bank') }}</h3>
                {!! ExpandedForm::text('iban', $account->iban) !!}
                {!! ExpandedForm::text('BIC', null, ['maxlength' => 11]) !!}
                @if('ccAsset' === $preFilled['account_role'])
                    {!! ExpandedForm::text('account_number', null, ['label' => trans('form.creditCardNumber')]) !!}
                @else
                    {!! ExpandedForm::text('account_number') !!}
                @endif

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', $preFilled['notes'], ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize ?? $filesize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('update','account') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('accounts.index', [$objectType]), 'save' => __('firefly.update_' . $objectType . '_account')])
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/accounts/edit.js'])
    {{-- auto complete for object groups --}}
    <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
    <script src="v1/js/ff/object-groups/ac.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
