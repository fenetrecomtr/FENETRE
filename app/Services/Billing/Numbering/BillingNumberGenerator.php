<?php

namespace App\Services\Billing\Numbering;

use App\Enums\Billing\BillingSequenceScope;
use App\Models\Billing\BillingSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Aralıksız (gap-free) belge numarası üretici.
 *
 * Numara, belgeyi yazan işlemin İÇİNDE `SELECT ... FOR UPDATE` ile alınır: belge işlemi geri alınırsa numara da
 * geri alınır, böylece numara boşluğu oluşmaz; eşzamanlı işlemler satır kilidinde sıraya girer. Bu yüzden
 * çağıran ZORUNLU olarak açık bir veritabanı işlemi içinde olmalıdır.
 */
final class BillingNumberGenerator
{
    /** Biçimli belge numarası: `{önek}-{YYYY}-{sıra}`; önek ve basamak sayısı yapılandırmadan gelir. */
    public function next(BillingSequenceScope $scope, ?CarbonInterface $at = null): string
    {
        $year = ($at ?? now())->year;
        $sequence = $this->nextSequence($scope, $year);

        return sprintf(
            '%s-%d-%s',
            (string) config("billing.numbering.prefixes.{$scope->value}"),
            $year,
            str_pad((string) $sequence, (int) config('billing.numbering.padding', 6), '0', STR_PAD_LEFT),
        );
    }

    /**
     * Kapsam ve yıl için sıradaki tamsayıyı verir (biçimsiz sayaç; örn. defter düzeltme kaynak kimliği).
     * Yıl bağımsız sayaçlar için `$year = 0` kullanılır.
     */
    public function nextSequence(BillingSequenceScope $scope, int $year = 0): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Belge numarası, belgeyi yazan veritabanı işleminin içinde alınmalıdır.');
        }

        // Tek atomik ifade: satır yoksa 1 ile oluşur, varsa artar. Önce paylaşımlı kilit alıp sonra yükseltmeye çalışan
        // "ekle-yoksay + kilitli oku" kalıbı eşzamanlı işlemlerde kilitlenmeye (deadlock) yol açtığı için kullanılmaz.
        BillingSequence::query()->upsert(
            [['scope' => $scope->value, 'year' => $year, 'last_number' => 1]],
            ['scope', 'year'],
            ['last_number' => DB::raw('last_number + 1')],
        );

        // Satır bu işlemde zaten özel kilitlidir; okuma, işlem bitene dek sıradaki numarayı başkasına vermez.
        return (int) BillingSequence::query()
            ->where('scope', $scope->value)
            ->where('year', $year)
            ->lockForUpdate()
            ->value('last_number');
    }
}
