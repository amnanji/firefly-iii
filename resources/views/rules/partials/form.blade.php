{{-- The rule form, shared by create and edit: one column in the order a rule runs, and a live test beside it. --}}
@php
    $posted = null !== old('_token');
    $value  = static fn (string $key, mixed $default) => $posted ? old($key) : $default;
    $strict = (bool) $value('strict', $defaults['strict']);
    $when   = $value('trigger', $defaults['trigger']) ?? 'store-journal';
@endphp
<div class="bf-rf-top">
    <p class="bf-rf-intro">{{ $intro }}</p>
    <div class="bf-rf-buttons">
        <a class="btn btn-outline-secondary" href="{{ route('rules.index') }}" data-ff-cancel>{{ __('form.cancel') }}</a>
        <button type="button" class="btn btn-outline-secondary bf-rf-test d-none d-md-inline-block">{{ __('firefly.rf_test') }}</button>
        <button type="submit" class="btn btn-primary">{{ $saveLabel }}</button>
    </div>
</div>

<div class="bf-rf-sentence">
    <span class="bf-rf-label">{{ __('firefly.rf_in_plain_words') }}</span>
    <p class="mb-0" id="bf-rf-sentence" aria-live="polite"
       data-lang="{{ app()->getLocale() }}"
       data-store-journal="{{ __('firefly.rf_when_created') }}"
       data-update-journal="{{ __('firefly.rf_when_updated') }}"
       data-manual-activation="{{ __('firefly.rf_when_manual') }}"
       data-if="{{ __('firefly.rf_if') }}"
       data-then="{{ __('firefly.rf_then_word') }}"
       data-and="{{ __('firefly.rf_and') }}"
       data-or="{{ __('firefly.rf_or') }}"
       data-not="{{ __('firefly.rf_not_word') }}"
       data-off="{{ __('firefly.rf_is_off') }}"></p>
</div>

