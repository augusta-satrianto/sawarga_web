@props(['n'])
@php
    // Ikon garis (stroke) yang dipakai di seluruh tampilan. Pemakaian: <x-ikon n="home" />
    $P = [
        'wallet' => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2z"/><path d="M16 14h2"/>',
        'arrup' => '<path d="M5 21h14M12 16V4M7 9l5-5 5 5"/>',
        'arrdn' => '<path d="M5 3h14M12 8v12M7 15l5 5 5-5"/>',
        'dl' => '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'home' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'hist' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'msg' => '<path d="M4 4h16v12H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
        'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        'chk' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'trend' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21h4"/>',
        'up' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'wa' => '<path d="M3 21l1.7-5A8.5 8.5 0 1 1 8 19.3z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'pen' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'arr' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'moon' => '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/>',
    ];
@endphp
<svg viewBox="0 0 24 24" aria-hidden="true">{!! $P[$n] ?? '' !!}</svg>
