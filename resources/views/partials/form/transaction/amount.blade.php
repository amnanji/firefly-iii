<div class="input-group">
    <span class="input-group-text" x-show="formData.amountCurrency" x-text="formData.amountCurrency ? formData.amountCurrency.code : ''"></span>
    <input type="text" step="any" min="0" inputmode="decimal"
           :id="'amount_' + index"
           aria-label="{{ __('firefly.amount') }}"
           :data-index="index"
           x-bind:disabled="transaction.reconciled"
           x-bind:readonly="transaction.reconciled"
           :class="{'is-invalid': transaction.errors.amount.length > 0, 'input-mask' : true, 'form-control': true}"
           x-model="transaction.amount"
           @keyup.enter="save()"
           @change="changedAmount"
           placeholder="0.00">
    <button tabindex="-1" class="btn btn-outline-secondary bf-clear" type="button" aria-label="{{ __('firefly.tx_sheet_clear') }}" @click="clearAmount(index)"><em class="bi bi-x-lg"></em></button>
</div>
<template x-if="transaction.errors.amount.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.amount[0]"></div>
</template>
