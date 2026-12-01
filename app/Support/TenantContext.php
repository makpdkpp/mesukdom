<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $tenant = null;

    protected int $tenantlessWriteDepth = 0;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function allowsTenantlessWrites(): bool
    {
        return $this->tenantlessWriteDepth > 0;
    }

    public function runTenantlessWrite(callable $callback): mixed
    {
        $previousTenant = $this->tenant;
        $this->tenantlessWriteDepth++;
        $this->tenant = null;

        try {
            return $callback();
        } finally {
            $this->tenant = $previousTenant;
            $this->tenantlessWriteDepth--;
        }
    }
}
