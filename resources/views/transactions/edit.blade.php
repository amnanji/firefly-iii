@extends('layout.v3.session')
@section('scripts')
    @vite(['js/pages/transactions/edit.js'])
@endsection
@section('content')
    <div x-data="transactions" id="form" class="bf-tf">
        <x-transaction.messages/>
        <x-transaction.sheet/>
    </div>
@endsection
