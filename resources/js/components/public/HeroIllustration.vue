<template>
    <svg
        class="hero-illustration"
        viewBox="0 0 520 420"
        role="img"
        aria-label="Ilustrasi ujian online di tablet dengan nilai dan piala"
    >
        <circle class="ill-soft" cx="260" cy="210" r="190" />
        <circle class="ill-accent" cx="420" cy="84" r="46" />
        <circle class="ill-secondary" cx="62" cy="336" r="20" />
        <circle class="ill-primary" cx="468" cy="236" r="10" />

        <!-- Tablet -->
        <rect class="ill-dark ill-shadow" x="110" y="70" width="300" height="250" rx="22" />
        <rect class="ill-white" x="124" y="84" width="272" height="222" rx="12" />
        <rect class="ill-primary" x="124" y="84" width="272" height="40" rx="12" />
        <rect class="ill-primary" x="124" y="104" width="272" height="20" />
        <rect class="ill-white" x="146" y="97" width="84" height="14" rx="7" opacity="0.9" />
        <circle class="ill-accent" cx="360" cy="104" r="11" />

        <!-- Pertanyaan -->
        <rect class="ill-line" x="146" y="142" width="228" height="10" rx="5" />
        <rect class="ill-line" x="146" y="160" width="160" height="10" rx="5" />

        <!-- Pilihan jawaban -->
        <rect class="ill-option" x="146" y="186" width="228" height="28" rx="10" />
        <circle class="ill-radio" cx="164" cy="200" r="7" />
        <rect class="ill-line" x="182" y="196" width="110" height="8" rx="4" />

        <rect class="ill-option ill-option--on" x="146" y="220" width="228" height="28" rx="10" />
        <circle class="ill-primary" cx="164" cy="234" r="8" />
        <path class="ill-check" d="M160 234 l3 3 l6 -6" />
        <rect class="ill-line" x="182" y="230" width="130" height="8" rx="4" />

        <rect class="ill-option" x="146" y="254" width="228" height="28" rx="10" />
        <circle class="ill-radio" cx="164" cy="268" r="7" />
        <rect class="ill-line" x="182" y="264" width="90" height="8" rx="4" />

        <rect class="ill-secondary" x="304" y="286" width="70" height="14" rx="7" />

        <!-- Kartu nilai -->
        <g class="ill-float">
            <rect class="ill-white ill-shadow" x="340" y="268" width="140" height="86" rx="16" />
            <circle class="ill-ring-bg" cx="380" cy="311" r="20" />
            <circle
                class="ill-ring"
                cx="380"
                cy="311"
                r="20"
                stroke-dasharray="100 126"
                transform="rotate(-90 380 311)"
            />
            <text class="ill-text" x="380" y="316" font-size="13" text-anchor="middle">80%</text>
            <rect class="ill-line" x="412" y="298" width="52" height="8" rx="4" />
            <rect class="ill-line" x="412" y="314" width="36" height="8" rx="4" />
        </g>

        <!-- Piala -->
        <g class="ill-float ill-float--b">
            <circle class="ill-white ill-shadow" cx="84" cy="124" r="34" />
            <path class="ill-secondary" d="M72 108 h24 v14 a12 12 0 0 1 -24 0 z" />
            <rect class="ill-secondary" x="80" y="134" width="8" height="7" />
            <rect class="ill-secondary" x="74" y="141" width="20" height="5" rx="2" />
        </g>
    </svg>
</template>
