@extends('layout.v3.session')
@section('content')
    <div x-data="create" id="form" class="bf-tf">
        <x-transaction.messages/>
        <x-transaction.sheet/>
    </div>
@endsection
@section('scripts')
    @vite(['js/pages/transactions/create.js'])
@endsection
