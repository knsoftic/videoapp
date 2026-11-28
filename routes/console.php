<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/*
 * php artisan scrollix:admin someone@example.com           -> make an existing user admin
 * php artisan scrollix:admin admin@site.com --password=...  -> create the admin user if missing
 *   (password can also come from the ADMIN_PASSWORD environment variable)
 * php artisan scrollix:admin --check                        -> exit 0 if an admin exists
 */
Artisan::command('scrollix:admin {login? : Email or username} {--password=} {--name=Admin} {--check}', function () {
    if ($this->option('check')) {
        return User::where('is_admin', true)->exists() ? 0 : 1;
    }

    $login = trim((string) $this->argument('login'));
    if ($login === '') {
        $this->error('Give an email or username.');

        return 1;
    }

    $user = User::where('email', $login)->orWhere('username', strtolower(ltrim($login, '@')))->first();

    if (! $user) {
        $password = (string) ($this->option('password') ?: getenv('ADMIN_PASSWORD'));
        if (! filter_var($login, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $this->error('User not found. To create a new admin give an email and a password of 6+ characters.');

            return 1;
        }
        $base = substr(Str::slug(Str::before($login, '@'), '_') ?: 'admin', 0, 24);
        $username = $base;
        for ($i = 1; User::where('username', $username)->exists(); $i++) {
            $username = $base.$i;
        }
        $user = User::create(['name' => $this->option('name'), 'username' => $username, 'email' => $login, 'password' => $password]);
        $this->info("Created user @$username.");
    }

    $user->forceFill(['is_admin' => true, 'is_banned' => false])->save();
    $this->info("@{$user->username} is now an admin. Open /admin after logging in.");

    return 0;
})->purpose('Make a user an admin (or create an admin user)');
