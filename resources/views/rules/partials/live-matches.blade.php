@foreach($rows as $index => $row)
    <a class="bf-rf-match @if($index >= 5) d-none @endif" href="{{ route('transactions.show', [$row['transaction_group_id']]) }}">
        <span class="bf-rf-match-name">{{ $row['description'] }}<small>{{ $row['date']->isoFormat($monthAndDayFormat) }}</small></span>
        <span class="bf-rf-match-amount">{!! format_amount_by_code($row['amount'], $row['currency_code']) !!}</span>
    </a>
@endforeach
