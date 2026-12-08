{{--
    Talep sayfasının canlı bölümü (Livewire): yazışma, yanıt formu ve talep bilgileri. Kimlik jetonu bileşende kilitlidir ve her
    eylemde yeniden doğrulanır. Yazışmada yalnız müşteriye açık iletiler vardır (iç not ve sistem olayları hiç gelmez); SLA ve
    iç atama bilgisi gösterilmez.
    Veri: $ticket, $messages (PortalMessageView listesi), $status {label, variant, icon}, $opened, $updated, $canReply, $canResolve,
          $maxAttachments, $attachmentRows, $bodyMax.
--}}
@php
    // İlk çizimde gönder düğmesi kapalıdır (betik yüklenmeden düz POST olmaz); Livewire yeniden çizimleri açık basar.
    $awaitsScript = ! \Livewire\Livewire::isLivewireRequest();
@endphp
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
                            wire:key="message-{{ $message->id }}"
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

            <x-ui.error-summary :errors="$errors" :attempt="$errorAttempt" :fields="$canReply ? ['body' => 'support-reply-body', 'attachments' => 'support-reply-attachments'] : []" />

            @if (! $canReply)
                <x-ui.callout variant="info">{{ __('support_portal.ticket.read_only') }}</x-ui.callout>
            @else
                @if ($sent && ! $errors->any())
                    <div data-request-success>
                        <x-ui.alert variant="success">{{ __('site_support_status.support.ticket.reply.sent') }}</x-ui.alert>
                    </div>
                @endif

                <x-ui.form :csrf="false" wire:submit="reply" :action="route('support.portal.reply', ['ticketRef' => $ticket->public_id])" enctype="multipart/form-data">
                    <x-ui.field for="support-reply-body" :help="__('site_support_status.support.ticket.reply.help')" :error="$errors->first('body')">
                        <x-ui.character-count id="support-reply-body" :max="$bodyMax" name="body" wire:model="body" rows="5" :aria-label="__('support_portal.form.fields.body')" required>{{ $awaitsScript ? $body : '' }}</x-ui.character-count>
                    </x-ui.field>

                    <x-ui.field for="support-reply-attachments" :label="__('support_portal.form.fields.attachments')" :help="__('site_support_status.support.home.form.help.attachments', ['count' => $maxAttachments])" :error="$errors->first('attachments') ?: $errors->first('attachments.*')" optional>
                        <x-ui.file-upload id="support-reply-attachments" name="attachments[]" wire:model="attachments" multiple>
                            @include('livewire.support.partials.attachments')
                        </x-ui.file-upload>
                    </x-ui.field>

                    @include('livewire.support.partials.script-wait')

                    @if ($awaitsScript)
                        @include('livewire.support.partials.plain-submit', ['icon' => 'paper-airplane', 'label' => __('site_support_status.support.ticket.reply.submit')])
                    @endif

                    <div class="ui-actions">
                        <x-ui.button type="submit" icon="paper-airplane" loading-target="reply, attachments" :disabled="$awaitsScript" :data-awaits-script="$awaitsScript">{{ __('site_support_status.support.ticket.reply.submit') }}</x-ui.button>
                    </div>
                </x-ui.form>

                @include('livewire.support.partials.request-error')

                @if ($canResolve)
                    <div class="ui-actions" data-rule="top">
                        <x-ui.text variant="small" tone="muted">{{ __('site_support_status.support.ticket.reply.resolve_help') }}</x-ui.text>
                        <x-ui.button type="button" variant="outline" size="sm" icon="check-circle" data-script-only wire:click="markResolved" loading-target="markResolved">{{ __('site_support_status.support.ticket.reply.resolve') }}</x-ui.button>
                        @if ($awaitsScript)
                            <noscript>
                                <x-ui.form layout="plain" :action="route('support.portal.resolve', ['ticketRef' => $ticket->public_id])">
                                    <x-ui.button type="submit" variant="outline" size="sm" icon="check-circle">{{ __('site_support_status.support.ticket.reply.resolve') }}</x-ui.button>
                                </x-ui.form>
                            </noscript>
                        @endif
                    </div>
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
