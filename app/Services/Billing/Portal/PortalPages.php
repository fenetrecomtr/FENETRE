<?php

namespace App\Services\Billing\Portal;

use Illuminate\Pagination\LengthAwarePaginator;

/** Müşteri alanı listelerinin sayfalaması: `?page=N`; aralık dışı numara en yakın geçerli sayfaya çekilir. */
final class PortalPages
{
    public const PER_PAGE = 20;

    /** İstenen sayfa numarası, [1, son sayfa] aralığında. */
    public static function clamp(mixed $requested, int $total): int
    {
        return min(max(1, (int) $requested), max(1, (int) ceil($total / self::PER_PAGE)));
    }

    /** İlk satırın sırası (0 tabanlı). */
    public static function offset(int $page): int
    {
        return ($page - 1) * self::PER_PAGE;
    }

    /**
     * @template TRow
     *
     * @param  list<TRow>  $rows
     * @return LengthAwarePaginator<int, TRow>
     */
    public static function paginate(array $rows, int $total, int $page, string $path): LengthAwarePaginator
    {
        return new LengthAwarePaginator($rows, $total, self::PER_PAGE, $page, ['path' => $path]);
    }
}
