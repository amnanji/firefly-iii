@extends('layout.v3.session')
@section('content')
    <!-- set location data high up -->
     <script nonce="{{ $JS_NONCE }}">
        var locations = {!! json_encode($locations) !!};
        var mapboxToken = "{{ config('firefly.mapbox_api_key') }}";
    </script>


    <form data-ff-done="tag" data-ff-land="answer" method="post" action="{{ route('tags.update',$tag->id) }}" class="form-horizontal bf-fs" accept-charset="UTF-8"
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
        <input type="hidden" name="id" value="{{ $tag->id }}"/>
        <input type="hidden" name="_from" value="{{ $from }}" />

        @include('form.sheet.top', ['cancel' => route('tags.index'), 'save' => __('firefly.update_tag')])

        <div class="card bf-fs-card">
            <div class="card-body">
                <h3 class="bf-fs-head">{{ __('firefly.fs_tag') }}</h3>
                {!! ExpandedForm::text('tag', $tag->tag) !!}

                <h3 class="bf-fs-head">{{ __('firefly.fs_tag_extras') }}</h3>
                {!! ExpandedForm::date('date', $tag->date?->format('Y-m-d')) !!}
                {!! ExpandedForm::textarea('description', $tag->description) !!}
                {!! ExpandedForm::file('attachments[]', ['multiple' => 'multiple', 'helpText' => trans('firefly.upload_max_file_size', ['size' => print_nice_filesize($uploadSize)])]) !!}

                <div class="bf-fs-options">
                    {!! ExpandedForm::optionsList('update','tag') !!}
                </div>
            </div>
        </div>

        @include('form.sheet.bottom', ['cancel' => route('tags.index'), 'save' => __('firefly.update_tag')])
    </form>

@endsection
@section('scripts')
    @vite(['js/pages/generic.js'])
    <script src="v1/js/ff/tags/create-edit.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
@section('styles')
    <link href="v1/css/jquery-ui/jquery-ui.structure.min.css?v={{ $FF_BUILD_TIME }}" type="text/css" rel="stylesheet"
          media="all" nonce="{{ $JS_NONCE }}">
    <link href="v1/css/jquery-ui/jquery-ui.theme.min.css?v={{ $FF_BUILD_TIME }}" type="text/css" rel="stylesheet"
          media="all" nonce="{{ $JS_NONCE }}">
@endsection
