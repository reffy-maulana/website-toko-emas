@props(['value', 'format' => 'text'])

@if ($format === 'money')
    Rp{{ number_format((int) $value, 0, ',', '.') }}
@elseif ($format === 'weight')
    {{ number_format((float) $value, 3, ',', '.') }} g
@elseif ($format === 'count')
    {{ number_format((int) $value, 0, ',', '.') }}
@else
    {{ $value ?? '—' }}
@endif
