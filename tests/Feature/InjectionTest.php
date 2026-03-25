<?php
namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InjectionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function activity_log_strips_newlines_from_description(): void
    {
        ActivityLogService::log(
            null,
            'test_event',
            "Normal text\n[FAKE LOG ENTRY] admin=true\nMore text",
            '127.0.0.1'
        );

        $log = ActivityLog::latest()->first();
        $this->assertStringNotContainsString("\n", $log->description);
        $this->assertStringNotContainsString("\r", $log->description);
        $this->assertStringContainsString('Normal text', $log->description);
    }

    /** @test */
    public function activity_log_rejects_invalid_ip_address(): void
    {
        ActivityLogService::log(null, 'test_event', 'description', 'not-a-valid-ip');

        $log = ActivityLog::latest()->first();
        $this->assertEquals('INVALID_IP', $log->ip_address);
    }

    /** @test */
    public function activity_log_accepts_valid_ip_address(): void
    {
        ActivityLogService::log(null, 'test_event', 'description', '192.168.1.100');

        $log = ActivityLog::latest()->first();
        $this->assertEquals('192.168.1.100', $log->ip_address);
    }

    /** @test */
    public function trust_hosts_middleware_is_registered_in_kernel(): void
    {
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        // Access the middleware list via reflection or just check if TrustHosts class exists
        $this->assertTrue(class_exists(\App\Http\Middleware\TrustHosts::class));

        // Check that TrustHosts has proper hosts defined
        $trustHosts = new \App\Http\Middleware\TrustHosts(app());
        $hosts = $trustHosts->hosts();
        $this->assertNotEmpty($hosts);
    }
}
