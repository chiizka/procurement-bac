@props(['value'])

@if ($value)
    @php
        $localTime = is_string($value) ? \Illuminate\Support\Carbon::parse($value, 'Asia/Manila') : $value;
    @endphp
    <time {{ $attributes }} datetime="{{ $localTime->format('Y-m-d\TH:i') }}+08:00">{{ $localTime->format('M j, Y g:i A') }} PHT</time>
@endif
