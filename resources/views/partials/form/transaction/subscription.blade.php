<template x-if="groupProperties.transactionType != 'transfer' && groupProperties.transactionType != 'deposit'">
    <div>
<template x-if="formStates.loadingSubscriptions">
    <span class="form-control-plaintext">
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
        </div>
    </span>
</template>
        <template x-if="!formStates.loadingSubscriptions">
            <select class="form-select"
                    :id="'bill_id_' + index"
                    aria-label="{{ __('firefly.subscription') }}"
                    @keyup.enter="save()"
                    x-model="transaction.bill_id">
                <template x-for="group in formData.subscriptions">
                    <optgroup :label="group.name">
                        <template x-for="subscription in group.subscriptions">
                            <option :label="subscription.name" :value="subscription.id"
                                    :selected="subscription.id == transaction.bill_id"
                                    x-text="subscription.name"></option>
                        </template>
                    </optgroup>
                </template>
            </select>
        </template>
    </div>
</template>
