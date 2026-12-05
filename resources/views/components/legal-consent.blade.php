@props(['lead' => 'Dengan mendaftar'])
@php
    ['terms' => $terms, 'privacy' => $privacy] = \App\Support\LegalConsent::pages();
@endphp
<p {{ $attributes->merge(['class' => 'muted small']) }}>{{ $lead }}, kamu menyetujui @if ($terms?->is_published)<a href="{{ url($terms->slug) }}">{{ $terms->title }}</a>@else{{ $terms->title ?? 'Syarat & Ketentuan' }}@endif dan @if ($privacy?->is_published)<a href="{{ url($privacy->slug) }}">{{ $privacy->title }}</a>@else{{ $privacy->title ?? 'Kebijakan Privasi' }}@endif.</p>
