@extends('layout.v3.session')
@section('content')
    <form data-ff-done="category" data-ff-land="answer" method="POST" action="{{ route('categories.store') }}" accept-charset="UTF-8" class="form-horizontal bf-fs" id="store" enctype="multipart/form-data">
        <input name="_token" type="hidden" value="{{ csrf_token() }}">
        <input type="hidden" name="_from" value="{{ $from }}" />
        @include('form.sheet.top', ['cancel' => route('categories.index'), 'save' => __('firefly.store_category')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_category') }}</h3>
                {!! ExpandedForm::text('name') !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', null, ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('create','category') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('categories.index'), 'save' => __('firefly.store_category')])
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/generic.js'])
     <script src="v1/js/ff/budgets/create.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
