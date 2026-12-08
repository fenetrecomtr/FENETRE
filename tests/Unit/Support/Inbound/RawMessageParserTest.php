<?php

use App\Services\Support\Inbound\Exceptions\UnparsableMessage;
use App\Services\Support\Inbound\RawMessageParser;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;

it('parses a multipart message with encoded headers and attachments', function () {
    $message = app(RawMessageParser::class)->parse(Mail::fixture('multipart_attachment.eml'));

    expect($message->messageId)->toBe('abc123.attach@example.test')
        ->and($message->fromEmail)->toBe('ayse@example.test')
        ->and($message->fromName)->toBe('Ayşe Yılmaz')
        ->and($message->subject)->toBe('Kurulum hatası')
        ->and($message->to)->toBe(['help@desk.example.net'])
        ->and($message->cc)->toBe(['mehmet@example.test', 'other@example.test'])
        ->and($message->text)->toContain('Ekran görüntüsü ekte')
        ->and($message->html)->toContain('<p>')
        ->and(array_map(fn ($a) => $a->filename, $message->attachments))->toBe(['hata.png', 'setup.exe'])
        ->and($message->returnPath)->toBe('<ayse@example.test>');
});

it('exposes threading and automation headers', function () {
    $raw = Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'a@x.test', 'TICKET_NO' => 'TKT-2026-000001', 'FROM' => 'D <d@x.test>']);
    $message = app(RawMessageParser::class)->parse($raw);

    expect($message->inReplyTo)->toBe('a@x.test')->and($message->references)->toBe(['a@x.test']);
    expect(app(RawMessageParser::class)->parse(Mail::fixture('auto_reply.eml'))->header('Auto-Submitted'))->toBe('auto-replied');
});

it('neutralizes header injection in the subject and generates a stable id when Message-ID is missing', function () {
    $raw = "From: a@x.test\r\nSubject: Hello\r\n =?UTF-8?B?DQpCY2M6IGV2aWxAeC50ZXN0?=\r\nContent-Type: text/plain\r\n\r\nBody";
    $message = app(RawMessageParser::class)->parse($raw);

    expect($message->subject)->not->toContain("\n")->and($message->messageId)->toStartWith('generated.')
        ->and(app(RawMessageParser::class)->parse($raw)->messageId)->toBe($message->messageId);
});

it('rejects messages without a sender or a header/body separator', function (string $raw) {
    app(RawMessageParser::class)->parse($raw);
})->with(['no separator' => ['hello'], 'no sender' => ["Subject: x\r\n\r\nbody"]])->throws(UnparsableMessage::class);
