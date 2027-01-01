{{-- the schedule read back in plain words; filled in by live-summary.js. --}}
<div class="bf-rf-sentence" id="bf-rec-sentence"
     data-currencies="{{ json_encode($currencySymbols) }}"
     data-paid="{{ __('firefly.rec_paid') }}"
     data-received="{{ __('firefly.rec_received') }}"
     data-moved="{{ __('firefly.rec_moved') }}"
     data-skip="{{ __('firefly.rec_skip') }}"
     data-once="{{ __('firefly.rec_once') }}"
     data-times="{{ __('firefly.rec_times') }}"
     data-until="{{ __('firefly.rec_until') }}"
     data-forever="{{ __('firefly.rec_forever') }}"
     data-cash="{{ __('firefly.rec_cash') }}"
     data-off="{{ __('firefly.rec_off') }}"
     data-incomplete="{{ __('firefly.rec_incomplete') }}">
    <span class="bf-rf-label">{{ __('firefly.rf_in_plain_words') }}</span>
    <span class="bf-rec-words">{{ __('firefly.rec_incomplete') }}</span>
</div>
