<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Cms\FormSubmission;
use App\Services\Comms\TemplateRenderer;
use App\Site\Forms\FormSubmittedMail;
use App\Support\DesignSystem\TokenCatalog;

/*
| E-posta vurgu rengi yalnız tasarım sistemi token'ından gelir: site e-postaları sabit temadan, işlemsel e-postalar
| `TokenCatalog` üzerinden okur; ortam değişkeniyle ezme yoktur.
*/

it('colors site mail with the accent token', function () {
    $html = (new FormSubmittedMail(FormSubmission::factory()->create()))->render();

    expect($html)->toContain('color: '.app(TokenCatalog::class)->color('color-primary'));
});

it('colors transactional mail with the accent token', function () {
    $message = app(TemplateRenderer::class)->render(NotificationEvent::UserInvited, MessageChannel::Mail, 'en', ['role' => 'Admin', 'expires_hours' => 24, 'action_url' => 'https://app.example.test/reset/token']);

    expect($message->html)->toContain('background:'.app(TokenCatalog::class)->color('color-primary').';');
});
