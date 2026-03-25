<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LimitJsonDepth
{
    protected int $maxDepth = 5;

    public function handle(Request $request, Closure $next)
    {
        if ($request->isJson() && $request->getContent()) {
            $depth = $this->measureDepth(json_decode($request->getContent(), true) ?? []);
            if ($depth > $this->maxDepth) {
                abort(400, 'PAYLOAD_TOO_COMPLEX');
            }
        }
        return $next($request);
    }

    private function measureDepth(mixed $data, int $current = 0): int
    {
        if (!is_array($data)) return $current;
        $max = $current;
        foreach ($data as $value) {
            $depth = $this->measureDepth($value, $current + 1);
            if ($depth > $max) $max = $depth;
        }
        return $max;
    }
}
