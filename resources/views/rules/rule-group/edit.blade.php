@extends('layout.v3.session')
@section('content')
    <form method="post" action="{{ route('rule-groups.update',$ruleGroup->id) }}" data-ff-done="rule-group" data-ff-land="answer" class="form-horizontal bf-fs"
          accept-charset="UTF-8"
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input type="hidden" name="id" value="{{ $ruleGroup->id }}"/>
        @include('form.sheet.top', ['cancel' => route('rules.index'), 'save' => __('firefly.update_rule_group')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_rule_group') }}</h3>
                {!! ExpandedForm::text('title', $ruleGroup->title) !!}
                {{-- only correct way to do active checkbox --}}
                {!! ExpandedForm::checkbox('active', 1) !!}
                {!! ExpandedForm::textarea('description', $ruleGroup->description) !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('update','rule-group') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('rules.index'), 'save' => __('firefly.update_rule_group')])
    </form>

@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
@endsection
