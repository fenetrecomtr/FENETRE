<?php

namespace App\Support\Cms;

use App\Support\Cms\SeedArtShapes as S;

/**
 * Tohum çizimlerinin ekran dışı sahneleri: blog kapakları, hizmet / kurumsal / referans / proje görselleri ve marka
 * yer tutucuları (logo, uygulama ikonu, paylaşım görseli). Hepsi yazısız, betiksiz, tasarım sistemi renklerindedir;
 * gerçek görsel yüklendiğinde panelden değiştirilir.
 */
final class SeedArtScenes
{
    /** Kapak ve bölüm görsellerinin kanvas ölçüleri (paylaşım kartı oranı). */
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /** Marka yer tutucularının (logo, uygulama ikonu) kare kenarı. */
    public const SQUARE = 512;

    /** Blog kapağı motifi sayısı; dizin bu sayıya göre döner. */
    public const COVERS = 6;

    /** Bölüm görseli anahtarları: hizmetler, kurumsal, referanslar, projeler. */
    public const ILLUSTRATIONS = ['setup', 'migration', 'training', 'support', 'company', 'reference-retail', 'reference-manufacturing', 'reference-services', 'project-rollout', 'project-data-migration', 'project-integration'];

    /** Blog yazısı kapağı; dizin her yazı için farklı bir motif seçer. */
    public static function cover(int $index): string
    {
        return self::scene(match ($index % self::COVERS) {
            0 => self::analytics(),
            1 => self::licence(),
            2 => self::updates(),
            3 => self::currency(),
            4 => self::dataFlow(),
            default => self::portals(),
        });
    }

    /** Bölüm görseli (`ILLUSTRATIONS` anahtarlarından biri). */
    public static function illustration(string $key): string
    {
        return self::scene(match ($key) {
            'setup' => self::servers(),
            'migration' => self::archive(),
            'training' => self::lesson(),
            'support' => self::conversation(),
            'company' => self::team(),
            'reference-retail' => self::reference(S::PRIMARY_SOFT, 14),
            'reference-manufacturing' => self::reference(S::INFO_SOFT, 4),
            'reference-services' => self::reference(S::SUCCESS_SOFT, 32),
            'project-rollout' => self::roadmap(),
            'project-data-migration' => self::transfer(),
            'project-integration' => self::network(),
            default => self::analytics(),
        });
    }

    /** Logo yer tutucusu: yalnız simge (yazı yok); marka kendi logosunu yükleyene kadar kullanılır. */
    public static function logoMark(): string
    {
        return S::document(self::SQUARE, self::SQUARE, self::mark(256, 256, 1), S::SURFACE);
    }

    /** Uygulama ikonu kaynağı: tam kapsayan vurgu zemini ve güvenli alanda simge (maskelenebilir ikon uyumlu). */
    public static function appIcon(): string
    {
        return S::document(self::SQUARE, self::SQUARE, self::mark(256, 256, 0.8, true), S::PRIMARY);
    }

    /** Varsayılan paylaşım (Open Graph) görseli: sade kart üzerinde simge ve yer tutucu çubuklar. */
    public static function shareImage(): string
    {
        return self::scene(
            S::card(120, 120, 960, 390, 16).self::mark(240, 315, 0.5)
            .S::bar(340, 270, 360, S::INK, 28).S::bar(340, 326, 520).S::bar(340, 352, 440).S::bar(340, 378, 300, S::BORDER)
        );
    }

    /** Birleşik simge: yuvarlatılmış kare içinde iki çubuk ve bir nokta (soyut "pencere"); `$scale` 1 iken 320 px kenarlıdır. */
    private static function mark(float $cx, float $cy, float $scale, bool $inverted = false): string
    {
        $size = 320 * $scale;
        $x = $cx - $size / 2;
        $y = $cy - $size / 2;
        $fill = $inverted ? S::SURFACE : S::PRIMARY;
        $ink = $inverted ? S::PRIMARY : S::SURFACE;

        return S::rect($x, $y, $size, $size, $fill, 72 * $scale)
            .S::rect($x + 72 * $scale, $y + 72 * $scale, 176 * $scale, 40 * $scale, $ink, 20 * $scale)
            .S::rect($x + 72 * $scale, $y + 140 * $scale, 112 * $scale, 40 * $scale, $ink, 20 * $scale, null, 0.7)
            .S::circle($x + 224 * $scale, $y + 224 * $scale, 24 * $scale, $ink);
    }

