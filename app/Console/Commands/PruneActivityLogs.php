<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class PruneActivityLogs extends Command
{
    protected $signature = 'activity:prune {--days=180 : Simpan log selama N hari terakhir}';

    protected $description = 'Hapus riwayat aktivitas yang sudah lama.';

    public function handle(): int
    {
        $days = max(7, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $total = 0;

        do {
            $deleted = ActivityLog::query()->where('created_at', '<', $cutoff)->limit(5000)->delete();
            $total += $deleted;
        } while ($deleted > 0);

        $this->info("{$total} riwayat aktivitas lebih lama dari {$days} hari dihapus.");

        return self::SUCCESS;
    }
}
