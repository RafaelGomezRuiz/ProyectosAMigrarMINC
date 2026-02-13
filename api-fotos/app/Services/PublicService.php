// app/Http/Middleware/PublicService.php
public function handle($request, Closure $next)
{
    if ($request->header('X-Service-Token') !== env('PUBLIC_SERVICE_TOKEN')) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }
    return $next($request);
}
