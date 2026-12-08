<?php

namespace App\Livewire\Support\Concerns;

use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Destek formlarının başarısız gönderim sözleşmesi: sayaç artar (`x-ui.error-summary` odağı yalnız bu sayaçla taşır, canlı
 * doğrulama odağı çalmaz) ve bileşen gönderime özgü temizliğini `afterFailedSubmission()` içinde yapar.
 */
trait ReportsFormErrors
{
    /** Başarısız gönderim sayısı. */
    #[Locked]
    public int $errorAttempt = 0;

    /**
     * Gönderim doğrulaması: kural ihlalinde başarısızlık işlenir ve istisna Livewire'e aynen bırakılır.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @return array<string, mixed>
     */
    protected function validateSubmission(array $rules, array $attributes): array
    {
        try {
            return $this->validate($rules, [], $attributes);
        } catch (ValidationException $exception) {
            $this->failSubmission();

            throw $exception;
        }
    }

    /** Kural dışı ret (hız sınırı, kapalı talep, doğrulama servisi ...): iletiyi ekler ve başarısızlığı işler. */
    protected function rejectSubmission(string $key, string $message): void
    {
        $this->addError($key, $message);
        $this->failSubmission();
    }

    protected function failSubmission(): void
    {
        $this->errorAttempt++;
        $this->afterFailedSubmission();
    }

    /**
     * Betiksiz POST sonrasındaki ilk çizim: yazılanlar ve hatalar geri konur.
     *
     * @param  array{values: array<string, mixed>, errors: array<string, list<string>>, sent: bool}|null  $result
     */
    protected function restorePlainResult(?array $result): void
    {
        if ($result === null) {
            return;
        }

        foreach ($result['values'] as $property => $value) {
            $this->{$property} = $value;
        }

        foreach ($result['errors'] as $key => $messages) {
            foreach ($messages as $message) {
                $this->addError($key, $message);
            }
        }

        if ($result['errors'] !== []) {
            $this->errorAttempt++;
        }
    }

    /** Bileşene özgü temizlik (örn. tek kullanımlık doğrulama belirteci). */
    protected function afterFailedSubmission(): void {}
}
