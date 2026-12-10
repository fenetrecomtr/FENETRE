<?php

namespace App\Http\Controllers\Support;

use App\Services\Support\Portal\Forms\LookupSubmission;
use App\Services\Support\Portal\Forms\PlainFormResult;
use App\Services\Support\Portal\Forms\PlainFormStamp;
use App\Services\Support\Portal\Forms\PortalFormRejected;
use App\Services\Support\Portal\Forms\TicketSubmission;
use App\Support\ValidationErrors;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Destek ana sayfası formlarının betiksiz POST yedeği. Kurallar ve iş akışı Livewire bileşenleriyle ortaktır
 * (`TicketSubmission`, `LookupSubmission`); sonuç yönlendirme sonrasında aynı bileşende gösterilir.
 */
final class PortalFormController
{
    public function ticket(Request $request, TicketSubmission $submission): RedirectResponse
    {
        if ($submission->isTrapped(PlainFormInput::text($request, 'website'))) {
            return redirect()->to($submission->receivedUrl());
        }

        $data = PlainFormInput::texts($request, ['name', 'email', 'subject', 'body', 'type', 'domain', 'licenseKey']);
        $data['consent'] = $request->boolean('consent');
        $files = PlainFormInput::files($request, 'attachments');
        // Damgasız ya da değiştirilmiş gönderim "çok hızlı" sayılır ve forma geri döner.
        $stamp = PlainFormStamp::open(PlainFormInput::text($request, '_form'))
            ?? ['renderedAt' => now()->getTimestamp(), 'submissionId' => (string) Str::ulid()];

        $validator = Validator::make([...$data, 'attachments' => $files], $submission->rules(), [], $submission->attributes());

        if ($validator->fails()) {
            return $this->failed($request, [...$data, ...$stamp], ValidationErrors::fields($validator->errors()), $files !== []);
        }

        try {
            $result = $submission->submit($data, $files, $stamp['submissionId'], $stamp['renderedAt'], '', (string) $request->ip());
        } catch (PortalFormRejected $rejection) {
            return $this->failed($request, [...$data, ...$stamp], [$rejection->field => [$rejection->getMessage()]], $files !== []);
        }

        $request->session()->flash('support_rejected_attachments', $result['rejected']);

        return redirect()->to($result['url']);
    }

    public function lookup(Request $request, LookupSubmission $submission): RedirectResponse
    {
        $email = PlainFormInput::text($request, 'email');
        $renderedAt = PlainFormStamp::open(PlainFormInput::text($request, '_form'))['renderedAt'] ?? now()->getTimestamp();
        $validator = Validator::make(['email' => $email], $submission->rules(), [], $submission->attributes());
        $back = redirect()->to(route('support.portal.home').'#support-lookup-title');

        if ($validator->fails()) {
            PlainFormResult::flash($request, PlainFormResult::LOOKUP, ['email' => $email, 'renderedAt' => $renderedAt], ValidationErrors::fields($validator->errors()));

            return $back;
        }

        $submission->submit($email, PlainFormInput::text($request, 'website'), $renderedAt, '', (string) $request->ip());
        PlainFormResult::flash($request, PlainFormResult::LOOKUP, sent: true);

        return $back;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, list<string>>  $errors
     */
    private function failed(Request $request, array $values, array $errors, bool $hadFiles): RedirectResponse
    {
        PlainFormResult::flash($request, PlainFormResult::TICKET, $values, PlainFormInput::withReattachNotice($errors, $hadFiles));

        return redirect()->to(route('support.portal.home').'#support-form-title');
    }
}
