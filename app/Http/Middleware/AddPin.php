<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AddPin
{
    use NormalizesMsisdn;

    public function handle(Request $request, Closure $next)
    {
        $request->mergeIfMissing([
            'pin'     => '',
            'service' => 'AIDente',
        ]);

        $this->normalizeMsisdn($request);

        return $next($request);
    }
}
