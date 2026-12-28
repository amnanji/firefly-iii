<template x-if="'unknown' !== groupProperties.transactionType">
    <p class="bf-type" x-text="i18next.t('firefly.you_create_' + groupProperties.transactionType)"></p>
</template>
