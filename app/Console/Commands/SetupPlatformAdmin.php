<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SetupPlatformAdmin extends Command
{
    protected $signature = 'admin:setup';

    protected $description = 'Create a platform super admin without modifying existing users or business memberships';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        if (app()->isProduction() && (! config('launch.super_admin_require_2fa') || config('auth_otp.temporary_enabled'))) {
            $this->error('Set SUPER_ADMIN_REQUIRE_2FA=true and TEMPORARY_LOGIN_OTP_ENABLED=false, then refresh the configuration cache.');

            return self::FAILURE;
        }

        $this->line('Environment: '.app()->environment().' | '.config('app.url'));
        $email = Str::lower(trim((string) $this->ask('Admin email')));
        if (strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $existing = User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing) {
            if (! $existing->trashed() && $existing->platform_role === 'super_admin' && $existing->status === 'active') {
                $this->info('This admin is already active. The password and two-factor settings are unchanged.');
                $this->line(route('platform-admin.login'));

                return self::SUCCESS;
            }

            $this->error('This email belongs to an existing account. Use a separate admin email.');

            return self::FAILURE;
        }

        if (! $this->confirm("Create a super admin with full platform access for {$email}?")) {
            return self::FAILURE;
        }

        $password = (string) $this->secret('New password (16+ characters, maximum 72 bytes)', false);
        if (mb_strlen($password) < 16 || strlen($password) > 72 || trim($password) !== $password) {
            $this->error('Use at least 16 characters, at most 72 bytes and no leading or trailing spaces.');

            return self::FAILURE;
        }
        if (! hash_equals($password, (string) $this->secret('Confirm password', false))) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Platform Admin',
            'email' => $email,
            'password' => $password,
            'platform_role' => 'super_admin',
            'status' => 'active',
            'onboarding_completed_at' => now(),
        ]);

        $this->info('Platform admin created. Sign in and set up your authenticator.');
        $this->line(route('platform-admin.login'));

        return self::SUCCESS;
    }
}
