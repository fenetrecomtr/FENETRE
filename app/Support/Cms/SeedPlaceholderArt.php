<?php

namespace App\Support\Cms;

use App\Support\Cms\SeedArtShapes as S;

/**
 * Ürün ekranı şemaları: açık zeminli, tasarım sistemi token renklerinde, yazısız ve betiksiz düz SVG çizimleri.
 * Çizim her dilde aynıdır; gerçek ekran görüntüleri yüklendiğinde panelden değiştirilir. Kapak, bölüm ve marka
 * çizimleri `SeedArtScenes` içindedir.
 */
final class SeedPlaceholderArt
{
    /** Ekran çizimlerinin kanvas ölçüleri. */
    public const SCREEN_WIDTH = 1280;

    public const SCREEN_HEIGHT = 800;

    /** Çizim türleri; sırası kenar menüde hangi öğenin etkin gösterileceğini de belirler. */
    public const SCREENS = ['dashboard', 'table', 'board', 'detail', 'portal', 'report', 'overview'];

    /** İçerik alanı: kenar menü (224) ve üst çubuk (56) çıkarıldıktan sonraki sol/üst kenar ve genişlik. */
    private const LEFT = 256;

    private const TOP = 88;

    private const WIDTH = 992;

    /** Ürün penceresi şeması: kenar menü, üst çubuk ve türe göre içerik (müşteri portalı kenar menüsüz üst çubukludur). */
    public static function screen(string $variant): string
    {
        $variant = in_array($variant, self::SCREENS, true) ? $variant : 'dashboard';

        $body = match ($variant) {
            'table' => self::table(),
            'board' => self::board(),
            'detail' => self::detail(),
            'portal' => self::portal(),
            'report' => self::report(),
            'overview' => self::overview(),
            default => self::dashboard(),
        };

        $frame = $variant === 'portal' ? self::portalFrame() : self::adminFrame((int) array_search($variant, self::SCREENS, true));

        return S::document(self::SCREEN_WIDTH, self::SCREEN_HEIGHT, $frame.$body);
    }

    /** Yönetim çerçevesi: sol kenar menü + üst çubuk. `$active` kenar menüde seçili satırdır. */
    private static function adminFrame(int $active): string
    {
        $svg = S::rect(0, 0, 224, 800, S::SURFACE, 0).S::line(224, 0, 224, 800)
            .S::rect(20, 16, 24, 24, S::PRIMARY, 6).S::bar(54, 24, 96, S::INK, 8);

        foreach (range(0, 8) as $row) {
            $y = 68 + $row * 40;
            $isActive = $row === $active;
            $svg .= ($isActive ? S::rect(12, $y - 6, 200, 32, S::PRIMARY_SOFT, 6) : '')
                .S::rect(24, $y + 2, 16, 16, $isActive ? S::PRIMARY : S::BORDER_STRONG, 4)
                .S::bar(52, $y + 6, 92 - ($row % 3) * 14, $isActive ? S::PRIMARY : S::BORDER_STRONG);
        }

        return $svg
            .S::rect(224, 0, 1056, 56, S::SURFACE, 0).S::line(224, 56, 1280, 56)
            .S::rect(256, 12, 320, 32, S::BACKGROUND, 6, S::BORDER).S::bar(272, 24, 96)
            .S::circle(1176, 28, 12, S::SECONDARY).S::circle(1216, 28, 12, S::SECONDARY).S::circle(1252, 28, 14, S::PRIMARY_SOFT);
    }

    /** Portal çerçevesi: yalnız üst çubuk (marka, gezinme çubukları, hesap). */
    private static function portalFrame(): string
    {
        $svg = S::rect(0, 0, 1280, 64, S::SURFACE, 0).S::line(0, 64, 1280, 64)
            .S::rect(48, 20, 24, 24, S::PRIMARY, 6).S::bar(82, 28, 88, S::INK);

        foreach (range(0, 3) as $item) {
            $svg .= S::bar(240 + $item * 112, 28, 76, $item === 0 ? S::PRIMARY : S::BORDER_STRONG);
        }

        return $svg.S::circle(1176, 32, 12, S::SECONDARY).S::circle(1224, 32, 14, S::PRIMARY_SOFT);
    }

    /** Sayfa başlığı satırı: başlık çubuğu + sağda birincil düğme. */
    private static function heading(): string
    {
        return S::bar(self::LEFT, self::TOP, 168, S::INK, 12).S::bar(self::LEFT, self::TOP + 24, 240)
            .S::rect(self::LEFT + self::WIDTH - 128, self::TOP - 4, 128, 32, S::PRIMARY, 6).S::bar(self::LEFT + self::WIDTH - 104, self::TOP + 8, 80, S::SURFACE);
    }

