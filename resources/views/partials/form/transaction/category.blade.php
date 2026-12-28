<div class="input-group">
    <input type="text" class="form-control ac-category"
           :id="'category_name_' + index"
           aria-label="{{ __('firefly.category') }}"
           @keydown="keyUpFromCategory"
           x-model="transaction.category_name"
           :data-index="index"
           placeholder="{{ __('firefly.category') }}">
    <button tabindex="-1" class="btn btn-outline-secondary bf-clear" type="button" aria-label="{{ __('firefly.tx_sheet_clear') }}" @click="clearCategory(index)"><em class="bi bi-x-lg"></em></button>
</div>
