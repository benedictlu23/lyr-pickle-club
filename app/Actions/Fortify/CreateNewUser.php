<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        Validator::make($input, [
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'phone_number' => ['nullable', 'string', 'max:20', Rule::unique(User::class)],
            'password'     => ['required', 'string', Password::default(), 'confirmed'],
        ])->validate();

        $phone = ! empty($input['phone_number']) ? preg_replace('/[^0-9+]/', '', (string) $input['phone_number']) : null;

        return User::create([
            'name'         => $input['name'],
            'email'        => $input['email'],
            'phone_number' => $phone,
            'password'     => Hash::make($input['password']),
        ]);
    }
}
