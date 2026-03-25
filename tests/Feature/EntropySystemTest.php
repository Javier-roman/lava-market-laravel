<?php

namespace Tests\Feature;

use App\Models\EntropyPool;
use App\Models\EntropyUsage;
use App\Services\LavaEntropyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class EntropySystemTest extends TestCase
{
    use RefreshDatabase;

    private string $tempFile = '';

    protected function tearDown(): void
    {
        if ($this->tempFile && file_exists($this->tempFile)) {
            unlink($this->tempFile);
        }
        parent::tearDown();
    }

    // ──────────────────────────────────────────────────────────────
    // LavaEntropyService
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function lava_entropy_service_usa_fallback_cuando_no_hay_pools(): void
    {
        $service = app(LavaEntropyService::class);

        $result = $service->generate('licenses');

        $this->assertNotEmpty($result);
        $this->assertTrue(
            EntropyUsage::where('fallback_used', true)->exists()
        );
    }

    /** @test */
    public function lava_entropy_service_consume_pool_disponible(): void
    {
        $pool = EntropyPool::factory()->create([
            'shannon_entropy' => 7.0,
            'frame_count'     => 500,
            'is_consumed'     => false,
            'expires_at'      => now()->addDays(30),
        ]);

        $service = app(LavaEntropyService::class);
        $result  = $service->generate('licenses');

        $this->assertNotEmpty($result);
        $this->assertTrue($pool->fresh()->is_consumed);
        $this->assertTrue(
            EntropyUsage::where('fallback_used', false)->exists()
        );
    }

    /** @test */
    public function lava_entropy_service_ignora_pool_con_baja_shannon(): void
    {
        EntropyPool::factory()->create([
            'shannon_entropy' => 5.0,
            'frame_count'     => 500,
            'is_consumed'     => false,
            'expires_at'      => now()->addDays(30),
        ]);

        $service = app(LavaEntropyService::class);
        $service->generate('licenses');

        $this->assertTrue(
            EntropyUsage::where('fallback_used', true)->exists()
        );
    }

    /** @test */
    public function lava_entropy_service_ignora_pool_expirado(): void
    {
        EntropyPool::factory()->create([
            'shannon_entropy' => 7.5,
            'frame_count'     => 500,
            'is_consumed'     => false,
            'expires_at'      => now()->subDay(),
        ]);

        $service = app(LavaEntropyService::class);
        $service->generate('licenses');

        $this->assertTrue(
            EntropyUsage::where('fallback_used', true)->exists()
        );
    }

    // ──────────────────────────────────────────────────────────────
    // entropy:ingest command
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function entropy_ingest_rechaza_archivo_inexistente(): void
    {
        $exitCode = Artisan::call('entropy:ingest', [
            '--path' => '/ruta/inexistente/entropy_' . uniqid() . '.txt',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(0, EntropyPool::count());
    }

    /** @test */
    public function entropy_ingest_rechaza_baja_entropia(): void
    {
        // Archivo con todos los bytes iguales → entropía ~0
        $this->tempFile = sys_get_temp_dir() . '/lava_test_low_entropy_' . uniqid() . '.txt';
        file_put_contents($this->tempFile, str_repeat('A', 1024));

        $exitCode = Artisan::call('entropy:ingest', ['--path' => $this->tempFile]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(0, EntropyPool::count());
    }

    /** @test */
    public function entropy_ingest_crea_pool_con_datos_validos(): void
    {
        $this->tempFile = sys_get_temp_dir() . '/lava_test_valid_' . uniqid() . '.txt';
        file_put_contents($this->tempFile, random_bytes(1024));

        $exitCode = Artisan::call('entropy:ingest', ['--path' => $this->tempFile]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(1, EntropyPool::count());
        $this->assertFalse((bool) EntropyPool::first()->is_consumed);
    }

    /** @test */
    public function entropy_ingest_rechaza_duplicado_mismo_checksum(): void
    {
        $this->tempFile = sys_get_temp_dir() . '/lava_test_dup_' . uniqid() . '.txt';
        file_put_contents($this->tempFile, random_bytes(1024));

        Artisan::call('entropy:ingest', ['--path' => $this->tempFile]);
        Artisan::call('entropy:ingest', ['--path' => $this->tempFile]);

        $this->assertSame(1, EntropyPool::count());
    }

    // ──────────────────────────────────────────────────────────────
    // Factory & SecurityCleanup
    // ──────────────────────────────────────────────────────────────

    /** @test */
    public function entropy_pool_factory_crea_pool_valido(): void
    {
        $pool = EntropyPool::factory()->create();

        $this->assertGreaterThanOrEqual(6.5, $pool->shannon_entropy);
    }

    /** @test */
    public function security_cleanup_purga_entropy_pools_expirados(): void
    {
        $pool = EntropyPool::factory()->create([
            'expires_at' => now()->subDay(),
        ]);

        Artisan::call('security:cleanup');

        $this->assertDatabaseMissing('entropy_pools', ['id' => $pool->id]);
    }
}
