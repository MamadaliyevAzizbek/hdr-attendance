<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetAdminCommand extends Command
{
    protected $signature = 'app:reset-admin
                            {--login=admin : Login (email maydoniga yoziladi)}
                            {--password=admin123 : Yangi parol}';

    protected $description = 'Admin login/parolni yaratadi yoki qayta o‘rnatadi';

    public function handle(): int
    {
        $login = trim((string) $this->option('login'));
        $password = (string) $this->option('password');

        if ($login === '' || $password === '') {
            $this->error('Login va parol bo‘sh bo‘lmasligi kerak.');

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $login],
            [
                'name' => 'Administrator',
                'password' => $password,
            ]
        );

        $this->info('Admin tayyor.');
        $this->line('Login: '.$user->email);
        $this->line('Parol: '.$password);

        return self::SUCCESS;
    }
}
