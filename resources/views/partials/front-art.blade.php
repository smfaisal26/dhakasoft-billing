{{-- Drawings for the front page, in the style of its banner. $art picks one; each sits on the bottom edge of its box. --}}
@switch($art)
@case('domain')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <circle cx="140" cy="118" r="82" fill="#0b7ba6"/><circle cx="140" cy="118" r="82" fill="none" stroke="#0f172a" stroke-width="5"/>
    <path d="M58 118h164M72 74h136M72 162h136M140 36c-52 46-52 118 0 164M140 36c52 46 52 118 0 164" fill="none" stroke="#bfe8f7" stroke-width="4"/>
    <rect x="16" y="88" width="248" height="56" rx="14" fill="#0f172a"/><rect x="22" y="82" width="248" height="56" rx="14" fill="#fff"/>
    <text x="40" y="117" font-size="21" font-weight="700" fill="#0f172a">yourbusiness<tspan fill="#c2410c">.com</tspan></text>
    <circle cx="245" cy="110" r="14" fill="#0f8a4b"/><path d="M238 110l5 5 9-10" fill="none" stroke="#fff" stroke-width="3.500" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@break
@case('hosting')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M70 180V30a10 10 0 0 1 10-10h140a10 10 0 0 1 10 10v150z" fill="#0f172a"/><path d="M200 20h20a10 10 0 0 1 10 10v150h-30z" fill="#020617"/>
    @foreach([34, 74, 114, 154] as $i => $y)
    <rect x="82" y="{{ $y }}" width="136" height="32" rx="5" fill="{{ $i === 1 ? '#fb7a00' : '#e6f5fb' }}"/>
    <circle cx="98" cy="{{ $y + 16 }}" r="5" fill="{{ $i === 1 ? '#0f172a' : '#0f8a4b' }}"/><circle cx="113" cy="{{ $y + 16 }}" r="5" fill="#0b7ba6"/>
    <path d="M136 {{ $y + 11 }}h68M136 {{ $y + 21 }}h68" stroke="#0f172a" stroke-width="4" stroke-linecap="round" opacity=".55"/>
    @endforeach
    <path d="M22 180v-46l26-12 26 12v46z" fill="#fff"/><path d="M48 122l26 12v46H48z" fill="#dbe7ee"/><path d="M37 152l9 9 16-18" fill="none" stroke="#0f8a4b" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@break
@case('website')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M20 180V32a12 12 0 0 1 12-12h206a12 12 0 0 1 12 12v148z" fill="#0f172a"/><path d="M28 44h214v136H28z" fill="#fff"/>
    <circle cx="38" cy="32" r="4" fill="#fb7a00"/><circle cx="51" cy="32" r="4" fill="#fff"/><circle cx="64" cy="32" r="4" fill="#16a6da"/>
    <path d="M28 44h214v66H28z" fill="#16a6da"/><path d="M42 62h78v10H42zM42 78h56v6H42z" fill="#0f172a"/><rect x="42" y="91" width="36" height="12" rx="3" fill="#fb7a00"/>
    <path d="M150 110V82l26-22 26 22v28z" fill="#fff"/><path d="M144 84l32-27 32 27" fill="none" stroke="#0f172a" stroke-width="6" stroke-linejoin="round"/><path d="M168 88h16v22h-16z" fill="#0b7ba6"/>
    <path d="M42 122h56v36H42z" fill="#ffd9a8"/><path d="M107 122h56v36h-56z" fill="#bfe8f7"/><path d="M172 122h56v36h-56z" fill="#ffd9a8"/>
    <path d="M42 166h40M107 166h40M172 166h40" stroke="#0f172a" stroke-width="5" opacity=".6"/>
