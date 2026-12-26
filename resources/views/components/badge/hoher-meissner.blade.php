<rect width="200" height="200" fill="#6f9fc8"/>
<path fill="#a9c8e2" d="M0 128Q40 100 82 108Q134 92 200 126V200H0Z"/>
<path fill="#f6fbff" d="M0 146Q60 118 104 128Q150 116 200 144V200H0Z"/>
<ellipse cx="100" cy="146" rx="32" ry="7" fill="#3f7ba8"/><path stroke="#cfe5f5" stroke-width="2" stroke-linecap="round" d="M82 145H96M104 148H120"/>
<g fill="#2f6a56"><path d="M38 96L52 138H24ZM162 96L176 138H148Z"/></g><g fill="#fff"><path d="M38 96L44 114L38 110L32 114ZM162 96L168 114L162 110L156 114Z"/></g>
<g transform="translate(20 18) scale(.8) rotate(-12 100 66)">
    <path fill="#dfeaf6" stroke="#4d6f92" stroke-width="3" stroke-linejoin="round" d="M44 36Q100 46 156 36Q148 66 156 96Q100 86 44 96Q52 66 44 36Z"/>
    <path fill="#fff" d="M52 42Q100 51 148 42Q142 60 145 76Q100 68 55 76Q58 60 52 42Z"/>
    <path fill="none" stroke="#9db8d2" stroke-width="2.5" stroke-linecap="round" d="M60 50Q70 56 74 64M140 50Q130 56 126 64M62 84Q70 78 72 72M138 84Q130 78 128 72"/>
    <path fill="none" stroke="#c1272d" stroke-width="3" stroke-dasharray="6 5" d="M52 90Q100 80 148 90"/>
</g>
<g stroke="#fff" stroke-width="2.6" stroke-linecap="round">
@foreach ([[62, 110, 1], [94, 104, .8], [122, 112, 1], [148, 84, .8], [78, 128, .7], [138, 128, .7], [44, 80, .7]] as [$x, $y, $scale])
    <path transform="translate({{ $x }} {{ $y }}) scale({{ $scale }})" d="M0 -8V8M-7 -4L7 4M-7 4L7 -4"/>
@endforeach
</g>
