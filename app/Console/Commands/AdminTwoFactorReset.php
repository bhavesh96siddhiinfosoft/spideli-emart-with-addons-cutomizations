<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\ActivityLog;
use App\Support\TwoFactor;
use Illuminate\Console\Command;

/**
 * F83: for an admin who lost both their phone and their backup codes and cannot be reset from Admin users (the main
 * admin, id 1, is not listed there): turns their two-step sign-in off, on the server.
 *   php artisan admin:two-factor-reset admin@example.com
 */
class AdminTwoFactorReset extends Command
{
    protected $signature = 'admin:two-factor-reset {email : the admin\'s sign-in e-mail}';
    protected $description = 'Turn off the two-step sign-in (Google Authenticator) of one admin user';

    public function handle()
    {
        $user = User::where('email', (string)$this->argument('email'))->first();
        if (!$user) {
            $this->error('No admin user with this e-mail.');
            return 1;
        }
        if (!TwoFactor::enabled($user)) {
            $this->info('Two-step sign-in is already off for this admin.');
            return 0;
        }
        TwoFactor::disable($user);
        ActivityLog::record('update', ['collection' => 'users', 'doc_id' => (string)$user->id, 'page' => 'artisan admin:two-factor-reset',
            'fields' => ['two_step' => 'reset on the server']], null);
        $this->info('Two-step sign-in turned off for ' . $user->email . '. They can turn it on again from My profile.');
        return 0;
    }
}
