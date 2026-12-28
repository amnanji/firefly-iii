<input type="date" class="form-control"
       :id="'interest_date_' + index"
       aria-label="{{ __('firefly.pref_optional_tj_interest_date') }}"
       @keyup.enter="save()"
       x-model="transaction.interest_date"
       :data-index="index">
<template x-if="transaction.errors.interest_date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.interest_date[0]"></div>
</template>
