<template x-if="'edit' !== formBehaviour.formType">
    <div>
<template x-if="formStates.loadingPiggyBanks">
    <span class="form-control-plaintext">
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">{{ __('firefly.thinking') }}</span>
        </div>
    </span>
</template>
        <template x-if="!formStates.loadingPiggyBanks">
            <select class="form-select"
                    :id="'piggy_bank_id_' + index"
                    aria-label="{{ __('firefly.piggy_bank') }}"
                    @keyup.enter="save()"
                    x-model="transaction.piggy_bank_id">
                <template x-for="group in formData.piggyBanks">
                    <optgroup :label="group.name">
                        <template x-for="piggyBank in group.piggyBanks">
                            <option :label="piggyBank.name" :value="piggyBank.id" x-text="piggyBank.name"></option>
                        </template>
                    </optgroup>
                </template>
            </select>
        </template>
    </div>
</template>
<template x-if="transaction.errors.piggy_bank_id.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.piggy_bank_id[0]"></div>
</template>
