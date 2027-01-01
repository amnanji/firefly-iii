<div data-count="{{ $count }}" class="rule-action-holder bf-rf-row bf-rf-row-action">
    {{-- TODO error when invalid name --}}
    <select name="actions[{{ $count }}][type]" class="form-select bf-rf-type" aria-label="{{ __('firefly.action') }}">
        @foreach(all_rule_actions() as $key => $type)
            <option value="{{ $key }}" label="{{ $type }}" @if($key === $oldAction) selected @endif>{{ $type }}</option>
        @endforeach
    </select>
    <div class="bf-rf-value position-relative">
        <input autocomplete="off" type="text" value="{{ $oldValue }}" name="actions[{{ $count }}][value]" class="form-control" aria-label="{{ __('firefly.action_value') }}">
        @if($errors->has('actions.' . $count . '.value'))
            <p class="text-danger small mb-0">{{ $errors->first('actions.' . $count . '.value') }}</p>
        @endif
    </div>
    <label class="bf-rf-check">
        <input type="checkbox" class="form-check-input" name="actions[{{ $count }}][stop_processing]" value="1" @if($oldChecked) checked @endif />
        {{ __('firefly.rf_stop_here') }}
    </label>
    <button type="button" class="btn btn-link bf-rf-remove remove-action" aria-label="{{ __('firefly.rf_remove_action') }}"><span class="bi bi-trash" aria-hidden="true"></span></button>
</div>
