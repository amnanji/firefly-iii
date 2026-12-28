<template x-if="formStates.loadingCurrencies">
    <span class="form-control-plaintext">
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
        </div>
    </span>
</template>
<div class="input-group">
    <template x-if="!formStates.loadingCurrencies">
        <select class="form-select bf-currency"
                :id="'foreign_currency_code_' + index"
                aria-label="{{ __('firefly.tx_sheet_foreign_currency') }}"
                x-model="transaction.foreign_currency_code">
            <template x-for="currency in formData.foreignCurrencies">
                <option :label="currency.name" :value="currency.code" :selected="transaction.foreign_currency_code == currency.code"
                        x-text="currency.name"></option>
            </template>
        </select>
    </template>
    <input type="text" step="any" min="0" inputmode="decimal"
           :id="'foreign_amount_' + index"
           aria-label="{{ __('form.foreign_amount') }}"
           :data-index="index"
           x-bind:disabled="transaction.reconciled"
           x-bind:readonly="transaction.reconciled"
           :class="{'is-invalid': transaction.errors.foreign_amount.length > 0, 'input-mask' : true, 'form-control': true}"
           x-model="transaction.foreign_amount"
           @change="changedForeignAmount"
           placeholder="0.00">
    <button tabindex="-1" class="btn btn-outline-secondary bf-clear" type="button" aria-label="{{ __('firefly.tx_sheet_clear') }}" @click="clearForeignAmount(index)"><em class="bi bi-x-lg"></em></button>
</div>
<template x-if="transaction.errors.foreign_amount.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.foreign_amount[0]"></div>
</template>
