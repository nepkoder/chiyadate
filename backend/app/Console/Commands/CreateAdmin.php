<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('chiya:admin')]
#[Description('Create an admin, or set a new password for an existing one')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'email' => mb_strtolower(trim((string) $this->ask('Email'))),
            'name' => $this->ask('Name', 'Admin'),
            'password' => $this->secret('Password (at least 10 characters)'),
        ];
        $check = Validator::make($data, [
            'email' => ['required', 'email'], 'name' => ['required', 'max:60'], 'password' => ['required', 'string', 'min:10'],
        ]);
        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = Admin::query()->updateOrCreate(['email' => $data['email']], $data);
        $this->info($admin->wasRecentlyCreated ? 'Admin created.' : 'Admin updated.');

        return self::SUCCESS;
    }
}