</svg>
@break
@case('sms')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M24 60a16 16 0 0 1 16-16h64a16 16 0 0 1 16 16v120H24z" fill="#0f172a"/><path d="M32 62a10 10 0 0 1 10-10h60a10 10 0 0 1 10 10v118H32z" fill="#e6f5fb"/>
    <rect x="58" y="57" width="28" height="6" rx="3" fill="#0f172a"/>
    <path d="M42 78h52v16H42zM42 102h38v16H42z" fill="#16a6da"/><path d="M56 126h46v16H56z" fill="#fb7a00"/><path d="M42 150h52v16H42z" fill="#16a6da"/>
    @foreach([[150, 18, '#fff', 'Offer'], [176, 72, '#fb7a00', 'Notice'], [150, 126, '#fff', 'Update']] as [$x, $y, $fill, $label])
    <path d="M{{ $x + 12 }} {{ $y }}h74a12 12 0 0 1 12 12v18a12 12 0 0 1-12 12H{{ $x + 12 }}l-20 10 8-20V{{ $y + 12 }}a12 12 0 0 1 12-12z" fill="{{ $fill }}"/>
    <text x="{{ $x + 49 }}" y="{{ $y + 28 }}" text-anchor="middle" font-size="17" font-weight="700" fill="#0f172a">{{ $label }}</text>
    @endforeach
</svg>
@break
@case('software')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M42 34a12 12 0 0 1 12-12h172a12 12 0 0 1 12 12v122H42z" fill="#0f172a"/><path d="M52 34h176v112H52z" fill="#fff"/>
    <path d="M52 34h40v112H52z" fill="#0b7ba6"/><path d="M60 48h24M60 62h24M60 76h16" stroke="#bfe8f7" stroke-width="5" stroke-linecap="round"/>
    <path d="M102 44h36v28h-36z" fill="#ffd9a8"/><path d="M144 44h36v28h-36z" fill="#bfe8f7"/><path d="M186 44h34v28h-34z" fill="#ffd9a8"/>
    <path d="M108 136v-22h14v22zM130 136v-36h14v36zM152 136v-28h14v28zM174 136V88h14v48zM196 136v-42h14v42z" fill="#fb7a00"/><path d="M102 137h118" stroke="#0f172a" stroke-width="3"/>
    <path d="M20 156h240l-8 18a10 10 0 0 1-9 6H37a10 10 0 0 1-9-6z" fill="#dbe7ee"/><path d="M20 156h240v6H20z" fill="#fff"/>
</svg>
@break
@case('apps')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M92 32a18 18 0 0 1 18-18h70a18 18 0 0 1 18 18v148H92z" fill="#0b2536"/><path d="M84 28a18 18 0 0 1 18-18h70a18 18 0 0 1 18 18v152H84z" fill="#0f172a"/>
    <path d="M92 30a12 12 0 0 1 12-12h66a12 12 0 0 1 12 12v150H92z" fill="#e6f5fb"/><rect x="122" y="23" width="30" height="6" rx="3" fill="#0f172a"/>
    @foreach(['#fb7a00', '#16a6da', '#0f8a4b', '#0f172a', '#fb7a00', '#16a6da', '#0b7ba6', '#0f8a4b', '#fb7a00'] as $i => $fill)
    <rect x="{{ 101 + ($i % 3) * 26 }}" y="{{ 42 + intdiv($i, 3) * 28 }}" width="20" height="20" rx="6" fill="{{ $fill }}"/>
    @endforeach
    <path d="M92 134h90v46H92z" fill="#fb7a00"/><path d="M104 150h44M104 163h28" stroke="#0f172a" stroke-width="6" stroke-linecap="round"/>
    <rect x="22" y="70" width="52" height="52" rx="14" fill="#fff"/><path d="M34 86h28l-4 18H38zM40 86a8 8 0 0 1 16 0" fill="none" stroke="#0b7ba6" stroke-width="5" stroke-linejoin="round"/>
    <rect x="208" y="44" width="52" height="52" rx="14" fill="#0f172a"/><path d="M234 57a10 10 0 0 0-10 10v9l-4 6h28l-4-6v-9a10 10 0 0 0-10-10z" fill="#fb7a00"/><circle cx="234" cy="86" r="4" fill="#fff"/>
