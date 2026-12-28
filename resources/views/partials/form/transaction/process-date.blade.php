<input type="date" class="form-control"
       :id="'process_date_' + index"
       aria-label="{{ __('firefly.pref_optional_tj_process_date') }}"
       @keyup.enter="save()"
       x-model="transaction.process_date"
       :data-index="index">
<template x-if="transaction.errors.process_date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.process_date[0]"></div>
</template>
