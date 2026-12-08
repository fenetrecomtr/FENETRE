{{--
    Talep: yazışma (yalnız müşteriye açık iletiler), yanıt formu, "çözüldü" işareti ve talep bilgileri. Düz POST ile çalışır.
    İç not, SLA ve atama bilgisi gösterilmez. Veri: $ticket, $messages (`PortalMessageView` listesi), $status {label, variant, icon},
    $opened, $updated, $canReply, $canResolve, $bodyMax, $maxAttachments.
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="$ticket->subject" :breadcrumbs="$crumbs">
        <x-slot:meta>
            <span>{{ $ticket->ticket_no }}</span>
        </x-slot:meta>
    </x-ui.page-header>

    <div class="ui-page-body">
        @include('billing.portal.partials.flash', ['errorFields' => $canReply ? ['body' => 'support-reply-body', 'attachments' => 'support-reply-attachments'] : []])

        <div class="ui-split" data-aside-first>
            <div class="ui-split-main ui-stack" data-gap="lg">
                <section class="ui-stack" data-gap="sm" aria-labelledby="support-conversation-title">
                    <x-ui.heading level="2" size="lg" id="support-conversation-title">{{ __('site_support_status.support.ticket.conversation.title') }}</x-ui.heading>

                    @if ($messages === [])
                        <x-ui.empty-state variant="dashed" size="sm" icon="chat-bubble-left-right" :title="__('site_support_status.support.ticket.conversation.empty')" as="p" />
                    @else
                        <x-ui.message-thread>
                            @foreach ($messages as $message)
                                <x-ui.message-thread.item
                                    :side="$message->fromTeam ? 'team' : 'own'"
                                    :author="$message->author"
                                    :time="$message->time"
                                    :datetime="$message->iso"
                                    :body="$message->body"
                                    :redacted="$message->redacted"
                                    :redacted-text="__('site_support_status.support.ticket.conversation.redacted')"
                                >
                                    @if (! $message->redacted && $message->attachments !== [])
                                        <x-slot:attachments>
                                            @foreach ($message->attachments as $attachment)
                                                <x-ui.attachment :name="$attachment['name']" :size="$attachment['size']" :href="$attachment['url']" status="stored" />
                                            @endforeach
                                        </x-slot:attachments>
                                    @endif
                                </x-ui.message-thread.item>
                            @endforeach
                        </x-ui.message-thread>
                    @endif
                </section>

                <section class="ui-stack" data-gap="sm" aria-labelledby="support-reply-title">
                    <x-ui.heading level="2" size="lg" id="support-reply-title">{{ __('site_support_status.support.ticket.reply.title') }}</x-ui.heading>

                    @if (! $canReply)
                        <x-ui.callout variant="info">{{ __('support_portal.ticket.read_only') }}</x-ui.callout>
                    @else
                        <x-ui.form :action="$areaUrls->url('support-reply', params: ['ticket' => $ticket->public_id])" enctype="multipart/form-data" data-account-form>
                            <x-ui.field for="support-reply-body" :help="__('site_support_status.support.ticket.reply.help')" :error="$errors->first('body')">
                                <x-ui.character-count id="support-reply-body" :max="$bodyMax" name="body" rows="5" :aria-label="__('support_portal.form.fields.body')" required>{{ old('body') }}</x-ui.character-count>
                            </x-ui.field>

                            <x-ui.field for="support-reply-attachments" :label="__('support_portal.form.fields.attachments')" :help="__('site_support_status.support.home.form.help.attachments', ['count' => $maxAttachments])" :error="$errors->first('attachments') ?: $errors->first('attachments.*')" optional>
                                <x-ui.file-upload id="support-reply-attachments" name="attachments[]" multiple />
                            </x-ui.field>

                            <div class="ui-actions">
                                <x-ui.button type="submit" icon="paper-airplane">{{ __('site_support_status.support.ticket.reply.submit') }}</x-ui.button>
                            </div>
                        </x-ui.form>

                        @if ($canResolve)
                            <x-ui.form layout="plain" :action="$areaUrls->url('support-resolve', params: ['ticket' => $ticket->public_id])" data-rule="top" data-account-form class="ui-actions">
                                <x-ui.text variant="small" tone="muted">{{ __('site_support_status.support.ticket.reply.resolve_help') }}</x-ui.text>
                                <x-ui.button type="submit" variant="outline" size="sm" icon="check-circle">{{ __('site_support_status.support.ticket.reply.resolve') }}</x-ui.button>
                            </x-ui.form>
                        @endif
                    @endif
                </section>
            </div>

            <aside class="ui-split-aside" data-sticky aria-labelledby="support-details-title">
                <x-ui.card variant="outline" size="sm">
                    <x-ui.card.header>
                        <x-ui.card.title as="h2" id="support-details-title">{{ __('site_support_status.support.ticket.details') }}</x-ui.card.title>
                    </x-ui.card.header>
                    <x-ui.card.content>
                        <x-ui.description-list variant="divided" size="sm">
                            <x-ui.description-list.item :term="__('site_support_status.support.ticket.fields.number')">{{ $ticket->ticket_no }}</x-ui.description-list.item>
                            <x-ui.description-list.item :term="__('site_support_status.support.ticket.fields.status')">
                                <x-ui.badge :variant="$status['variant']" :icon="$status['icon']">{{ $status['label'] }}</x-ui.badge>
                            </x-ui.description-list.item>
                            <x-ui.description-list.item :term="__('site_support_status.support.ticket.fields.type')">{{ $ticket->type->getLabel() }}</x-ui.description-list.item>
                            <x-ui.description-list.item :term="__('site_support_status.support.ticket.fields.opened')">{{ $opened }}</x-ui.description-list.item>
                            <x-ui.description-list.item :term="__('site_support_status.support.ticket.fields.updated')">{{ $updated }}</x-ui.description-list.item>
                        </x-ui.description-list>
                    </x-ui.card.content>
                </x-ui.card>
            </aside>
        </div>
    </div>
@endsection
