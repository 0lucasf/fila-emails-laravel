<?php

namespace App\Jobs;

use App\Mail\BoasVindas;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnviarEmailBoasVindas implements ShouldQueue
{
    use Queueable;

    /** Tentativas antes de o job cair em failed_jobs. */
    public int $tries = 3;

    /** Segundos de espera entre uma tentativa e outra. */
    public array $backoff = [10, 60, 300];

    /**
     * Guarda só o id, não o model inteiro. Assim, se a conta for
     * apagada antes de o worker rodar, o job percebe e encerra
     * sem erro em vez de tentar mandar e-mail para ninguém.
     */
    public function __construct(public int $usuarioId)
    {
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        $usuario = User::find($this->usuarioId);

        if ($usuario === null) {
            Log::warning('E-mail de boas-vindas ignorado: usuário não existe mais.', [
                'usuario_id' => $this->usuarioId,
            ]);

            return;
        }

        Mail::to($usuario)->send(new BoasVindas($usuario));
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Falhou o envio do e-mail de boas-vindas.', [
            'usuario_id' => $this->usuarioId,
            'erro' => $exception?->getMessage(),
        ]);
    }
}
