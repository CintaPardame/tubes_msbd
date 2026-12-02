<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseBackup extends Model
{
    protected $table = 'database_backups';

    protected $fillable = [
        'filename',
        'file_path',
        'size_bytes',
        'tables_count',
        'rows_count',
        'backup_type',
        'notes',
        'created_by',
        'restored_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'tables_count' => 'integer',
            'rows_count' => 'integer',
            'restored_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