    private static function scene(string $content): string
    {
        return S::document(self::WIDTH, self::HEIGHT, $content);
    }

    /** Grafik panosu: çubuk + eğri kartı ve yüzen halka kartı. */
    private static function analytics(): string
    {
        $svg = S::card(160, 80, 780, 440, 14).S::bar(200, 120, 160, S::INK, 12).S::bar(200, 146, 240);

        foreach ([0, 1, 2] as $grid) {
            $svg .= S::line(200, 260 + $grid * 76, 900, 260 + $grid * 76);
        }

        foreach ([90, 130, 110, 170, 150, 200, 180, 230, 210, 250] as $i => $height) {
            $svg .= S::rect(212 + $i * 68, 484 - $height, 40, $height, S::PRIMARY, 6, null, 0.3 + $i * 0.07);
        }

        return $svg.S::polyline([[232, 380], [300, 340], [368, 360], [436, 300], [504, 320], [572, 260], [640, 280], [708, 230], [776, 250], [844, 200]], S::BORDER_STRONG, 3)
            .S::card(800, 330, 280, 200, 14).S::ring(900, 430, 42, S::SECONDARY, 16).S::ring(900, 430, 42, S::PRIMARY, 16, '170 264')
            .S::bar(966, 410, 80, S::INK).S::bar(966, 434, 56);
    }

    /** Lisans: ortada kilit kartı, çevresinde alan adı düğümleri. */
    private static function licence(): string
    {
        $svg = '';

        foreach ([[220, 150], [220, 480], [980, 150], [980, 480]] as [$x, $y]) {
            $svg .= S::line(600, 315, $x, $y, S::BORDER_STRONG, 2).S::card($x - 90, $y - 36, 180, 72, 10).S::circle($x - 56, $y, 12, S::SUCCESS_SOFT).S::circle($x - 56, $y, 5, S::PRIMARY).S::bar($x - 32, $y - 10, 96, S::INK).S::bar($x - 32, $y + 8, 64);
        }

        return $svg.S::card(450, 130, 300, 370, 18).S::circle(600, 270, 64, S::PRIMARY_SOFT)
            .S::rect(560, 262, 80, 64, S::PRIMARY, 12).S::ring(600, 258, 22, S::PRIMARY, 10)
            .S::bar(520, 380, 160, S::INK, 12).S::bar(540, 406, 120).S::bar(556, 440, 88, S::BORDER);
    }

    /** Güncelleme / veri aktarımı: ilerleme halkası ve aşama kartları. */
    private static function updates(): string
    {
        $svg = S::ring(350, 315, 150, S::SECONDARY, 36).S::ring(350, 315, 150, S::PRIMARY, 36, '660 942').S::circle(350, 315, 96, S::SURFACE)
            .S::bar(310, 300, 80, S::INK, 14).S::bar(322, 328, 56);

        foreach (range(0, 3) as $step) {
            $y = 130 + $step * 100;
            $done = $step < 3;
            $svg .= S::card(620, $y, 440, 76, 12).S::circle(664, $y + 38, 16, $done ? S::SUCCESS_SOFT : S::SECONDARY).S::circle(664, $y + 38, 6, $done ? S::PRIMARY : S::BORDER_STRONG)
                .S::bar(700, $y + 22, 180, S::INK).S::bar(700, $y + 42, 260).S::rect(980, $y + 28, 56, 20, $done ? S::SUCCESS_SOFT : S::WARNING_SOFT, 10);
        }

        return $svg;
    }

