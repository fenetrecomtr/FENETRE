<?php

namespace App\Services\Ops\Deploy;

/** Bir dağıtım kaydının yaşam döngüsü: started -> succeeded|failed; succeeded -> rolled_back. */
enum DeploymentStatus: string
{
    case Started = 'started';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case RolledBack = 'rolled_back';

    /** @return list<self> Bu durumdan geçilebilecek durumlar. */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Started => [self::Succeeded, self::Failed],
            self::Succeeded => [self::RolledBack],
            self::Failed, self::RolledBack => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}
