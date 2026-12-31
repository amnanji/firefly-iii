@extends('layout.v3.session')
@section('content')
    @if(1 === count($ruleGroups) && 0 === $ruleGroups[0]->count())
        @php $shownDemo = true @endphp
        <x-empty-page :route="route('rules.create', [$objectType])" type="rules" object-type="default" />
    @endif
    @php
        $moments = [
            'store-journal'     => __('firefly.rule_trigger_store_journal'),
            'update-journal'    => __('firefly.rule_trigger_update_journal'),
            'manual-activation' => __('firefly.rule_trigger_manual'),
        ];
        $total = $ruleGroups->sum(static fn ($group) => $group->rules->count());
    @endphp
    <div class="bf-rules">
        <div class="bf-rules-top">
            <p class="bf-rules-count">{{ trans_choice('firefly.rules_compact_rules', $total, ['count' => $total]) }}, {{ trans_choice('firefly.rules_compact_groups', count($ruleGroups), ['count' => count($ruleGroups)]) }}. {{ __('firefly.rules_compact_order') }}</p>
            <div class="bf-rules-buttons">
                <a class="btn btn-outline-secondary" id="new_rule_group" href="{{ route('rule-groups.create') }}?_from={{ urlencode($FF3_FROM) }}">{{ __('firefly.new_rule_group') }}</a>
                <a class="btn btn-primary new_rule" href="{{ route('rules.create') }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-plus-lg"></span> {{ __('firefly.new_rule') }}</a>
            </div>
        </div>

        <div class="bf-rules-search">
            <span class="bi bi-search" aria-hidden="true"></span>
            <input type="search" id="rules-search" placeholder="{{ __('firefly.rules_compact_search') }}" aria-label="{{ __('firefly.rules_compact_search') }}" autocomplete="off">
        </div>
        <div class="bf-rules-filters">
            <div class="btn-group" role="group" aria-label="{{ __('firefly.rules_compact_show') }}">
                <button type="button" class="btn btn-sm btn-outline-secondary rules-state active" data-state="all" aria-pressed="true">{{ __('firefly.rules_compact_all') }}</button>
                <button type="button" class="btn btn-sm btn-outline-secondary rules-state" data-state="on" aria-pressed="false">{{ __('firefly.rules_compact_on') }}</button>
                <button type="button" class="btn btn-sm btn-outline-secondary rules-state" data-state="off" aria-pressed="false">{{ __('firefly.rules_compact_off') }}</button>
            </div>
            <select class="form-select form-select-sm" id="rules-moment" aria-label="{{ __('firefly.rules_compact_runs') }}">
                <option value="">{{ __('firefly.rules_compact_runs') }}: {{ __('firefly.rules_compact_any_time') }}</option>
                @foreach($moments as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <span class="bf-rules-showing" id="rules-showing" aria-live="polite" data-text="{{ __('firefly.rules_compact_matching') }}"></span>
            <button type="button" class="btn btn-sm btn-link" id="rules-expand">{{ __('firefly.rules_compact_expand') }}</button>
            <button type="button" class="btn btn-sm btn-link" id="rules-collapse">{{ __('firefly.rules_compact_collapse') }}</button>
        </div>

        <div class="bf-rules-layout">
            <div class="card bf-rules-list">
                <p class="bf-rules-none d-none" id="rules-none">{{ __('firefly.rules_compact_none') }}</p>
                @foreach($ruleGroups as $ruleGroup)
                    <section class="bf-rules-group" data-group="{{ $ruleGroup->id }}" data-first="{{ $loop->first ? '1' : '0' }}">
                        <div class="bf-rules-group-head">
                            <button type="button" class="bf-rules-group-title" aria-expanded="true" aria-controls="rules-of-{{ $ruleGroup->id }}">
                                <span class="bi bi-chevron-right" aria-hidden="true"></span>
                                <span class="bf-rules-group-name">{{ $ruleGroup->title }}</span>
                                <span class="bf-rules-group-count" data-total="{{ $ruleGroup->rules->count() }}" data-all="{{ trans_choice('firefly.rules_compact_rules', $ruleGroup->rules->count(), ['count' => $ruleGroup->rules->count()]) }}" data-some="{{ __('firefly.rules_compact_some') }}">{{ trans_choice('firefly.rules_compact_rules', $ruleGroup->rules->count(), ['count' => $ruleGroup->rules->count()]) }}</span>
                                @if(!$ruleGroup->active)
                                    <span class="bf-rules-chip">{{ __('firefly.inactive') }}</span>
                                @endif
                            </button>
                            <a class="btn btn-sm btn-link bf-rules-group-run" href="{{ route('rule-groups.select-transactions', $ruleGroup->id) }}">{{ __('firefly.rules_compact_run_group') }}</a>
                            <div class="dropdown">
                                <button class="btn btn-sm bf-rules-row-more" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="{{ __('firefly.actions') }}: {{ $ruleGroup->title }}"><span class="bi bi-three-dots"></span></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="{{ route('rules.create', $ruleGroup->id) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-plus-circle"></span> {{ __('firefly.new_rule') }}</a></li>
                                    <li><a class="dropdown-item" href="{{ route('rule-groups.select-transactions', $ruleGroup->id) }}"><span class="bi bi-power"></span> {{ trans('firefly.apply_rule_group_selection', ['title' => $ruleGroup->title]) }}</a></li>
                                    <li><a class="dropdown-item" href="{{ route('rule-groups.edit', $ruleGroup->id) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                                    <li><a class="dropdown-item text-danger" href="{{ route('rule-groups.delete', $ruleGroup->id) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                                    @if($ruleGroup->order > 1)
                                        <li><button type="button" class="dropdown-item move-group" data-direction="up" data-id="{{ $ruleGroup->id }}"><span class="bi bi-arrow-up"></span> {{ __('firefly.move_rule_group_up') }}</button></li>
                                    @endif
                                    @if($ruleGroup->order < count($ruleGroups))
                                        <li><button type="button" class="dropdown-item move-group" data-direction="down" data-id="{{ $ruleGroup->id }}"><span class="bi bi-arrow-down"></span> {{ __('firefly.move_rule_group_down') }}</button></li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                        <div class="bf-rules-group-body" id="rules-of-{{ $ruleGroup->id }}">
                            @if('' !== (string) $ruleGroup->description)
                                <p class="bf-rules-group-about">{{ $ruleGroup->description }}</p>
                            @endif
                            @if(0 === $ruleGroup->rules->count())
                                <p class="bf-rules-group-about"><em>{{ __('firefly.no_rules_in_group') }}</em></p>
                            @endif
                            <ul class="bf-rules-row-list" data-group="{{ $ruleGroup->id }}">
                                @foreach($ruleGroup->rules as $rule)
                                    @php
                                        $moment = (string) $rule->ruleTriggers->firstWhere('trigger_type', 'user_action')?->trigger_value;
                                        $ifs    = [];
                                        foreach ($rule->ruleTriggers as $trigger) {
                                            if ('user_action' !== $trigger->trigger_type) {
                                                $ifs[] = ['text' => trans('firefly.rule_trigger_'.get_root_search_operator($trigger->trigger_type), ['trigger_value' => $trigger->trigger_value]), 'stop' => $trigger->stop_processing, 'active' => $trigger->active];
                                            }
                                        }
                                        $thens  = [];
                                        foreach ($rule->ruleActions as $action) {
                                            $thens[] = ['text' => trans('firefly.rule_action_'.$action->action_type, ['action_value' => $action->action_value]), 'stop' => $action->stop_processing, 'active' => $action->active];
                                        }
                                        $editUrl = route('rules.edit', $rule->id).'?_from='.urlencode($FF3_FROM);
                                        $testUrl = route('rules.search', $rule->id).'?_from='.urlencode($FF3_FROM);
                                        $search  = implode(' ', array_merge([$rule->title, (string) $rule->description], array_column($ifs, 'text'), array_column($thens, 'text')));
                                    @endphp
                                    <li class="bf-rules-row @if(!$rule->active) bf-rules-row-off @endif" data-id="{{ $rule->id }}" data-active="{{ $rule->active ? '1' : '0' }}" data-moment="{{ $moment }}" data-search="{{ $search }}">
                                        <span class="bf-rules-row-handle rule-handle prio_buttons bi bi-grip-vertical" aria-hidden="true"></span>
                                        <span class="form-check form-switch">
                                            <input class="form-check-input bf-rules-row-toggle" type="checkbox" role="switch" @checked($rule->active) aria-label="{{ trans('firefly.rules_compact_toggle', ['title' => $rule->title]) }}">
                                        </span>
                                        <a class="bf-rules-row-name" href="{{ $editUrl }}">{{ $rule->title }}</a>
                                        <span class="bf-rules-row-summary rule-triggers">
                                            @if(count($ifs) > 0)
                                                {{ $ifs[0]['text'] }}@if(count($ifs) > 1) +{{ count($ifs) - 1 }}@endif
                                            @endif
                                            <span aria-hidden="true">&rarr;</span>
                                            {{ implode(', ', array_column($thens, 'text')) }}
                                        </span>
                                        <span class="bf-rules-row-chips">
                                            @if(count($ifs) > 1)
                                                <span class="bf-rules-chip">{{ $rule->strict ? __('firefly.rules_compact_all') : __('firefly.rules_compact_any') }}</span>
                                            @endif
                                            @if($rule->stop_processing)
                                                <span class="bf-rules-chip">{{ __('firefly.rules_compact_stops') }}</span>
                                            @endif
                                        </span>
                                        <div class="dropdown">
                                            <button class="btn btn-sm bf-rules-row-more test_buttons" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="{{ __('firefly.actions') }}: {{ $rule->title }}"><span class="bi bi-three-dots"></span></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item" href="{{ $editUrl }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                                                <li><a class="dropdown-item @if(!$rule->strict) test_rule_triggers @endif" data-id="{{ $rule->id }}" href="{{ $testUrl }}"><span class="bi bi-flask"></span> {{ __('firefly.test_rule_triggers') }}</a></li>
                                                @if($rule->active)
                                                    <li><a class="dropdown-item bf-rules-row-run" href="{{ route('rules.select-transactions', $rule->id) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-power"></span> {{ trans('firefly.apply_rule_selection', ['title' => $rule->title]) }}</a></li>
                                                @endif
                                                <li><button type="button" class="dropdown-item duplicate-rule" data-id="{{ $rule->id }}"><span class="bi bi-copy"></span> {{ trans('firefly.duplicate_rule', ['title' => $rule->title]) }}</button></li>
                                                <li><a class="dropdown-item text-danger" href="{{ route('rules.delete', $rule->id) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                                            </ul>
                                        </div>
                                        <template class="bf-rules-row-detail">
                                            <div class="bf-rules-detail-head">
                                                <h3>{{ $rule->title }}</h3>
                                                <span class="bf-rules-chip" data-on="{{ __('firefly.rules_compact_on') }}" data-off="{{ __('firefly.rules_compact_off') }}">{{ $rule->active ? __('firefly.rules_compact_on') : __('firefly.rules_compact_off') }}</span>
                                            </div>
                                            <p class="bf-rules-detail-muted">{{ $ruleGroup->title }}@if(array_key_exists($moment, $moments)) &middot; {{ $moments[$moment] }}@endif</p>
                                            @if('' !== (string) $rule->description)
                                                <div class="bf-rules-detail-about markdown">{!! parse_markdown($rule->description) !!}</div>
                                            @endif
                                            <p class="bf-rules-detail-muted">{{ count($ifs) > 1 ? ($rule->strict ? __('firefly.rules_compact_if_all') : __('firefly.rules_compact_if_any')) : __('firefly.rules_compact_if_one') }}</p>
                                            <ul class="bf-rules-detail-pills">
                                                @foreach($ifs as $line)
                                                    <li @class(['bf-rules-detail-off' => !$line['active']])>{{ $line['text'] }}@if($line['stop']) <span class="bi bi-stop-circle" title="{{ __('firefly.rules_compact_stops') }}"></span>@endif</li>
                                                @endforeach
                                            </ul>
                                            <p class="bf-rules-detail-muted">{{ __('firefly.rules_compact_then') }}</p>
                                            <ul class="bf-rules-detail-pills bf-rules-detail-then">
                                                @foreach($thens as $line)
                                                    <li @class(['bf-rules-detail-off' => !$line['active']])>{{ $line['text'] }}@if($line['stop']) <span class="bi bi-stop-circle" title="{{ __('firefly.rules_compact_stops') }}"></span>@endif</li>
                                                @endforeach
                                            </ul>
                                            <div class="bf-rules-detail-buttons">
                                                <a class="btn btn-primary" href="{{ $editUrl }}">{{ __('firefly.edit') }}</a>
                                                <a class="btn btn-outline-secondary @if(!$rule->strict) test_rule_triggers @endif" data-id="{{ $rule->id }}" href="{{ $testUrl }}">{{ __('firefly.rules_compact_test') }}</a>
                                                @if($rule->active)
                                                    <a class="btn btn-outline-secondary bf-rules-row-run" href="{{ route('rules.select-transactions', $rule->id) }}?_from={{ urlencode($FF3_FROM) }}">{{ __('firefly.rules_compact_run_on') }}</a>
                                                @endif
                                                <button type="button" class="btn btn-outline-secondary duplicate-rule" data-id="{{ $rule->id }}">{{ __('firefly.rules_compact_duplicate') }}</button>
                                                @if(count($ruleGroups) > 1)
                                                    <select class="form-select bf-rules-detail-move" data-id="{{ $rule->id }}" aria-label="{{ __('firefly.rules_compact_move') }}">
                                                        <option value="">{{ __('firefly.rules_compact_move') }}</option>
                                                        @foreach($ruleGroups as $other)
                                                            @if($other->id !== $ruleGroup->id)
                                                                <option value="{{ $other->id }}">{{ $other->title }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                @endif
                                                <a class="btn btn-outline-danger" href="{{ route('rules.delete', $rule->id) }}?_from={{ urlencode($FF3_FROM) }}">{{ __('firefly.delete') }}</a>
                                            </div>
                                        </template>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endforeach
            </div>
            <aside class="card bf-rules-pane" id="rules-pane" aria-live="polite">
                <p class="bf-rules-detail-muted">{{ __('firefly.rules_compact_pick') }}</p>
            </aside>
        </div>
    </div>

    @include('rules.partials.test-trigger-modal')
@endsection
@section('scripts')
    @vite(['js/pages/generic-nodates.js'])
    <script nonce="{{ $JS_NONCE }}">
        var moveRuleGroupUrl = '{{ route('rule-groups.move') }}';
        var duplicateRuleUrl = '{{ route('rules.duplicate') }}';
    </script>
    <script src="v1/js/lib/jquery-ui.min.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
    <script src="v1/js/ff/rules/index.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
