<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Attachment;
use App\Models\CaseAnswerRevision;
use App\Models\CaseMessage;
use App\Models\ConsultationCase;
use App\Models\News;
use App\Models\NewsRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupManager
{
    private const MAGIC = "PHARMACY_DIS_BACKUP\0";

    /** @var callable(array<int, string>, array<string, string>): void */
    private $processRunner;

    public function __construct(?callable $processRunner = null)
    {
        $this->processRunner = $processRunner ?? function (array $command, array $environment): void {
            $process = new Process($command, base_path(), $environment);
            $process->setTimeout(3600);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException($this->safeProcessError($process->getErrorOutput()));
            }
        };
    }

    public function backup(?string $redactionSource = null): array
    {
        $root = null;
        $workspace = null;
        $bundlePath = null;

        try {
            $root = $this->backupRoot();
            $key = $this->key();
            $sourcePath = $redactionSource ?: (string) config('backup.redaction_source');
            $source = app(RedactionLedger::class)->read($sourcePath);
            $sourceDigest = hash_file('sha256', $sourcePath);
            $workspace = $this->temporaryDirectory('dis-backup-');
            $this->assertPgsqlConnection();
            $dumpPath = $workspace.'/database.dump';
            $this->runDump($dumpPath);
            $storageFiles = $this->storageFiles();
            $manifest = [
                'format_version' => 1,
                'created_at' => now()->toIso8601String(),
                'database_driver' => 'pgsql',
                'database_dump_sha256' => hash_file('sha256', $dumpPath),
                'storage_file_count' => count($storageFiles),
                'storage_files' => array_map(fn (array $file): array => [
                    'path' => $file['path'],
                    'sha256' => $file['sha256'],
                    'size' => $file['size'],
                ], $storageFiles),
                'redaction_source_sha256' => $sourceDigest,
                'redaction_count' => count($source['records']),
            ];
            $zipPath = $this->createPayload($workspace, $dumpPath, $manifest);
            $bundlePath = $root.'/pharmacy-dis-'.now()->format('Ymd\THis\Z').'-'.Str::lower(Str::random(8)).'.bundle';
            $this->writeEncrypted($zipPath, $bundlePath, $key);
            $this->prune($root, (int) config('backup.retention_days', 30));
            $receipt = [
                'status' => 'success',
                'created_at' => $manifest['created_at'],
                'bundle' => basename($bundlePath),
                'storage_file_count' => $manifest['storage_file_count'],
                'redaction_count' => $manifest['redaction_count'],
                'expires_after_days' => (int) config('backup.retention_days', 30),
            ];
            $this->writeJson($bundlePath.'.receipt.json', $receipt);
            $this->writeJson($root.'/latest.receipt.json', $receipt);
            Log::info('DIS backup completed', ['bundle' => basename($bundlePath), 'storage_file_count' => $manifest['storage_file_count']]);

            return $receipt;
        } catch (\Throwable $exception) {
            $receipt = [
                'status' => 'failure',
                'created_at' => now()->toIso8601String(),
                'error' => $this->safeError($exception),
            ];
            if ($root !== null) {
                $this->writeFailureReceipt($root, $receipt);
            }
            Log::error('DIS backup failed', ['error' => $receipt['error']]);
            throw $exception;
        } finally {
            if ($workspace !== null) {
                File::deleteDirectory($workspace);
            }
        }
    }

    public function restore(string $bundlePath, string $targetRoot, string $redactionSource): array
    {
        $targetRoot = $this->absolutePath($targetRoot);
        $this->assertSeparateTarget($targetRoot);
        $this->writeRestoreStatus($targetRoot, ['status' => 'blocked', 'open_for_users' => false, 'updated_at' => now()->toIso8601String()]);
        $workspace = $this->temporaryDirectory('dis-restore-');

        try {
            $key = $this->key();
            $source = app(RedactionLedger::class)->read($redactionSource);
            $sourceDigest = hash_file('sha256', $redactionSource);
            $zipPath = $workspace.'/payload.zip';
            $this->decryptBundle($bundlePath, $zipPath, $key);
            $payloadRoot = $workspace.'/payload';
            $manifest = $this->extractPayload($zipPath, $payloadRoot);

            if ((int) $manifest['storage_file_count'] !== count($manifest['storage_files'] ?? [])) {
                throw new RuntimeException('The backup storage manifest is incomplete.');
            }

            $this->restoreDatabase($payloadRoot.'/database.dump', $workspace.'/restore.sql');
            $this->copyStorage($payloadRoot.'/storage', $targetRoot.'/storage/app', $manifest['storage_files']);
            $this->reapplyRedactions(
                $source['records'],
                $targetRoot,
                $manifest['storage_files'] ?? [],
            );

            $status = [
                'status' => 'ready',
                'open_for_users' => true,
                'updated_at' => now()->toIso8601String(),
                'bundle' => basename($bundlePath),
                'redaction_source_sha256' => $sourceDigest,
            ];
            $this->writeRestoreStatus($targetRoot, $status);
            Log::info('DIS restore verified', ['bundle' => basename($bundlePath), 'target' => $targetRoot]);

            return $status;
        } catch (\Throwable $exception) {
            $status = [
                'status' => 'blocked',
                'open_for_users' => false,
                'updated_at' => now()->toIso8601String(),
                'error' => $this->safeError($exception),
            ];
            $this->writeRestoreStatus($targetRoot, $status);
            Log::error('DIS restore blocked', ['target' => $targetRoot, 'error' => $status['error']]);
            throw $exception;
        } finally {
            File::deleteDirectory($workspace);
        }
    }

    private function runDump(string $dumpPath): void
    {
        $connection = config('database.connections.pgsql');
        ($this->processRunner)([
            (string) config('backup.pg_dump_binary', 'pg_dump'),
            '--format=custom',
            '--no-owner',
            '--file', $dumpPath,
            '--host', (string) $connection['host'],
            '--port', (string) $connection['port'],
            '--username', (string) $connection['username'],
            '--dbname', (string) $connection['database'],
        ], $this->passwordEnvironment($connection['password'] ?? null));

        if (! is_file($dumpPath) || filesize($dumpPath) === 0) {
            throw new RuntimeException('The database dump was not created.');
        }
    }

    private function restoreDatabase(string $dumpPath, string $sqlPath): void
    {
        $restore = config('backup.restore');
        foreach (['host', 'port', 'database', 'username'] as $field) {
            if (blank($restore[$field] ?? null)) {
                throw new RuntimeException('The separate restore database is not fully configured.');
            }
        }
        if ((string) $restore['database'] === (string) config('database.connections.pgsql.database')) {
            throw new RuntimeException('The restore database must be separate from the live database.');
        }

        config(['database.connections.restore' => [
            'driver' => 'pgsql',
            'host' => $restore['host'],
            'port' => $restore['port'],
            'database' => $restore['database'],
            'username' => $restore['username'],
            'password' => $restore['password'],
            'charset' => 'utf8',
            'search_path' => 'public',
            'sslmode' => $restore['sslmode'],
        ]]);

        $connection = DB::connection('restore');
        $tables = (int) ($connection->selectOne("select count(*) as count from pg_tables where schemaname = 'public'")->count ?? 0);
        if ($tables > 0) {
            throw new RuntimeException('The restore database must be empty; no tables were deleted.');
        }
        DB::disconnect('restore');

        ($this->processRunner)([
            (string) config('backup.pg_restore_binary', 'pg_restore'),
            '--no-owner',
            '--no-privileges',
            '--file', $sqlPath,
            $dumpPath,
        ], []);

        $sql = @file_get_contents($sqlPath);
        if ($sql === false || $sql === '') {
            throw new RuntimeException('The restore SQL payload was not created.');
        }

        // pg_restore 17 emits this setting, but PostgreSQL 16 rejects it.
        $sql = preg_replace('/^SET transaction_timeout = 0;\R/m', '', $sql, -1, $removedStatements);
        if ($sql === null || $removedStatements > 1) {
            throw new RuntimeException('The restore SQL payload contains an unexpected transaction timeout statement.');
        }
        if (file_put_contents($sqlPath, $sql) === false) {
            throw new RuntimeException('The compatible restore SQL payload could not be written.');
        }

        ($this->processRunner)([
            (string) config('backup.pg_psql_binary', 'psql'),
            '--set=ON_ERROR_STOP=1',
            '--single-transaction',
            '--dbname', (string) $restore['database'],
            '--host', (string) $restore['host'],
            '--port', (string) $restore['port'],
            '--username', (string) $restore['username'],
            '--file', $sqlPath,
        ], $this->passwordEnvironment($restore['password'] ?? null));
    }

    private function reapplyRedactions(array $records, ?string $targetRoot = null, array $storageFiles = []): void
    {
        $connection = DB::connection('restore');
        $definitions = [
            ConsultationCase::class => ['table' => 'consultation_cases', 'fields' => ['case', 'subject', 'question', 'context', 'keyword_tags', 'question_types', 'case_deleted']],
            CaseMessage::class => ['table' => 'case_messages', 'fields' => ['body']],
            CaseAnswerRevision::class => ['table' => 'case_answer_revisions', 'fields' => ['body_markdown', 'references']],
            ArticleRevision::class => ['table' => 'article_revisions', 'fields' => ['revision', 'title', 'body_markdown', 'keyword_tags', 'references']],
            Article::class => ['table' => 'articles', 'fields' => ['article', 'article_deleted']],
            News::class => ['table' => 'news', 'fields' => ['news_deleted']],
            Attachment::class => ['table' => 'attachments', 'fields' => ['file']],
        ];
        $deletedCaseFiles = [];
        $deletedNewsFiles = [];

        $connection->transaction(function () use ($connection, $definitions, $records, $targetRoot, $storageFiles, &$deletedCaseFiles, &$deletedNewsFiles): void {
            foreach ($records as $record) {
                $definition = $definitions[$record['target_type']] ?? null;
                if ($definition === null || ! in_array($record['field'], $definition['fields'], true)) {
                    throw new RuntimeException('The redaction source contains an unsupported target.');
                }

                $row = $connection->table($definition['table'])->where('id', $record['target_id'])->lockForUpdate()->first();
                if ($row === null) {
                    throw new RuntimeException('The redaction source does not match the restored database.');
                }

                $updates = [
                    'redaction_key' => $record['target_key'],
                    'redacted_by' => $record['redacted_by'],
                    'redacted_at' => $record['redacted_at'],
                ];
                if ($record['target_type'] === Attachment::class) {
                    $updates += [
                        'revoked_by' => $record['redacted_by'],
                        'revoked_at' => $record['redacted_at'],
                    ];
                } elseif ($record['target_type'] === Article::class) {
                    $targetStatus = $record['field'] === 'article_deleted' ? 'deleted' : 'withdrawn';
                    $updates += [
                        'status' => $targetStatus,
                        'published_revision_id' => null,
                    ];
                    if ($record['field'] !== 'article_deleted' && ($row->status ?? null) !== 'withdrawn') {
                        $updates['revision_version'] = ((int) ($row->revision_version ?? 0)) + 1;
                    }
                } elseif ($record['target_type'] === ArticleRevision::class && $record['field'] === 'keyword_tags') {
                    $connection->table('keyword_taggables')
                        ->where('taggable_type', ArticleRevision::class)
                        ->where('taggable_id', $record['target_id'])
                        ->delete();
                } elseif ($record['target_type'] === ArticleRevision::class && $record['field'] === 'references') {
                    $connection->table('article_references')
                        ->where('article_revision_id', $record['target_id'])
                        ->delete();
                } elseif ($record['target_type'] === ArticleRevision::class) {
                    $updates += ['title' => RedactionManager::PLACEHOLDER, 'body_markdown' => RedactionManager::PLACEHOLDER];
                } elseif ($record['target_type'] === ConsultationCase::class && $record['field'] === 'case') {
                    $updates += [
                        'subject' => RedactionManager::PLACEHOLDER,
                        'question' => RedactionManager::PLACEHOLDER,
                        'context' => RedactionManager::PLACEHOLDER,
                    ];
                } elseif ($record['target_type'] === ConsultationCase::class && $record['field'] === 'keyword_tags') {
                    $connection->table('keyword_taggables')
                        ->where('taggable_type', ConsultationCase::class)
                        ->where('taggable_id', $record['target_id'])
                        ->delete();
                } elseif ($record['target_type'] === ConsultationCase::class && $record['field'] === 'question_types') {
                    $connection->table('consultation_case_question_types')
                        ->where('consultation_case_id', $record['target_id'])
                        ->delete();
                } elseif ($record['target_type'] === ConsultationCase::class && $record['field'] === 'case_deleted') {
                    $deletedCaseFiles = $this->reapplyCaseDeletion(
                        $connection,
                        (int) $record['target_id'],
                        (int) ($record['redacted_by'] ?? 0),
                        (string) $record['redacted_at'],
                        $targetRoot,
                        $storageFiles,
                    );
                    $updates += [
                        'subject' => RedactionManager::PLACEHOLDER,
                        'question' => RedactionManager::PLACEHOLDER,
                        'context' => RedactionManager::PLACEHOLDER,
                        'assignee_id' => null,
                        'status' => 'deleted',
                        'answer_version' => 0,
                    ];
                } elseif ($record['target_type'] === News::class && $record['field'] === 'news_deleted') {
                    $deletedNewsFiles = $this->reapplyNewsDeletion(
                        $connection,
                        (int) $record['target_id'],
                        (int) ($record['redacted_by'] ?? 0),
                        (string) $record['redacted_at'],
                        $targetRoot,
                        $storageFiles,
                    );
                    $updates += [
                        'status' => 'deleted',
                        'published_revision_id' => null,
                    ];
                } elseif ($record['target_type'] === CaseAnswerRevision::class && $record['field'] === 'references') {
                    $connection->table('case_answer_references')
                        ->where('case_answer_revision_id', $record['target_id'])
                        ->delete();
                } else {
                    $updates[$record['field']] = RedactionManager::PLACEHOLDER;
                }

                $connection->table($definition['table'])->where('id', $record['target_id'])->update($updates);
                $connection->table('redactions')->updateOrInsert(
                    ['target_type' => $record['target_type'], 'target_id' => $record['target_id'], 'field' => $record['field']],
                    ['target_key' => $record['target_key'], 'redacted_by' => $record['redacted_by'], 'redacted_at' => $record['redacted_at']],
                );
            }

            $actual = $connection->table('redactions')->get(['target_type', 'target_id', 'target_key', 'field', 'redacted_by', 'redacted_at'])->map(fn (object $record): array => [
                'target_type' => (string) $record->target_type,
                'target_id' => (int) $record->target_id,
                'target_key' => (string) $record->target_key,
                'field' => (string) $record->field,
                'redacted_by' => $record->redacted_by === null ? null : (int) $record->redacted_by,
                'redacted_at' => (string) $record->redacted_at,
            ])->all();

            if (RedactionLedger::canonicalRecords($actual) !== RedactionLedger::canonicalRecords($records)) {
                throw new RuntimeException('The restored redaction ledger does not exactly match the separate source.');
            }
        });

        if ($targetRoot !== null && $deletedCaseFiles !== []) {
            $this->deleteRestoredPrivateFiles($targetRoot, $deletedCaseFiles);
        }
        if ($targetRoot !== null && $deletedNewsFiles !== []) {
            $this->deleteRestoredPrivateFiles($targetRoot, $deletedNewsFiles);
        }
    }

    /**
     * @return array<int, array{disk: string, path: string}>
     */
    private function reapplyCaseDeletion(
        $connection,
        int $caseId,
        int $actorId,
        string $occurredAt,
        ?string $targetRoot,
        array $storageFiles,
    ): array {
        if ($actorId < 1) {
            throw new RuntimeException('The case deletion evidence does not identify the deleting user.');
        }

        $actor = $connection->table('users')->where('id', $actorId)->first(['username']);
        if ($actor === null || blank($actor->username)) {
            throw new RuntimeException('The case deletion evidence does not match a restored user.');
        }

        $messageIds = $connection->table('case_messages')
            ->where('consultation_case_id', $caseId)
            ->lockForUpdate()
            ->pluck('id');
        $revisionIds = $connection->table('case_answer_revisions')
            ->where('consultation_case_id', $caseId)
            ->lockForUpdate()
            ->pluck('id');
        $attachments = $connection->table('attachments')
            ->where(function ($query) use ($caseId, $messageIds, $revisionIds): void {
                $query->where(function ($caseQuery) use ($caseId): void {
                    $caseQuery
                        ->where('attachable_type', ConsultationCase::class)
                        ->where('attachable_id', $caseId);
                });

                if ($messageIds->isNotEmpty()) {
                    $query->orWhere(function ($messageQuery) use ($messageIds): void {
                        $messageQuery
                            ->where('attachable_type', CaseMessage::class)
                            ->whereIn('attachable_id', $messageIds);
                    });
                }

                if ($revisionIds->isNotEmpty()) {
                    $query->orWhere(function ($revisionQuery) use ($revisionIds): void {
                        $revisionQuery
                            ->where('attachable_type', CaseAnswerRevision::class)
                            ->whereIn('attachable_id', $revisionIds);
                    });
                }
            })
            ->lockForUpdate()
            ->get(['id', 'disk', 'path']);

        $files = $attachments
            ->map(fn (object $attachment): array => [
                'disk' => (string) $attachment->disk,
                'path' => (string) $attachment->path,
            ])
            ->all();

        if ($targetRoot !== null) {
            $this->assertRestoredPrivateFiles($files, $storageFiles);
        }

        foreach ([
            ['type' => ConsultationCase::class, 'ids' => [$caseId]],
            ['type' => CaseMessage::class, 'ids' => $messageIds->all()],
            ['type' => CaseAnswerRevision::class, 'ids' => $revisionIds->all()],
            ['type' => Attachment::class, 'ids' => $attachments->pluck('id')->all()],
        ] as $target) {
            if ($target['ids'] !== []) {
                $connection->table('redactions')
                    ->where('target_type', $target['type'])
                    ->whereIn('target_id', $target['ids'])
                    ->delete();
            }
        }

        $connection->table('case_notifications')->where('consultation_case_id', $caseId)->delete();
        $connection->table('case_assignment_events')->where('consultation_case_id', $caseId)->delete();
        $connection->table('consultation_case_question_types')->where('consultation_case_id', $caseId)->delete();
        $connection->table('keyword_taggables')
            ->where('taggable_type', ConsultationCase::class)
            ->where('taggable_id', $caseId)
            ->delete();

        if ($revisionIds->isNotEmpty()) {
            $connection->table('case_answer_references')->whereIn('case_answer_revision_id', $revisionIds)->delete();
        }
        if ($attachments->isNotEmpty()) {
            $connection->table('attachments')->whereIn('id', $attachments->pluck('id'))->delete();
        }
        if ($messageIds->isNotEmpty()) {
            $connection->table('case_messages')->whereIn('id', $messageIds)->delete();
        }
        if ($revisionIds->isNotEmpty()) {
            $connection->table('case_answer_revisions')->whereIn('id', $revisionIds)->delete();
        }

        $historyTable = $connection->getSchemaBuilder();
        if (! $historyTable->hasTable('case_answer_histories')) {
            throw new RuntimeException('The restored database has no case answer history table for deletion evidence.');
        }
        $historyQuery = $connection->table('case_answer_histories')->where('consultation_case_id', $caseId);
        $historyQuery->update(['subject' => CaseAnswerHistoryRecorder::REDACTED_SUBJECT]);
        $deletionRows = $historyQuery->where('action', 'deleted')->orderBy('id')->get(['id']);
        if ($deletionRows->isNotEmpty()) {
            $connection->table('case_answer_histories')->whereIn('id', $deletionRows->skip(1)->pluck('id'))->delete();
            $connection->table('case_answer_histories')->where('id', $deletionRows->first()->id)->update([
                'answer_revision_id' => null,
                'actor_id' => $actorId,
                'username' => (string) $actor->username,
                'subject' => CaseAnswerHistoryRecorder::REDACTED_SUBJECT,
                'occurred_at' => $occurredAt,
            ]);
        } else {
            $connection->table('case_answer_histories')->insert([
                'consultation_case_id' => $caseId,
                'answer_revision_id' => null,
                'actor_id' => $actorId,
                'username' => (string) $actor->username,
                'action' => 'deleted',
                'subject' => CaseAnswerHistoryRecorder::REDACTED_SUBJECT,
                'occurred_at' => $occurredAt,
            ]);
        }

        if ($targetRoot !== null && ! $connection->getSchemaBuilder()->hasTable('case_deletion_files')) {
            throw new RuntimeException('The restored database has no case deletion evidence table.');
        }
        if ($connection->getSchemaBuilder()->hasTable('case_deletion_files')) {
            foreach ($files as $file) {
                $connection->table('case_deletion_files')->insertOrIgnore([
                    'consultation_case_id' => $caseId,
                    'disk' => $file['disk'],
                    'path' => $file['path'],
                    'deleted_at' => $occurredAt,
                    'created_at' => $occurredAt,
                    'updated_at' => $occurredAt,
                ]);
            }
        }

        return $files;
    }

    /**
     * @param array<int, array<string, mixed>> $storageFiles
     * @return array<int, array{disk: string, path: string}>
     */
    private function reapplyNewsDeletion(
        $connection,
        int $newsId,
        int $actorId,
        string $occurredAt,
        ?string $targetRoot,
        array $storageFiles,
    ): array {
        if ($actorId < 1) {
            throw new RuntimeException('The news deletion evidence does not identify the deleting user.');
        }

        $actor = $connection->table('users')->where('id', $actorId)->first(['username']);
        if ($actor === null || blank($actor->username)) {
            throw new RuntimeException('The news deletion evidence does not match a restored user.');
        }

        $news = $connection->table('news')->where('id', $newsId)->lockForUpdate()->first();
        if ($news === null) {
            throw new RuntimeException('The news deletion evidence does not match a restored news item.');
        }

        $revisionIds = $connection->table('news_revisions')
            ->where('news_id', $newsId)
            ->lockForUpdate()
            ->pluck('id');
        $attachments = $revisionIds->isEmpty()
            ? collect()
            : $connection->table('attachments')
                ->where('attachable_type', NewsRevision::class)
                ->whereIn('attachable_id', $revisionIds)
                ->lockForUpdate()
                ->get(['id', 'disk', 'path']);
        $files = $attachments
            ->map(fn (object $attachment): array => [
                'disk' => (string) $attachment->disk,
                'path' => (string) $attachment->path,
            ])
            ->all();

        if ($targetRoot !== null) {
            $this->assertRestoredPrivateFiles($files, $storageFiles);
        }

        foreach ([
            ['type' => News::class, 'ids' => [$newsId]],
            ['type' => NewsRevision::class, 'ids' => $revisionIds->all()],
            ['type' => Attachment::class, 'ids' => $attachments->pluck('id')->all()],
        ] as $target) {
            if ($target['ids'] !== []) {
                $connection->table('redactions')
                    ->where('target_type', $target['type'])
                    ->whereIn('target_id', $target['ids'])
                    ->delete();
            }
        }

        if ($attachments->isNotEmpty()) {
            $connection->table('attachments')->whereIn('id', $attachments->pluck('id'))->delete();
        }
        if ($revisionIds->isNotEmpty()) {
            $connection->table('news_revisions')->whereIn('id', $revisionIds)->delete();
        }

        $historyTable = $connection->getSchemaBuilder();
        if (! $historyTable->hasTable('news_histories')) {
            throw new RuntimeException('The restored database has no news history table for deletion evidence.');
        }
        $historyQuery = $connection->table('news_histories')->where('news_id', $newsId);
        $deletionRows = $historyQuery->where('action', 'deleted')->orderBy('id')->get(['id']);
        if ($deletionRows->isNotEmpty()) {
            $connection->table('news_histories')->whereIn('id', $deletionRows->skip(1)->pluck('id'))->delete();
            $connection->table('news_histories')->where('id', $deletionRows->first()->id)->update([
                'actor_id' => $actorId,
                'username' => (string) $actor->username,
                'occurred_at' => $occurredAt,
            ]);
        } else {
            $title = $connection->table('news_histories')
                ->where('news_id', $newsId)
                ->orderByDesc('id')
                ->value('title') ?: 'ข่าวประกาศที่ถูกลบ';
            $connection->table('news_histories')->insert([
                'news_id' => $newsId,
                'actor_id' => $actorId,
                'username' => (string) $actor->username,
                'action' => 'deleted',
                'title' => $title,
                'occurred_at' => $occurredAt,
            ]);
        }

        if ($targetRoot !== null && ! $historyTable->hasTable('news_deletion_files')) {
            throw new RuntimeException('The restored database has no news deletion evidence table.');
        }
        if ($historyTable->hasTable('news_deletion_files')) {
            foreach ($files as $file) {
                $connection->table('news_deletion_files')->insertOrIgnore([
                    'news_id' => $newsId,
                    'disk' => $file['disk'],
                    'path' => $file['path'],
                    'deleted_at' => $occurredAt,
                    'created_at' => $occurredAt,
                    'updated_at' => $occurredAt,
                ]);
            }
        }

        return $files;
    }

    /**
     * @param array<int, array{disk: string, path: string}> $files
     */
    private function assertRestoredPrivateFiles(array $files, array $storageFiles): void
    {
        $manifestPaths = [];
        foreach ($storageFiles as $file) {
            if (is_array($file) && isset($file['path'])) {
                $manifestPaths[(string) $file['path']] = true;
            }
        }

        foreach ($files as $file) {
            if ($file['disk'] !== 'local') {
                throw new RuntimeException('The restored deletion contains an unsupported storage disk.');
            }

            $path = $this->safeRelativePath($file['path']);
            if (! isset($manifestPaths['private/'.$path])) {
                throw new RuntimeException('The restored deletion attachment is missing from the storage manifest.');
            }
        }
    }

    /**
     * @param array<int, array{disk: string, path: string}> $files
     */
    private function deleteRestoredPrivateFiles(string $targetRoot, array $files): void
    {
        $privateRoot = rtrim($targetRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private';
        foreach ($files as $file) {
            $path = $this->safeRelativePath($file['path']);
            $absolute = $privateRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (! $this->isWithin($absolute, $privateRoot)) {
                throw new RuntimeException('The restored deletion attachment path is outside the private storage root.');
            }
            if ((is_file($absolute) || is_link($absolute)) && ! @unlink($absolute)) {
                throw new RuntimeException('Unable to remove a restored deletion attachment.');
            }
        }
    }

    private function safeRelativePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $segments = explode('/', $path);
        if ($path === '' || str_starts_with($path, '/') || in_array('', $segments, true) || in_array('.', $segments, true) || in_array('..', $segments, true)) {
            throw new RuntimeException('The restored case attachment path is unsafe.');
        }

        return $path;
    }

    private function createPayload(string $workspace, string $dumpPath, array $manifest): string
    {
        $zipPath = $workspace.'/payload.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the backup payload.');
        }
        $zip->addFile($dumpPath, 'database.dump');
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        foreach ($manifest['storage_files'] as $file) {
            $absolutePath = rtrim((string) config('backup.storage_root'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$file['path'];
            if (! is_file($absolutePath)) {
                throw new RuntimeException('A storage file disappeared while creating the backup.');
            }
            $zip->addFile($absolutePath, 'storage/'.$file['path']);
        }
        $zip->close();

        return $zipPath;
    }

    private function extractPayload(string $zipPath, string $payloadRoot): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('The decrypted backup payload is invalid.');
        }
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($index));
            if ($name === '' || str_starts_with($name, '/') || in_array('..', explode('/', $name), true)) {
                $zip->close();
                throw new RuntimeException('The backup payload contains an unsafe path.');
            }
        }
        File::ensureDirectoryExists($payloadRoot, 0700);
        if (! $zip->extractTo($payloadRoot)) {
            $zip->close();
            throw new RuntimeException('Unable to extract the backup payload.');
        }
        $zip->close();

        $manifestPath = $payloadRoot.'/manifest.json';
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest) || ($manifest['format_version'] ?? null) !== 1 || ! is_file($payloadRoot.'/database.dump')) {
            throw new RuntimeException('The backup manifest is invalid.');
        }
        if (! hash_equals((string) $manifest['database_dump_sha256'], hash_file('sha256', $payloadRoot.'/database.dump'))) {
            throw new RuntimeException('The database dump checksum does not match the manifest.');
        }

        return $manifest;
    }

    private function copyStorage(string $source, string $target, array $files): void
    {
        File::ensureDirectoryExists($target, 0700);
        foreach ($files as $file) {
            $sourcePath = $source.'/'.$file['path'];
            $targetPath = $target.'/'.$file['path'];
            if (! is_file($sourcePath) || ! hash_equals((string) $file['sha256'], hash_file('sha256', $sourcePath))) {
                throw new RuntimeException('A storage file checksum does not match the manifest.');
            }
            File::ensureDirectoryExists(dirname($targetPath), 0700);
            if (! copy($sourcePath, $targetPath)) {
                throw new RuntimeException('Unable to restore a storage file.');
            }
        }
    }

    private function storageFiles(): array
    {
        $root = rtrim((string) config('backup.storage_root'), DIRECTORY_SEPARATOR);
        if (! is_dir($root)) {
            throw new RuntimeException('The application storage directory is missing.');
        }
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $absolute = $file->getPathname();
            $relative = ltrim(str_replace('\\', '/', substr($absolute, strlen($root))), '/');
            $files[] = ['path' => $relative, 'sha256' => hash_file('sha256', $absolute), 'size' => $file->getSize(), 'absolute_path' => $absolute];
        }
        usort($files, fn (array $left, array $right): int => strcmp($left['path'], $right['path']));

        return $files;
    }

    private function writeEncrypted(string $zipPath, string $bundlePath, string $key): void
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox((string) file_get_contents($zipPath), $nonce, $key);
        $this->writeBinary($bundlePath, self::MAGIC.pack('n', 1).$nonce.$ciphertext);
    }

    private function decryptBundle(string $bundlePath, string $zipPath, string $key): void
    {
        if (! is_file($bundlePath) || ! is_readable($bundlePath)) {
            throw new RuntimeException('The encrypted backup bundle is missing or unreadable.');
        }
        $bytes = (string) file_get_contents($bundlePath);
        $headerLength = strlen(self::MAGIC) + 2 + SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if (! str_starts_with($bytes, self::MAGIC) || strlen($bytes) <= $headerLength) {
            throw new RuntimeException('The encrypted backup bundle header is invalid.');
        }
        $nonce = substr($bytes, strlen(self::MAGIC) + 2, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = sodium_crypto_secretbox_open(substr($bytes, $headerLength), $nonce, $key);
        if ($plaintext === false || file_put_contents($zipPath, $plaintext) === false) {
            throw new RuntimeException('The encrypted backup bundle could not be decrypted.');
        }
    }

    private function backupRoot(): string
    {
        $root = config('backup.root');
        if (blank($root)) {
            throw new RuntimeException('DIS_BACKUP_ROOT is not configured.');
        }
        $root = $this->absolutePath((string) $root);
        File::ensureDirectoryExists($root, 0700);
        if ($this->isWithin($root, (string) config('backup.storage_root'))) {
            throw new RuntimeException('The backup destination must be outside application storage.');
        }

        return rtrim($root, DIRECTORY_SEPARATOR);
    }

    private function key(): string
    {
        $path = config('backup.key_file');
        if (blank($path)) {
            throw new RuntimeException('DIS_BACKUP_KEY_FILE is not configured.');
        }
        $key = @file_get_contents($this->absolutePath((string) $path));
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('The backup key file must contain exactly 32 raw bytes.');
        }

        return $key;
    }

    private function assertPgsqlConnection(): void
    {
        if (config('database.default') !== 'pgsql') {
            throw new RuntimeException('DIS backup requires the PostgreSQL application connection.');
        }
    }

    private function assertSeparateTarget(string $targetRoot): void
    {
        if ($this->isWithin($targetRoot, base_path()) || $targetRoot === rtrim($this->absolutePath(base_path()), DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('The restore target must be outside the current application directory.');
        }
        File::ensureDirectoryExists($targetRoot, 0700);
        $entries = array_values(array_diff(scandir($targetRoot) ?: [], ['.', '..', 'restore-status.json', 'RESTORE_BLOCKED']));
        if ($entries !== []) {
            throw new RuntimeException('The restore target must be a new or empty environment.');
        }
    }

    private function prune(string $root, int $retentionDays): void
    {
        $cutoff = now()->subDays(max(1, $retentionDays))->getTimestamp();
        foreach (array_merge(glob($root.'/*.bundle') ?: [], glob($root.'/*.receipt.json') ?: []) as $path) {
            if (is_file($path) && filemtime($path) < $cutoff && ! @unlink($path)) {
                throw new RuntimeException('Unable to enforce backup retention.');
            }
        }
    }

    private function writeFailureReceipt(string $root, array $receipt): void
    {
        try {
            File::ensureDirectoryExists($root, 0700);
            $this->writeJson($root.'/latest.receipt.json', $receipt);
        } catch (\Throwable) {
            // The command log remains the fallback when the destination itself is unavailable.
        }
    }

    private function writeRestoreStatus(string $targetRoot, array $status): void
    {
        File::ensureDirectoryExists($targetRoot, 0700);
        $this->writeJson($targetRoot.'/restore-status.json', $status);
        if (($status['status'] ?? null) === 'blocked') {
            @touch($targetRoot.'/RESTORE_BLOCKED');
            return;
        }
        if (is_file($targetRoot.'/RESTORE_BLOCKED')) {
            @unlink($targetRoot.'/RESTORE_BLOCKED');
        }
    }

    private function writeJson(string $path, array $payload): void
    {
        $temporary = tempnam(dirname($path), 'receipt-');
        if ($temporary === false || file_put_contents($temporary, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) === false || ! rename($temporary, $path)) {
            throw new RuntimeException('Unable to write an operational status receipt.');
        }
        @chmod($path, 0600);
    }

    private function writeBinary(string $path, string $contents): void
    {
        $temporary = tempnam(dirname($path), 'bundle-');
        if ($temporary === false || file_put_contents($temporary, $contents) === false || ! rename($temporary, $path)) {
            throw new RuntimeException('Unable to write the encrypted backup bundle.');
        }
        @chmod($path, 0600);
    }

    private function temporaryDirectory(string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);
        if ($path === false || ! @unlink($path) || ! @mkdir($path, 0700)) {
            throw new RuntimeException('Unable to create a temporary backup workspace.');
        }

        return $path;
    }

    private function absolutePath(string $path): string
    {
        $isWindowsDrivePath = strlen($path) > 1 && $path[1] === ':';
        if ($isWindowsDrivePath || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            return rtrim($path, DIRECTORY_SEPARATOR);
        }

        return rtrim(base_path($path), DIRECTORY_SEPARATOR);
    }

    private function isWithin(string $path, string $parent): bool
    {
        $path = rtrim(str_replace('\\', '/', $this->absolutePath($path)), '/').'/';
        $parent = rtrim(str_replace('\\', '/', $this->absolutePath($parent)), '/').'/';

        return str_starts_with(strtolower($path), strtolower($parent));
    }

    private function passwordEnvironment(?string $password): array
    {
        return $password === null ? [] : ['PGPASSWORD' => $password];
    }

    private function safeProcessError(string $error): string
    {
        $passwords = array_filter([
            config('database.connections.pgsql.password'),
            config('backup.restore.password'),
        ]);
        return str_replace($passwords, '[redacted]', trim($error) ?: 'database command failed');
    }

    private function safeError(\Throwable $exception): string
    {
        $message = $this->safeProcessError($exception->getMessage());
        return mb_substr($message, 0, 500);
    }
}