    private static function dashboard(): string
    {
        $svg = self::heading();

        foreach (range(0, 3) as $i) {
            $x = self::LEFT + $i * 252;
            $svg .= S::card($x, 148, 236, 112)
                .S::bar($x + 16, 168, 88).S::bar($x + 16, 192, 104, S::INK, 14)
                .S::badge($x + 16, 224, S::SUCCESS_SOFT, S::PRIMARY, 72).S::bar($x + 108, 231, 56);
        }

        $svg .= S::card(self::LEFT, 276, 608, 300).S::bar(self::LEFT + 20, 296, 120, S::INK).S::bar(self::LEFT + 20, 316, 180);

        foreach ([0, 1, 2] as $grid) {
            $svg .= S::line(self::LEFT + 20, 396 + $grid * 56, self::LEFT + 588, 396 + $grid * 56);
        }

        foreach ([88, 128, 104, 168, 148, 196, 172, 216, 188, 236, 208, 252] as $i => $height) {
            $svg .= S::rect(self::LEFT + 28 + $i * 46, 556 - $height, 28, $height, S::PRIMARY, 4, null, 0.25 + $i * 0.065);
        }

        $svg .= S::card(880, 276, 368, 300).S::bar(900, 296, 100, S::INK)
            .S::ring(1000, 410, 62, S::SECONDARY, 24).S::ring(1000, 410, 62, S::PRIMARY, 24, '230 390')
            .S::ring(1000, 410, 62, S::BORDER_STRONG, 24, '70 390');

        foreach (range(0, 2) as $row) {
            $svg .= S::circle(912, 508 + $row * 22, 5, [S::PRIMARY, S::BORDER_STRONG, S::BORDER_STRONG][$row]).S::bar(928, 504 + $row * 22, 120 - $row * 16);
        }

        $svg .= S::card(self::LEFT, 592, self::WIDTH, 176);

        foreach (range(0, 2) as $row) {
            $y = 616 + $row * 48;
            $svg .= ($row > 0 ? S::line(self::LEFT + 16, $y - 12, self::LEFT + self::WIDTH - 16, $y - 12) : '')
                .S::circle(self::LEFT + 32, $y + 8, 10, S::PRIMARY_SOFT).S::bar(self::LEFT + 56, $y, 160, S::TEXT_FAINT).S::bar(self::LEFT + 56, $y + 14, 100)
                .S::bar(self::LEFT + 700, $y + 4, 80).S::bar(self::LEFT + 880, $y + 4, 72, S::INK);
        }

        return $svg;
    }

    private static function table(): string
    {
        $svg = self::heading()
            .S::rect(self::LEFT, 148, 280, 32, S::SURFACE, 6, S::BORDER).S::bar(self::LEFT + 16, 160, 120)
            .S::rect(self::LEFT + 296, 148, 88, 32, S::SURFACE, 6, S::BORDER).S::rect(self::LEFT + 392, 148, 88, 32, S::SURFACE, 6, S::BORDER)
            .S::card(self::LEFT, 196, self::WIDTH, 572).S::rect(self::LEFT + 1, 197, self::WIDTH - 2, 40, S::SECONDARY, 7);

        foreach ([64, 160, 360, 560, 780, 900] as $offset) {
            $svg .= S::bar(self::LEFT + $offset, 213, 56, S::TEXT_FAINT);
        }

        foreach (range(0, 8) as $row) {
            $y = 237 + $row * 54;
            [$soft, $strong] = [[S::SUCCESS_SOFT, S::PRIMARY], [S::INFO_SOFT, S::BORDER_STRONG], [S::WARNING_SOFT, S::BORDER_STRONG]][$row % 3];

            $svg .= S::line(self::LEFT + 1, $y, self::LEFT + self::WIDTH - 1, $y)
                .S::rect(self::LEFT + 20, $y + 19, 16, 16, S::SURFACE, 4, S::BORDER_STRONG)
                .S::bar(self::LEFT + 64, $y + 23, 72, S::INK).S::bar(self::LEFT + 160, $y + 23, 120 + ($row % 3) * 28)
                .S::bar(self::LEFT + 360, $y + 23, 96).S::badge(self::LEFT + 560, $y + 17, $soft, $strong, 88)
                .S::bar(self::LEFT + 780, $y + 23, 64).S::bar(self::LEFT + 900, $y + 23, 56, S::INK);
        }

        return $svg;
    }

