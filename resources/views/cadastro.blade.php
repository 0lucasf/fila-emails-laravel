<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro — Fila de E-mails</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="caixa">
    <h1>Criar conta</h1>
    <p class="resumo">
        Ao cadastrar, a resposta volta na hora. O e-mail de boas-vindas
        entra numa fila e é enviado depois, por um worker separado —
        o cadastro não fica esperando o servidor de e-mail responder.
    </p>

    @if (session('sucesso'))
        <p class="sucesso" role="status">{{ session('sucesso') }}</p>
    @endif

    <form method="post" action="{{ route('cadastro.store') }}">
        @csrf

        <label for="name">Nome</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}"
               autocomplete="name" maxlength="120" required>
        @error('name') <p class="erro">{{ $message }}</p> @enderror

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               autocomplete="email" maxlength="255" required>
        @error('email') <p class="erro">{{ $message }}</p> @enderror

        <label for="password">Senha</label>
        <input id="password" name="password" type="password"
               autocomplete="new-password" minlength="8" maxlength="255" required>
        <p class="dica">Pelo menos 8 caracteres.</p>
        @error('password') <p class="erro">{{ $message }}</p> @enderror

        <button type="submit">Cadastrar</button>
    </form>
</main>
</body>
</html>
