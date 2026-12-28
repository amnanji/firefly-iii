<template x-if="true === formBehaviour.customFields.notes">
    <textarea class="form-control" rows="2"
              :id="'notes_' + index"
              aria-label="{{ __('firefly.notes') }}"
              x-model="transaction.notes"
              placeholder="{{ __('firefly.notes') }}"></textarea>
</template>
