@extends('layout.v3.session')
@section('content')
    <div class="row">
        <div class="col-lg-12 col-sm-12 col-md-12">
            <div class="card mb-2 bf-cu-card">
                <x-elements.card-header-with-menu :cardTitle="__('firefly.currencies')" :route="route('currencies.create')" :linkTitle="__('firefly.create_currency')"/>
                <div class="card-body p-0 bf-cu-box">
                    <p class="bf-cu-intro">
                        {{ __('firefly.currencies_intro') }}
                        {{ __('firefly.currencies_default_disabled') }}
                        {{ __('firefly.currencies_switch_default') }}
                    </p>
                    @if($currencies->count() > 0)
                        <div class="bf-cu-pages">
                            {{ $currencies->links('pagination.bootstrap-4') }}
                        </div>
                        <table class="table table-hover bf-cu-list">
                            <thead>
                            <tr>
                                <th>{{ __('firefly.currency') }}</th>
                                <th class="bf-cu-decimals">{{ __('firefly.number_of_decimals') }}</th>
                                <th class="bf-cu-menu"><span class="visually-hidden">{{ __('firefly.actions') }}</span></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($currencies as $currency)
                                <tr>
                                    <td class="bf-cu-name">
                                        <span class="@if(!$currency->userGroupEnabled) text-muted @else fw-semibold @endif">{{ $currency->name }}</span>
                                        <span class="bf-cu-code">({{ $currency->code }}) ({{ $currency->symbol }})</span>
                                        @if($currency->id === $primaryCurrency->id)
                                            <span class="badge text-bg-success" id="default-currency">{{ __('firefly.primary_currency_button') }}</span>
                                        @endif
                                        @if(!$currency->userGroupEnabled)
                                            <span class="badge text-bg-secondary">{{ __('firefly.currency_is_disabled') }}</span>
                                        @endif
                                        <small class="bf-cu-inline">{{ __('firefly.number_of_decimals') }}: {{ $currency->decimal_places }}</small>
                                    </td>
                                    <td class="bf-cu-decimals">{{ $currency->decimal_places }}</td>
                                    <td class="bf-cu-menu text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm bf-cu-more" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('firefly.actions') }}">
                                                <span class="bi bi-three-dots"></span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                @if($isOwner)
                                                    <li><a class="dropdown-item" href="{{ route('currencies.edit',[$currency['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                                                    <li><a class="dropdown-item text-danger" href="{{ route('currencies.delete',[$currency['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                                                @endif
                                                @if($currency->userGroupEnabled)
                                                    <li><a class="dropdown-item disable-currency" href="#" data-code="{{ $currency['code'] }}"><span class="bi bi-app"></span> {{ __('firefly.disable_currency') }}</a></li>
                                                @endif
                                                @if(!$currency->userGroupEnabled)
                                                    <li><a class="dropdown-item enable-currency" href="#" data-code="{{ $currency['code'] }}"><span class="bi bi-check"></span> {{ __('firefly.enable_currency') }}</a></li>
                                                @endif
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="bf-cu-pages">
                            {{ $currencies->links('pagination.bootstrap-4') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    @vite(['js/pages/generic.js'])
     <script nonce="{{ $JS_NONCE }}">
        var redirectUrl = "{{ route('currencies.index') }}";
        var updateCurrencyUrl = "{{ route('api.v1.currencies.update', ['']) }}";
    </script>
     <script src="v1/js/ff/currencies/index.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
