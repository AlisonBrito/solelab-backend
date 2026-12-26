<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Faz o "composer run dev" rodar também as tarefas agendadas.
        DevCommands::artisan('schedule:work', 'scheduler');

        // Freia quem tenta adivinhar senhas. As duas regras valem juntas.
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            $tooManyAttempts = fn (Request $request, array $headers) => response()->json([
                'message' => 'Muitas tentativas de login. Aguarde um minuto e tente de novo.',
            ], 429, $headers);

            return [
                // Muitas senhas para a mesma conta
                Limit::perMinute(5)->by("conta:{$email}|{$request->ip()}")->response($tooManyAttempts),
                // Muitas contas a partir do mesmo lugar
                Limit::perMinute(30)->by("ip:{$request->ip()}")->response($tooManyAttempts),
            ];
        });
    }
}
