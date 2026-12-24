{{-- Replaces Laravel's white layout for the error pages that Firefly III does not have a view for, like 419. --}}
@extends('layout.v3.blank')
@section('status_code')@yield('code')@endsection
@section('status')@yield('message')@endsection
