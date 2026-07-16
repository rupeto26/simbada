<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;

class BackupController extends Controller
{
    public function download()
    {
        $databasePath = database_path('database.sqlite');

        abort_unless(file_exists($databasePath), 404, 'Database SQLite tidak ditemukan.');

        AuditLog::record('backup.download', 'Admin mengunduh backup SQLite.');

        return response()->download($databasePath, 'simba-backup-'.now()->format('Ymd-His').'.sqlite');
    }
}
