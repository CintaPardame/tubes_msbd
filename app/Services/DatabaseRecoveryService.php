<?php

namespace App\Services;

use App\Models\DatabaseAuditLog;
use App\Models\DatabaseBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

class DatabaseRecoveryService
{
    /**
     * Urutan topologi Foreign Key (induk -> anak) agar backup & restore konsisten
     * tanpa memicu TRUNCATE CASCADE ke tabel database_backups / database_audit_logs.
     */
    private const TABLES_IN_ORDER = [
        'company_profiles',
        'origins',
        'categories',
        'users',
        'products',
        'promotions',
        'supplies',
        'supply_batches',
        'supply_offers',
        'roasting_batches',
        'orders',
        'order_items',
        'daily_cashier_summaries',
    ];

    public function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Membuat file Backup SQL (.sql) & snapshot terstruktur (.json) dari seluruh tabel bisnis.
     */
    public function createBackup(?int $userId = null, string $type = 'manual_snapshot', ?string $notes = null): DatabaseBackup
    {
        $timestamp = now()->format('Ymd_His') . '_' . substr(uniqid(), -4);
        $baseName = "c3_backup_{$type}_{$timestamp}";
        $sqlFilename = "{$baseName}.sql";
        $jsonFilename = "{$baseName}.json";

        $dir = $this->backupDirectory();
        $sqlFullPath = $dir . DIRECTORY_SEPARATOR . $sqlFilename;
        $jsonFullPath = $dir . DIRECTORY_SEPARATOR . $jsonFilename;

        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'database' => config('database.connections.pgsql.database'),
            'backup_type' => $type,
            'tables' => [],
        ];

        $sqlLines = [
            '-- ============================================================================',
            '-- Circle Concordia Coffee (C3) - PostgreSQL Database Recovery Dump',
            '-- Generated at: ' . now()->toDateTimeString(),
            '-- Backup Type : ' . $type,
            '-- ============================================================================',
            'BEGIN;',
            "SET LOCAL app.bypass_stock_trigger = 'on';",
            "SET LOCAL app.bypass_audit_trigger = 'on';",
            '',
            '-- Hapus baris dari tabel anak ke tabel induk agar tabel sistem/backup tetap aman',
        ];

        foreach (array_reverse(self::TABLES_IN_ORDER) as $delTable) {
            $sqlLines[] = "DELETE FROM \"{$delTable}\";";
        }
        $sqlLines[] = '';

        $totalRows = 0;
        $pdo = DB::connection()->getPdo();

        foreach (self::TABLES_IN_ORDER as $table) {
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
            $snapshot['tables'][$table] = $rows;
            $totalRows += count($rows);

            if (empty($rows)) {
                continue;
            }

            $sqlLines[] = "-- Data tabel: {$table} (" . count($rows) . ' baris)';
            foreach ($rows as $row) {
                $columns = array_map(fn ($col) => '"' . $col . '"', array_keys($row));
                $values = array_map(function ($val) use ($pdo) {
                    if ($val === null) {
                        return 'NULL';
                    }
                    if (is_bool($val)) {
                        return $val ? 'TRUE' : 'FALSE';
                    }
                    if (is_int($val) || is_float($val)) {
                        return (string) $val;
                    }
                    return $pdo->quote((string) $val);
                }, array_values($row));

                $sqlLines[] = sprintf(
                    'INSERT INTO "%s" (%s) VALUES (%s);',
                    $table,
                    implode(', ', $columns),
                    implode(', ', $values)
                );
            }

            $sqlLines[] = "SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), (SELECT COUNT(*) > 0 FROM \"{$table}\"));";
            $sqlLines[] = '';
        }

        $sqlLines[] = 'COMMIT;';

        $sqlContent = implode(PHP_EOL, $sqlLines);
        File::put($sqlFullPath, $sqlContent);
        File::put($jsonFullPath, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return DatabaseBackup::create([
            'filename' => $sqlFilename,
            'file_path' => 'backups/' . $sqlFilename,
            'size_bytes' => strlen($sqlContent),
            'tables_count' => count(self::TABLES_IN_ORDER),
            'rows_count' => $totalRows,
            'backup_type' => $type,
            'notes' => $notes ?? 'Backup penuh 13 tabel bisnis Circle Concordia Coffee',
            'created_by' => $userId,
        ]);
    }

