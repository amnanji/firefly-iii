<div class="input-group">
    <input type="search" class="form-control ac-description"
           :id="'description_' + index"
           aria-label="{{ __('firefly.description') }}"
           @change="changedDescription"
           @keydown="keyUpFromDescription"
           x-model="transaction.description"
           :class="{'is-invalid': transaction.errors.description.length > 0, 'form-control': true}"
           :data-index="index"
           placeholder="{{ __('firefly.description') }}">
    <button tabindex="-1" class="btn btn-outline-secondary bf-clear" type="button" aria-label="{{ __('firefly.tx_sheet_clear') }}" @click="clearDescription(index)"><em class="bi bi-x-lg"></em></button>
</div>
<template x-if="transaction.errors.description.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.description[0]"></div>
</template>
