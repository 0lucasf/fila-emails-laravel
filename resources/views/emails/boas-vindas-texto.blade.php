Olá, {{ $usuario->name }}!

Seu cadastro foi feito com o e-mail {{ $usuario->email }}.

Este e-mail não foi enviado durante o cadastro: ele entrou numa fila e foi
processado depois, por um worker. É assim que o cadastro responde rápido
mesmo se o servidor de e-mail demorar.

Se não foi você que se cadastrou, pode ignorar esta mensagem.
