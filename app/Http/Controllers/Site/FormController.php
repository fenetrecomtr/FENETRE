<?php

namespace App\Http\Controllers\Site;

use App\Enums\Cms\FormKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\SubmitFormRequest;
use App\Site\Forms\FormIntake;
use App\Site\Forms\FormPages;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteRenderer;
use App\Site\Routing\SiteUrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genel site formları: gönderimi kaydeder ve teşekkür sayfasını sunar. Başarılı gönderim 303 ile teşekkür adresine
 * yönlenir (yenilemeyle tekrar gönderim olmaz). Hatalı gönderim `SubmitFormRequest` içinde formun yeniden çizilmesiyle
 * yanıtlanır (`FormFailureResponder`); bu denetleyiciye yalnız geçerli gönderimler ulaşır.
 */
final class FormController extends Controller
{
    public function store(SubmitFormRequest $request, FormIntake $intake, SiteUrlGenerator $urls, string $siteLocale, string $form): RedirectResponse
    {
        // Tuzak alanı dolu: kullanıcıya başarı gösterilir, kayıt yazılmaz (botu uyarmamak için).
        if (! $request->honeypotTripped()) {
            $intake->record($request->formKey(), $request->validated(), $siteLocale, $request);
        }

        return redirect()->to($urls->route('site.forms.thanks', $siteLocale, ['form' => $form]), 303);
    }

    /** Teşekkür sayfası: dizinlenmez, herkese aynı içeriktir (paylaşımlı önbelleğe uygun). */
    public function thanks(Request $request, FormPages $pages, SiteRenderer $renderer, string $siteLocale, string $form): Response
    {
        $key = FormKey::from($form);
        $context = new SiteContext($siteLocale, 'forms/thanks/'.$key->value, null, 'form_thanks', [], false);

        return $renderer->render($request, $context, $pages->thanks($context, $key));
    }
}
