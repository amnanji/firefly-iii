<template x-if="true === formBehaviour.customFields.external_url">
    <div>
        <input type="text"
               :id="'external_url_' + index"
               aria-label="{{ __('firefly.external_url') }}"
               x-model="transaction.external_url"
               :data-index="index"
               :class="{'is-invalid': transaction.errors.external_url.length > 0, 'form-control': true}"
               placeholder="https://">
        <template x-if="transaction.errors.external_url.length > 0">
            <div class="invalid-feedback d-block" x-text="transaction.errors.external_url[0]"></div>
        </template>
    </div>
</template>
