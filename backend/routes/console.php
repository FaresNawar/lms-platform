<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// Usage: php artisan app:make-instructor dr.ali@example.com
// The person must sign up in the app first; this only changes their role.
Artisan::command('app:make-instructor {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No user with the email {$email}. They need to sign up first.");

        return 1;
    }

    $user->forceFill(['role' => 'instructor'])->save();
    $this->info("{$user->name} is now an instructor.");

    return 0;
})->purpose('Give an existing user the instructor role');
