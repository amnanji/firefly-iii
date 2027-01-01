@extends('layout.v3.session')
@section('content')
    <!-- set location data high up -->
     <script nonce="{{ $JS_NONCE }}">
        var locations = {!! json_encode($locations) !!};
        var mapboxToken = "{{ config('firefly.mapbox_api_key') }}";
    </script>

    <form data-ff-done="account" data-ff-land="answer" action="{{ route('accounts.store') }}" method="post" id="store" class="form-horizontal bf-fs"
          enctype="multipart/form-data" x-data="create">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="objectType" value="{{ $objectType }}"/>
        <input type="hidden" name="active" value="1"/>
        <input type="hidden" name="_from" value="{{ $from }}" />

        @include('form.sheet.top', ['cancel' => route('accounts.index', [$objectType]), 'save' => __('firefly.store_new_' . $objectType . '_account')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('liabilities' === $objectType ? 'firefly.fs_liability' : 'firefly.fs_account') }}</h3>
                {!! ExpandedForm::text('name') !!}
                @if('asset' === $objectType || 'liabilities' === $objectType)
                    {!! CurrencyForm::currencyList('currency_id', null, ['helpText' => __('firefly.account_default_currency')]) !!}
                @endif
                @if('asset' === $objectType)
                    {!! ExpandedForm::select('account_role', $roles, null, ['helpText' => __('firefly.asset_account_role_help')]) !!}
                @endif
                @if('liabilities' === $objectType)
                    {!! ExpandedForm::select('liability_type_id', $liabilityTypes) !!}
                    {!! ExpandedForm::select('liability_direction', $liabilityDirections) !!}
                @endif
                @if(in_array($objectType, ['expense','revenue'], true))
                    {!! ExpandedForm::checkbox('is_payment_processor', 1) !!}
                @endif

                @if('liabilities' === $objectType)
                    <h3 class="bf-fs-head">{{ __('firefly.fs_debt') }}</h3>
                    {!! ExpandedForm::amountNoCurrency('opening_balance', null, ['label' => __('firefly.debt_start_amount')]) !!}
                    {!! ExpandedForm::date('opening_balance_date', null, ['label' => __('firefly.debt_start_date')]) !!}
                    {!! ExpandedForm::percentage('interest') !!}
                    {!! ExpandedForm::select('interest_period', $interestPeriods, null, ['helpText' => __('firefly.interest_period_help')]) !!}
                @elseif('asset' === $objectType)
                    <h3 class="bf-fs-head">{{ __('firefly.fs_balance') }}</h3>
                    {!! ExpandedForm::amountNoCurrency('opening_balance') !!}
                    {!! ExpandedForm::date('opening_balance_date') !!}
                    {!! ExpandedForm::amountNoCurrency('virtual_balance') !!}
                @endif
                @if($showNetWorth)
                    {!! ExpandedForm::checkbox('include_net_worth', 1) !!}
                @endif

                <h3 class="bf-fs-head">{{ __('firefly.fs_bank') }}</h3>
                {!! ExpandedForm::text('iban') !!}
                {!! ExpandedForm::text('BIC', null, ['maxlength' => 11]) !!}
                {!! ExpandedForm::text('account_number') !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', null, ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize ?? $filesize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('create','account') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('accounts.index', [$objectType]), 'save' => __('firefly.store_new_' . $objectType . '_account')])
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/accounts/create.js'])
    {{-- auto complete for object groups --}}
    <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
    <script src="v1/js/ff/object-groups/ac.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
@section('styles')
@endsection
