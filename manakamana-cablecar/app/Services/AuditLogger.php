<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

final class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /** @param array<string, mixed> $properties */
    public function log(string $action, ?Model $subject = null, array $properties = [], ?int $userId = null): void
    {
        try {
            AuditLog::create([
                'user_id' => $userId ?? $this->request->user()?->id,
                'action' => $action,
                'auditable_type' => $subject?->getMorphClass(),
                'auditable_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => $this->request->ip(),
                'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
            ]);
        } catch (Throwable $e) {
            // Never break a business operation because auditing failed, but make it loud.
            report($e);
        }
    }
}
