<?php

namespace App\Http\Controllers\Api\License;

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseStatus;
use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Services\Licensing\CallRecord;
use App\Services\Licensing\Exceptions\LicenseApiException;
use App\Services\Licensing\Release\DownloadGuard;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleaseFiles;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET update/package/{release}/{license}`: imzalı bağlantıyla paketi indirir.
 *
 * Sıra: bağlantı imzası/süresi -> sürüm yayında ve dosyası var -> lisans hâlâ aktif -> oran sınırı -> bağlantı
 * kullanım hakkı -> iletim. Geçersiz/süresi dolmuş bağlantı ve pasif lisans aynı `invalid_download_link` (403)
 * cevabını alır; böylece lisansın durumu sızmaz. Cevap istemcinin beklediği gibi yönlendirmesiz, tek GET'tir.
 */
final class UpdatePackageController extends Controller
{
    public function __invoke(Request $request, string $release, string $license, DownloadGuard $guard, ReleaseFiles $files): Response
    {
        if (! $request->hasValidSignature() || ! is_string($request->query('grant')) || $request->query('grant') === '') {
            throw $this->linkInvalid();
        }

        $package = LicenseRelease::query()->where('public_id', $release)->first();
        $holder = License::query()->where('public_id', $license)->first();

        if ($package === null || ! $package->isPublished() || ! $files->exists($package)) {
            throw $this->notFound();
        }

        if ($holder === null) {
            throw $this->linkInvalid();
        }

        // Çağrı kaydı: lisans ve sürüm günlüğe yazılır; sonuç her koşulda gerçek sonuçla bağlanır.
        $log = fn (CheckOutcome $outcome) => (new CallRecord($outcome, $holder->getKey(), null, $package->getKey()))->bindTo($request);

        if (! $this->isEntitled($holder)) {
            $log(CheckOutcome::LinkInvalid);

            throw $this->linkInvalid();
        }

        if ($guard->licenseLimited($holder)) {
            $log(CheckOutcome::RateLimited);

            throw LicenseApiException::rateLimited($guard->retryAfter($holder));
        }

        if (! $guard->consumeGrant((string) $request->query('grant'))) {
            $log(CheckOutcome::LinkInvalid);

            throw $this->linkInvalid();
        }

        $log(CheckOutcome::Active);
        $guard->recordDownload($holder);

        return $this->deliver($package, $files);
    }

    /** Lisans bu indirmeye hak kazanıyor mu: aktif, süresi dolmamış, silinmemiş ve en az bir aktif alan adı bağı var. */
    private function isEntitled(License $license): bool
    {
        if ($license->status !== LicenseStatus::Active || ($license->expires_at !== null && $license->expires_at->lte(now()))) {
            return false;
        }

        return $license->activations()->where('status', ActivationStatus::Active)->exists();
    }

    private function deliver(LicenseRelease $release, ReleaseFiles $files): Response
    {
        $name = $files->downloadName($release);
        $headers = [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Package-Sha256' => (string) $release->sha256,
        ];

        $signature = ReleaseAttributes::signature($release);

        if ($signature !== null) {
            $headers['X-Package-Signature'] = $signature;
            $headers['X-Package-Signature-Kid'] = (string) ReleaseAttributes::signatureKid($release);
        }

        $internalPrefix = config('licensing.download.accel_redirect');

        // Nginx iç konumu tanımlıysa dosyayı web sunucusu iletir (PHP-FPM süre sınırı ve büyük dosya için); gövde boş kalır.
        if (is_string($internalPrefix) && $internalPrefix !== '') {
            return response('', 200, $headers + ['X-Accel-Redirect' => rtrim($internalPrefix, '/').'/'.$release->package_path]);
        }

        return response()->stream(function () use ($release, $files): void {
            $stream = $files->disk()->readStream((string) $release->package_path);
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers + ['Content-Length' => (string) $release->package_size]);
    }

    private function linkInvalid(): LicenseApiException
    {
        return new LicenseApiException(403, 'invalid_download_link', CheckOutcome::LinkInvalid);
    }

    private function notFound(): LicenseApiException
    {
        return new LicenseApiException(404, 'not_found', CheckOutcome::NotFound);
    }
}
