<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'edelweis:admin {email} {--name=Admin Edelweis}';

    protected $description = 'Create an Edelweis administrator account';

    public function handle(): int
    {
        $input = [
            'email' => $this->argument('email'),
            'name' => $this->option('name'),
            'password' => $this->secret('Kata sandi admin'),
        ];

        $validator = Validator::make($input, [
            'email' => 'required|email|max:255|unique:users,email',
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:12|max:72',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->is_admin = true;
        $user->save();
        $this->info('Akun admin dibuat.');

        return self::SUCCESS;
    }
}
