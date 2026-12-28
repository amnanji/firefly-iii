<input type="date" class="form-control"
       :id="'book_date_' + index"
       aria-label="{{ __('firefly.pref_optional_tj_book_date') }}"
       @keyup.enter="save()"
       x-model="transaction.book_date"
       :data-index="index">
<template x-if="transaction.errors.book_date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.book_date[0]"></div>
</template>
