<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Bem-vindo(a)</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <h1 style="font-size: 20px;">Olá, {{ $usuario->name }}!</h1>
    <p>Seu cadastro foi feito com o e-mail {{ $usuario->email }}.</p>
    <p>
        Este e-mail não foi enviado durante o cadastro: ele entrou numa
        fila e foi processado depois, por um worker. É assim que o
        cadastro responde rápido mesmo se o servidor de e-mail demorar.
    </p>
    <p>Se não foi você que se cadastrou, pode ignorar esta mensagem.</p>
</body>
</html>
