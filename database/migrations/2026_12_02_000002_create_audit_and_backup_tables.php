<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('database_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 100)->index();
            $table->unsignedBigInteger('record_id')->nullable()->index();
            $table->string('action', 20)->index(); // INSERT, UPDATE, DELETE
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('database_backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->unique();
            $table->string('file_path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('tables_count')->default(0);
            $table->unsignedInteger('rows_count')->default(0);
            $table->string('backup_type', 40)->default('manual_snapshot'); // manual_snapshot, auto_seed, pre_restore
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();
        });

        Schema::table('supply_offers', function (Blueprint $table) {
            if (!Schema::hasColumn('supply_offers', 'supply_id')) {
                $table->foreignId('supply_id')
                    ->nullable()
                    ->after('origin_id')
                    ->constrained('supplies')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('supply_offers', 'offered_price_per_kg')) {
                $table->decimal('offered_price_per_kg', 12, 2)
                    ->default(85000)
                    ->after('quantity_kg');
            }
        });
    }

    public function down(): void
    {
        Schema::table('supply_offers', function (Blueprint $table) {
            if (Schema::hasColumn('supply_offers', 'supply_id')) {
                $table->dropForeign(['supply_id']);
                $table->dropColumn('supply_id');
            }
            if (Schema::hasColumn('supply_offers', 'offered_price_per_kg')) {
                $table->dropColumn('offered_price_per_kg');
            }
        });

        Schema::dropIfExists('database_backups');
        Schema::dropIfExists('database_audit_logs');
    }
};
