<template x-if="true === formBehaviour.customFields.location">
    <div>
        <template x-if="null === transaction.longitude">
            <div x-init="displayMap(index)"
                 :data-add-marker="transaction.hasLocation ? 'true' : 'false'"
                 :data-longitude="formBehaviour.defaultCoordinates.longitude"
                 :data-latitude="formBehaviour.defaultCoordinates.latitude"
                 :data-zoom-level="formBehaviour.defaultCoordinates.zoom_level"
                 :id="'location_map_' + index" class="map-size location-map" :data-index="index">
            </div>
        </template>
        <template x-if="null !== transaction.longitude">
            <div x-init="displayMap(index)"
                 :data-add-marker="transaction.hasLocation ? 'true' : 'false'"
                 :data-longitude="transaction.longitude"
                 :data-latitude="transaction.latitude"
                 :data-zoom-level="transaction.zoom_level"
                 :id="'location_map_' + index" class="map-size location-map" :data-index="index">
            </div>
        </template>
        <span class="muted small">
            <template x-if="!transaction.hasLocation">
                <span>{{ __('firefly.click_tap_location') }}</span>
            </template>
            <template x-if="transaction.hasLocation">
                <a :data-index="index" href="#" @click.prevent="clearLocation">{{ __('firefly.clear_location') }}</a>
            </template>
        </span>
    </div>
</template>
