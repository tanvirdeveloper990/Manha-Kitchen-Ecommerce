<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rules\Password;

Artisan::command('admin:create {email} {--name=Store Owner}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Enter a valid email.');

        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error('This email already exists.');

        return 1;
    }
    $password = $this->secret('Password (8+ characters, uppercase, lowercase and number)');
    $validator = validator(['password' => $password], ['password' => ['required', Password::min(8)->mixedCase()->numbers()]]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    $user = new User;
    $user->forceFill(['name' => $this->option('name'), 'email' => $email, 'password' => $password, 'is_admin' => true, 'is_super_admin' => true])->save();
    $this->info('Store owner created: '.$email);
})->purpose('Create a store owner securely');
