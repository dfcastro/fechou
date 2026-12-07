{{-- Ilustração vetorial decorativa. Não representa serviço efetivamente realizado. --}}
<div aria-hidden="true" class="pointer-events-none absolute inset-0 flex items-center justify-center overflow-hidden">
    <div class="absolute -right-6 -top-12 size-44 rounded-full border border-white/10 bg-white/5"></div>
    <div class="absolute right-12 top-4 size-24 rounded-full border border-white/10"></div>
    <svg width="106" height="106" viewBox="0 0 100 100" fill="none"
        stroke="{{ $theme['accent'] }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
        style="opacity: 0.48; max-width: 28%; height: auto;">
        @switch($theme['icon'])
            @case('technology')
                <rect x="18" y="19" width="64" height="51" rx="7"/>
                <path d="M34 81h32M50 70v11M30 35h40M30 46h21M30 57h35"/>
                <circle cx="67" cy="46" r="4"/>
                @break
            @case('antenna')
                <path d="M50 24v58M36 82h28M37 82l13-33 13 33M24 37a37 37 0 0 1 52 0M33 46a24 24 0 0 1 34 0M42 55a11 11 0 0 1 16 0"/>
                <circle cx="50" cy="22" r="4"/>
                @break
            @case('construction')
                <path d="M16 81h68M27 81V40l23-15 23 15v41M27 41h46M42 81V55h16v26M17 43l33-24 33 24"/>
                @break
            @case('security')
                <rect x="17" y="25" width="66" height="47" rx="8"/>
                <path d="m28 49 14 14 30-31M27 80h46M50 72v8"/>
                @break
            @case('nature')
                <path d="M48 82V25M48 61C22 62 15 43 26 25c15-1 25 12 22 36ZM49 55c24 1 37-20 26-36-19 0-29 15-26 36ZM27 82h46"/>
                @break
            @case('camera')
                <rect x="17" y="31" width="66" height="45" rx="8"/>
                <circle cx="50" cy="53" r="15"/><circle cx="50" cy="53" r="7"/>
                <path d="m32 31 8-11h20l8 11M72 42h2"/>
                @break
            @case('sparkle')
                <path d="m50 14 9 26 26 9-26 9-9 27-9-27-26-9 26-9 9-26ZM21 12l3 8 8 3-8 3-3 8-3-8-8-3 8-3 3-8Z"/>
                @break
            @case('heart')
                <path d="M50 80 21 52C-2 26 30 13 50 35c20-22 52-9 29 17L50 80Z"/>
                @break
            @case('vehicle')
                <path d="M18 64V45l10-24h44l10 24v19H18ZM18 45h64M35 21l-6 24M65 21l6 24"/>
                <circle cx="32" cy="67" r="8"/><circle cx="68" cy="67" r="8"/>
                @break
            @case('book')
                <path d="M50 78c-12-8-23-10-36-7V25c13-3 24-1 36 7v46ZM50 78c12-8 23-10 36-7V25c-13-3-24-1-36 7v46Z"/>
                @break
            @case('documents')
                <rect x="27" y="13" width="46" height="74" rx="6"/>
                <path d="M37 29h26M37 41h26M37 53h14M37 67h26"/>
                @break
            @default
                <rect x="21" y="33" width="58" height="44" rx="8"/>
                <path d="M35 33v-7a7 7 0 0 1 7-7h16a7 7 0 0 1 7 7v7M21 51h58M43 46h14v10H43Z"/>
        @endswitch
    </svg>
</div>
