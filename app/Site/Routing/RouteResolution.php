<?php

namespace App\Site\Routing;

/**
 * `RouteResolver` çıktısı. Yalnız düz değerler taşır (model yok): önbelleğe güvenle yazılır;
 * bulunan içerik `routableType` + `routableId` ile işleyiciye taşınır.
 */
final readonly class RouteResolution
{
    private function __construct(
        public RouteOutcome $outcome,
        public ?string $routableType = null,
        public ?int $routableId = null,
        public ?string $target = null,
        public ?int $status = null,
        public ?int $redirectId = null,
    ) {}

    public static function found(string $routableType, int $routableId): self
    {
        return new self(RouteOutcome::Found, $routableType, $routableId);
    }

    public static function redirect(string $target, int $status, ?int $redirectId = null): self
    {
        return new self(RouteOutcome::Redirect, target: $target, status: $status, redirectId: $redirectId);
    }

    public static function gone(): self
    {
        return new self(RouteOutcome::Gone, status: 410);
    }

    public static function notFound(): self
    {
        return new self(RouteOutcome::NotFound, status: 404);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'outcome' => $this->outcome->value,
            'routable_type' => $this->routableType,
            'routable_id' => $this->routableId,
            'target' => $this->target,
            'status' => $this->status,
            'redirect_id' => $this->redirectId,
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            RouteOutcome::from($data['outcome']),
            $data['routable_type'],
            $data['routable_id'],
            $data['target'],
            $data['status'],
            $data['redirect_id'],
        );
    }
}
