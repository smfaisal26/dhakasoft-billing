{{-- A shop inside a browser window, with an order SMS arriving on a phone. --}}
<svg viewBox="0 0 600 470" class="block w-full max-w-[640px] mx-auto" role="img" aria-label="An online shop in a browser, and an order SMS on a phone">
    <defs>
        <linearGradient id="fp-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffe3b8"/><stop offset="1" stop-color="#fff6e6"/></linearGradient>
        <linearGradient id="fp-glass" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#bfe8f7"/><stop offset="1" stop-color="#7fcdea"/></linearGradient>
        <clipPath id="fp-page"><path d="M20 78h500v392H20z"/></clipPath>
    </defs>
    <path d="M36 50h500v420H36z" fill="#0b7ba6"/>
    <path d="M20 52a18 18 0 0 1 18-18h464a18 18 0 0 1 18 18v418H20z" fill="#0f172a"/>
    <circle cx="44" cy="56" r="6" fill="#fb7a00"/><circle cx="64" cy="56" r="6" fill="#fff"/><circle cx="84" cy="56" r="6" fill="#16a6da"/>
    <rect x="110" y="44" width="290" height="24" rx="12" fill="#fff"/>
    <path d="M125 55v-3a4 4 0 0 1 8 0v3m-10 0h12v8h-12z" fill="none" stroke="#0f8a4b" stroke-width="2"/>
    <text x="145" y="61" font-size="14" font-weight="600" fill="#0f172a">yourbusiness.com</text>
    <g clip-path="url(#fp-page)">
        <path d="M20 78h500v392H20z" fill="url(#fp-sky)"/>
        <circle cx="440" cy="138" r="34" fill="#fb7a00"/>
        <path d="M20 300V214h46v-34h52v50h40v-70h60v60h54v-34h48v50h60v-72h54v46h86v90z" fill="#f6cf97"/>
        <path d="M20 430h500v40H20z" fill="#c98b52"/><path d="M20 430h500v9H20z" fill="#e0a56c"/>
        <path d="M70 200h340v232H70z" fill="#fff"/><path d="M376 200h34v232h-34z" fill="#dbe7ee"/>
        <path d="M84 150h312v50H84z" fill="#0f172a"/>
        <text x="240" y="184" text-anchor="middle" font-size="25" font-weight="700" fill="#fff">Your Shop</text>
        <path d="M94 268h166v112H94z" fill="#0f172a"/><path d="M100 274h154v100H100z" fill="url(#fp-glass)"/>
        <path d="M100 326h154v5H100z" fill="#0f172a"/>
        <path d="M112 300h22v26h-22zM184 296h28v30h-28z" fill="#fb7a00"/><path d="M142 288h32v38h-32z" fill="#fff"/><path d="M220 306h24v20h-24z" fill="#0b7ba6"/>
        <path d="M114 346h36v28h-36z" fill="#0b7ba6"/><path d="M160 352h26v22h-26z" fill="#fff"/><path d="M196 340h44v34h-44z" fill="#fb7a00"/>
        <path d="M284 268h84v164h-84z" fill="#0b7ba6"/><path d="M294 278h64v96h-64z" fill="url(#fp-glass)"/><circle cx="352" cy="394" r="5" fill="#fff"/>
        <path d="M306 306h40v22h-40z" fill="#fff"/><text x="326" y="322" text-anchor="middle" font-size="13" font-weight="700" fill="#0f8a4b">OPEN</text>
        <path d="M94 390h166v42H94z" fill="#dbe7ee"/>
        <path d="M70 248h354v14H70z" fill="#0f172a" opacity=".14"/>
        @for($i = 0; $i < 8; $i++)
        <path d="M{{ 74 + $i * 41.5 }} 200h41.500l{{ ($i - 3) * 2 }} 34a20.750 18 0 0 1-{{ 41.5 + 2 }} 0z" fill="{{ $i % 2 ? '#fff' : '#fb7a00' }}"/>
        @endfor
        <path d="M70 200h344v7H70z" fill="#0f172a" opacity=".18"/>
        <path d="M40 432l6-34h32l6 34z" fill="#a34e14"/><path d="M62 400c-26-8-28-34-18-46 14 8 18 24 18 46zm0 0c0-30 8-46 24-52 8 20-2 44-24 52z" fill="#2e8b57"/>
    </g>
    <path d="M412 268a22 22 0 0 1 22-22h122a22 22 0 0 1 22 22v202H412z" fill="#0b2536"/>
    <path d="M404 262a22 22 0 0 1 22-22h122a22 22 0 0 1 22 22v208H404z" fill="#0f172a"/>
    <path d="M412 264a16 16 0 0 1 16-16h118a16 16 0 0 1 16 16v206H412z" fill="#e6f5fb"/>
    <rect x="466" y="254" width="42" height="9" rx="4.500" fill="#0f172a"/>
    <text x="487" y="290" text-anchor="middle" font-size="14" font-weight="700" fill="#0f172a">SMS</text>
    <path d="M420 300h134v1.500H420z" fill="#b6d9e6"/>
    <path d="M432 314h100a12 12 0 0 1 12 12v44a12 12 0 0 1-12 12h-92l-16 12v-68a12 12 0 0 1 8-12z" fill="#fff"/>
    <text font-size="14" font-weight="600" fill="#0f172a"><tspan x="438" y="342">Your order is</tspan><tspan x="438" y="364">confirmed</tspan></text>
    <path d="M456 404h84a12 12 0 0 1 12 12v22l-14-8h-82a12 12 0 0 1-12-12v-2a12 12 0 0 1 12-12z" fill="#fb7a00"/>
    <text x="498" y="422" text-anchor="middle" font-size="14" font-weight="700" fill="#0f172a">Thank you!</text>
</svg>
