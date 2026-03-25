<?php
namespace App\Http\Controllers;

use App\Services\ActivityLogService;
use App\Services\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function __construct(private LicenseService $licenseService) {}

    public function check(Request $request): JsonResponse
    {
        $request->validate([
            'license_key' => ['required', 'string', 'regex:/^LAVA-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/'],
        ]);

        $start = microtime(true);

        $result = $this->licenseService->validateKey($request->license_key);

        ActivityLogService::logRequest($request, null, 'license_check',
            "Consulta de licencia: {$request->license_key}");

        // Normalize response time to prevent timing attacks
        $elapsed = microtime(true) - $start;
        if (!app()->runningUnitTests() && $elapsed < 0.1) {
            usleep((int) ((0.1 - $elapsed) * 1_000_000));
        }

        return response()->json($result);
    }
}