<div class="bf-rf-layout">
    <div class="bf-rf-main">
        <section class="card" id="mandatory">
            <div class="card-header"><h3 class="card-title"><span class="bf-rf-step">1</span> {{ __('firefly.rf_the_rule') }}</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="bf-rf-title">{{ __('form.title') }}</label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" id="bf-rf-title" name="title" value="{{ $value('title', $defaults['title']) }}" autocomplete="off">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="bf-rf-group">{{ __('form.rule_group_id') }}</label>
                        <select class="form-select" id="bf-rf-group" name="rule_group_id">
                            @foreach($ruleGroups as $group)
                                <option value="{{ $group->id }}" @if((int) $value('rule_group_id', $defaults['rule_group_id']) === $group->id) selected @endif>{{ $group->title }}</option>
                            @endforeach
                        </select>
                        @error('rule_group_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="bf-rf-description">{{ __('form.description') }} <span class="bf-rf-help">({{ __('firefly.rf_optional_markdown') }})</span></label>
                        <textarea class="form-control" id="bf-rf-description" name="description" rows="2">{{ $value('description', $defaults['description']) }}</textarea>
                        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-check form-switch bf-rf-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="bf-rf-active" name="active" value="1" @if($value('active', $defaults['active'])) checked @endif>
                    <label class="form-check-label" for="bf-rf-active">{{ __('firefly.rf_rule_is_on') }}<span class="bf-rf-help">{{ __('firefly.rule_help_active') }}</span></label>
                </div>
                <div class="form-check form-switch bf-rf-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="bf-rf-stop" name="stop_processing" value="1" @if($value('stop_processing', $defaults['stop_processing'])) checked @endif>
                    <label class="form-check-label" for="bf-rf-stop">{{ __('firefly.rf_stop_group') }}<span class="bf-rf-help">{{ __('firefly.rf_stop_group_help') }}</span></label>
                </div>
            </div>
        </section>

        <section class="card rule-trigger-box">
            <div class="card-header"><h3 class="card-title"><span class="bf-rf-step">2</span> {{ __('firefly.rf_when_and_if') }}</h3></div>
            <div class="card-body">
                <fieldset class="bf-rf-field">
                    <legend>{{ __('firefly.rf_run_when') }}</legend>
                    <div class="bf-rf-seg">
                        @foreach(all_journal_triggers() as $key => $label)
                            <input type="radio" class="btn-check" name="trigger" id="bf-rf-when-{{ $key }}" value="{{ $key }}" autocomplete="off" @if($when === $key) checked @endif>
                            <label for="bf-rf-when-{{ $key }}">{{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset class="bf-rf-field">
                    <legend>{{ __('firefly.rf_match') }}</legend>
                    <div class="bf-rf-seg">
                        <input type="radio" class="btn-check" name="strict" id="bf-rf-all" value="1" autocomplete="off" @if($strict) checked @endif>
                        <label for="bf-rf-all">{{ __('firefly.rf_all') }}</label>
                        <input type="radio" class="btn-check" name="strict" id="bf-rf-any" value="0" autocomplete="off" @if(!$strict) checked @endif>
                        <label for="bf-rf-any">{{ __('firefly.rf_any') }}</label>
                    </div>
                    <p class="bf-rf-help">{{ __('firefly.rf_match_help') }}</p>
                </fieldset>
                <div class="rule-trigger-tbody">
                    @foreach($oldTriggers as $trigger)
                        {!! $trigger !!}
                    @endforeach
                </div>
                <p class="bf-rf-help">{{ __('firefly.rf_condition_help') }}</p>
                <button type="button" class="btn btn-outline-secondary add_rule_trigger"><span class="bi bi-plus" aria-hidden="true"></span> {{ __('firefly.rf_add_condition') }}</button>
            </div>
        </section>

        <section class="card rule-action-box">
            <div class="card-header"><h3 class="card-title"><span class="bf-rf-step">3</span> {{ __('firefly.rf_then_do') }}</h3></div>
            <div class="card-body">
                <div class="rule-action-tbody">
                    @foreach($oldActions as $action)
                        {!! $action !!}
                    @endforeach
                </div>
                <p class="bf-rf-help">{{ __('firefly.rf_action_help') }}</p>
                <button type="button" class="btn btn-outline-secondary add_rule_action"><span class="bi bi-plus" aria-hidden="true"></span> {{ __('firefly.rf_add_action') }}</button>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3 class="card-title"><span class="bf-rf-step">4</span> {{ __('firefly.rf_after_saving') }}</h3></div>
            <div class="card-body">
                <label class="bf-rf-check">
                    <input type="checkbox" class="form-check-input" name="run_after_form" value="1" @if(old('run_after_form')) checked @endif>
                    {{ __('firefly.rf_run_after') }}
                </label>
                <p class="bf-rf-help">{{ __('firefly.rf_run_after_help') }}</p>
                <label class="bf-rf-check">
                    <input type="checkbox" class="form-check-input" name="{{ $returnName }}" value="1" @if(old($returnName)) checked @endif>
                    {{ $returnLabel }}
                </label>
            </div>
        </section>

        <div class="bf-rf-buttons justify-content-end">
            <a class="btn btn-outline-secondary" href="{{ route('rules.index') }}" data-ff-cancel>{{ __('form.cancel') }}</a>
            <button type="button" class="btn btn-outline-secondary bf-rf-test">{{ __('firefly.rf_test') }}</button>
            <button type="submit" class="btn btn-primary">{{ $saveLabel }}</button>
        </div>
    </div>

    <aside class="card bf-rf-live test_rule_triggers" id="bf-rf-live" tabindex="-1"
           data-incomplete="{{ __('firefly.rf_incomplete') }}"
           data-failed="{{ __('firefly.rf_test_failed') }}">
        <div class="card-header">
            <h3 class="card-title">{{ __('firefly.rf_live_test') }}</h3>
            <span class="badge rounded-pill text-bg-secondary float-end">{{ __('firefly.rf_nothing_changed') }}</span>
        </div>
        <div class="card-body">
            <div class="bf-rf-count" aria-live="polite">&hellip;</div>
            <p class="bf-rf-help bf-rf-status"></p>
            <div class="bf-rf-matches"></div>
            <button type="button" class="btn btn-outline-secondary bf-rf-all-matches d-none"></button>
        </div>
    </aside>
</div>
