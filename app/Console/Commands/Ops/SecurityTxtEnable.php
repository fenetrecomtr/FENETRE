<?php

namespace App\Console\Commands\Ops;

use App\Models\SeoTextFile;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\Generators\SecurityTxtGenerator;
use App\Support\Seo\Geo\Validation\SecurityContactRule;
use App\Support\Seo\Geo\Validation\SecurityTxtValidator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * security.txt dosyasını canlıya hazırlar ve yayına açar (RFC 9116).
 *
 * İletişim, Genel Ayarlar'daki destek e-postasından türetilir; bitiş tarihi geçersiz ya da çok yakınsa bir yıla
 * yakın ileriye alınır. Yalnız boş ya da geçersiz alanlar yazılır: yöneticinin panelden girdiği iletişim ve
 * tarihler asla ezilmez. Komut idempotenttir; tekrar çalıştırmak zararsızdır.
 */
class SecurityTxtEnable extends Command
{
    /** Bitiş tarihi bugünden bu kadar gün sonraya kurulur (RFC 9116: en çok bir yıl). */
    private const VALIDITY_DAYS = 360;

    protected $signature = 'ops:security-txt:enable
        {--dry-run : Hiçbir şey yazmadan yapılacakları gösterir}';

    protected $description = 'security.txt iletişimini destek e-postasından doldurur, bitiş tarihini ayarlar ve dosyayı yayına açar';

    public function handle(GeneralSettings $general, SeoSettings $seo): int
    {
        $contacts = array_values(array_filter($seo->security_contacts, fn (mixed $contact): bool => trim((string) $contact) !== ''));

        if ($contacts === []) {
            $contact = SecurityTxtGenerator::contactUri((string) $general->support_email);

            if (blank($general->support_email) || ! SecurityContactRule::isValid($contact)) {
                $this->components->error(__('ops_security_txt.no_contact'));

                return self::FAILURE;
            }

            $contacts = [$contact];
        }

        $expires = $this->validity($seo->security_expires);
        $dryRun = (bool) $this->option('dry-run');

        // Önce doğrulanır: geçersiz iletişim ya da eksik kayıt varsa hiçbir şey yazılmaz ve dosya yayına açılmaz.
        $result = (new SecurityTxtValidator)->validate($contacts, $expires);

        foreach ($result->errors as $error) {
            $this->components->error($error);
        }

        if ($result->errors !== []) {
            return self::FAILURE;
        }

        if (! $dryRun) {
            $file = SeoTextFile::query()->where('key', TextFileKey::Security->value)->first();

            if ($file === null) {
                $this->components->error(__('ops_security_txt.no_file'));

                return self::FAILURE;
            }

            // Ayar ve yayın bayrağı birlikte yazılır: biri başarısız olursa diğeri de geri alınır.
            DB::transaction(function () use ($seo, $file, $contacts, $expires): void {
                $seo->security_contacts = $contacts;
                $seo->security_expires = $expires;
                $seo->save();

                $file->forceFill(['is_enabled' => true])->save();
            });
        }

        $this->components->info(__($dryRun ? 'ops_security_txt.dry_run' : 'ops_security_txt.enabled', ['expires' => $expires]));

        return self::SUCCESS;
    }

    /** Mevcut bitiş tarihi 30 günden uzun ve bir yıldan kısa geçerliyse korunur; aksi halde bir yıla yakın ileriye alınır. */
    private function validity(?string $current): string
    {
        $timestamp = filled($current) ? strtotime((string) $current) : false;

        if ($timestamp !== false && $timestamp > now()->addDays(30)->getTimestamp() && $timestamp <= now()->addYear()->getTimestamp()) {
            return (string) $current;
        }

        return now()->addDays(self::VALIDITY_DAYS)->toDateString();
    }
}
