<?php

namespace App\Auth\Concerns;

use App\Auth\Permission;
use DateTimeInterface;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Gate;

/**
 * Ayar sayfaları (`SettingsPage`) için üç katmanlı koruma:
 *  1. sayfayı görme: `view` izni (`AuthorizesByPermission`);
 *  2. kaydetme: `manage` izni; izni olmayanda form salt okunur, kaydet düğmesi gizli, doğrudan çağrı 403;
 *  3. kritik alanlar: ayrı `manage_critical` izni; yoksa alanlar kilitli ve sunucuda kayıttan çıkarılır;
 *     izni olan kullanıcı da kritik bir alanı DEĞİŞTİRİRKEN parolasını yeniden doğrulamalıdır (sudo modu).
 */
trait GuardsSettingsPage
{
    use AuthorizesByPermission, ConfirmsSudo;

    /** Ayarları değiştirmek için gereken izin. */
    abstract protected static function managePermission(): Permission;

    /** Kritik alanları değiştirmek için gereken izin; kritik alanı olmayan sayfada null. */
    protected static function criticalPermission(): ?Permission
    {
        return null;
    }

    /**
     * Kritik izin gerektiren form alanı adları (ayar özelliği adlarıdır).
     *
     * @return list<string>
     */
    protected static function criticalFields(): array
    {
        return [];
    }

    #[Unexposed]
    public function canEdit(): bool
    {
        return Gate::allows(static::managePermission()->value);
    }

    /** Kritik alanlar düzenlenebilir mi (formda `disabled` koşulu olarak da kullanılır). */
    public function canManageCritical(): bool
    {
        $permission = static::criticalPermission();

        return $permission === null || Gate::allows($permission->value);
    }

    /** Kaydetme `canEdit()` sessizce reddetmez: yetkisiz çağrı (ör. doğrudan Livewire isteği) 403 verir. */
    #[Exposed]
    public function save(): void
    {
        abort_unless($this->canEdit(), 403);

        parent::save();
    }

    /**
     * Kritik izni olmayan kullanıcının gönderdiği kritik alanları (istemci `$set` ile yollasa bile) atar;
     * böylece ayar yazılırken bu alanlar değişmeden kalır. İzni olan kullanıcı kritik bir alanı değiştiriyor
     * ve sudo penceresi kapalıysa kayıt durdurulur, parola modalı açılır ve doğrulamadan sonra kayıt yinelenir.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws Halt
     */
    protected function withoutUnauthorizedCriticalFields(array $data): array
    {
        if (! $this->canManageCritical()) {
            return array_diff_key($data, array_flip(static::criticalFields()));
        }

        if ($this->criticalFieldsChanged($data) && ! $this->ensureSudo('save')) {
            throw new Halt;
        }

        return $data;
    }

    /**
     * Gönderilen kritik alanlardan biri kayıtlı değerden farklı mı?
     *
     * @param  array<string, mixed>  $data
     */
    private function criticalFieldsChanged(array $data): bool
    {
        $settings = app(static::getSettings());

        foreach (static::criticalFields() as $field) {
            if (array_key_exists($field, $data) && $this->comparable($data[$field]) !== $this->comparable($settings->{$field})) {
                return true;
            }
        }

        return false;
    }

    /** Boş dize/null, liste anahtarları ve tarih biçimi farkları değişiklik sayılmasın diye değeri karşılaştırılabilir hale getirir. */
    private function comparable(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            $value = $value->format('Y-m-d');
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]/', $value) === 1) {
            $value = substr($value, 0, 10);
        }

        if (is_array($value)) {
            $value = array_values($value);
        }

        return json_encode($value === '' ? null : $value, JSON_THROW_ON_ERROR);
    }
}
