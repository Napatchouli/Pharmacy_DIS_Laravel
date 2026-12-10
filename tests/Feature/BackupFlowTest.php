<?php

namespace Tests\Feature;

use App\Models\Redaction;
use App\Models\Article;
use App\Models\ConsultationCase;
use App\Models\CaseAnswerRevision;
use App\Models\News;
use App\Models\NewsRevision;
use App\Models\User;
use App\Services\BackupManager;
use App\Services\RedactionLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackupFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_redaction_ledger_export_contains_a_canonical_metadata_only_snapshot(): void
    {
        $actor = User::factory()->create();
        Redaction::create([
            'target_type' => 'App\\Models\\ConsultationCase',
            'target_id' => 12,
            'target_key' => '11111111-1111-4111-8111-111111111111',
            'field' => 'question',
            'redacted_by' => null,
            'redacted_at' => now(),
        ]);
        $path = storage_path('framework/testing/redactions.json');

        $this->artisan('dis:redactions:export', [$path])->assertExitCode(0);

        $payload = json_decode((string) file_get_contents($path), true);
        $this->assertSame(1, $payload['format_version']);
        $this->assertCount(1, $payload['records']);
        $this->assertArrayNotHasKey('question', $payload['records'][0]);
        $this->assertStringNotContainsString('patient', (string) file_get_contents($path));
    }

    public function test_backup_requires_external_destination_and_key(): void
    {
        config(['backup.root' => null]);

        $this->artisan('dis:backup')->assertExitCode(1);
    }

    public function test_backup_writes_an_encrypted_bundle_and_success_receipt(): void
    {
        $root = storage_path('framework/testing/t11-backup-device');
        $storageRoot = storage_path('framework/testing/t11-source-storage');
        $source = storage_path('framework/testing/t11-redactions.json');
        $keyFile = storage_path('framework/testing/t11-backup.key');
        File::deleteDirectory($root);
        File::deleteDirectory($storageRoot);
        File::ensureDirectoryExists($storageRoot, 0700);
        File::ensureDirectoryExists(dirname($source), 0700);
        file_put_contents($storageRoot.'/synthetic.txt', 'synthetic backup fixture');
        file_put_contents($keyFile, random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        app(RedactionLedger::class)->export($source);

        config([
            'backup.root' => $root,
            'backup.key_file' => $keyFile,
            'backup.storage_root' => $storageRoot,
            'backup.redaction_source' => $source,
            'database.default' => 'pgsql',
            'database.connections.pgsql' => [
                'driver' => 'pgsql', 'host' => 'synthetic-db', 'port' => 5432, 'database' => 'synthetic', 'username' => 'synthetic', 'password' => null,
            ],
        ]);
        $runner = function (array $command, array $environment): void {
            file_put_contents($command[array_search('--file', $command, true) + 1], 'synthetic pg dump');
        };
        app()->instance(BackupManager::class, new BackupManager($runner));

        try {
            $receipt = app(BackupManager::class)->backup();
        } catch (\Throwable $exception) {
            $this->fail(get_class($exception).': '.$exception->getMessage());
        } finally {
            config(['database.default' => 'sqlite']);
        }
        $this->assertSame('success', $receipt['status']);

        $bundles = glob($root.'/*.bundle');
        $this->assertCount(1, $bundles);
        $this->assertStringNotContainsString('synthetic pg dump', (string) file_get_contents($bundles[0]));
        $receipt = json_decode((string) file_get_contents($root.'/latest.receipt.json'), true);
        $this->assertSame('success', $receipt['status']);
        $this->assertSame(1, $receipt['storage_file_count']);
    }

    public function test_restore_stays_blocked_when_the_redaction_source_is_invalid(): void
    {
        $root = storage_path('framework/testing/t11-restore-backup-device');
        $storageRoot = storage_path('framework/testing/t11-restore-source-storage');
        $source = storage_path('framework/testing/t11-restore-redactions.json');
        $mismatch = storage_path('framework/testing/t11-restore-mismatch.json');
        $keyFile = storage_path('framework/testing/t11-restore-backup.key');
        $targetRoot = sys_get_temp_dir().'/dis-restore-target-'.bin2hex(random_bytes(4));
        File::deleteDirectory($root);
        File::deleteDirectory($storageRoot);
        File::deleteDirectory($targetRoot);
        File::ensureDirectoryExists($storageRoot, 0700);
        file_put_contents($storageRoot.'/synthetic.txt', 'synthetic restore fixture');
        file_put_contents($keyFile, random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        app(RedactionLedger::class)->export($source);
        file_put_contents($mismatch, json_encode(['format_version' => 999, 'source_id' => 'invalid', 'generated_at' => now()->toIso8601String(), 'records' => []], JSON_THROW_ON_ERROR));

        config([
            'backup.root' => $root,
            'backup.key_file' => $keyFile,
            'backup.storage_root' => $storageRoot,
            'backup.redaction_source' => $source,
            'database.default' => 'pgsql',
            'database.connections.pgsql' => [
                'driver' => 'pgsql', 'host' => 'synthetic-db', 'port' => 5432, 'database' => 'synthetic', 'username' => 'synthetic', 'password' => null,
            ],
        ]);
        app()->instance(BackupManager::class, new BackupManager(function (array $command, array $environment): void {
            file_put_contents($command[array_search('--file', $command, true) + 1], 'synthetic pg dump');
        }));

        try {
            $receipt = app(BackupManager::class)->backup();
            try {
                app(BackupManager::class)->restore($root.'/'.$receipt['bundle'], $targetRoot, $mismatch);
                $this->fail('An invalid redaction source must block restore.');
            } catch (\RuntimeException $exception) {
                $this->assertSame('The redaction source format is invalid.', $exception->getMessage());
            }
        } finally {
            config(['database.default' => 'sqlite']);
        }

        $status = json_decode((string) file_get_contents($targetRoot.'/restore-status.json'), true);
        $this->assertSame('blocked', $status['status']);
        $this->assertFalse($status['open_for_users']);
        $this->assertFileExists($targetRoot.'/RESTORE_BLOCKED');
    }

    public function test_restore_reapplies_question_type_redaction_to_the_restored_database(): void
    {
        $databasePath = storage_path('framework/testing/t15-restore-redaction.sqlite');
        File::delete($databasePath);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $schema = Schema::connection('restore');
            $schema->create('consultation_cases', function ($table): void {
                $table->id();
                $table->string('redaction_key')->nullable();
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at')->nullable();
            });
            $schema->create('consultation_case_question_types', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('consultation_case_id');
                $table->string('type', 80);
                $table->text('other_detail')->nullable();
                $table->timestamps();
            });
            $schema->create('redactions', function ($table): void {
                $table->id();
                $table->string('target_type');
                $table->unsignedBigInteger('target_id');
                $table->uuid('target_key');
                $table->string('field');
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at');
            });

            DB::connection('restore')->table('consultation_cases')->insert(['id' => 77]);
            DB::connection('restore')->table('consultation_case_question_types')->insert([
                'consultation_case_id' => 77,
                'type' => 'identification',
                'other_detail' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $record = [
                'target_type' => ConsultationCase::class,
                'target_id' => 77,
                'target_key' => '77777777-7777-4777-8777-777777777777',
                'field' => 'question_types',
                'redacted_by' => null,
                'redacted_at' => now()->toIso8601String(),
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), [$record]);

            $this->assertDatabaseCount('consultation_case_question_types', 0, 'restore');
            $this->assertDatabaseHas('redactions', [
                'target_type' => ConsultationCase::class,
                'target_id' => 77,
                'field' => 'question_types',
            ], 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
        }
    }

    public function test_restore_reapplies_article_deletion_tombstone_before_opening_users(): void
    {
        $databasePath = storage_path('framework/testing/t32-restore-article-delete.sqlite');
        File::delete($databasePath);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $schema = Schema::connection('restore');
            $schema->create('articles', function ($table): void {
                $table->id();
                $table->unsignedInteger('revision_version')->default(1);
                $table->unsignedBigInteger('published_revision_id')->nullable();
                $table->string('status', 20)->default('published');
                $table->string('redaction_key')->nullable();
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at')->nullable();
            });
            $schema->create('redactions', function ($table): void {
                $table->id();
                $table->string('target_type');
                $table->unsignedBigInteger('target_id');
                $table->uuid('target_key');
                $table->string('field');
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at');
            });

            DB::connection('restore')->table('articles')->insert([
                'id' => 320,
                'revision_version' => 2,
                'published_revision_id' => 321,
                'status' => 'published',
            ]);
            $record = [
                'target_type' => Article::class,
                'target_id' => 320,
                'target_key' => '32000000-0000-4000-8000-000000000000',
                'field' => 'article_deleted',
                'redacted_by' => null,
                'redacted_at' => now()->toIso8601String(),
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), [$record]);

            $this->assertDatabaseHas('articles', [
                'id' => 320,
                'status' => 'deleted',
                'published_revision_id' => null,
            ], 'restore');
            $this->assertDatabaseHas('redactions', [
                'target_type' => Article::class,
                'target_id' => 320,
                'field' => 'article_deleted',
            ], 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
        }
    }

    public function test_restore_reapplies_case_deletion_and_removes_restored_case_files(): void
    {
        $databasePath = storage_path('framework/testing/t40-restore-case-delete.sqlite');
        $targetRoot = sys_get_temp_dir().'/dis-t40-case-delete-'.bin2hex(random_bytes(4));
        File::delete($databasePath);
        File::deleteDirectory($targetRoot);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $this->createRestoreCaseSchema();
            $connection = DB::connection('restore');
            $connection->table('users')->insert(['id' => 501, 'username' => 'restore-dis']);
            $connection->table('consultation_cases')->insert([
                'id' => 500,
                'subject' => 'หัวเรื่องเดิมที่ต้องไม่ย้อนกลับ',
                'question' => 'คำถามเดิมที่ต้องไม่ย้อนกลับ',
                'context' => 'บริบทเดิมที่ต้องไม่ย้อนกลับ',
                'status' => 'in_progress',
                'answer_version' => 1,
            ]);
            $connection->table('case_messages')->insert(['id' => 510, 'consultation_case_id' => 500]);
            $connection->table('case_answer_revisions')->insert(['id' => 520, 'consultation_case_id' => 500]);
            $connection->table('case_answer_references')->insert(['id' => 521, 'case_answer_revision_id' => 520]);
            $connection->table('attachments')->insert([
                'id' => 530,
                'attachable_type' => ConsultationCase::class,
                'attachable_id' => 500,
                'disk' => 'local',
                'path' => 'attachments/case/old.pdf',
            ]);
            $connection->table('case_notifications')->insert(['id' => 540, 'consultation_case_id' => 500]);
            $connection->table('case_assignment_events')->insert(['id' => 550, 'consultation_case_id' => 500]);
            $connection->table('consultation_case_question_types')->insert(['id' => 560, 'consultation_case_id' => 500]);
            $connection->table('keyword_taggables')->insert([
                'keyword_tag_id' => 1,
                'taggable_type' => ConsultationCase::class,
                'taggable_id' => 500,
            ]);
            $connection->table('case_answer_histories')->insert([
                'id' => 570,
                'consultation_case_id' => 500,
                'answer_revision_id' => 520,
                'actor_id' => 501,
                'username' => 'restore-dis',
                'action' => 'approved',
                'subject' => 'หัวเรื่องเดิมที่ต้องไม่ย้อนกลับ',
                'occurred_at' => now(),
            ]);

            $restoredPath = $targetRoot.'/storage/app/private/attachments/case/old.pdf';
            File::ensureDirectoryExists(dirname($restoredPath));
            File::put($restoredPath, 'restored synthetic attachment');
            $record = [
                'target_type' => ConsultationCase::class,
                'target_id' => 500,
                'target_key' => '50000000-0000-4000-8000-000000000000',
                'field' => 'case_deleted',
                'redacted_by' => 501,
                'redacted_at' => now()->toIso8601String(),
            ];
            $manifest = [[
                'path' => 'private/attachments/case/old.pdf',
                'sha256' => hash_file('sha256', $restoredPath),
                'size' => filesize($restoredPath),
            ]];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), [$record], $targetRoot, $manifest);

            $this->assertDatabaseHas('consultation_cases', [
                'id' => 500,
                'subject' => '[ข้อมูลถูกปกปิด]',
                'question' => '[ข้อมูลถูกปกปิด]',
                'context' => '[ข้อมูลถูกปกปิด]',
                'status' => 'deleted',
                'answer_version' => 0,
            ], 'restore');
            foreach ([
                'case_messages' => ['id' => 510],
                'case_answer_revisions' => ['id' => 520],
                'case_answer_references' => ['id' => 521],
                'attachments' => ['id' => 530],
                'case_notifications' => ['id' => 540],
                'case_assignment_events' => ['id' => 550],
                'consultation_case_question_types' => ['id' => 560],
            ] as $table => $where) {
                $this->assertDatabaseMissing($table, $where, 'restore');
            }
            $this->assertDatabaseMissing('keyword_taggables', [
                'taggable_type' => ConsultationCase::class,
                'taggable_id' => 500,
            ], 'restore');
            $this->assertFileDoesNotExist($restoredPath);
            $this->assertDatabaseHas('case_deletion_files', [
                'consultation_case_id' => 500,
                'disk' => 'local',
                'path' => 'attachments/case/old.pdf',
            ], 'restore');
            $this->assertNotNull($connection->table('case_deletion_files')
                ->where('consultation_case_id', 500)
                ->value('deleted_at'));

            $histories = $connection->table('case_answer_histories')
                ->where('consultation_case_id', 500)
                ->orderBy('id')
                ->get();
            $this->assertSame(['approved', 'deleted'], $histories->pluck('action')->all());
            $this->assertSame(['เคสที่ปกปิดแล้ว'], $histories->pluck('subject')->unique()->values()->all());
            $this->assertSame('restore-dis', $histories->last()->username);
            $this->assertDatabaseHas('redactions', [
                'target_type' => ConsultationCase::class,
                'target_id' => 500,
                'field' => 'case_deleted',
            ], 'restore');
            $this->assertDatabaseCount('redactions', 1, 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
            File::deleteDirectory($targetRoot);
        }
    }

    public function test_restore_reapplies_news_deletion_and_removes_all_revision_files(): void
    {
        $databasePath = storage_path('framework/testing/t45-restore-news-delete.sqlite');
        $targetRoot = sys_get_temp_dir().'/dis-t45-news-delete-'.bin2hex(random_bytes(4));
        File::delete($databasePath);
        File::deleteDirectory($targetRoot);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $this->createRestoreNewsSchema();
            $connection = DB::connection('restore');
            $connection->table('users')->insert(['id' => 601, 'username' => 'restore-news-dis']);
            $connection->table('news')->insert([
                'id' => 600,
                'author_id' => 601,
                'revision_version' => 2,
                'published_revision_id' => 611,
                'status' => 'published',
            ]);
            $connection->table('news_revisions')->insert([
                ['id' => 610, 'news_id' => 600, 'version' => 1, 'title' => 'ข่าวฉบับแรก', 'body_markdown' => 'ร่างเดิม'],
                ['id' => 611, 'news_id' => 600, 'version' => 2, 'title' => 'ข่าวฉบับล่าสุด', 'body_markdown' => 'ฉบับล่าสุด'],
            ]);
            $connection->table('attachments')->insert([
                ['id' => 620, 'attachable_type' => NewsRevision::class, 'attachable_id' => 610, 'disk' => 'local', 'path' => 'attachments/news/old.pdf'],
                ['id' => 621, 'attachable_type' => NewsRevision::class, 'attachable_id' => 611, 'disk' => 'local', 'path' => 'attachments/news/latest.pdf'],
            ]);
            $connection->table('news_histories')->insert([
                ['id' => 630, 'news_id' => 600, 'actor_id' => 601, 'username' => 'restore-news-dis', 'action' => 'published', 'title' => 'ข่าวฉบับล่าสุด', 'occurred_at' => now()],
            ]);

            $oldPath = $targetRoot.'/storage/app/private/attachments/news/old.pdf';
            $latestPath = $targetRoot.'/storage/app/private/attachments/news/latest.pdf';
            File::ensureDirectoryExists(dirname($oldPath));
            File::put($oldPath, 'old restored file');
            File::put($latestPath, 'latest restored file');
            $record = [
                'target_type' => News::class,
                'target_id' => 600,
                'target_key' => '60000000-0000-4000-8000-000000000000',
                'field' => 'news_deleted',
                'redacted_by' => 601,
                'redacted_at' => now()->toIso8601String(),
            ];
            $manifest = [
                ['path' => 'private/attachments/news/old.pdf', 'sha256' => hash_file('sha256', $oldPath), 'size' => filesize($oldPath)],
                ['path' => 'private/attachments/news/latest.pdf', 'sha256' => hash_file('sha256', $latestPath), 'size' => filesize($latestPath)],
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), [$record], $targetRoot, $manifest);

            $this->assertDatabaseHas('news', ['id' => 600, 'status' => 'deleted', 'published_revision_id' => null], 'restore');
            $this->assertDatabaseMissing('news_revisions', ['news_id' => 600], 'restore');
            $this->assertDatabaseMissing('attachments', ['attachable_type' => NewsRevision::class, 'attachable_id' => 610], 'restore');
            $this->assertDatabaseMissing('attachments', ['attachable_type' => NewsRevision::class, 'attachable_id' => 611], 'restore');
            $this->assertFileDoesNotExist($oldPath);
            $this->assertFileDoesNotExist($latestPath);
            $this->assertDatabaseHas('news_deletion_files', ['news_id' => 600, 'path' => 'attachments/news/old.pdf'], 'restore');
            $this->assertDatabaseHas('news_deletion_files', ['news_id' => 600, 'path' => 'attachments/news/latest.pdf'], 'restore');
            $this->assertNotNull($connection->table('news_deletion_files')->where('news_id', 600)->value('deleted_at'));
            $this->assertDatabaseHas('news_histories', ['news_id' => 600, 'action' => 'deleted', 'title' => 'ข่าวฉบับล่าสุด'], 'restore');
            $this->assertDatabaseHas('redactions', ['target_type' => News::class, 'target_id' => 600, 'field' => 'news_deleted'], 'restore');
            $this->assertDatabaseCount('redactions', 1, 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
            File::deleteDirectory($targetRoot);
        }
    }

    public function test_restore_blocks_case_deletion_when_attachment_manifest_cannot_prove_file_scope(): void
    {
        $databasePath = storage_path('framework/testing/t40-restore-case-delete-blocked.sqlite');
        $targetRoot = sys_get_temp_dir().'/dis-t40-case-delete-blocked-'.bin2hex(random_bytes(4));
        File::delete($databasePath);
        File::deleteDirectory($targetRoot);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $this->createRestoreCaseSchema();
            $connection = DB::connection('restore');
            $connection->table('users')->insert(['id' => 601, 'username' => 'restore-dis']);
            $connection->table('consultation_cases')->insert([
                'id' => 600,
                'subject' => 'ห้ามเปลี่ยนเมื่อ evidence ไม่ครบ',
                'question' => 'คำถาม',
                'context' => null,
                'status' => 'pending',
                'answer_version' => 0,
            ]);
            $connection->table('attachments')->insert([
                'id' => 630,
                'attachable_type' => ConsultationCase::class,
                'attachable_id' => 600,
                'disk' => 'local',
                'path' => 'attachments/case/not-in-manifest.pdf',
            ]);
            $record = [
                'target_type' => ConsultationCase::class,
                'target_id' => 600,
                'target_key' => '60000000-0000-4000-8000-000000000000',
                'field' => 'case_deleted',
                'redacted_by' => 601,
                'redacted_at' => now()->toIso8601String(),
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            try {
                $method->invoke(app(BackupManager::class), [$record], $targetRoot, []);
                $this->fail('A missing attachment manifest entry must block restore.');
            } catch (\ReflectionException $exception) {
                throw $exception;
            } catch (\Throwable $exception) {
                $this->assertStringContainsString('missing from the storage manifest', $exception->getMessage());
            }

            $this->assertDatabaseHas('consultation_cases', [
                'id' => 600,
                'subject' => 'ห้ามเปลี่ยนเมื่อ evidence ไม่ครบ',
                'status' => 'pending',
            ], 'restore');
            $this->assertDatabaseHas('attachments', ['id' => 630], 'restore');
            $this->assertDatabaseCount('redactions', 0, 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
            File::deleteDirectory($targetRoot);
        }
    }

    public function test_restore_reapplies_keyword_tag_redaction_to_the_restored_database(): void
    {
        $databasePath = storage_path('framework/testing/t19-restore-keyword-tags.sqlite');
        File::delete($databasePath);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $schema = Schema::connection('restore');
            foreach (['consultation_cases', 'article_revisions'] as $tableName) {
                $schema->create($tableName, function ($table): void {
                    $table->id();
                    $table->string('redaction_key')->nullable();
                    $table->unsignedBigInteger('redacted_by')->nullable();
                    $table->timestamp('redacted_at')->nullable();
                });
            }
            $schema->create('keyword_taggables', function ($table): void {
                $table->unsignedBigInteger('keyword_tag_id');
                $table->string('taggable_type', 180);
                $table->unsignedBigInteger('taggable_id');
                $table->timestamps();
            });
            $schema->create('redactions', function ($table): void {
                $table->id();
                $table->string('target_type');
                $table->unsignedBigInteger('target_id');
                $table->uuid('target_key');
                $table->string('field');
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at');
            });

            DB::connection('restore')->table('consultation_cases')->insert(['id' => 177]);
            DB::connection('restore')->table('article_revisions')->insert(['id' => 188]);
            DB::connection('restore')->table('keyword_taggables')->insert([
                ['keyword_tag_id' => 1, 'taggable_type' => ConsultationCase::class, 'taggable_id' => 177, 'created_at' => now(), 'updated_at' => now()],
                ['keyword_tag_id' => 2, 'taggable_type' => \App\Models\ArticleRevision::class, 'taggable_id' => 188, 'created_at' => now(), 'updated_at' => now()],
            ]);

            $records = [
                [
                    'target_type' => ConsultationCase::class,
                    'target_id' => 177,
                    'target_key' => '17777777-7777-4777-8777-777777777777',
                    'field' => 'keyword_tags',
                    'redacted_by' => null,
                    'redacted_at' => now()->toIso8601String(),
                ],
                [
                    'target_type' => \App\Models\ArticleRevision::class,
                    'target_id' => 188,
                    'target_key' => '18888888-8888-4888-8888-888888888888',
                    'field' => 'keyword_tags',
                    'redacted_by' => null,
                    'redacted_at' => now()->toIso8601String(),
                ],
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), $records);

            $this->assertDatabaseCount('keyword_taggables', 0, 'restore');
            $this->assertSame(2, DB::connection('restore')->table('redactions')->where('field', 'keyword_tags')->count());
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
        }
    }

    public function test_restore_reapplies_answer_reference_redaction_to_the_restored_database(): void
    {
        $databasePath = storage_path('framework/testing/t16-restore-redaction.sqlite');
        File::delete($databasePath);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $schema = Schema::connection('restore');
            $schema->create('case_answer_revisions', function ($table): void {
                $table->id();
                $table->string('redaction_key')->nullable();
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at')->nullable();
            });
            $schema->create('case_answer_references', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('case_answer_revision_id');
                $table->text('citation');
                $table->string('url', 2048)->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
            $schema->create('redactions', function ($table): void {
                $table->id();
                $table->string('target_type');
                $table->unsignedBigInteger('target_id');
                $table->uuid('target_key');
                $table->string('field');
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at');
            });

            DB::connection('restore')->table('case_answer_revisions')->insert(['id' => 88]);
            DB::connection('restore')->table('case_answer_references')->insert([
                'case_answer_revision_id' => 88,
                'citation' => 'Restored reference text',
                'url' => 'https://restored-reference.example',
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $record = [
                'target_type' => CaseAnswerRevision::class,
                'target_id' => 88,
                'target_key' => '88888888-8888-4888-8888-888888888888',
                'field' => 'references',
                'redacted_by' => null,
                'redacted_at' => now()->toIso8601String(),
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), [$record]);

            $this->assertDatabaseCount('case_answer_references', 0, 'restore');
            $this->assertDatabaseHas('redactions', [
                'target_type' => CaseAnswerRevision::class,
                'target_id' => 88,
                'field' => 'references',
            ], 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
        }
    }

    public function test_restore_reapplies_article_reference_redaction_to_the_restored_database(): void
    {
        $databasePath = storage_path('framework/testing/t17-restore-redaction.sqlite');
        File::delete($databasePath);
        File::ensureDirectoryExists(dirname($databasePath));
        File::put($databasePath, '');
        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $schema = Schema::connection('restore');
            $schema->create('article_revisions', function ($table): void {
                $table->id();
                $table->string('redaction_key')->nullable();
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at')->nullable();
            });
            $schema->create('article_references', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('article_revision_id');
                $table->text('citation');
                $table->string('url', 2048)->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
            $schema->create('redactions', function ($table): void {
                $table->id();
                $table->string('target_type');
                $table->unsignedBigInteger('target_id');
                $table->uuid('target_key');
                $table->string('field');
                $table->unsignedBigInteger('redacted_by')->nullable();
                $table->timestamp('redacted_at');
            });

            DB::connection('restore')->table('article_revisions')->insert(['id' => 99]);
            DB::connection('restore')->table('article_references')->insert([
                'article_revision_id' => 99,
                'citation' => 'Restored article reference text',
                'url' => 'https://restored-article-reference.example',
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $record = [
                'target_type' => \App\Models\ArticleRevision::class,
                'target_id' => 99,
                'target_key' => '99999999-9999-4999-8999-999999999999',
                'field' => 'references',
                'redacted_by' => null,
                'redacted_at' => now()->toIso8601String(),
            ];

            $method = (new \ReflectionClass(BackupManager::class))->getMethod('reapplyRedactions');
            $method->invoke(app(BackupManager::class), [$record]);

            $this->assertDatabaseCount('article_references', 0, 'restore');
            $this->assertDatabaseHas('redactions', [
                'target_type' => \App\Models\ArticleRevision::class,
                'target_id' => 99,
                'field' => 'references',
            ], 'restore');
        } finally {
            DB::purge('restore');
            File::delete($databasePath);
        }
    }

    private function createRestoreCaseSchema(): void
    {
        $schema = Schema::connection('restore');
        $schema->create('users', function ($table): void {
            $table->id();
            $table->string('username');
        });
        $schema->create('consultation_cases', function ($table): void {
            $table->id();
            $table->string('subject')->nullable();
            $table->text('question')->nullable();
            $table->text('context')->nullable();
            $table->unsignedBigInteger('assignee_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('answer_version')->default(0);
            $table->string('redaction_key')->nullable();
            $table->unsignedBigInteger('redacted_by')->nullable();
            $table->timestamp('redacted_at')->nullable();
        });
        $schema->create('case_messages', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
        });
        $schema->create('case_answer_revisions', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
        });
        $schema->create('case_answer_references', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('case_answer_revision_id');
        });
        $schema->create('attachments', function ($table): void {
            $table->id();
            $table->string('attachable_type');
            $table->unsignedBigInteger('attachable_id');
            $table->string('disk');
            $table->string('path');
        });
        $schema->create('case_notifications', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
        });
        $schema->create('case_assignment_events', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
        });
        $schema->create('consultation_case_question_types', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
        });
        $schema->create('keyword_taggables', function ($table): void {
            $table->unsignedBigInteger('keyword_tag_id');
            $table->string('taggable_type');
            $table->unsignedBigInteger('taggable_id');
        });
        $schema->create('case_answer_histories', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
            $table->unsignedBigInteger('answer_revision_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('username');
            $table->string('action');
            $table->string('subject')->nullable();
            $table->timestamp('occurred_at');
        });
        $schema->create('case_deletion_files', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
            $table->string('disk');
            $table->string('path');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        $schema->create('redactions', function ($table): void {
            $table->id();
            $table->string('target_type');
            $table->unsignedBigInteger('target_id');
            $table->string('target_key');
            $table->string('field');
            $table->unsignedBigInteger('redacted_by')->nullable();
            $table->timestamp('redacted_at');
        });
    }

    private function createRestoreNewsSchema(): void
    {
        $schema = Schema::connection('restore');
        $schema->create('users', function ($table): void {
            $table->id();
            $table->string('username');
        });
        $schema->create('news', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('author_id');
            $table->unsignedInteger('revision_version')->default(0);
            $table->unsignedBigInteger('published_revision_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('redaction_key')->nullable();
            $table->unsignedBigInteger('redacted_by')->nullable();
            $table->timestamp('redacted_at')->nullable();
        });
        $schema->create('news_revisions', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('news_id');
            $table->unsignedInteger('version');
            $table->string('title');
            $table->text('body_markdown');
        });
        $schema->create('attachments', function ($table): void {
            $table->id();
            $table->string('attachable_type');
            $table->unsignedBigInteger('attachable_id');
            $table->string('disk');
            $table->string('path');
        });
        $schema->create('news_histories', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('news_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('username');
            $table->string('action');
            $table->string('title')->nullable();
            $table->timestamp('occurred_at');
        });
        $schema->create('news_deletion_files', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('news_id');
            $table->string('disk');
            $table->string('path');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        $schema->create('redactions', function ($table): void {
            $table->id();
            $table->string('target_type');
            $table->unsignedBigInteger('target_id');
            $table->string('target_key');
            $table->string('field');
            $table->unsignedBigInteger('redacted_by')->nullable();
            $table->timestamp('redacted_at');
        });
    }
}
