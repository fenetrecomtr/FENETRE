<?php

use App\Services\Support\Inbound\ReplyTrimmer;

it('cuts quoted history for every supported language', function (string $text) {
    expect(app(ReplyTrimmer::class)->trim($text))->toBe('Danke, das hilft.');
})->with([
    'english' => "Danke, das hilft.\n\nOn Mon, 1 Dec 2026 at 10:00, Support <a@b.test> wrote:\n> old",
    'german' => "Danke, das hilft.\n\nAm 01.12.2026 um 10:00 schrieb Support <a@b.test>:\n> alt",
    'french' => "Danke, das hilft.\n\nLe 1 déc. 2026 à 10:00, Support <a@b.test> a écrit :\n> ancien",
    'dutch' => "Danke, das hilft.\n\nOp 1 dec. 2026 om 10:00 schreef Support <a@b.test>:\n> oud",
    'outlook block' => "Danke, das hilft.\n\nFrom: Support <a@b.test>\nSent: Monday, December 1, 2026 10:00\nTo: x\nSubject: y\n\nold",
    'separator' => "Danke, das hilft.\n\n-----Original Message-----\nold text",
    'quote markers' => "Danke, das hilft.\n> old line 1\n> old line 2",
]);

it('keeps the original text when everything would be cut', function () {
    $text = "> only quoted\n> lines";

    expect(app(ReplyTrimmer::class)->trim($text))->toBe($text);
});

it('leaves a fresh message untouched', function () {
    expect(app(ReplyTrimmer::class)->trim("Hello\nWorld"))->toBe("Hello\nWorld");
});
