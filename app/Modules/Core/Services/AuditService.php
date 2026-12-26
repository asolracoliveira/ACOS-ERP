<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditService
{
    /**
     * Record an audit entry.
     *
     * @param  array<string, mixed>  $changes
     */
    public function log(
        string $action,
        ?Model $auditable = null,
        array $changes = [],
        Company|string|null $company = null,
        ?User $user = null,
    ): AuditLog {
        $actor = $user ?? $this->currentUser();

        $companyId = match (true) {
            $company instanceof Company => $company->getKey(),
            is_string($company) => $company,
            default => $auditable?->getAttribute('company_id'),
        };

        $request = app()->bound('request') ? request() : null;
        $userAgent = $request?->userAgent();

        return AuditLog::create([
            'company_id' => $companyId,
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'changes' => $this->sanitize($changes),
            'ip_address' => $request?->ip(),
            'user_agent' => is_string($userAgent) ? Str::limit($userAgent, 500, '') : null,
        ]);
    }

    /**
     * Remove sensitive keys from audited data.
     *
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    public function sanitize(array $data): array
    {
        $filtered = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                continue;
            }

            $filtered[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $filtered;
    }

    protected function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        return Str::contains($key, [
            'password',
            'token',
            'secret',
            'api_key',
            'authorization',
            'credit_card',
            'card_number',
        ]);
    }

    protected function currentUser(): ?User
    {
        if (! auth()->check()) {
            return null;
        }

        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
