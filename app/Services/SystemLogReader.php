<?php

namespace App\Services;

use Illuminate\Support\Str;

class SystemLogReader
{
    private const MAX_BYTES_PER_FILE = 2_097_152;

    private const MAX_ENTRIES = 500;

    /**
     * @return array<int, array{timestamp: string, level: string, message: string}>
     */
    public function entries(): array
    {
        $entries = [];

        foreach ($this->logFiles() as $path) {
            $contents = $this->readTail($path);

            if ($contents === null) {
                continue;
            }

            array_push($entries, ...$this->parse($contents));
        }

        usort($entries, fn (array $left, array $right): int => strcmp($right['timestamp'], $left['timestamp']));

        return array_slice($entries, 0, self::MAX_ENTRIES);
    }

    /**
     * @return array{state: string, message: string}
     */
    public function sourceStatus(): array
    {
        $paths = $this->logFiles();

        if ($paths === []) {
            return ['state' => 'missing', 'message' => 'File log channel aktif tidak ditemukan di storage/logs.'];
        }

        $unreadableFiles = 0;
        $malformedEntries = 0;

        foreach ($paths as $path) {
            if (! is_readable($path)) {
                $unreadableFiles++;

                continue;
            }

            $contents = $this->readTail($path);

            if ($contents === null) {
                $unreadableFiles++;

                continue;
            }

            preg_match_all('/^\[\d{4}-\d{2}-\d{2}[^\]]*\].*$/m', $contents, $candidateHeaders);
            preg_match_all('/^\[\d{4}-\d{2}-\d{2}[^\]]*\]\s+\S+\.[A-Z]+:/m', $contents, $recognizedHeaders);
            $malformedEntries += max(0, count($candidateHeaders[0]) - count($recognizedHeaders[0]));
        }

        if ($unreadableFiles > 0 || $malformedEntries > 0) {
            return [
                'state' => 'degraded',
                'message' => "{$unreadableFiles} file tidak terbaca; {$malformedEntries} header entri tidak dikenali.",
            ];
        }

        return [
            'state' => 'available',
            'message' => count($paths).' file log tersedia dan format entri dikenali.',
        ];
    }

    /**
     * @return array<int, array{timestamp: string, level: string, message: string}>
     */
    public function parse(string $contents): array
    {
        $entries = [];
        $currentEntry = null;

        foreach (preg_split('/\r?\n/', $contents) ?: [] as $line) {
            if (preg_match('/^\[(?<timestamp>[^\]]+)\]\s+\S+\.(?<level>[A-Z]+):\s?(?<message>.*)$/', $line, $matches) === 1) {
                if ($currentEntry !== null) {
                    $entries[] = $this->sanitize($currentEntry);
                }

                $currentEntry = [
                    'timestamp' => $matches['timestamp'],
                    'level' => $matches['level'],
                    'message' => $matches['message'],
                ];

                continue;
            }

            if ($currentEntry !== null && $line !== '') {
                $currentEntry['message'] .= "\n".$line;
            }
        }

        if ($currentEntry !== null) {
            $entries[] = $this->sanitize($currentEntry);
        }

        return $entries;
    }

    /**
     * @return array<int, string>
     */
    private function logFiles(): array
    {
        $channels = config('logging.channels');
        $storageLogPath = realpath(storage_path('logs'));

        if (! is_array($channels) || $storageLogPath === false) {
            return [];
        }

        $paths = [];
        $visit = function (string $channelName, array $seen = []) use (&$visit, &$paths, $channels): void {
            if (in_array($channelName, $seen, true) || ! isset($channels[$channelName])) {
                return;
            }

            $channel = $channels[$channelName];
            $seen[] = $channelName;

            if (($channel['driver'] ?? null) === 'stack') {
                foreach ($channel['channels'] ?? [] as $nestedChannel) {
                    $visit($nestedChannel, $seen);
                }

                return;
            }

            if (! in_array($channel['driver'] ?? null, ['single', 'daily'], true) || ! is_string($channel['path'] ?? null)) {
                return;
            }

            $configuredPath = $channel['path'];
            $paths[] = $configuredPath;

            if (($channel['driver'] ?? null) === 'daily') {
                $directory = dirname($configuredPath);
                $filename = pathinfo($configuredPath, PATHINFO_FILENAME);
                $extension = pathinfo($configuredPath, PATHINFO_EXTENSION);
                $paths = array_merge($paths, glob($directory.DIRECTORY_SEPARATOR.$filename.'-*.'.$extension) ?: []);
            }
        };

        $visit((string) config('logging.default'));

        return array_values(array_unique(array_filter($paths, function (string $path) use ($storageLogPath): bool {
            $realPath = realpath($path);

            return $realPath !== false && Str::startsWith($realPath, $storageLogPath.DIRECTORY_SEPARATOR) && is_file($realPath);
        })));
    }

    private function readTail(string $path): ?string
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $size = filesize($path);

            if ($size === false || $size === 0) {
                return '';
            }

            $offset = max(0, $size - self::MAX_BYTES_PER_FILE);
            fseek($handle, $offset);

            if ($offset > 0) {
                fgets($handle);
            }

            $contents = stream_get_contents($handle);

            return $contents === false ? null : $contents;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array{timestamp: string, level: string, message: string}  $entry
     * @return array{timestamp: string, level: string, message: string}
     */
    private function sanitize(array $entry): array
    {
        $entry['message'] = preg_replace(
            '/((?:password|passwd|token|secret|api[_-]?key|authorization)\s*[=:]\s*)([^\s,;]+)/i',
            '$1[REDACTED]',
            $entry['message']
        ) ?? $entry['message'];

        return $entry;
    }
}
