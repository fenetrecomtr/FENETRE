{{--
    Form kabuğu: yöntem, CSRF jetonu, yöntem taklidi, `novalidate`, yerleşim ve gönderim kilidi tek yerde. Her form bunu kullanır; ham <form> yazılmaz.
    Kullanım: <x-ui.form :action="route('login')" lock> ...alanlar... </x-ui.form>
              <x-ui.form method="get" layout="inline" :action="$url" role="search"> ... </x-ui.form>
    Props: action  hedef adres (boşsa bulunulan sayfa)
           method  post (varsayılan) | get | put | patch | delete; put/patch/delete tarayıcıya `post` olarak gider, gerçek yöntem gizli alanla taşınır
           layout  stack (varsayılan; dikey akış, `ui-form`) | inline (alan + düğme yan yana, `ui-inline-form`) | plain (yerleşim sınıfı yok; kapsayıcı kendi düzenini kurar)
           lock    gönderimde düğmeyi meşgul yapar, ikinci gönderimi engeller (`uiSubmitLock`); form bir gönder düğmesi içermelidir
           csrf    CSRF jetonunu basar (varsayılan açık; GET formunda hiç basılmaz). Oturumsuz, önbellekli sayfalarda ya da jetonu başka yolla taşıyan
                   formda (bal tuzağı + imzalı damga) kapatılır
    Doğrulamanın tek kaynağı sunucudur: `novalidate` her zaman basılır; `required`, tür ve klavye nitelikleri kalır.
    Diğer tüm nitelikler forma geçer (`enctype`, `role`, `wire:submit`, `data-*`, `aria-label`).
    Stil: `resources/css/ds/components/primitives.css` ve `layout.css`.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'action' => null,
    'method' => 'post',
    'layout' => 'stack',
    'lock' => false,
    'csrf' => true,
])

@php
    $method = PrimitiveVariants::option('form.method', strtolower($method));
    $layout = PrimitiveVariants::option('form.layout', $layout);
    $classes = ['stack' => 'ui-form', 'inline' => 'ui-inline-form', 'plain' => null][$layout];
    $transport = $method === 'get' ? 'get' : 'post';
@endphp

<form novalidate {{ $attributes->merge(['method' => $transport, 'action' => $action, 'class' => $classes])->merge($lock ? ['x-data' => 'uiSubmitLock'] : []) }}>
    @if ($transport === 'post' && $csrf)
        @csrf
    @endif
    @if (! in_array($method, ['get', 'post'], true))
        @method(strtoupper($method))
    @endif
    {{ $slot }}
</form>