    private static function board(): string
    {
        $svg = self::heading();

        foreach (range(0, 3) as $column) {
            $x = self::LEFT + $column * 252;
            $svg .= S::rect($x, 148, 236, 620, S::SECONDARY, 8)
                .S::bar($x + 16, 168, 88, S::INK).S::rect($x + 188, 162, 32, 20, S::SURFACE, 10);

            foreach (range(0, 3 - $column % 2) as $card) {
                $y = 200 + $card * 142;
                [$soft, $strong] = [[S::SUCCESS_SOFT, S::PRIMARY], [S::INFO_SOFT, S::BORDER_STRONG], [S::WARNING_SOFT, S::BORDER_STRONG], [S::PRIMARY_SOFT, S::PRIMARY]][($column + $card) % 4];
                $svg .= S::card($x + 12, $y, 212, 126)
                    .S::bar($x + 28, $y + 20, 132, S::INK).S::bar($x + 28, $y + 40, 164).S::bar($x + 28, $y + 56, 120)
                    .S::badge($x + 28, $y + 80, $soft, $strong, 76).S::circle($x + 190, $y + 98, 11, S::PRIMARY_SOFT);
            }
        }

        return $svg;
    }

    private static function detail(): string
    {
        $svg = S::card(self::LEFT, self::TOP, self::WIDTH, 112)
            .S::circle(self::LEFT + 56, self::TOP + 56, 32, S::PRIMARY_SOFT).S::circle(self::LEFT + 56, self::TOP + 56, 12, S::PRIMARY)
            .S::bar(self::LEFT + 112, self::TOP + 32, 200, S::INK, 14).S::bar(self::LEFT + 112, self::TOP + 62, 280)
            .S::badge(self::LEFT + 112, self::TOP + 80, S::SUCCESS_SOFT, S::PRIMARY, 84)
            .S::rect(self::LEFT + 840, self::TOP + 40, 120, 32, S::PRIMARY, 6);

        foreach (range(0, 3) as $tab) {
            $svg .= S::bar(self::LEFT + 8 + $tab * 120, 224, 72, $tab === 0 ? S::PRIMARY : S::BORDER_STRONG);
        }

        $svg .= S::line(self::LEFT, 244, self::LEFT + self::WIDTH, 244).S::rect(self::LEFT, 242, 88, 3, S::PRIMARY, 1)
            .S::card(self::LEFT, 264, 600, 504);

        foreach (range(0, 5) as $row) {
            $y = 292 + $row * 72;
            $svg .= S::bar(self::LEFT + 24, $y, 104, S::TEXT_FAINT, 6).S::rect(self::LEFT + 24, $y + 16, 552, 36, S::SURFACE, 6, S::BORDER_STRONG).S::bar(self::LEFT + 40, $y + 30, 120 + ($row % 3) * 60);
        }

        $svg .= S::card(880, 264, 368, 504).S::bar(904, 292, 104, S::INK).S::line(912, 340, 912, 700, S::BORDER_STRONG, 2);

        foreach (range(0, 4) as $event) {
            $y = 332 + $event * 76;
            $svg .= S::circle(912, $y + 8, 8, $event === 0 ? S::PRIMARY : S::SURFACE).S::ring(912, $y + 8, 7, $event === 0 ? S::PRIMARY : S::BORDER_STRONG, 2)
                .S::bar(940, $y, 152, S::TEXT_FAINT).S::bar(940, $y + 20, 232).S::bar(940, $y + 36, 144);
        }

        return $svg;
    }

    private static function portal(): string
    {
        $svg = S::rect(64, 104, 1152, 160, S::PRIMARY_SOFT, 12, S::BORDER)
            .S::bar(96, 140, 280, S::INK, 16).S::bar(96, 176, 440).S::bar(96, 196, 380)
            .S::rect(96, 220, 128, 32, S::PRIMARY, 6)
            .S::circle(1056, 184, 56, S::SURFACE).S::circle(1056, 184, 26, S::PRIMARY, 0.9).S::circle(1120, 140, 14, S::BORDER_STRONG, 0.5);

        foreach (range(0, 5) as $tile) {
            $x = 64 + ($tile % 3) * 392;
            $y = 296 + intdiv($tile, 3) * 232;
            [$soft, $strong] = [[S::PRIMARY_SOFT, S::PRIMARY], [S::SUCCESS_SOFT, S::PRIMARY], [S::INFO_SOFT, S::BORDER_STRONG]][$tile % 3];
            $svg .= S::card($x, $y, 368, 208, 10)
                .S::circle($x + 44, $y + 48, 20, $soft).S::circle($x + 44, $y + 48, 7, $strong)
                .S::bar($x + 28, $y + 100, 148, S::INK).S::bar($x + 28, $y + 124, 280).S::bar($x + 28, $y + 140, 220)
                .S::bar($x + 28, $y + 172, 64, S::PRIMARY);
        }

        return $svg;
    }

