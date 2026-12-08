<?php

use App\Models\User;
use App\Support\Panel\InitialsAvatarProvider;

/** Panel avatarı yerel üretilir: harici adres yok, baş harfler kaçırılmış SVG içinde. */
function avatarSvg(string $name): string
{
    $uri = (new InitialsAvatarProvider)->get(new User(['name' => $name]));

    expect($uri)->toStartWith('data:image/svg+xml;base64,');

    return base64_decode(substr($uri, strlen('data:image/svg+xml;base64,')));
}

it('draws the first letters of the first two words without any external address', function () {
    $svg = avatarSvg('ayşe yılmaz kaya');

    expect($svg)->toContain('>AY<')->not->toContain('http://ui-avatars')->not->toContain('https://');
});

it('skips leading punctuation and escapes the markup', function () {
    expect(avatarSvg('[Sistem] <b>Yönetici'))->toContain('>SB<')->not->toContain('<b>');
});
