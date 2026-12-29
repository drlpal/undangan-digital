<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ResolveCustomDomain
{
    /**
     * Handle an incoming request by resolving custom client domains to their invitation record.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(trim($request->getHost()));
        $mainDomain = strtolower(trim((string) config('app.main_domain', '')));

        if (
            $host === ''
            || $host === $mainDomain
            || ($mainDomain !== '' && $host === "www.{$mainDomain}")
            || in_array($host, ['localhost', '127.0.0.1'], true)
        ) {
            return $next($request);
        }

        // Cache only the integer ID (0 when missing) to remain compatible with serializable_classes=false.
        $invitationId = Cache::remember(
            "invitation:domain:{$host}",
            now()->addMinutes(10),
            static fn (): int => (int) (Invitation::query()
                ->whereRaw('LOWER(custom_domain) = ?', [$host])
                ->value('id') ?? 0),
        );

        if ($invitationId > 0) {
            $invitation = Invitation::query()->find($invitationId);

            if ($invitation !== null) {
                $request->attributes->set('invitation', $invitation);

                return $next($request);
            }
        }

        $request->attributes->set('custom_domain_not_found', true);

        return $next($request);
    }
}
