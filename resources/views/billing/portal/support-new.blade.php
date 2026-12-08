{{--
    Yeni destek talebi: tür, konu, ileti ve ekler. Gönderen oturumdaki hesaptır (ad ve e-posta sorulmaz); talep genel destek
    formuyla aynı kuyruğa, SLA ve atama kurallarına düşer. Düz POST ile çalışır (JavaScript gerekmez).
    Veri: $types (`TicketType` durumları), $submissionId (çift gönderimi önleyen kimlik), $subjectMax, $bodyMax, $maxAttachments.
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.support.new_title')" :description="__('site_customer_area.support.new_intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash', ['errorFields' => ['type' => 'support-type', 'subject' => 'support-subject', 'body' => 'support-body', 'attachments' => 'support-attachments']])

        <x-ui.card>
            <x-ui.card.content>
                <x-ui.form :action="$areaUrls->url('support-new')" enctype="multipart/form-data" data-account-form>
                    <input type="hidden" name="submission" value="{{ old('submission', $submissionId) }}">

                    <x-ui.field for="support-type" :label="__('support_portal.form.fields.type')" :error="$errors->first('type')" required>
                        <x-ui.select id="support-type" name="type" required>
                            @foreach ($types as $case)
                                <option value="{{ $case->value }}" @selected(old('type', 'question') === $case->value)>{{ $case->getLabel() }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field for="support-subject" :label="__('support_portal.form.fields.subject')" :error="$errors->first('subject')" required>
                        <x-ui.input id="support-subject" name="subject" :value="old('subject')" maxlength="{{ $subjectMax }}" autocomplete="off" enterkeyhint="next" required />
                    </x-ui.field>

                    <x-ui.field for="support-body" :label="__('support_portal.form.fields.body')" :error="$errors->first('body')" required>
                        <x-ui.character-count id="support-body" :max="$bodyMax" name="body" rows="7" required>{{ old('body') }}</x-ui.character-count>
                    </x-ui.field>

                    <x-ui.field for="support-attachments" :label="__('support_portal.form.fields.attachments')" :help="__('site_support_status.support.home.form.help.attachments', ['count' => $maxAttachments])" :error="$errors->first('attachments') ?: $errors->first('attachments.*')" optional>
                        <x-ui.file-upload id="support-attachments" name="attachments[]" multiple />
                    </x-ui.field>

                    <div class="ui-actions">
                        <x-ui.button type="submit" icon="paper-airplane">{{ __('site_support_status.support.home.form.submit') }}</x-ui.button>
                        <x-ui.button :href="$areaUrls->url('support')" variant="outline">{{ __('site_customer_area.support.back') }}</x-ui.button>
                    </div>
                </x-ui.form>
            </x-ui.card.content>
        </x-ui.card>
    </div>
@endsection
