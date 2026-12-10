{{--
    İşlemsel e-posta düzeni: marka adı ve renkler dışarıdan gelir, yazılı marka/alan adı yoktur.
    Tüm metinler hazır gelir (dil çözümlemesi TemplateRenderer'da yapılır); düzen yalnız yerleşimi bilir.
    E-posta istemcileri CSS değişkeni okumadığından stil satır içidir (bu yüzden `style=` yalnız burada ve `site/mail` altında serbesttir); her renk,
    ölçü ve yazı tipi tasarım sistemi token'ından derleme anında gelir (`$palette`: `MailPalette`), düzende ham değer yoktur.
    Yazı tipi yığını token dosyasından (güvenilir kaynak, kullanıcı girdisi değil) kaçışsız basılır: tek tırnaklı aile adları `&#039;` olmasın.
    Gövde HTML'i TemplateRenderer'da temizlenmiştir (symfony/html-sanitizer), bu yüzden kaçışsız basılır.
--}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $palette->get('page') }};color:{{ $palette->get('text') }};font-family:{!! $palette->get('font') !!};font-size:{{ $palette->get('size-body') }};line-height:{{ $palette->get('leading') }};">
@if ($preheader !== null)
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $palette->get('page') }};">
    <tr>
        <td align="center" style="padding:{{ $palette->space(8) }} {{ $palette->space(4) }};">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:{{ $palette->get('card-width') }};background:{{ $palette->get('card') }};border:{{ $palette->get('line-width') }} solid {{ $palette->get('line') }};border-radius:{{ $palette->get('radius-card') }};">
                <tr>
                    <td style="padding:{{ $palette->space(5) }} {{ $palette->space(8) }};border-bottom:{{ $palette->get('line-width') }} solid {{ $palette->get('line') }};font-size:{{ $palette->get('size-brand') }};font-weight:{{ $palette->get('weight-strong') }};">{{ $brand }}</td>
                </tr>
                <tr>
                    <td style="padding:{{ $palette->space(7) }} {{ $palette->space(8) }};">
                        <p style="margin:0 0 {{ $palette->space(4) }};">{{ $greeting }}</p>
                        {!! $body !!}
@if ($actionUrl !== null && $actionLabel !== null)
                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:{{ $palette->space(6) }} 0;">
                            <tr>
                                <td style="background:{{ $palette->get('accent') }};border-radius:{{ $palette->get('radius-button') }};">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;padding:{{ $palette->space(2.5) }} {{ $palette->space(5) }};color:{{ $palette->get('on-accent') }};text-decoration:none;font-weight:{{ $palette->get('weight-strong') }};">{{ $actionLabel }}</a>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:0 0 {{ $palette->space(4) }};font-size:{{ $palette->get('size-small') }};color:{{ $palette->get('subdued') }};word-break:break-all;">{{ $actionUrl }}</p>
@elseif ($linkRedacted)
                        <p style="margin:{{ $palette->space(4) }} 0;font-size:{{ $palette->get('size-small') }};color:{{ $palette->get('subdued') }};">{{ $linkRedactedNote }}</p>
@endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:{{ $palette->space(4) }} {{ $palette->space(8) }};border-top:{{ $palette->get('line-width') }} solid {{ $palette->get('line') }};font-size:{{ $palette->get('size-caption') }};color:{{ $palette->get('subdued') }};">
                        {{ $footer }}
@if ($unsubscribeUrl !== null)
                        <br><a href="{{ $unsubscribeUrl }}" style="color:{{ $palette->get('subdued') }};">{{ $unsubscribeLabel }}</a>
@endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
