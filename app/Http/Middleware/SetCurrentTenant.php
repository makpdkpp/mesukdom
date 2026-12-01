<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // Clear any tenant retained by a long-lived application worker before resolving this request.
        app(TenantContext::class)->set(null);

        if (! Schema::hasTable('tenants')) {
            return $next($request);
        }

        $hasDeletedAtColumn = Schema::hasColumn('tenants', 'deleted_at');

        $sessionTenantId = $request->hasSession() ? (int) $request->session()->get('tenant_id') : 0;
        $user = $request->user();
        $tenantId = $user?->tenant_id;
        if (! $tenantId && $user?->canAccessAdminPortal()) {
            $tenantId = $request->integer('tenant') ?: $sessionTenantId;
        }

        $tenantQuery = $hasDeletedAtColumn
            ? Tenant::query()
            : Tenant::query()->withoutGlobalScopes();

        $tenant = $tenantId ? (clone $tenantQuery)->find($tenantId) : null;

        if (! $tenant && $request->hasSession() && $request->session()->has('tenant_id')) {
            $request->session()->forget('tenant_id');
        }

        if ($tenant) {
            app(TenantContext::class)->set($tenant);
            View::share('currentTenant', $tenant);

            if ($request->hasSession()) {
                $request->session()->put('tenant_id', $tenant->id);
            }
        }

        return $next($request);
    }
}
