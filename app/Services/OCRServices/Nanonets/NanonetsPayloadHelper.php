<?php

namespace App\Services\OCRServices\Nanonets;

/**
 * Helper untuk mengekstrak container `result` / `prediction` / `signed_urls`
 * dari payload mentah Nanonets (porting dari webhook-nanonets-master/payload_utils.py).
 */
class NanonetsPayloadHelper
{
    private const RESULT_CONTAINER_KEYS = ['prediction', 'signed_urls', 'input', 'file_url'];

    public static function isResultContainer(mixed $value): bool
    {
        if (! is_array($value) || array_is_list($value)) {
            return false;
        }

        foreach (self::RESULT_CONTAINER_KEYS as $key) {
            if (array_key_exists($key, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function iterResultContainers(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $containers = [];

        if (! array_is_list($value)) {
            if (self::isResultContainer($value)) {
                $containers[] = $value;
            }

            if (isset($value['result']) && is_array($value['result'])) {
                array_push($containers, ...self::iterResultContainers($value['result']));
            }

            return $containers;
        }

        foreach ($value as $item) {
            array_push($containers, ...self::iterResultContainers($item));
        }

        return $containers;
    }

    public static function resultContainerScore(array $container): int
    {
        $prediction = $container['prediction'] ?? null;
        if (is_array($prediction) && ! empty($prediction)) {
            return 4;
        }
        if (is_array($prediction)) {
            return 3;
        }
        if (array_key_exists('input', $container) || array_key_exists('file_url', $container)) {
            return 2;
        }
        if (array_key_exists('signed_urls', $container)) {
            return 1;
        }

        return 0;
    }

    public static function getResultContainer(array $payload): array
    {
        if (isset($payload['result']) && is_array($payload['result'])) {
            $containers = self::iterResultContainers($payload['result']);
            if (! empty($containers)) {
                usort($containers, fn (array $a, array $b) => self::resultContainerScore($b) <=> self::resultContainerScore($a));

                return $containers[0];
            }
        }

        if (self::isResultContainer($payload)) {
            return $payload;
        }

        return $payload;
    }

    public static function getResultValue(array $payload, string $key): mixed
    {
        $container = self::getResultContainer($payload);
        if (array_key_exists($key, $container)) {
            return $container[$key];
        }

        if (isset($payload['result']) && is_array($payload['result'])) {
            foreach (self::iterResultContainers($payload['result']) as $c) {
                if (array_key_exists($key, $c)) {
                    return $c[$key];
                }
            }
        }

        return $payload[$key] ?? null;
    }

    public static function getPredictions(array $payload): array
    {
        $prediction = self::getResultValue($payload, 'prediction');
        if (! is_array($prediction)) {
            return [];
        }

        return array_values(array_filter($prediction, fn ($item) => is_array($item)));
    }

    /**
     * @return array{0: ?float, 1: string}
     */
    public static function getFieldPredictionValue(array $payload, string $label): array
    {
        foreach (self::getPredictions($payload) as $item) {
            if (($item['type'] ?? null) !== 'field') {
                continue;
            }
            if (($item['label'] ?? null) !== $label) {
                continue;
            }

            $score = isset($item['score']) && is_numeric($item['score']) ? (float) $item['score'] : null;
            $ocrText = isset($item['ocr_text']) && is_string($item['ocr_text']) ? trim($item['ocr_text']) : '';

            return [$score, $ocrText];
        }

        return [null, ''];
    }

    public static function getLastOriginalUrl(mixed $signedUrls): ?string
    {
        if (! is_array($signedUrls) || empty($signedUrls)) {
            return null;
        }

        $lastValue = end($signedUrls);
        if (is_array($lastValue)) {
            $original = $lastValue['original'] ?? null;
            if (is_string($original) && $original !== '') {
                return $original;
            }
        } elseif (is_string($lastValue) && $lastValue !== '') {
            return $lastValue;
        }

        return null;
    }
}
