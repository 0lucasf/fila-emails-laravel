<?php

namespace App\Http\Controllers;

use App\Http\Requests\CadastroRequest;
use App\Jobs\EnviarEmailBoasVindas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CadastroController extends Controller
{
    public function create(): View
    {
        return view('cadastro');
    }

    public function store(CadastroRequest $request): RedirectResponse
    {
        $dados = $request->validated();

        try {
            $usuario = User::create([
                'name' => $dados['name'],
                'email' => $dados['email'],
                'password' => Hash::make($dados['password']),
            ]);
        } catch (QueryException $e) {
            // Dois cadastros simultâneos com o mesmo e-mail passam os
            // dois na validação; o índice único barra o segundo. Quem
            // perde a corrida recebe a mensagem de e-mail já cadastrado,
            // não um erro 500. Outro erro de banco não é disfarçado.
            if (! in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                throw $e;
            }

            throw ValidationException::withMessages([
                'email' => 'Este e-mail já está cadastrado.',
            ]);
        }

        // O e-mail não sai aqui. Só entra um job na fila "emails" e a
        // resposta volta na hora; quem envia é o worker (queue:work).
        EnviarEmailBoasVindas::dispatch($usuario->id);

        return redirect()
            ->route('cadastro')
            ->with('sucesso', 'Cadastro feito. O e-mail de boas-vindas entrou na fila e será enviado em instantes.');
    }
}