    private static function report(): string
    {
        $svg = self::heading();

        foreach (range(0, 2) as $filter) {
            $svg .= S::rect(self::LEFT + $filter * 128, 148, 116, 32, S::SURFACE, 6, S::BORDER).S::bar(self::LEFT + 16 + $filter * 128, 160, 60);
        }

        $svg .= S::card(self::LEFT, 196, 616, 572).S::bar(self::LEFT + 24, 220, 128, S::INK).S::bar(self::LEFT + 24, 240, 200);

        foreach (range(0, 4) as $grid) {
            $svg .= S::line(self::LEFT + 24, 300 + $grid * 88, self::LEFT + 592, 300 + $grid * 88);
        }

        $line = [[280, 620], [350, 560], [420, 590], [490, 500], [560, 520], [630, 430], [700, 460], [770, 380], [840, 400]];
        $svg .= S::polyline($line, S::PRIMARY, 3, 652, S::PRIMARY_SOFT)
            .S::polyline(array_map(fn (array $p): array => [$p[0], $p[1] + 52], $line), S::BORDER_STRONG, 2);

        $svg .= S::card(888, 196, 360, 572).S::bar(912, 220, 112, S::INK);

        foreach (range(0, 6) as $row) {
            $y = 268 + $row * 62;
            $svg .= S::bar(912, $y, 96, S::TEXT_FAINT, 6).S::rect(912, $y + 16, 312, 12, S::SECONDARY, 6).S::rect(912, $y + 16, 312 - $row * 38, 12, S::PRIMARY, 6, null, 1 - $row * 0.1);
        }

        return $svg;
    }

    /** Genel bakış (ana sayfa): karşılama bandı, üç özet kartı, iş akışı sütunları ve bildirim listesi. */
    private static function overview(): string
    {
        $svg = S::rect(self::LEFT, self::TOP, self::WIDTH, 128, S::PRIMARY_SOFT, 12, S::BORDER)
            .S::bar(self::LEFT + 32, self::TOP + 36, 240, S::INK, 16).S::bar(self::LEFT + 32, self::TOP + 70, 360)
            .S::rect(self::LEFT + 824, self::TOP + 48, 136, 32, S::PRIMARY, 6);

        foreach (range(0, 2) as $tile) {
            $x = self::LEFT + $tile * 336;
            [$soft, $strong] = [[S::PRIMARY_SOFT, S::PRIMARY], [S::SUCCESS_SOFT, S::PRIMARY], [S::INFO_SOFT, S::BORDER_STRONG]][$tile];
            $svg .= S::card($x, 232, 320, 120, 10).S::circle($x + 44, 292, 22, $soft).S::circle($x + 44, 292, 8, $strong)
                .S::bar($x + 84, 270, 96).S::bar($x + 84, 294, 140, S::INK, 16);
        }

        foreach (range(0, 2) as $column) {
            $x = self::LEFT + $column * 208;
            $svg .= S::rect($x, 368, 192, 400, S::SECONDARY, 8).S::bar($x + 16, 388, 80, S::INK);

            foreach (range(0, 2 - $column % 2) as $card) {
                $y = 416 + $card * 112;
                $svg .= S::card($x + 12, $y, 168, 96).S::bar($x + 28, $y + 20, 112, S::INK).S::bar($x + 28, $y + 40, 128)
                    .S::badge($x + 28, $y + 62, S::PRIMARY_SOFT, S::PRIMARY, 64);
            }
        }

        $svg .= S::card(self::LEFT + 624, 368, 368, 400).S::bar(self::LEFT + 648, 392, 112, S::INK);

        foreach (range(0, 4) as $row) {
            $y = 432 + $row * 64;
            $svg .= S::line(self::LEFT + 640, $y - 12, self::LEFT + 976, $y - 12)
                .S::circle(self::LEFT + 660, $y + 14, 12, S::INFO_SOFT).S::bar(self::LEFT + 688, $y + 6, 180, S::TEXT_FAINT).S::bar(self::LEFT + 688, $y + 22, 120);
        }

        return $svg;
    }
}
