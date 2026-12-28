<input type="date" class="form-control" :id="'date_' + index"
       aria-label="{{ __('firefly.date') }}"
       :value="datePart(index)"
       @change="setDatePart"
       @blur="restoreDatePart"
       :data-index="index"
       @keyup.enter="save()"
       x-bind:disabled="true===transaction.date_disabled"
       x-bind:readonly="true===transaction.date_disabled">
<template x-if="transaction.errors.date.length > 0">
    <div class="invalid-feedback d-block" x-text="transaction.errors.date[0]"></div>
</template>
