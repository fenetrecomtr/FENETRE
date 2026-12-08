<?php

namespace App\Services\Ops\Deploy;

/**
 * Sunucudaki sürüm dizini düzeni:
 *
 *   {root}/releases/release-YYYYMMDDHHMMSS/   açılmış paketler
 *   {root}/shared/                            sürümler arası kalıcı veri (.env, storage)
 *   {root}/current -> releases/release-...     canlı sürüm (göreli sembolik bağ)
 *
 * Geçiş, geçici bağın `rename` ile `current` üzerine yazılmasıyla atomik yapılır; istek hiçbir anda
 * bağsız bir `current` görmez.
 */
final class ReleaseLayout
{
    public function __construct(private readonly string $root, private readonly string $pattern) {}

    public static function fromConfig(?string $root = null): self
    {
        $root ??= (string) config('ops.deploy.root');

        if ($root === '' || ! is_dir($root)) {
            throw new DeployException('Dağıtım kökü bulunamadı: --root verin ya da OPS_DEPLOY_ROOT tanımlayın.');
        }

        return new self(rtrim((string) realpath($root), '/'), (string) config('ops.deploy.release_pattern'));
    }

    public function root(): string
    {
        return $this->root;
    }

    public function releasesPath(): string
    {
        return $this->root.'/releases';
    }

    public function currentPath(): string
    {
        return $this->root.'/current';
    }

    public function isValidName(string $name): bool
    {
        return preg_match($this->pattern, $name) === 1;
    }

    /** @return list<string> Sürüm adları, en yeniden en eskiye (ad zaman damgası olduğundan sözlük sırası yeter). */
    public function releases(): array
    {
        $names = [];

        foreach (glob($this->releasesPath().'/*', GLOB_ONLYDIR) ?: [] as $path) {
            if ($this->isValidName(basename($path))) {
                $names[] = basename($path);
            }
        }

        rsort($names);

        return $names;
    }

    /** Canlı sürümün adı; bağ yoksa ya da sürüm dizinini göstermiyorsa null. */
    public function currentRelease(): ?string
    {
        $link = $this->currentPath();

        if (! is_link($link)) {
            return null;
        }

        $name = basename((string) readlink($link));

        return $this->isValidName($name) ? $name : null;
    }

    /** `current` bağını verilen sürüme atomik çevirir. */
    public function switchTo(string $release): void
    {
        if (! $this->isValidName($release) || ! is_dir($this->releasesPath().'/'.$release)) {
            throw new DeployException("Sürüm bulunamadı: {$release}");
        }

        $temporary = $this->root.'/.current-'.bin2hex(random_bytes(4));

        if (! symlink('releases/'.$release, $temporary)) {
            throw new DeployException('Geçici sembolik bağ oluşturulamadı.');
        }

        if (! rename($temporary, $this->currentPath())) {
            @unlink($temporary);

            throw new DeployException('current bağı değiştirilemedi.');
        }
    }
}
