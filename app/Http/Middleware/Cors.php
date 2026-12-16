<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Cors
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Written through the HeaderBag, not ->header(): only
        // Illuminate\Http\Response has that method, while a StreamedResponse
        // (the CSV downloads) or a BinaryFileResponse does not - and this
        // middleware runs on every request. The result is identical, it just
        // stops the headers from 500-ing the download.
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, X-Token-Auth, Authorization');

        return $response;
    }
}