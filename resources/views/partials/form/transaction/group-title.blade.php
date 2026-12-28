<template x-if="entries.length > 1">
    <div class="bf-group-title">
        <label for="group-title" class="form-label">{{ __('firefly.tx_sheet_group_title') }}</label>
        <input type="text" class="form-control ac-group-title"
               id="group-title"
               @change="changedGroupTitle"
               @keyup.enter="save()"
               x-model="groupProperties.title"
               :class="{'is-invalid': groupProperties.titleErrors.length > 0, 'form-control': true}">
        <template x-if="groupProperties.titleErrors.length > 0">
            <div class="invalid-feedback d-block" x-text="groupProperties.titleErrors[0]"></div>
        </template>
    </div>
</template>
