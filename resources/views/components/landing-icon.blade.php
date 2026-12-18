@props(['name'])
@php
    $icons = [
        'calculator' => 0xf1ec, 'nib' => 0xf5ad, 'print' => 0xf02f, 'gift' => 0xf06b,
        'curve' => 0xf55b, 'layers' => 0xf5fd, 'box' => 0xf466, 'check' => 0xf058,
        'receipt' => 0xf543, 'tag' => 0xf02b, 'crown' => 0xf521, 'note' => 0xf249,
        'mug' => 0xf7b6, 'book' => 0xf518, 'bag' => 0xf290, 'bullhorn' => 0xf0a1,
        'pin' => 0xf3c5, 'store' => 0xf54e, 'directions' => 0xf5eb, 'star' => 0xf005,
        'whatsapp' => 0xf232, 'instagram' => 0xf16d, 'tiktok' => 0xe07b, 'menu' => 0xf0c9,
    ];
@endphp
<span {{ $attributes->class(['landing-icon', 'landing-icon--brand' => in_array($name, ['whatsapp', 'instagram', 'tiktok'], true)]) }} aria-hidden="true">{{ mb_chr($icons[$name]) }}</span>
