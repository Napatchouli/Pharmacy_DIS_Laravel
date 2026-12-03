<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class InstallAdmin extends Command
{
    protected $signature = 'dis:install-admin
        {--username=Admin : Initial administrator username}
        {--password= : Initial administrator password}
        {--display-name=DIS Admin : Display name}
        {--organization= : Hospital or organisation name}';

    protected $description = 'Create or update the initial DIS administrator without logging the password';

    public function handle(): int
    {
        $username = trim((string) $this->option('username'));
        $password = (string) ($this->option('password') ?: $this->secret('Initial admin password'));
        $confirmation = (string) ($this->option('password') ?: $this->secret('Confirm initial admin password'));

        if ($username === '' || strlen($password) < 12 || ! hash_equals($password, $confirmation)) {
            $this->error('Username is required; the password must be at least 12 characters and match its confirmation.');

            return self::FAILURE;
        }

        $admin = User::query()->firstOrNew(['username' => $username]);
        $admin->fill([
            'display_name' => $this->option('display-name'),
            'organization' => $this->option('organization'),
            'password' => $password,
            'roles' => ['requester', 'admin'],
            'is_active' => true,
            'must_change_password' => true,
            'session_version' => $admin->session_version ?? 0,
        ]);
        $admin->save();

        $this->info("Admin account '{$username}' is ready. The first login must change its password.");

        return self::SUCCESS;
    }
}
