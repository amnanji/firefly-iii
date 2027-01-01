<div class="card bf-rec-next">
    <div class="card-header">
        <h3 class="card-title">{{ __('firefly.rec_next_dates') }}</h3>
    </div>
    <div class="card-body">
        <ul class="bf-rec-dates" id="bf-rec-dates" aria-live="polite"
            data-none="{{ __('firefly.rec_no_dates') }}"
            data-failed="{{ __('firefly.rec_dates_failed') }}">
            <li>{{ __('firefly.rec_no_dates') }}</li>
        </ul>
        <button data-bs-toggle="modal" data-bs-target="#calendarModal"
                class="btn btn-outline-secondary" type="button" id="calendar-link">{{ __('firefly.rec_open_calendar') }}</button>
    </div>
</div>
