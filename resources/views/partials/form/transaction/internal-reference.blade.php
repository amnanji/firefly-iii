<template x-if="true === formBehaviour.customFields.internal_reference">
    <input type="search" class="form-control"
           :id="'internal_reference_' + index"
           aria-label="{{ __('firefly.internal_reference') }}"
           x-model="transaction.internal_reference"
           :data-index="index"
           placeholder="{{ __('firefly.internal_reference') }}">
</template>
