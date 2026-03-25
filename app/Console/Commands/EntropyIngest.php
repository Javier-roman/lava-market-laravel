<?php

namespace App\Console\Commands;

use App\Models\EntropyPool;
use App\Models\EntropySource;
use Illuminate\Console\Command;

class EntropyIngest extends Command
{
    protected $signature = 'entropy:ingest {--path= : Ruta al archivo .txt}';
    protected $description = 'Ingesta un lote de entropía de la lámpara de lava al pool';

    public function handle(): int
    {
        $path = $this->option('path') ?? storage_path('lava/entropy.txt');

        if (! file_exists($path)) {
            $this->warn('ENTROPY_FILE_NOT_FOUND — skipping');
            return 0;
        }

        $raw       = file_get_contents($path);
        $byteCount = strlen($raw);

        if ($byteCount < 64) {
            $this->warn('ENTROPY_TOO_SHORT');
            return 0;
        }

        $checksum = hash('sha256', $raw);

        if (EntropyPool::where('sha256_checksum', $checksum)->exists()) {
            $this->warn('ENTROPY_DUPLICATE — skipping');
            return 0;
        }

        $shannonEntropy = $this->calculateShannonEntropy($raw);

        if ($shannonEntropy < 6.5) {
            $this->warn("LOW_ENTROPY: {$shannonEntropy}");
            return 0;
        }

        $varianceScore = $this->calculateVarianceScore($raw);

        if ($varianceScore < 0.1) {
            $this->warn('LOW_VARIANCE');
            return 0;
        }

        $qualityGates = json_encode([
            'shannon'     => $shannonEntropy >= 6.5,
            'variance'    => $varianceScore >= 0.1,
            'frame_count' => true,
            'min_bytes'   => $byteCount >= 64,
        ]);

        EntropyPool::create([
            'source_id'       => EntropySource::where('name', 'lava_lamp')
                                     ->where('is_active', true)
                                     ->value('id'),
            'sha256_checksum' => $checksum,
            'byte_count'      => $byteCount,
            'shannon_entropy' => $shannonEntropy,
            'variance_score'  => $varianceScore,
            'quality_gates'   => $qualityGates,
            'is_consumed'     => false,
            'collected_at'    => now()->startOfMinute(),
            'ingested_at'     => now(),
            'expires_at'      => now()->addDays(30),
        ]);

        $this->info("ENTROPY_INGESTED: {$shannonEntropy} bits/byte, {$byteCount} bytes");

        return 0;
    }

    private function calculateShannonEntropy(string $data): float
    {
        $length = strlen($data);
        if ($length === 0) {
            return 0.0;
        }

        $frequencies = array_fill(0, 256, 0);
        for ($i = 0; $i < $length; $i++) {
            $frequencies[ord($data[$i])]++;
        }

        $entropy = 0.0;
        foreach ($frequencies as $count) {
            if ($count > 0) {
                $probability = $count / $length;
                $entropy    -= $probability * log($probability, 2);
            }
        }

        return round($entropy, 6);
    }

    private function calculateVarianceScore(string $data): float
    {
        $length = strlen($data);
        if ($length < 2) {
            return 0.0;
        }

        $deltas = [];
        for ($i = 1; $i < $length; $i++) {
            $deltas[] = abs(ord($data[$i]) - ord($data[$i - 1]));
        }

        $count = count($deltas);
        $mean  = array_sum($deltas) / $count;

        $variance = 0.0;
        foreach ($deltas as $delta) {
            $variance += ($delta - $mean) ** 2;
        }
        $variance /= $count;

        return round($variance, 6);
    }
}
