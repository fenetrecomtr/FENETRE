<?php

use Illuminate\Testing\TestResponse;

/**
 * Müşteri alanında plan değişikliğinin iki adımı: onay sayfası alınır, sayfadaki tutarla onay gönderilir.
 * İlk adım reddedilirse (yönlendirme) o yanıt döner.
 */
function confirmPlanChange(string $url, string $subscription, string $plan): TestResponse
{
    $payload = ['subscription' => $subscription, 'plan' => $plan];
    $review = test()->post($url, $payload);

    if ($review->getStatusCode() !== 200) {
        return $review;
    }

    preg_match('/name="expected" value="([^"]*)"/', (string) $review->getContent(), $expected);

    return test()->post($url, $payload + ['confirm' => '1', 'expected' => $expected[1] ?? '']);
}
