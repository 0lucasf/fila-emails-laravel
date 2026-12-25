<?php

namespace App\Http\Controllers;

use App\Http\Requests\CadastroRequest;
use App\Jobs\EnviarEmailBoasVindas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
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

        $usuario = User::create([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => Hash::make($dados['password']),
        ]);

        // O e-mail não sai aqui. Só entra um job na fila "emails" e a
        // resposta volta na hora; quem envia é o worker (queue:work).
        EnviarEmailBoasVindas::dispatch($usuario->id);

        return redirect()
            ->route('cadastro')
            ->with('sucesso', 'Cadastro feito. O e-mail de boas-vindas entrou na fila e será enviado em instantes.');
    }
}
