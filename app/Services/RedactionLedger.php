<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class RedactionLedger
{
    public const FORMAT_VERSION = 1;

    public function export(string $path, ?string $connection = null): array
    {
        $records = DB::connection($connection)->table('redactions')
            ->orderBy('target_type')
            ->orderBy('target_id')
            ->orderBy('field')
            ->get([
                'target_type',
                'target_id',
                'target_key',
                'field',
                'redacted_by',
                'redacted_at',
            ])
            ->map(fn (object $record): array => [
                'target_type' => (string) $record->target_type,
                'target_id' => (int) $record->target_id,
                'target_key' => (string) $record->target_key,
                'field' => (string) $record->field,
                'redacted_by' => $record->redacted_by === null ? null : (int) $record->redacted_by,
                'redacted_at' => (string) $record->redacted_at,
            ])
            ->all();

        $payload = [
            'format_version' => self::FORMAT_VERSION,
            'source_id' => (string) Str::uuid(),
            'generated_at' => now()->toIso8601String(),
            'records' => self::canonicalRecords($records),
        ];

        self::writeJson($path, $payload);

        return $payload;
    }

    public function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The redaction source is missing or unreadable.');
        }

        $payload = json_decode((string) file_get_contents($path), true);

        if (! is_array($payload) || ($payload['format_version'] ?? null) !== self::FORMAT_VERSION || ! is_array($payload['records'] ?? null)) {
            throw new RuntimeException('The redaction source format is invalid.');
        }

        $records = [];
        $seen = [];
        foreach ($payload['records'] as $record) {
            if (! is_array($record)) {
                throw new RuntimeException('The redaction source contains an invalid record.');
            }

            foreach (['target_type', 'target_id', 'target_key', 'field', 'redacted_by', 'redacted_at'] as $field) {
                if (! array_key_exists($field, $record)) {
                    throw new RuntimeException('The redaction source contains an incomplete record.');
                }
                $valueIsValid = $field === 'redacted_by'
                    ? ($record[$field] === null || is_scalar($record[$field]))
                    : is_scalar($record[$field] ?? null);
                if (! $valueIsValid) {
                    throw new RuntimeException('The redaction source contains an incomplete record.');
                }
            }

            $normalised = [
                'target_type' => (string) $record['target_type'],
                'target_id' => (int) $record['target_id'],
                'target_key' => (string) $record['target_key'],
                'field' => (string) $record['field'],
                'redacted_by' => $record['redacted_by'] === null ? null : (int) $record['redacted_by'],
                'redacted_at' => (string) $record['redacted_at'],
            ];
            $key = self::recordKey($normalised);

            if ($normalised['target_id'] < 1 || $normalised['target_type'] === '' || $normalised['target_key'] === '' || $normalised['field'] === '' || isset($seen[$key])) {
                throw new RuntimeException('The redaction source contains a duplicate or invalid record.');
            }

            $seen[$key] = true;
            $records[] = $normalised;
        }

        $payload['records'] = self::canonicalRecords($records);

        return $payload;
    }

    public static function canonicalRecords(array $records): array
    {
        $records = array_map(function (array $record): array {
            $record['redacted_at'] = Carbon::parse((string) $record['redacted_at'])->format('Y-m-d H:i:s');

            return $record;
        }, $records);
        usort($records, fn (array $left, array $right): int => strcmp(self::recordKey($left), self::recordKey($right)));

        return array_values($records);
    }

    public static function recordKey(array $record): string
    {
        return implode('|', [
            $record['target_type'],
            $record['target_id'],
            $record['field'],
            $record['target_key'],
        ]);
    }

    private static function writeJson(string $path, array $payload): void
    {
        $directory = dirname($path);
        File::ensureDirectoryExists($directory, 0700);
        $temporary = tempnam($directory, 'redactions-');

        if ($temporary === false) {
            throw new RuntimeException('Unable to create the redaction source temporary file.');
        }

        try {
            if (file_put_contents($temporary, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) === false || ! rename($temporary, $path)) {
                throw new RuntimeException('Unable to write the redaction source.');
            }
            @chmod($path, 0600);
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
