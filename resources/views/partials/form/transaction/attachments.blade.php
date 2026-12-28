<template x-if="true === formBehaviour.customFields.attachments">
    <input type="file" multiple
           class="form-control attachments"
           :id="'attachments_' + index"
           aria-label="{{ __('firefly.attachments') }}"
           :data-index="index"
           name="attachments[]">
</template>
