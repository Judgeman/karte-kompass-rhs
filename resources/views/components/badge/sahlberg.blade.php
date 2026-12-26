<rect width="200" height="200" fill="#f6e7c4"/>
<path fill="#c9574a" d="M0 164Q30 122 60 148Q100 96 140 148Q170 122 200 164V200H0Z"/>
<g transform="translate(5 12) scale(.92)">
<path fill="none" stroke="#5d7a33" stroke-width="7" stroke-linecap="round" d="M52 134Q84 142 112 132Q134 118 118 88"/>
<path fill="none" stroke="#5d7a33" stroke-width="4" stroke-linecap="round" d="M84 138Q74 122 68 112M126 116Q140 112 146 104M118 90Q112 80 104 74"/>
@foreach (['translate(68 114) rotate(-28)', 'translate(145 106) rotate(38)', 'translate(105 78) rotate(-12)'] as $leaf)
    <g transform="{{ $leaf }}">
        <path fill="#4f9a4a" stroke="#2c6130" stroke-width="2.5" stroke-linejoin="round" d="M0 0C-9 9 -27 4 -25 -14C-23 -30 -8 -36 0 -50C8 -36 23 -30 25 -14C27 4 9 9 0 0Z"/>
        <path fill="none" stroke="#c5e2a6" stroke-width="2" stroke-linecap="round" d="M0 -2V-40M0 -8L-15 -17M0 -8L15 -17M0 -20L-11 -28M0 -20L11 -28"/>
    </g>
@endforeach
</g>
