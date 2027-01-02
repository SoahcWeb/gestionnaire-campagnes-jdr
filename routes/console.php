<?php

use App\Models\AiCall;
use App\Models\User;
use App\Services\AiCredits;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

Artisan::command('ai:reconcile {id?} {--decision= : keep ou refund, après vérification}', function (AiCredits $credits) {
    $id = $this->argument('id');
    $decision = $this->option('decision');
    if ($id === null && $decision === null) {
        $this->info("Réservations sans envoi restituées : {$credits->releaseUnsent()}.");

        return 0;
    }
    if (! is_string($id) || ! ctype_digit($id) || ! in_array($decision, ['keep', 'refund'], true)) {
        $this->error('Indiquez un identifiant et --decision=keep ou --decision=refund.');

        return 1;
    }
    $call = AiCall::query()->find($id);
    if ($call === null || ! $this->input->isInteractive()
        || ! $this->confirm('Avez-vous vérifié le résultat fournisseur et confirmé que le processus interrompu ne peut plus reprendre ?')) {
        return 1;
    }
    if (! $credits->reconcileDispatched($call, $decision === 'refund')) {
        $this->error('Réservation déjà traitée, récente ou sans envoi.');

        return 1;
    }
    $this->info('Réservation réconciliée.');

    return 0;
})->purpose('Réconcilier les réservations IA interrompues sans rejouer les appels');

Schedule::command('ai:reconcile')->everyFiveMinutes()->withoutOverlapping();
