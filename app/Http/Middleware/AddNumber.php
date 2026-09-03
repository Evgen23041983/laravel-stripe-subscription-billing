<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AddNumber
{
    use NormalizesMsisdn;

    public function handle(Request $request, Closure $next)
    {
        $request->mergeIfMissing([
            'userip'  => '1.1.1.1',
            'url'     => '',
            'clickid' => '',
        ]);


        $this->normalizeMsisdn($request);

        return $next($request);
    }
}
