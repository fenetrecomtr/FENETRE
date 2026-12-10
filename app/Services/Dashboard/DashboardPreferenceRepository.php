<?php

namespace App\Services\Dashboard;

use App\Auth\Permission;
use App\Enums\Currency;
use App\Models\Dashboard\DashboardPreference;
use App\Models\User;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Kullanıcı başına Kontrol Paneli tercihinin tek giriş noktası. Her işlem YALNIZ verilen kullanıcının satırına
 * dokunur (başka kullanıcının tercihine erişim yolu yoktur). Düzen kayıtları `dashboard.customize` izni, kayıt
 * defteri beyaz listesi ve iyimser sürüm kilidiyle korunur.
 */
final class DashboardPreferenceRepository
{
    /**
     * İstek ömrü boyunca kullanıcı başına bellekte tutulan tercih satırları: bir çizimde ~14 bileşen aynı satırı ister.
     * Sınıf `scoped` bağlıdır (istek/iş başına yeni örnek); her yazma ilgili kullanıcının kaydını düşürür.
     *
     * @var array<int|string, DashboardPreference|null>
     */
    private array $memo = [];

    public function forUser(User $user): ?DashboardPreference
    {
        $id = $user->getKey();

        if (! array_key_exists($id, $this->memo)) {
            $this->memo[$id] = DashboardPreference::query()->where('user_id', $id)->first();
        }

        return $this->memo[$id];
    }

    /** Bellekteki kaydı atar (bir sonraki okuma veritabanından taze gelir). */
    private function forget(User $user): void
    {
        unset($this->memo[$user->getKey()]);
    }

    /** Kullanıcının kayıtlı varsayılan dönemi/para birimine göre başlangıç süzgeci. */
    public function defaultFilter(User $user): DashboardFilter
    {
        $preference = $this->forUser($user);

        return DashboardFilter::forPreset(
            $preference !== null && $preference->default_range !== DashboardRangePreset::Custom ? $preference->default_range : DashboardRangePreset::Last30Days,
            $preference?->default_currency === null ? null : Currency::tryFrom($preference->default_currency),
        );
    }

    /**
     * Seçilen dönem ve para birimini bir sonraki açılış için hatırlar (özel aralık saklanmaz).
     */
    public function rememberFilters(User $user, DashboardRangePreset $preset, ?Currency $currency): void
    {
        // İlk kayıt yarışında (iki sekme) ikinci istek unique ihlaliyle düşmez: oluşturan kazanır, diğeri onu kullanır.
        $preference = $this->forUser($user) ?? DashboardPreference::query()->createOrFirst(['user_id' => $user->getKey()], ['layout' => []]);

        $preference->default_range = $preset === DashboardRangePreset::Custom ? $preference->default_range : $preset;
        $preference->default_currency = $currency?->value;
        $preference->save();
        $this->forget($user);
    }

    /**
     * Düzeni (sıra, gizlenenler, genişlikler) kaydeder. İstemci yalnız bileşen ANAHTARI gönderir; bilinmeyen anahtar,
     * izinsiz bileşen, izinli olmayan genişlik ve gizlenemez bileşenin gizlenmesi reddedilir.
     *
     * @param  array<int, mixed>  $order
     * @param  array<int, mixed>  $hidden
     * @param  array<string, mixed>  $spans
     *
     * @throws AuthorizationException İzin yoksa.
     * @throws ValidationException Geçersiz anahtar/genişlik ya da sürüm çakışmasında.
     */
    public function saveLayout(User $user, array $order, array $hidden, array $spans, ?int $expectedVersion = null): DashboardPreference
    {
        if (! $user->hasPermission(Permission::DashboardCustomize)) {
            throw new AuthorizationException;
        }

        $this->assertLayout($user, $order, $hidden, $spans);

        $this->forget($user);
        $preference = $this->forUser($user);

        if ($preference !== null) {
            Gate::forUser($user)->authorize('update', $preference);
        }

        if ($preference !== null && $expectedVersion !== null && $preference->version !== $expectedVersion) {
            throw ValidationException::withMessages(['layout' => __('dashboard_data.preferences.version_conflict')]);
        }

        $layout = ['order' => array_values($order), 'hidden' => array_values($hidden), 'spans' => $spans];

        if ($preference === null) {
            try {
                $preference = DashboardPreference::query()->create(['user_id' => $user->getKey(), 'layout' => $layout]);
            } catch (UniqueConstraintViolationException) {
                // Aynı kullanıcının başka isteği ilk satırı az önce oluşturdu: sürüm çakışması olarak bildirilir.
                throw ValidationException::withMessages(['layout' => __('dashboard_data.preferences.version_conflict')]);
            }
        } else {
            // Koşullu güncelleme: eşzamanlı ikinci kayıt sürümü geçen isteği sessizce ezemez.
            $updated = DashboardPreference::query()
                ->whereKey($preference->getKey())
                ->where('version', $preference->version)
                ->update(['layout' => json_encode($layout), 'version' => $preference->version + 1, 'updated_at' => now()]);

            if ($updated === 0) {
                throw ValidationException::withMessages(['layout' => __('dashboard_data.preferences.version_conflict')]);
            }
        }

        $this->forget($user);

        return $this->forUser($user) ?? $preference;
    }

    /** Düzeni varsayılana döndürür (dönem/para birimi tercihi korunur). */
    public function resetLayout(User $user): void
    {
        $preference = $this->forUser($user);

        if ($preference === null) {
            return;
        }

        $preference->forceFill(['layout' => [], 'version' => $preference->version + 1])->save();
        $this->forget($user);
    }

    /**
     * @param  array<int, mixed>  $order
     * @param  array<int, mixed>  $hidden
     * @param  array<string, mixed>  $spans
     */
    private function assertLayout(User $user, array $order, array $hidden, array $spans): void
    {
        $definitions = DashboardWidgetRegistry::all();
        $allowedKeys = array_keys(array_filter($definitions, fn (WidgetDefinition $d): bool => $d->permissions === [] || collect($d->permissions)->contains(fn (Permission $p): bool => $user->hasPermission($p))));

        $unknown = array_diff([...$order, ...$hidden, ...array_keys($spans)], $allowedKeys);

        if ($unknown !== []) {
            throw ValidationException::withMessages(['layout' => __('dashboard_data.preferences.unknown_widget')]);
        }

        foreach ($hidden as $key) {
            if (! $definitions[$key]->hideable) {
                throw ValidationException::withMessages(['layout' => __('dashboard_data.preferences.not_hideable')]);
            }
        }

        foreach ($spans as $key => $span) {
            if (! is_int($span) || ! in_array($span, $definitions[$key]->allowedSpans, true)) {
                throw ValidationException::withMessages(['layout' => __('dashboard_data.preferences.invalid_span')]);
            }
        }
    }
}
