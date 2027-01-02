<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:promote {email}', function () {
    $email = $this->argument('email');
    if (! is_string($email) || trim($email) === '') {
        $this->error('Indiquez l’adresse e-mail du compte.');

        return 1;
    }

    $user = User::query()->where('email', strtolower(trim($email)))->first();
    if ($user === null) {
        $this->error('Aucun compte ne correspond à cette adresse.');

        return 1;
    }
    if ($user->is_admin) {
        $this->info('Ce compte est déjà administrateur.');

        return 0;
    }
    if (! $this->input->isInteractive() || ! $this->confirm("Donner les droits d’administration à {$user->email} ?")) {
        return 1;
    }

    $user->forceFill(['is_admin' => true])->save();
    $this->info('Droits d’administration accordés.');

    return 0;
})->purpose('Accorder les droits d’administration à un compte existant depuis la console serveur');
