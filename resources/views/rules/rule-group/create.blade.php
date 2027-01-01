@extends('layout.v3.session')
@section('content')
    <form method="POST" action="{{ route('rule-groups.store') }}" accept-charset="UTF-8" class="form-horizontal bf-fs" id="store" data-ff-done="rule-group" data-ff-land="answer">
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input type="hidden" name="_from" value="{{ $from }}" />
        @include('form.sheet.top', ['cancel' => route('rules.index'), 'save' => __('firefly.store_new_rule_group')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_rule_group') }}</h3>
                {!! ExpandedForm::text('title') !!}
                {!! ExpandedForm::textarea('description') !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('create','rule-group') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('rules.index'), 'save' => __('firefly.store_new_rule_group')])
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
@endsection
