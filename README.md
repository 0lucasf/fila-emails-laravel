# Fila de E-mails — cadastro que não espera o e-mail

[![CI](https://github.com/0lucasf/fila-emails-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/0lucasf/fila-emails-laravel/actions/workflows/ci.yml)

Cadastro simples em Laravel (nome, e-mail e senha) com um detalhe que faz
diferença: o e-mail de boas-vindas **não** é enviado durante o cadastro.

![Tela de cadastro](docs/screenshot.png)

*Captura real da tela de cadastro rodando localmente.*

## O problema

Se o cadastro manda o e-mail na hora, a pessoa fica esperando o servidor
de e-mail responder. Se o SMTP estiver lento ou fora do ar, o cadastro
demora ou quebra — mesmo com os dados certos.

## Como a fila resolve

1. A pessoa se cadastra e a resposta volta na hora, com a mensagem de sucesso.
2. Junto, um job (`EnviarEmailBoasVindas`) entra na fila `emails`, gravado
   na tabela `jobs` do banco (driver `database`).
3. Um processo separado, o worker (`php artisan queue:work`), pega o job
   da fila e envia o e-mail de boas-vindas.

Se o envio falhar, o job tenta de novo: são 3 tentativas, esperando
10s, 60s e 300s entre elas. Se falhar de vez, cai em `failed_jobs` e o
erro fica registrado no log. Se a conta for apagada antes de o worker
rodar, o job percebe, registra no log e encerra sem enviar nada.

## Tecnologias

- PHP 8.3
- Laravel 13 (Blade, sem build de front — CSS próprio em `public/css/app.css`)
- SQLite (usuários e fila no mesmo banco local)
- Fila com driver `database` + worker do Artisan
- PHPUnit para os testes

## Como rodar

Pré-requisitos: PHP 8.3+ e Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Suba o site em um terminal:

```bash
php artisan serve
```

E o worker em **outro terminal** (sem ele, os e-mails ficam parados na fila):

```bash
php artisan queue:work --queue=emails
```

Abra http://localhost:8000/cadastro, faça um cadastro e veja o worker
processar o job no segundo terminal.

Por padrão o `MAIL_MAILER` é `log`: nenhum e-mail sai de verdade, a
mensagem inteira é gravada em `storage/logs/laravel.log`. É o jeito de
testar localmente sem servidor de e-mail.

## Enviar de verdade (SMTP)

No `.env` (nunca versione esse arquivo com a senha):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.seu-provedor.com
MAIL_PORT=587
MAIL_USERNAME=seu-usuario
MAIL_PASSWORD=sua-senha
MAIL_FROM_ADDRESS="nao-responda@seudominio.com"
MAIL_FROM_NAME="Fila de E-mails"
```

Depois de mudar o `.env`, reinicie o worker para ele pegar a configuração nova.

## Testes

```bash
php artisan test
```

São 11 testes (43 asserções), também rodados no CI do GitHub Actions a
cada push, junto com o `composer audit --locked` das dependências.

Os testes cobrem: cadastro cria o usuário e despacha o job na fila
`emails` sem enviar e-mail na requisição, senha guardada com hash,
e-mail duplicado rejeitado (inclusive com caixa diferente), validação
em português, job enviando o mailable certo para a pessoa certa e job
de usuário apagado encerrando sem erro.

## Arquitetura e modelagem

- `app/Http/Controllers/CadastroController.php` — valida nome, e-mail e
  senha, cria o usuário com senha em hash e despacha o job; a resposta não
  espera o envio.
- `app/Jobs/EnviarEmailBoasVindas.php` — job da fila `emails`, com 3
  tentativas e espera de 10s, 60s e 300s entre elas. Se o usuário tiver
  sido apagado antes de o worker rodar, registra no log e encerra sem
  enviar.
- `app/Mail/BoasVindas.php` — o mailable (assunto e views do e-mail).
- Tabelas: `users` (cadastro), `jobs` (fila com driver `database`) e
  `failed_jobs` (jobs que falharam de vez, com o erro registrado).

Fluxo resumido: `POST /cadastro` → usuário criado + job gravado em `jobs`
→ resposta imediata → worker (`queue:work --queue=emails`) pega o job →
e-mail enviado (ou gravado no log, com o mailer padrão).

## Variáveis de ambiente

| Variável | Para quê |
|---|---|
| `APP_KEY` | Chave da aplicação Laravel (`php artisan key:generate`) |
| `DB_CONNECTION` | `sqlite` por padrão (usuários e fila no mesmo banco) |
| `QUEUE_CONNECTION` | `database` — é o que faz a fila morar na tabela `jobs` |
| `MAIL_MAILER` | `log` por padrão (nada sai de verdade); `smtp` para enviar |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Servidor SMTP, só quando `MAIL_MAILER=smtp` |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Remetente do e-mail de boas-vindas |

## Segurança e tratamento de erros

- Senha guardada só com hash; e-mail duplicado é recusado mesmo com caixa
  diferente (`Ana@exemplo.com` × `ana@exemplo.com`).
- Validação em português, com nome, e-mail válido e senha mínima.
- Cadastro limitado a 10 tentativas por minuto por IP (`throttle:10,1`).
- Sem lista pública de cadastros: nome e e-mail de quem se cadastrou não
  ficam expostos sem login.
- Falha de envio não quebra o cadastro: o job tenta de novo e, se falhar
  de vez, cai em `failed_jobs` com o erro no log.

## Roteiro manual de conferência

1. Suba o site e o worker em dois terminais (passos acima).
2. Faça um cadastro em `http://localhost:8000/cadastro`: a resposta de
   sucesso volta na hora e o worker mostra o job sendo processado.
3. Com o mailer `log`, abra `storage/logs/laravel.log` e confira o e-mail
   de boas-vindas inteiro gravado lá.
4. Tente cadastrar o mesmo e-mail de novo: deve ser recusado.
5. Pare o worker e cadastre outro e-mail: o job fica parado na tabela
   `jobs` até o worker voltar — é a fila funcionando.

## Decisões e limitações

- **Sem página de lista de cadastros.** Sem login, listar nome/e-mail de
  quem se cadastrou exporia dados pessoais de graça. Para conferir a
  fila, use a tabela `jobs` no banco ou o terminal do worker.
- **SQLite e fila no banco** são suficientes para estudo e projeto
  pequeno. Com volume maior, o caminho natural é MySQL/PostgreSQL e
  Redis para a fila — o código do job não muda, só o `.env`.
- **SMTP real não foi testado** neste ambiente: a verificação foi com o
  mailer `log` (e-mail gravado no log) e com fakes nos testes.
- O cadastro tem limite de 10 tentativas por minuto por IP
  (`throttle:10,1`) para dificultar abuso.
- Não há login nem confirmação de e-mail: o foco aqui é a fila.

## Licença e autoria

Projeto de portfólio de Lucas França. Este repositório ainda não tem um
arquivo de licença definido; sem licença, o padrão do GitHub é que todos
os direitos ficam reservados ao autor — ou seja, dá para ler e estudar o
código, mas não reutilizar em outro projeto sem permissão.
