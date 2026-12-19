<?php

namespace App\Console\Commands;

use App\Services\AutoExitAtWorkEndService;
use Illuminate\Console\Command;

class AutoExitAttendanceCommand extends Command
{
    protected $signature = 'attendance:auto-exit';

    protected $description = 'Ish vaqti tugagan ochiq davomatlarni avtomatik chiqish qiladi';

    public function handle(AutoExitAtWorkEndService $service): int
    {
        $closed = $service->closeDueOpenSessions();
        $this->info('Avtomatik chiqish: '.$closed);

        return self::SUCCESS;
    }
}
