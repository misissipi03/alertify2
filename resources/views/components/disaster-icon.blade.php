@props(['type'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! App\Support\Disasters::type($type)['icon'] !!}</svg>
