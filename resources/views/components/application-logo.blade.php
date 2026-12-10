@php($logoId = 'travelin-logo-' . \Illuminate\Support\Str::uuid())

<svg viewBox="0 0 320 172" xmlns="http://www.w3.org/2000/svg" role="img" aria-labelledby="{{ $logoId }}-title" {{ $attributes->merge(['class' => 'travelin-logo']) }}>
    <title id="{{ $logoId }}-title">travel-in logo</title>
    <defs>
        <linearGradient id="{{ $logoId }}-wave-gradient" x1="20" y1="100" x2="300" y2="100" gradientUnits="userSpaceOnUse">
            <stop stop-color="#0F4C81" />
            <stop offset="1" stop-color="#29ABE2" />
        </linearGradient>
        <linearGradient id="{{ $logoId }}-road-gradient" x1="70" y1="80" x2="270" y2="30" gradientUnits="userSpaceOnUse">
            <stop stop-color="#6AB04C" />
            <stop offset="1" stop-color="#F7931E" />
        </linearGradient>
        <linearGradient id="{{ $logoId }}-bus-gradient" x1="82" y1="28" x2="166" y2="70" gradientUnits="userSpaceOnUse">
            <stop stop-color="#0F4C81" />
            <stop offset="1" stop-color="#6AB04C" />
        </linearGradient>
        <style>
            .travelin-logo {
                display: block;
                height: auto;
                overflow: visible;
            }

            .travelin-wave {
                animation: travelin-wave-slide 4s ease-in-out infinite alternate;
            }

            .travelin-sun {
                transform-box: fill-box;
                transform-origin: center;
                animation: travelin-sun-pulse 2.4s ease-in-out infinite alternate;
            }

            .travelin-bus {
                animation: travelin-drive 3s ease-in-out infinite alternate;
            }

            .travelin-car {
                animation: travelin-drive 3s ease-in-out 0.4s infinite alternate;
            }

            .travelin-bus-body,
            .travelin-car-body {
                animation: travelin-bounce 0.65s ease-in-out infinite alternate;
            }

            .travelin-wheel {
                transform-box: fill-box;
                transform-origin: center;
                animation: travelin-wheel-spin 1s linear infinite;
            }

            @keyframes travelin-drive {
                from { transform: translateX(-12px); }
                to { transform: translateX(12px); }
            }

            @keyframes travelin-bounce {
                from { transform: translateY(0); }
                to { transform: translateY(-2px); }
            }

            @keyframes travelin-wheel-spin {
                to { transform: rotate(360deg); }
            }

            @keyframes travelin-wave-slide {
                from { transform: translateX(-6px); }
                to { transform: translateX(6px); }
            }

            @keyframes travelin-sun-pulse {
                from { transform: scale(1); }
                to { transform: scale(1.08); }
            }

            @media (prefers-reduced-motion: reduce) {
                .travelin-wave,
                .travelin-sun,
                .travelin-bus,
                .travelin-car,
                .travelin-bus-body,
                .travelin-car-body,
                .travelin-wheel {
                    animation: none;
                }
            }
        </style>
    </defs>

    <path d="M12 86C28 68 39 68 53 81c8 7 15 7 25 0l17-14 28 15-24 13H14zM226 81l25-18c9-7 17-5 24 3l18 19h-60z" fill="#6AB04C" />
    <g class="travelin-wave">
        <path d="M18 96c42-19 78 19 123 3 48-18 83-15 162-37v22c-74 26-112 22-157 38-50 18-88-18-128 2z" fill="url(#{{ $logoId }}-wave-gradient)" />
        <path d="M22 104c39-13 72 16 117 2 50-16 91-14 157-35" fill="none" stroke="#fff" stroke-linecap="round" stroke-width="2" opacity=".8" />
    </g>
    <path d="M36 91c43-3 72-11 110-28 43-20 76-33 119-35" fill="none" stroke="#fff" stroke-linecap="round" stroke-width="15" />
    <path d="M36 91c43-3 72-11 110-28 43-20 76-33 119-35" fill="none" stroke="url(#{{ $logoId }}-road-gradient)" stroke-linecap="round" stroke-width="9" />

    <circle class="travelin-sun" cx="279" cy="14" r="10" fill="#F7931E" />

    <g class="travelin-bus">
        <g class="travelin-bus-body">
            <path d="M79 37 88 20c3-6 8-9 15-9h40c7 0 12 3 16 9l8 17v29H79z" fill="url(#{{ $logoId }}-bus-gradient)" stroke="#fff" stroke-linejoin="round" stroke-width="3" />
            <rect x="94" y="17" width="13" height="17" rx="3" fill="#EAF6FC" />
            <rect x="111" y="17" width="13" height="17" rx="3" fill="#EAF6FC" />
            <rect x="128" y="17" width="13" height="17" rx="3" fill="#EAF6FC" />
            <rect x="145" y="19" width="12" height="15" rx="3" fill="#EAF6FC" />
            <path d="M81 42h83v14H81z" fill="#0F4C81" opacity=".24" />
        </g>
        <g class="travelin-wheel">
            <circle cx="98" cy="67" r="9" fill="#1E293B" stroke="#fff" stroke-width="2" />
            <circle cx="98" cy="67" r="3" fill="#E2E8F0" />
        </g>
        <g class="travelin-wheel">
            <circle cx="149" cy="67" r="9" fill="#1E293B" stroke="#fff" stroke-width="2" />
            <circle cx="149" cy="67" r="3" fill="#E2E8F0" />
        </g>
    </g>

    <g class="travelin-car">
        <g class="travelin-car-body">
            <path d="m193 45 8-13c3-5 7-7 13-7h20c5 0 9 2 12 6l8 14v12h-61z" fill="#F7931E" stroke="#fff" stroke-linejoin="round" stroke-width="3" />
            <path d="m207 32-6 12h20V29h-6c-4 0-6 1-8 3zm18-3v15h23l-6-10c-2-3-5-5-9-5z" fill="#FFF7ED" />
        </g>
        <g class="travelin-wheel">
            <circle cx="205" cy="57" r="7" fill="#1E293B" stroke="#fff" stroke-width="2" />
            <circle cx="205" cy="57" r="2.5" fill="#E2E8F0" />
        </g>
        <g class="travelin-wheel">
            <circle cx="241" cy="57" r="7" fill="#1E293B" stroke="#fff" stroke-width="2" />
            <circle cx="241" cy="57" r="2.5" fill="#E2E8F0" />
        </g>
    </g>

    <text x="158" y="160" fill="#0F4C81" font-family="Poppins, sans-serif" font-size="42" font-weight="800" letter-spacing="-1.5" text-anchor="end">travel</text>
    <text x="160" y="160" fill="#F7931E" font-family="Poppins, sans-serif" font-size="42" font-weight="800" letter-spacing="-1.5">-in</text>
</svg>
