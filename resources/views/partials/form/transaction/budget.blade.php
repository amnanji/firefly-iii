<template x-if="groupProperties.transactionType != 'deposit' && groupProperties.transactionType != 'transfer'">
    <div>
<template x-if="formStates.loadingBudgets">
    <span class="form-control-plaintext">
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
        </div>
    </span>
</template>
        <template x-if="!formStates.loadingBudgets">
            <select class="form-select"
                    :id="'budget_id_' + index"
                    aria-label="{{ __('firefly.budget') }}"
                    x-model="transaction.budget_id"
                    @keyup.enter="save()">
                <template x-for="budget in formData.budgets">
                    <template x-if="budget.active || budget.id == transaction.budget_id || 0 === budget.id">
                        <option :label="budget.name" :value="budget.id" :selected="budget.id == transaction.budget_id"
                                x-text="budget.name"></option>
                    </template>
                </template>
            </select>
        </template>
    </div>
</template>