    /**
     * Memulihkan (Restore) database dari titik backup secara atomik menggunakan DB Transaction.
     */
    public function restoreBackup(DatabaseBackup $backup, ?int $actorId = null): array
    {
        $sqlPath = storage_path('app/' . $backup->file_path);
        $jsonPath = preg_replace('/\.sql$/', '.json', $sqlPath);

        if (!File::exists($jsonPath) && !File::exists($sqlPath)) {
            throw new RuntimeException("File backup {$backup->filename} tidak ditemukan di storage.");
        }

        DB::beginTransaction();
        try {
            DB::statement("SET LOCAL app.bypass_stock_trigger = 'on'");
            DB::statement("SET LOCAL app.bypass_audit_trigger = 'on'");
            DB::statement('SAVEPOINT sp_before_database_restore');

            // Simpan referensi aktor pada tabel backup & audit log sebelum users di-refresh
            $backupCreators = DB::table('database_backups')
                ->whereNotNull('created_by')
                ->pluck('created_by', 'id')
                ->all();
            $auditActors = DB::table('database_audit_logs')
                ->whereNotNull('actor_user_id')
                ->pluck('actor_user_id', 'id')
                ->all();

            $restoredRows = 0;

            if (File::exists($jsonPath)) {
                $payload = json_decode(File::get($jsonPath), true, 512, JSON_THROW_ON_ERROR);
                $tablesData = $payload['tables'] ?? [];

                // Hapus dari tabel anak ke induk (menghindari TRUNCATE CASCADE ke database_backups)
                foreach (array_reverse(self::TABLES_IN_ORDER) as $delTable) {
                    DB::table($delTable)->delete();
                }

                foreach (self::TABLES_IN_ORDER as $table) {
                    $rows = $tablesData[$table] ?? [];
                    if (!empty($rows)) {
                        foreach (array_chunk($rows, 100) as $chunk) {
                            DB::table($table)->insert($chunk);
                        }
                        $restoredRows += count($rows);
                    }

                    DB::statement(
                        "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), (SELECT COUNT(*) > 0 FROM \"{$table}\"))",
                        [$table]
                    );
                }
            } else {
                $rawSql = File::get($sqlPath);
                $cleanSql = preg_replace('/^\s*(BEGIN|COMMIT);\s*$/mi', '', $rawSql);
                DB::unprepared($cleanSql);
                $restoredRows = $backup->rows_count;
            }

            // Pulihkan kembali relasi user pada metadata backup & audit log jika user ID masih ada
            $restoredUserIds = DB::table('users')->pluck('id')->flip()->all();
            foreach ($backupCreators as $bkId => $creatorId) {
                if (isset($restoredUserIds[$creatorId])) {
                    DB::table('database_backups')->where('id', $bkId)->update(['created_by' => $creatorId]);
                }
            }
            foreach ($auditActors as $logId => $actId) {
                if (isset($restoredUserIds[$actId])) {
                    DB::table('database_audit_logs')->where('id', $logId)->update(['actor_user_id' => $actId]);
                }
            }

            $validActorId = ($actorId && isset($restoredUserIds[$actorId])) ? $actorId : null;

            DB::table('database_backups')->where('id', $backup->id)->update([
                'restored_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('database_audit_logs')->insert([
                'table_name' => 'SYSTEM_RECOVERY',
                'record_id' => $backup->id,
                'action' => 'RESTORE',
                'old_values' => null,
                'new_values' => json_encode([
                    'backup_file' => $backup->filename,
                    'restored_rows' => $restoredRows,
                ]),
                'actor_user_id' => $validActorId,
                'created_at' => now(),
            ]);

            DB::commit();

            return [
                'filename' => $backup->filename,
                'restored_rows' => $restoredRows,
                'tables_count' => count(self::TABLES_IN_ORDER),
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Point-in-time Row Recovery: mengembalikan 1 baris data dari old_values pada Audit Log.
     */
    public function recoverRowFromAuditLog(DatabaseAuditLog $log, ?int $actorId = null): string
    {
        $allowedTables = ['products', 'orders', 'supplies', 'roasting_batches'];
        if (!in_array($log->table_name, $allowedTables, true)) {
            throw new RuntimeException("Tabel {$log->table_name} tidak mendukung pemulihan baris individual.");
        }

        if (empty($log->old_values) || !is_array($log->old_values)) {
            throw new RuntimeException('Log ini tidak memiliki snapshot nilai lama (old_values) untuk dipulihkan.');
        }

        DB::beginTransaction();
        try {
            if ($actorId) {
                DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $actorId]);
            }
            DB::statement("SET LOCAL app.bypass_stock_trigger = 'on'");

            $oldRow = $log->old_values;
            $id = $oldRow['id'] ?? $log->record_id;

            $exists = DB::table($log->table_name)->where('id', $id)->exists();
            if ($exists) {
                $updateData = $oldRow;
                unset($updateData['id']);
                DB::table($log->table_name)->where('id', $id)->update($updateData);
                $msg = "Baris #{$id} pada tabel {$log->table_name} berhasil dikembalikan ke kondisi sebelum {$log->action}.";
            } else {
                DB::table($log->table_name)->insert($oldRow);
                $msg = "Baris #{$id} yang terhapus pada tabel {$log->table_name} berhasil dipulihkan kembali.";
            }

            DB::commit();
            return $msg;
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
