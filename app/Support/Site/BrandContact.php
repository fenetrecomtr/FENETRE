<?php

namespace App\Support\Site;

use App\Services\Support\Sla\BusinessHoursProvider;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Genel sitenin marka iletişim bilgilerini (adres, telefon, WhatsApp, e-posta, canlı destek, çalışma saatleri) görünüm verisine çevirir.
 *
 * Tüm değerler `GeneralSettings`'ten okunur; kodda sabit marka, numara ya da adres yoktur. Bağlantılar yalnız geçerli
 * değerlerden üretilir (E.164 telefon, doğrulanmış e-posta); geçersiz ya da boş alan sessizce atlanır, böylece
 * kırık `tel:`/`mailto:` bağlantısı oluşmaz. Çalışma saatleri dile göre yazılır, aynı saatli ardışık günler tek satırda
 * toplanır ("Pazartesi–Cuma"); bugün ve "şu an açık" durumu
 * çalışma takvimi saat diliminde hesaplanır (tatiller dahil, destek SLA takvimiyle aynı kaynak).
 */
final class BrandContact
{
    /** Adres için dış harita bağlantısı kalıbı; betik ya da gömülü harita yüklenmez, yalnız bağlantı verilir. */
    private const DIRECTIONS_URL = 'https://www.google.com/maps/search/?api=1&query=';

    /** Gün aralığı işareti (en tire). */
    private const RANGE = '–';

    /** E.164: artı işareti, ilk hane 1-9, toplam en çok 15 rakam. */
    private const E164 = '/^\+[1-9]\d{6,14}$/';

    public function __construct(
        private readonly GeneralSettings $settings,
        private readonly BusinessHoursProvider $hours,
    ) {}

    /**
     * @param  CarbonImmutable|null  $now  Testler için sabit an; boşsa şimdiki zaman.
     * @return array{
     *     address: string|null,
     *     directionsUrl: string|null,
     *     phone: array{display: string, href: string}|null,
     *     whatsapp: array{display: string, href: string}|null,
     *     email: array{address: string, href: string}|null,
     *     liveSupport: array{href: string}|null,
     *     hours: list<array{day: string, label: string, closed: bool, opens: string, closes: string, today: bool}>,
     *     isOpen: bool|null,
     *     isEmpty: bool
     * }
     */
    public function forLocale(string $locale, ?CarbonImmutable $now = null): array
    {
        ['address' => $address, 'phone' => $phone, 'email' => $email] = $this->channels();
        $whatsapp = $this->whatsapp($this->settings->whatsapp);
        $liveSupport = $this->liveSupport($this->settings->live_support_url);
        $hours = $this->weeklyHours($locale, $now);

        return [
            'address' => $address,
            'directionsUrl' => $address === null ? null : self::DIRECTIONS_URL.rawurlencode($address),
            'phone' => $phone,
            'whatsapp' => $whatsapp,
            'email' => $email,
            'liveSupport' => $liveSupport,
            'hours' => $hours['rows'],
            'isOpen' => $hours['isOpen'],
            'isEmpty' => $address === null && $phone === null && $whatsapp === null && $email === null && $liveSupport === null && $hours['rows'] === [],
        ];
    }

    /**
     * Çalışma saati hesabı olmadan yalnız adres, telefon ve e-posta (alt bilgi gibi her sayfada görünen yüzeyler için):
     * iletişim sayfasıyla aynı doğrulama ve aynı okunur biçim, tek kaynaktan.
     *
     * @return array{address: string|null, phone: array{display: string, href: string}|null, email: array{address: string, href: string}|null}
     */
    public function channels(): array
    {
        return [
            'address' => $this->clean($this->settings->address),
            'phone' => $this->phone($this->settings->phone),
            'email' => $this->email($this->settings->support_email),
        ];
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** @return array{display: string, href: string}|null */
    private function phone(?string $value): ?array
    {
        $number = $this->e164($value);

        return $number === null ? null : ['display' => $this->display($number), 'href' => 'tel:'.$number];
    }

    /** @return array{display: string, href: string}|null */
    private function whatsapp(?string $value): ?array
    {
        $number = $this->e164($value);

        return $number === null ? null : ['display' => $this->display($number), 'href' => 'https://wa.me/'.ltrim($number, '+')];
    }

    /**
     * Canlı destek bağlantısı: yalnız http/https adresi kabul edilir (`javascript:` gibi şemalar atlanır).
     *
     * @return array{href: string}|null
     */
    private function liveSupport(?string $value): ?array
    {
        $url = $this->clean($value);

        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return null;
        }

        return ['href' => $url];
    }

