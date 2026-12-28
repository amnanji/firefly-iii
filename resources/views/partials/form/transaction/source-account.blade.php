<template x-if="transaction.source_account.loading">
    <span class="form-control-plaintext">
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
        </div>
    </span>
</template>
<template x-if="!transaction.source_account.loading">
    <div class="input-group">
        <input type="text"
               :class="{'is-invalid': transaction.errors.source_account.length > 0, 'form-control': true, 'ac-source': true}"
               :id="'source_' + index"
               aria-label="{{ __('firefly.source_account') }}"
               x-model="transaction.source_account.alpine_name"
               :data-index="index"
               @keydown="keyUpFromSource"
               @changed="changedSourceAccount"
               x-bind:disabled="true===transaction.source_account.disabled || transaction.reconciled"
               x-bind:readonly="true===transaction.source_account.disabled || transaction.reconciled"
               placeholder="{{ __('firefly.source_account') }}">
        <button tabindex="-1" class="btn btn-outline-secondary bf-clear" type="button" aria-label="{{ __('firefly.tx_sheet_clear') }}" @click="clearSourceAccount(index)"><em class="bi bi-x-lg"></em></button>
    </div>
</template>
<template x-if="true===transaction.source_account.disabled">
    <div class="small form-control-feedback">{{ __('firefly.disabled_split_account_src') }}</div>
</template>
<template x-if="transaction.errors.source_account.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.source_account[0]"></div>
</template>
