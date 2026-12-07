<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateOwner extends Command
{
    protected $signature = 'app:create-owner';

    protected $description = 'Create the initial owner account securely';

    public function handle(): int
    {
        if (User::query()->where('role', UserRole::Owner->value)->exists()) {
            $this->error('Akun owner sudah tersedia.');

            return self::FAILURE;
        }

        $input = [
            'name' => $this->ask('Nama pemilik'),
            'email' => Str::lower(trim((string) $this->ask('Alamat email'))),
            'password' => $this->secret('Kata sandi (minimal 12 karakter)'),
            'password_confirmation' => $this->secret('Konfirmasi kata sandi'),
        ];

        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
            ],
        ])->validate();

        $owner = new User;
        $owner->name = $validated['name'];
        $owner->email = $validated['email'];
        $owner->password = $validated['password'];
        $owner->email_verified_at = Carbon::now();
        $owner->role = UserRole::Owner;
        $owner->save();

        $this->info('Akun owner berhasil dibuat.');

        return self::SUCCESS;
    }
}
