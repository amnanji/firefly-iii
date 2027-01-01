@extends('layout.v3.session')
@section('content')

    <form method="post" action="{{ route('rules.update', $rule->id) }}" data-ff-done="rule" data-ff-land="answer" class="bf-rf" accept-charset="UTF-8">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}"/>
        <input type="hidden" name="id" value="{{ $rule->id }}"/>
        @include('rules.partials.form', [
            'intro'       => trans('firefly.rf_in_group', ['group' => $rule->ruleGroup->title, 'nr' => $rule->order, 'count' => $rule->ruleGroup->rules()->count()]),
            'saveLabel'   => trans('firefly.update_rule'),
            'returnName'  => 'return_to_edit',
            'returnLabel' => trans('firefly.after_update_create_another'),
            'defaults'    => [
                'title'           => $rule->title,
                'rule_group_id'   => $rule->rule_group_id,
                'description'     => $rule->description,
                'trigger'         => $primaryTrigger,
                'active'          => $rule->active,
                'stop_processing' => $rule->stop_processing,
                'strict'          => $rule->strict,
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