    /** Çoklu para birimi: üst üste binen madeni paralar ve kur satırları. */
    private static function currency(): string
    {
        $svg = '';

        foreach ([[330, 330, 120, S::PRIMARY], [500, 270, 96, S::BORDER_STRONG], [620, 360, 76, S::PRIMARY]] as [$x, $y, $r, $color]) {
            $svg .= S::circle($x, $y, $r, $color, 0.16).S::ring($x, $y, $r, $color, 4).S::ring($x, $y, $r * 0.6, $color, 4).S::bar($x - $r * 0.25, $y - 7, $r * 0.5, $color, 14);
        }

        foreach (range(0, 3) as $row) {
            $y = 140 + $row * 88;
            $svg .= S::card(780, $y, 300, 68, 12).S::circle(818, $y + 34, 16, S::PRIMARY_SOFT).S::bar(848, $y + 20, 96, S::INK).S::bar(848, $y + 40, 64)
                .S::rect(990, $y + 24, 64, 20, $row % 2 === 0 ? S::SUCCESS_SOFT : S::WARNING_SOFT, 10);
        }

        return $svg;
    }

    /** Tablodan sisteme geçiş: sol ızgara, ok, sağ kayıt kartı. */
    private static function dataFlow(): string
    {
        $svg = S::card(110, 130, 420, 370, 12);

        foreach (range(0, 5) as $row) {
            foreach (range(0, 3) as $col) {
                $svg .= S::rect(126 + $col * 98, 148 + $row * 56, 90, 44, $row === 0 ? S::SECONDARY : S::SURFACE, 4, S::BORDER);
            }
        }

        $svg .= S::line(560, 315, 630, 315, S::PRIMARY, 4).'<polygon points="624,298 656,315 624,332" fill="'.S::paint(S::PRIMARY).'"/>'
            .S::card(690, 130, 400, 370, 12);

        foreach (range(0, 3) as $row) {
            $y = 156 + $row * 86;
            $svg .= S::card(714, $y, 352, 70, 10).S::circle(752, $y + 35, 18, S::PRIMARY_SOFT).S::bar(786, $y + 20, 140, S::INK).S::bar(786, $y + 40, 200).S::rect(992, $y + 25, 56, 20, S::SUCCESS_SOFT, 10);
        }

        return $svg;
    }

    /** Portallar: üst üste binen üç pencere. */
    private static function portals(): string
    {
        $svg = '';

        foreach ([[110, 120, 520, 360], [380, 170, 520, 360], [640, 220, 460, 320]] as $i => [$x, $y, $w, $h]) {
            $svg .= S::card($x, $y, $w, $h, 14).S::rect($x + 1, $y + 1, $w - 2, 44, S::SECONDARY, 13).S::circle($x + 26, $y + 23, 8, [S::PRIMARY, S::BORDER_STRONG, S::PRIMARY][$i])
                .S::bar($x + 48, $y + 19, 120, S::TEXT_FAINT);

            foreach (range(0, 2) as $tile) {
                $svg .= S::rect($x + 24 + $tile * (($w - 48) / 3), $y + 68, ($w - 48) / 3 - 12, 80, S::PRIMARY_SOFT, 8);
            }

            $svg .= S::bar($x + 24, $y + 176, $w - 120, S::BORDER).S::bar($x + 24, $y + 200, $w - 200, S::BORDER);
        }

        return $svg;
    }

    /** Kurulum: üst üste sunucu birimleri ve onay halkası. */
    private static function servers(): string
    {
        $svg = '';

        foreach (range(0, 2) as $unit) {
            $y = 130 + $unit * 120;
            $svg .= S::card(150, $y, 520, 96, 12).S::circle(196, $y + 48, 10, S::PRIMARY).S::bar(230, $y + 30, 200, S::INK).S::bar(230, $y + 52, 280)
                .S::rect(540, $y + 28, 96, 40, S::SECONDARY, 8);
        }

        return $svg.S::line(670, 315, 780, 315, S::BORDER_STRONG, 2).S::card(780, 160, 280, 310, 14).S::ring(920, 270, 58, S::SUCCESS_SOFT, 20).S::ring(920, 270, 58, S::PRIMARY, 20, '300 365')
            .S::bar(860, 380, 120, S::INK, 12).S::bar(880, 406, 80);
    }

