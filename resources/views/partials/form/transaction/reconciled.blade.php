<template x-if="true === transaction.ogReconciled">
    <div class="form-check">
        <input class="form-check-input" x-model="transaction.reconciled" type="checkbox" :id="'reconciled_' + index">
        <label class="form-check-label" :for="'reconciled_' + index">{{ __('firefly.is_reconciled') }}</label>
    </div>
</template>
