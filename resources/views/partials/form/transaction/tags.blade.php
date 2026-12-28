<select class="form-select ac-tags"
        :id="'tags_' + index"
        aria-label="{{ __('firefly.tags') }}"
        :name="'tags['+index+'][]'"
        x-model="transaction.tags"
        multiple>
    <option value="">{{ __('firefly.select_tag') }}</option>
</select>
