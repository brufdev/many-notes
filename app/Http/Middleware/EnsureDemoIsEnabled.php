<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\IsDemoEnabled;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureDemoIsEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!app(IsDemoEnabled::class)->handle()) {
            abort(404);
        }

        return $next($request);
    }
}
