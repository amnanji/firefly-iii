<input type="date" class="form-control"
       :id="'due_date_' + index"
       aria-label="{{ __('firefly.pref_optional_tj_due_date') }}"
       @keyup.enter="save()"
       x-model="transaction.due_date"
       :data-index="index">
<template x-if="transaction.errors.due_date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.due_date[0]"></div>
</template>
