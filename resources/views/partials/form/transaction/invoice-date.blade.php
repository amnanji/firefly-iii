<input type="date" class="form-control"
       :id="'invoice_date_' + index"
       aria-label="{{ __('firefly.pref_optional_tj_invoice_date') }}"
       @keyup.enter="save()"
       x-model="transaction.invoice_date"
       :data-index="index">
<template x-if="transaction.errors.invoice_date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.invoice_date[0]"></div>
</template>
