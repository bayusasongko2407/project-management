<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
final class EngineeringJson
{
    public function handle(Request $request, Closure $next): Response {
        $request->headers->set('Accept','application/json');
        $request->attributes->set('engineering_request_id',(string)Str::uuid());
        $response = $next($request);
        $response->headers->set('X-Request-Id',$request->attributes->get('engineering_request_id'));
        $response->headers->set('Cache-Control','no-store');
        return $response;
    }
}
