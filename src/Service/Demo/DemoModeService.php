<?php

namespace App\Service\Demo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class DemoModeService
{
    private const DEFAULT_CONFIG = [
        'modes' => [
            'vehicle_api_quick_pick' => false,
        ],
        'vehicleApiQuickPicks' => [],
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function isEnabled(string $mode): bool
    {
        $config = $this->getConfig();
        return (bool)($config['modes'][$mode] ?? false);
    }

    public function getVehicleApiQuickPicks(): array
    {
        $config = $this->getConfig();
        $rows = $config['vehicleApiQuickPicks'] ?? [];
        if (!is_array($rows)) {
            return [];
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $normalized[] = [
                'label' => (string)($row['label'] ?? 'Demo-Fahrzeug'),
                'typeId' => isset($row['typeId']) ? (int)$row['typeId'] : null,
                'brandId' => isset($row['brandId']) ? (int)$row['brandId'] : null,
                'seriesId' => isset($row['seriesId']) ? (int)$row['seriesId'] : null,
                'modelId' => isset($row['modelId']) ? (int)$row['modelId'] : null,
                'engineId' => isset($row['engineId']) ? (int)$row['engineId'] : null,
                'stageId' => isset($row['stageId']) ? (int)$row['stageId'] : null,
            ];
        }

        return $normalized;
    }

    public function getConfig(): array
    {
        $file = $this->getStoragePath();
        if (!is_file($file)) {
            return self::DEFAULT_CONFIG;
        }

        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return self::DEFAULT_CONFIG;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return self::DEFAULT_CONFIG;
        }

        return array_replace_recursive(self::DEFAULT_CONFIG, $decoded);
    }

    public function save(array $config): void
    {
        $merged = array_replace_recursive(self::DEFAULT_CONFIG, $config);

        $file = $this->getStoragePath();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        file_put_contents($file, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function getStoragePath(): string
    {
        return rtrim($this->projectDir, '/') . '/var/app/demo-modes.json';
    }
}