    /** Eğitim: tahta kartı, adım noktaları ve katılımcılar. */
    private static function lesson(): string
    {
        $svg = S::card(130, 100, 940, 330, 14).S::bar(170, 140, 200, S::INK, 14).S::bar(170, 168, 320);

        foreach (range(0, 3) as $step) {
            $x = 200 + $step * 250;
            $svg .= ($step < 3 ? S::line($x + 24, 300, $x + 226, 300, S::BORDER_STRONG, 2) : '')
                .S::circle($x, 300, 24, $step < 2 ? S::PRIMARY : S::SECONDARY).S::bar($x - 44, 346, 88, S::TEXT_FAINT).S::bar($x - 32, 366, 64);
        }

        foreach (range(0, 4) as $person) {
            $svg .= S::circle(250 + $person * 175, 515, 30, [S::PRIMARY_SOFT, S::INFO_SOFT, S::SUCCESS_SOFT, S::WARNING_SOFT, S::SECONDARY][$person])
                .S::circle(250 + $person * 175, 506, 10, S::BORDER_STRONG).S::rect(250 + $person * 175 - 18, 520, 36, 16, S::BORDER_STRONG, 8);
        }

        return $svg;
    }

    /** Destek: karşılıklı yazışma balonları ve talep kartı. */
    private static function conversation(): string
    {
        $svg = S::card(110, 100, 640, 430, 14);

        foreach ([[150, 140, 360, false], [340, 230, 360, true], [150, 320, 300, false], [380, 410, 320, true]] as [$x, $y, $w, $mine]) {
            $svg .= S::rect($x, $y, $w, 72, $mine ? S::PRIMARY : S::SECONDARY, 14).S::bar($x + 24, $y + 22, $w - 120, $mine ? S::SURFACE : S::TEXT_FAINT).S::bar($x + 24, $y + 42, $w - 180, $mine ? S::PRIMARY_SOFT : S::BORDER_STRONG);
        }

        return $svg.S::card(800, 140, 290, 350, 14).S::bar(828, 172, 110, S::INK, 12).S::badge(828, 200, S::SUCCESS_SOFT, S::PRIMARY, 96)
            .S::line(828, 250, 1062, 250).S::bar(828, 276, 200, S::TEXT_FAINT).S::bar(828, 300, 160).S::bar(828, 324, 180)
            .S::circle(850, 420, 22, S::PRIMARY_SOFT).S::bar(884, 408, 100, S::INK).S::bar(884, 430, 70);
    }

    /** Kurumsal: ekip kartları ve bölüm blokları. */
    private static function team(): string
    {
        $svg = '';

        foreach (range(0, 3) as $member) {
            $x = 110 + $member * 252;
            $svg .= S::card($x, 100, 228, 250, 14).S::circle($x + 114, 176, 44, [S::PRIMARY_SOFT, S::INFO_SOFT, S::SUCCESS_SOFT, S::WARNING_SOFT][$member])
                .S::circle($x + 114, 166, 16, S::BORDER_STRONG).S::rect($x + 82, 186, 64, 24, S::BORDER_STRONG, 12)
                .S::bar($x + 54, 258, 120, S::INK, 10).S::bar($x + 74, 282, 80).S::bar($x + 64, 306, 100, S::BORDER);
        }

        $svg .= S::card(110, 380, 1000, 150, 14);

        foreach (range(0, 3) as $metric) {
            $svg .= S::bar(150 + $metric * 240, 420, 112, S::PRIMARY, 22).S::bar(150 + $metric * 240, 462, 144, S::TEXT_FAINT).S::bar(150 + $metric * 240, 482, 96);
        }

        return $svg;
    }

    /** Referans kapağı: logo yer tutucusu, alıntı çubukları ve üç ölçüt; `$soft` ton ve `$radius` logo biçimi referansı ayırt eder. */
    private static function reference(string $soft, int $radius): string
    {
        $svg = S::card(130, 90, 940, 450, 16).S::rect(180, 140, 64, 64, $soft, $radius).S::rect(196, 156, 32, 32, S::PRIMARY, min($radius, 16))
            .S::bar(264, 156, 160, S::INK, 14).S::bar(264, 182, 100)
            .S::rect(180, 250, 6, 100, S::PRIMARY, 3).S::bar(210, 256, 700, S::TEXT_FAINT, 12).S::bar(210, 284, 640, S::BORDER_STRONG, 12).S::bar(210, 312, 520, S::BORDER_STRONG, 12);

        foreach (range(0, 2) as $metric) {
            $x = 180 + $metric * 290;
            $svg .= S::rect($x, 394, 262, 102, $soft, 10).S::bar($x + 20, 418, 96, S::PRIMARY, 20).S::bar($x + 20, 456, 140, S::TEXT_FAINT);
        }

        return $svg;
    }

