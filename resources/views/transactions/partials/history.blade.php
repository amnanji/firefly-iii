<div class="card mb-2 bf-history">
    <div class="card-body">
        @if(count($history['entries']) > 0)
            <div class="bf-history-filters">
                <div class="btn-group" role="group" aria-label="{{ __('firefly.history_who') }}">
                    @foreach(['all' => 'history_all', 'you' => 'history_filter_you', 'rule' => 'history_filter_rules', 'system' => 'history_filter_system'] as $kind => $label)
                        <button type="button" class="btn btn-sm btn-outline-secondary bf-history-who @if('all' === $kind) active @endif" data-kind="{{ $kind }}" aria-pressed="{{ 'all' === $kind ? 'true' : 'false' }}">
                            {{ __('firefly.' . $label) }}
                            {{ count(array_filter($history['entries'], static fn (array $entry): bool => 'all' === $kind || $entry['who']['kind'] === $kind)) }}
                        </button>
                    @endforeach
                </div>
                @if(count($history['splits']) > 1)
                    <select class="form-select form-select-sm bf-history-split" aria-label="{{ __('firefly.split') }}">
                        <option value="">{{ __('firefly.history_all_splits') }}</option>
                        @foreach($history['splits'] as $split)
                            <option value="{{ $split['id'] }}">{{ $split['label'] }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        @endif

        @php $day = null; @endphp
        @foreach($history['entries'] as $entry)
            @if($day !== $entry['time']->format('Y-m-d'))
                @if(null !== $day)
                    </ul>
                    </section>
                @endif
                @php $day = $entry['time']->format('Y-m-d'); @endphp
                <section class="bf-history-day">
                <h3 class="bf-history-date">{{ $entry['time']->isoFormat($monthAndDayFormat) }}</h3>
                <ul class="bf-history-list">
            @endif
            <li class="bf-history-entry" data-kind="{{ $entry['who']['kind'] }}" data-split="{{ $entry['split']['id'] ?? '' }}">
                <span class="bf-history-avatar bf-history-{{ $entry['who']['kind'] }}" aria-hidden="true"><span class="bi {{ ['you' => 'bi-person', 'other' => 'bi-person', 'rule' => 'bi-magic', 'system' => 'bi-gear'][$entry['who']['kind']] }}"></span></span>
                <div class="bf-history-what">
                    <div>
                        @if(null !== $entry['who']['link'])
                            <a class="fw-semibold" href="{{ $entry['who']['link'] }}">{{ $entry['who']['name'] }}</a>
                        @else
                            <strong>{{ $entry['who']['name'] }}</strong>
                        @endif
                        <span class="text-body-secondary">&middot;</span>
                        {{ $entry['action'] }}
                        @if(null !== $entry['split'])
                            <span class="badge text-bg-secondary bf-history-badge">{{ $entry['split']['label'] }}</span>
                        @endif
                    </div>
                    @if(null !== $entry['before'] || null !== $entry['after'])
                        <div class="bf-history-change">
                            @foreach(null === $entry['before'] ? ['after'] : ['before', 'after'] as $side)
                                @php $value = $entry[$side]; @endphp
                                @if('after' === $side && null !== $entry['before'])
                                    <span class="bi bi-arrow-right" aria-hidden="true"></span>
                                @endif
                                <span class="bf-history-{{ $side }}">
                                    @if(null === $value)
                                        @if('after' === $side)
                                            <em class="text-body-secondary">{{ __('firefly.history_empty_value') }}</em>
                                        @endif
                                    @elseif('money' === $value['type'])
                                        {!! format_amount_by_symbol($value['value']['amount'], $value['value']['currency_symbol'], $value['value']['decimal_places'], false) !!}
                                        {{ $value['value']['piggy'] }}
                                        @php $other = $entry['before' === $side ? 'after' : 'before']['value'] ?? null; @endphp
                                        {{-- two currencies can share a symbol --}}
                                        @if(is_array($other) && ($other['currency_symbol'] ?? '') === $value['value']['currency_symbol'] && ($other['currency_code'] ?? '') !== ($value['value']['currency_code'] ?? ''))
                                            {{ $value['value']['currency_code'] ?? '' }}
                                        @endif
                                    @elseif('day' === $value['type'])
                                        {{ $value['value']->isoFormat($monthAndDayFormat) }}
                                    @elseif('date' === $value['type'])
                                        {{ $value['value']->isoFormat($dateTimeFormat) }}
                                    @else
                                        {{ $value['value'] }}
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                    @if('' !== $entry['via'])
                        <div class="small text-body-secondary">{{ $entry['via'] }}</div>
                    @endif
                </div>
                <time class="bf-history-time text-body-secondary" datetime="{{ $entry['time']->toIso8601String() }}">{{ $entry['time']->format('H:i') }}</time>
            </li>
        @endforeach
        @if(null !== $day)
            </ul>
            </section>
        @endif

        <p class="text-body-secondary mb-0 bf-history-nothing @if(count($history['entries']) > 0) d-none @endif">{{ __('firefly.history_nothing') }}</p>
        <p class="small text-body-secondary mt-3 mb-0">{{ __('firefly.history_note') }}</p>
    </div>
</div>
