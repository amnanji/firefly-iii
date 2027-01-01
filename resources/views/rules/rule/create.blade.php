@extends('layout.v3.session')
@section('content')

    <form method="POST" action="{{ route('rules.store') }}" accept-charset="UTF-8" class="bf-rf" id="store" data-ff-done="rule" data-ff-land="answer">
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input type="hidden" name="_from" value="{{ $from }}"/>
        <input type="hidden" name="return_to_bill" value="@if($returnToBill??false)true @else false @endif"/>
        <input type="hidden" name="bill_id" value="@if(null !== ($bill??null)){{ $bill->id }} @else 0 @endif"/>
        @include('rules.partials.form', [
            'intro'       => null !== ($bill ?? null) ? trans('firefly.create_rule_for_bill_txt', ['name' => $bill->name]) : trans('firefly.rf_new_intro'),
            'saveLabel'   => trans('firefly.store_new_rule'),
            'returnName'  => 'create_another',
            'returnLabel' => trans('firefly.create_another'),
            'defaults'    => [
                'title'           => $preFilled['title'] ?? '',
                'rule_group_id'   => $ruleGroup?->id,
                'description'     => $preFilled['description'] ?? '',
                'trigger'         => 'store-journal',
                'active'          => true,
                'stop_processing' => false,
                'strict'          => $preFilled['strict'] ?? true,
            ],
        ])
    </form>

@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])

    {{-- new auto complete --}}
    <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>

    <script nonce="{{ $JS_NONCE }}">
        var triggerCount = {{ $triggerCount }};
        var actionCount = {{ $actionCount }};
    </script>
    <script src="v1/js/ff/rules/create-edit.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
