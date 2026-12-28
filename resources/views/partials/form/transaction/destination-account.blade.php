<template x-if="transaction.destination_account.loading">
    <span class="form-control-plaintext">
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
        </div>
    </span>
</template>
<template x-if="!transaction.destination_account.loading">
    <div class="input-group">
        <input type="text"
               :class="{'is-invalid': transaction.errors.destination_account.length > 0, 'form-control': true, 'ac-dest': true}"
               :id="'dest_' + index"
               aria-label="{{ __('firefly.destination_account') }}"
               x-model="entries[index].destination_account.alpine_name"
               :data-index="index"
               @keydown="keyUpFromDestination"
               @changed="changedDestinationAccount"
               x-bind:disabled="true===transaction.destination_account.disabled || transaction.reconciled"
               x-bind:readonly="true===transaction.destination_account.disabled || transaction.reconciled"
               placeholder="{{ __('firefly.destination_account') }}">
        <button x-bind:disabled="true===transaction.destination_account.disabled" tabindex="-1" class="btn btn-outline-secondary bf-clear" type="button" aria-label="{{ __('firefly.tx_sheet_clear') }}" @click="clearDestinationAccount(index)"><em class="bi bi-x-lg"></em></button>
    </div>
</template>
<template x-if="true===transaction.destination_account.disabled">
    <div class="small form-control-feedback">{{ __('firefly.disabled_split_account_dest') }}</div>
</template>
<template x-if="transaction.errors.destination_account.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.destination_account[0]"></div>
</template>
