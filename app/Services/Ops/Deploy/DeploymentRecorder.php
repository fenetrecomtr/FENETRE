<?php

namespace App\Services\Ops\Deploy;

use App\Models\Ops\Deployment;

/** Sunucu betiklerinin dağıtım kaydı yazma noktası; durum geçişlerini denetler. */
final class DeploymentRecorder
{
    /**
     * `started` yeni kayıt açar; diğer durumlar aynı sürüm dizininin açık kaydını ilerletir.
     *
     * @param  array{version?: ?string, git_sha?: ?string, package_sha256?: ?string, migrations_ran?: ?int, failure_stage?: ?string, notes?: ?string}  $attributes
     */
    public function record(DeploymentStatus $status, string $release, array $attributes = []): Deployment
    {
        if (preg_match((string) config('ops.deploy.release_pattern'), $release) !== 1) {
            throw new DeployException("Geçersiz sürüm dizini adı: {$release}");
        }

        return $status === DeploymentStatus::Started
            ? $this->start($release, $attributes)
            : $this->advance($status, $release, $attributes);
    }

    /** @param  array<string, mixed>  $attributes */
    private function start(string $release, array $attributes): Deployment
    {
        if (blank($attributes['version'] ?? null)) {
            throw new DeployException('Başlangıç kaydı için sürüm numarası gerekir.');
        }

        $open = Deployment::query()->where('release_directory', $release)->where('status', DeploymentStatus::Started)->exists();

        if ($open) {
            throw new DeployException("Bu sürüm için zaten başlamış bir dağıtım var: {$release}");
        }

        $previous = Deployment::query()->where('status', DeploymentStatus::Succeeded)->latest('id')->first();

        return Deployment::query()->create([
            'version' => $attributes['version'],
            'git_sha' => $attributes['git_sha'] ?? null,
            'status' => DeploymentStatus::Started,
            'release_directory' => $release,
            'package_sha256' => $attributes['package_sha256'] ?? null,
            'previous_deployment_id' => $previous?->id,
            'started_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function advance(DeploymentStatus $status, string $release, array $attributes): Deployment
    {
        $deployment = Deployment::query()->where('release_directory', $release)->latest('id')->first()
            ?? throw new DeployException("Bu sürüm için dağıtım kaydı yok: {$release}");

        if (! $deployment->status->canTransitionTo($status)) {
            throw new DeployException("Geçersiz durum geçişi: {$deployment->status->value} -> {$status->value}");
        }

        $deployment->update(array_filter([
            'status' => $status,
            'finished_at' => now(),
            'migrations_ran' => $attributes['migrations_ran'] ?? null,
            'failure_stage' => $status === DeploymentStatus::Failed ? ($attributes['failure_stage'] ?? null) : null,
            'notes' => isset($attributes['notes']) ? mb_substr((string) $attributes['notes'], 0, 500) : null,
        ], fn (mixed $value): bool => $value !== null));

        return $deployment;
    }
}