    /** Veri taşıma hizmeti: üstteki tablo aşağıdaki sistem kayıt listesine taşınır. */
    private static function archive(): string
    {
        $svg = S::card(300, 60, 600, 200, 12);

        foreach (range(0, 2) as $row) {
            foreach (range(0, 4) as $col) {
                $svg .= S::rect(318 + $col * 114, 78 + $row * 56, 106, 44, $row === 0 ? S::SECONDARY : S::SURFACE, 4, S::BORDER);
            }
        }

        $svg .= S::line(600, 272, 600, 312, S::PRIMARY, 4).'<polygon points="583,306 600,336 617,306" fill="'.S::paint(S::PRIMARY).'"/>';

        foreach (range(0, 2) as $row) {
            $y = 350 + $row * 78;
            $svg .= S::card(300, $y, 600, 64, 10).S::circle(340, $y + 32, 16, S::PRIMARY_SOFT).S::bar(374, $y + 18, 180, S::INK).S::bar(374, $y + 38, 300).S::rect(820, $y + 22, 56, 20, S::SUCCESS_SOFT, 10);
        }

        return $svg;
    }

    /** Veri aktarım projesi: aşama kartları ve sağda ilerleme halkası. */
    private static function transfer(): string
    {
        $svg = S::ring(870, 315, 160, S::SECONDARY, 28).S::ring(870, 315, 160, S::PRIMARY, 28, '750 1005')
            .S::bar(830, 300, 80, S::INK, 14).S::bar(842, 328, 56);

        foreach (range(0, 2) as $stage) {
            $y = 140 + $stage * 124;
            $svg .= ($stage < 2 ? S::line(176, $y + 96, 176, $y + 124, S::BORDER_STRONG, 2) : '')
                .S::card(120, $y, 480, 96, 14).S::circle(176, $y + 48, 20, $stage < 2 ? S::PRIMARY_SOFT : S::SECONDARY).S::circle(176, $y + 48, 7, $stage < 2 ? S::PRIMARY : S::BORDER_STRONG)
                .S::bar(222, $y + 30, 200, S::INK).S::bar(222, $y + 54, 320);
        }

        return $svg;
    }

    /** Proje planı: zaman çizelgesi çubukları. */
    private static function roadmap(): string
    {
        $svg = S::card(110, 100, 980, 430, 14);

        foreach (range(0, 5) as $column) {
            $svg .= S::line(330 + $column * 130, 130, 330 + $column * 130, 500).S::bar(310 + $column * 130, 124, 40, S::BORDER_STRONG, 6);
        }

        foreach ([[0, 0, 2], [1, 1, 2.5], [2, 2, 2], [3, 3, 2.2], [4, 3.6, 1.8]] as [$row, $start, $span]) {
            $y = 170 + $row * 68;
            $svg .= S::bar(150, $y + 12, 120, S::TEXT_FAINT).S::rect(330 + $start * 130, $y, $span * 130, 36, $row % 2 === 0 ? S::PRIMARY : S::BORDER_STRONG, 8, null, 0.9);
        }

        return $svg;
    }

    /** Entegrasyon: merkez düğüm ve çevresinde bağlı sistemler. */
    private static function network(): string
    {
        $svg = '';

        foreach ([[220, 170], [220, 460], [600, 110], [600, 520], [980, 170], [980, 460]] as $i => [$x, $y]) {
            $svg .= S::line(600, 315, $x, $y, S::BORDER_STRONG, 2).S::card($x - 70, $y - 40, 140, 80, 12).S::circle($x - 36, $y, 14, [S::PRIMARY_SOFT, S::INFO_SOFT, S::SUCCESS_SOFT][$i % 3])
                .S::bar($x - 12, $y - 10, 64, S::INK).S::bar($x - 12, $y + 8, 44);
        }

        return $svg.S::circle(600, 315, 78, S::PRIMARY_SOFT).S::circle(600, 315, 50, S::PRIMARY).S::circle(600, 315, 16, S::SURFACE);
    }
}
