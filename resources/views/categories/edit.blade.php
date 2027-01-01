@extends('layout.v3.session')
@section('content')

    <form data-ff-done="category" data-ff-land="answer" method="post" action="{{ route('categories.update',$category->id) }}" class="form-horizontal bf-fs"
          accept-charset="UTF-8"
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />
        <input type="hidden" name="id" value="{{ $category->id }}"/>
        @include('form.sheet.top', ['cancel' => route('categories.index'), 'save' => __('firefly.update_category')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_category') }}</h3>
                {!! ExpandedForm::text('name', $category->name) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_extras') }}</h3>
                {!! ExpandedForm::textarea('notes', $preFilled['notes'], ['helpText' => trans('firefly.field_supports_markdown')]) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}
                {!! ExpandedForm::objectGroup() !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('update','category') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('categories.index'), 'save' => __('firefly.update_category')])
    </form>
@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
    {{-- auto complete for object groups --}}
    <script src="v1/js/lib/bootstrap-simple-autocomplete.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
    <script src="v1/js/ff/object-groups/ac.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