    /** @return array{address: string, href: string}|null */
    private function email(?string $value): ?array
    {
        $address = $this->clean($value);

        if ($address === null || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return ['address' => $address, 'href' => 'mailto:'.$address];
    }

    /** Boşluk ve ayraçlar atılır; geçerli E.164 değilse null. */
    private function e164(?string $value): ?string
    {
        $number = preg_replace('/[\s().-]+/', '', (string) $value);

        return is_string($number) && preg_match(self::E164, $number) === 1 ? $number : null;
    }

    /** Okunur uluslararası biçim (`+90 540 336 38 73`); çözümlenemezse ham E.164. */
    private function display(string $number): string
    {
        $util = PhoneNumberUtil::getInstance();

        try {
            return $util->format($util->parse($number), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $number;
        }
    }

    /**
     * @return array{rows: list<array{day: string, label: string, closed: bool, opens: string, closes: string, today: bool}>, isOpen: bool|null}
     */
    private function weeklyHours(string $locale, ?CarbonImmutable $now): array
    {
        $byDay = [];

        foreach ($this->settings->working_hours as $row) {
            $byDay[strtolower((string) ($row['day'] ?? ''))] = $row;
        }

        $calendar = $this->hours->current();
        $moment = ($now ?? CarbonImmutable::now())->setTimezone($this->timezone());
        $today = GeneralSettings::WEEK_DAYS[$moment->dayOfWeekIso - 1];
        $rows = [];
        $previous = null;

        foreach (GeneralSettings::WEEK_DAYS as $position => $day) {
            if (! isset($byDay[$day])) {
                continue;
            }

            $row = $byDay[$day];
            $closed = empty($row['is_open']) || ($row['opens_at'] ?? '') >= ($row['closes_at'] ?? '');

            $entry = [
                'day' => $day,
                'label' => $this->dayLabel($day, $locale),
                'closed' => $closed,
                'opens' => $closed ? '' : $this->time((string) $row['opens_at'], $locale),
                'closes' => $closed ? '' : $this->time((string) $row['closes_at'], $locale),
                'today' => $day === $today,
            ];
            $last = array_pop($rows);

            // Yalnız takvimde bitişik ve saatleri birebir aynı olan gün öncekine katılır; arada eksik gün varsa yeni satır açılır.
            if ($last !== null && $previous === $position - 1
                && [$last['closed'], $last['opens'], $last['closes']] === [$entry['closed'], $entry['opens'], $entry['closes']]) {
                $last['label'] = $this->dayLabel($last['day'], $locale).self::RANGE.$entry['label'];
                $last['today'] = $last['today'] || $entry['today'];
                $rows[] = $last;
            } else {
                if ($last !== null) {
                    $rows[] = $last;
                }

                $rows[] = $entry;
            }

            $previous = $position;
        }

        $configured = $rows !== [] && ! $calendar->isUnconfigured();

        return ['rows' => $rows, 'isOpen' => $configured ? $calendar->isOpenAt($moment) : null];
    }

    /** Çalışma takvimiyle aynı saat dilimi (destek ayarı, yoksa uygulama saat dilimi). */
    private function timezone(): string
    {
        return (string) (config('support.timezone') ?: config('app.timezone'));
    }

    /** Gün adı dile göre ("Pazartesi", "Montag", "lundi" → ilk harf büyük). */
    private function dayLabel(string $day, string $locale): string
    {
        return mb_convert_case(
            CarbonImmutable::parse('next '.$day)->settings(['locale' => $locale])->isoFormat('dddd'),
            MB_CASE_TITLE_SIMPLE,
        );
    }

    /** Amerikan İngilizcesi 12 saat, diğer diller 24 saat gösterir. */
    private function time(string $value, string $locale): string
    {
        $time = CarbonImmutable::createFromFormat('H:i', substr($value, 0, 5));

        return $time === null ? $value : $time->format($locale === 'en' ? 'g:i A' : 'H:i');
    }
}
