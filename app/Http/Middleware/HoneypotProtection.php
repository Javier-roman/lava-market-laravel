<?php
namespace App\Http\Middleware;

use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class HoneypotProtection
{
    protected array $honeypotFields = ['website', 'phone_number', 'company', 'fax'];
    protected int $minSeconds = 2;

    public function handle(Request $request, Closure $next)
    {
        // Check honeypot fields filled
        foreach ($this->honeypotFields as $field) {
            if ($request->filled($field)) {
                ActivityLogService::logRequest($request, null, 'bot_detected',
                    "Honeypot field '{$field}' filled from {$request->ip()}");
                return response('', 200); // silent OK
            }
        }

        // Check form submitted too fast
        $loadedAt = Session::get('_form_loaded_at');
        if ($loadedAt !== null && (time() - $loadedAt) < $this->minSeconds) {
            ActivityLogService::logRequest($request, null, 'bot_detected',
                "Form submitted too fast from {$request->ip()}");
            return response('', 200);
        }

        return $next($request);
    }

    /**
     * Call this from controller constructors to stamp the form load time.
     */
    public static function stamp(): void
    {
        if (session()->isStarted()) {
            session()->put('_form_loaded_at', time());
        }
    }
}
