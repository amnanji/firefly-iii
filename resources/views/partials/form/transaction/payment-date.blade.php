<input type="date" class="form-control"
       :id="'payment_date_' + index"
       aria-label="{{ __('firefly.pref_optional_tj_payment_date') }}"
       @keyup.enter="save()"
       x-model="transaction.payment_date"
       :data-index="index">
<template x-if="transaction.errors.payment_date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.payment_date[0]"></div>
</template>
