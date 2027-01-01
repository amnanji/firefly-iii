<div data-count="{{ $count }}" class="rule-trigger-holder bf-rf-row">
    <select name="triggers[{{ $count }}][type]" class="form-select bf-rf-type" aria-label="{{ __('firefly.trigger') }}">
        @foreach($triggers as $key => $type)
            <option value="{{ $key }}" label="{{ $type }}" @if($oldTrigger === $key) selected @endif>{{ $type }}</option>
        @endforeach
    </select>
    <div class="bf-rf-value position-relative">
        <input autocomplete="off" type="text" value="{{ $oldValue }}" name="triggers[{{ $count }}][value]" class="form-control" aria-label="{{ __('firefly.trigger_value') }}">
        @if($errors->has('triggers.' . $count . '.value'))
            <p class="text-danger small mb-0">{{ $errors->first('triggers.' . $count . '.value') }}</p>
        @endif
    </div>
    <label class="bf-rf-check">
        <input type="checkbox" class="form-check-input bf-rf-not" name="triggers[{{ $count }}][prohibited]" value="1" @if($oldProhibited) checked @endif />
        {{ __('firefly.rf_not') }}
    </label>
    <label class="bf-rf-check">
        <input type="checkbox" class="form-check-input trigger-stop-processing" name="triggers[{{ $count }}][stop_processing]" value="1" @if($oldChecked) checked @endif />
        {{ __('firefly.rf_stop_here') }}
    </label>
    <button type="button" class="btn btn-link bf-rf-remove remove-trigger" aria-label="{{ __('firefly.rf_remove_condition') }}"><span class="bi bi-trash" aria-hidden="true"></span></button>
</div>