</svg>
@break
@case('marketing')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M60 126l14 54h28l-14-54z" fill="#0b2536"/><path d="M36 84h48v48H36a14 14 0 0 1-14-14V98a14 14 0 0 1 14-14z" fill="#0f172a"/>
    <path d="M84 84l82-46v140l-82-46z" fill="#fff"/><path d="M84 108h82v70l-82-46z" fill="#dbe7ee"/><rect x="160" y="28" width="16" height="152" rx="8" fill="#fb7a00"/>
    <path d="M190 84a26 26 0 0 1 0 48" fill="none" stroke="#0f172a" stroke-width="7" stroke-linecap="round"/>
    <path d="M206 26h50a10 10 0 0 1 10 10v24a10 10 0 0 1-10 10h-34l-14 12V70a10 10 0 0 1-12-10V36a10 10 0 0 1 10-10z" fill="#0f172a"/><path d="M231 62c-20-12-14-24-6-24 4 0 6 4 6 4s2-4 6-4c8 0 14 12-6 24z" fill="#fb7a00"/>
    <path d="M216 180v-28h12v28zM234 180v-44h12v44zM252 180v-62h12v62z" fill="#0b7ba6"/>
</svg>
@break
@case('graphics')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M24 38a12 12 0 0 1 12-12h208a12 12 0 0 1 12 12v142H24z" fill="#0f172a"/><path d="M34 38h166v86H34z" fill="#bfe8f7"/>
    <circle cx="164" cy="62" r="13" fill="#fb7a00"/><path d="M34 124l44-50 34 36 22-22 36 36z" fill="#0b7ba6"/><path d="M78 74l34 36-10 14H70z" fill="#086488"/>
    <circle cx="117" cy="80" r="21" fill="#fff"/><path d="M111 69l18 11-18 11z" fill="#0f172a"/>
    @foreach(['#fb7a00', '#16a6da', '#fff', '#0f8a4b'] as $i => $fill)<rect x="210" y="{{ 38 + $i * 22 }}" width="36" height="16" rx="4" fill="{{ $fill }}"/>@endforeach
    <path d="M34 134h70v14H34z" fill="#fb7a00"/><path d="M108 134h92v14h-92z" fill="#16a6da"/><path d="M34 154h44v14H34zM82 154h118v14H82z" fill="#bfe8f7"/><path d="M128 128v52" stroke="#fff" stroke-width="4"/>
    <path d="M206 180l8-26 34-44 16 12-34 44z" fill="#ffd9a8"/><path d="M248 110l8-10a10 10 0 0 1 16 12l-8 10z" fill="#c2410c"/><path d="M206 180l8-26 16 12z" fill="#fff"/>
</svg>
@break
@case('seo')
<svg viewBox="0 0 280 180" class="{{ $class }}" aria-hidden="true">
    <path d="M24 180V32a12 12 0 0 1 12-12h180a12 12 0 0 1 12 12v148z" fill="#fff"/>
    <rect x="38" y="34" width="176" height="26" rx="13" fill="#e6f5fb"/><text x="52" y="53" font-size="15" font-weight="700" fill="#0f172a">Your business</text>
    <path d="M38 72h176v38H38z" fill="#fb7a00"/><text x="50" y="99" font-size="24" font-weight="700" fill="#0f172a">1</text><path d="M76 84h90M76 98h60" stroke="#0f172a" stroke-width="6" stroke-linecap="round"/>
    <path d="M50 128h90M50 142h60M50 164h90" stroke="#b6c7d1" stroke-width="6" stroke-linecap="round"/>
    <path d="M222 144l30 32" stroke="#0f172a" stroke-width="16" stroke-linecap="round"/><circle cx="194" cy="114" r="40" fill="#bfe8f7" fill-opacity=".85"/><circle cx="194" cy="114" r="40" fill="none" stroke="#0f172a" stroke-width="10"/>
    <path d="M174 126l14-14 10 9 18-20M204 100h13v13" fill="none" stroke="#0f8a4b" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@break
@endswitch
