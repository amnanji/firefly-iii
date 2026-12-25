@extends('layout.v3.session')
@section('content')
    @if(0 === count($objectGroups))
        <x-empty-page :route="''" type="object-groups" object-type="default" />
    @endif

    @if(count($objectGroups) > 0)
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="card mb-2">
                <x-elements.card-header-with-menu :cardTitle="__('firefly.object_groups')" :route="''" :linkTitle="''"/>
                <div class="card-body p-0">
                    <table class="table bf-og-list" id="sortable">
                        <thead class="visually-hidden">
                        <tr>
                            <th>&nbsp;</th>
                            <th>{{ __('firefly.object_group_title') }}</th>
                            <th>{{ __('firefly.actions') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($objectGroups as $objectGroup)
                            <tr class="group-sortable" data-id="{{ $objectGroup['id'] }}" data-name="{{ e($objectGroup['title']) }}" data-order="{{ $objectGroup['order'] }}">
                                <td class="bf-og-drag"><span class="btn btn-sm bi bi-list group-handle"></span></td>
                                <td class="bf-og-group">
                                    <strong class="bf-og-title">{{ $objectGroup['title'] }}</strong>
                                    <ul class="bf-og-items">
                                        @foreach($objectGroup['piggyBanks'] as $piggyBank)
                                            <li><a href="{{ route('piggy-banks.show', [$piggyBank->id]) }}"><span class="bi bi-piggy-bank"></span><span>{{ $piggyBank->name }}</span></a></li>
                                        @endforeach
                                        @foreach($objectGroup['bills'] as $subscription)
                                            <li><a href="{{ route('subscriptions.show', [$subscription->id]) }}"><span class="bi bi-calendar"></span><span>{{ $subscription->name }}</span></a></li>
                                        @endforeach
                                        @foreach($objectGroup['accounts'] as $account)
                                            <li><a href="{{ route('accounts.show', [$account->id]) }}"><span class="bi bi-cash"></span><span>{{ $account->name }}</span></a></li>
                                        @endforeach
                                        @foreach($objectGroup['categories'] as $category)
                                            <li><a href="{{ route('categories.show', [$category->id]) }}"><span class="bi bi-bookmark"></span><span>{{ $category->name }}</span></a></li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="bf-og-actions">
                                    <div class="dropdown">
                                        <button class="btn btn-sm bf-og-more" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('firefly.actions') }}">
                                            <span class="bi bi-three-dots"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('object-groups.edit', [$objectGroup['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                                            <li><a class="dropdown-item text-danger" href="{{ route('object-groups.delete', [$objectGroup['id']]) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection
@section('scripts')
    @vite(['js/pages/generic.js'])
    <script src="v1/js/lib/jquery-ui.min.js?v={{ $FF_BUILD_TIME }}" type="text/javascript" nonce="{{ $JS_NONCE }}"></script>
     <script src="v1/js/ff/object-groups/index.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
