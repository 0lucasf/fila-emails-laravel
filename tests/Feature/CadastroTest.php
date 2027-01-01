<?php

namespace Tests\Feature;

use App\Jobs\EnviarEmailBoasVindas;
use App\Mail\BoasVindas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CadastroTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_de_cadastro_abre(): void
    {
        $this->get('/cadastro')
            ->assertOk()
            ->assertSee('Criar conta')
            ->assertSee('name="email"', false);
    }

    public function test_cadastro_cria_usuario_e_despacha_job_na_fila_emails(): void
    {
        Queue::fake();
        Mail::fake();

        $resposta = $this->post('/cadastro', [
            'name' => 'Ana Souza',
            'email' => 'ana@exemplo.com',
            'password' => 'senha-forte-123',
        ]);

        $resposta->assertRedirect(route('cadastro'));
        $resposta->assertSessionHas('sucesso');

        $this->assertDatabaseHas('users', [
            'name' => 'Ana Souza',
            'email' => 'ana@exemplo.com',
        ]);

        $usuario = User::where('email', 'ana@exemplo.com')->firstOrFail();

        // Job despachado para a fila certa, com o id da pessoa certa.
        Queue::assertPushedOn('emails', EnviarEmailBoasVindas::class);
        Queue::assertPushed(EnviarEmailBoasVindas::class, function ($job) use ($usuario) {
            return $job->usuarioId === $usuario->id;
        });

        // Nada de e-mail enviado durante a requisição.
        Mail::assertNothingSent();
    }

    public function test_senha_e_guardada_com_hash(): void
    {
        Queue::fake();

        $this->post('/cadastro', [
            'name' => 'Bruno Lima',
            'email' => 'bruno@exemplo.com',
            'password' => 'minha-senha-123',
        ])->assertRedirect(route('cadastro'));

        $usuario = User::where('email', 'bruno@exemplo.com')->firstOrFail();

        $this->assertNotSame('minha-senha-123', $usuario->password);
        $this->assertTrue(Hash::check('minha-senha-123', $usuario->password));
    }

    public function test_email_duplicado_e_rejeitado(): void
    {
        Queue::fake();
        User::factory()->create(['email' => 'ana@exemplo.com']);

        $this->from('/cadastro')->post('/cadastro', [
            'name' => 'Outra Ana',
            'email' => 'ana@exemplo.com',
            'password' => 'senha-forte-123',
        ])
            ->assertRedirect('/cadastro')
            ->assertSessionHasErrors(['email' => 'Este e-mail já está cadastrado.']);

        $this->assertSame(1, User::where('email', 'ana@exemplo.com')->count());
        Queue::assertNothingPushed();
    }

    public function test_email_duplicado_com_caixa_diferente_e_rejeitado(): void
    {
        Queue::fake();
        User::factory()->create(['email' => 'ana@exemplo.com']);

        $this->from('/cadastro')->post('/cadastro', [
            'name' => 'Ana Maiúscula',
            'email' => 'ANA@exemplo.com',
            'password' => 'senha-forte-123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
        Queue::assertNothingPushed();
    }

    public function test_validacao_exige_nome_email_valido_e_senha_minima(): void
    {
        Queue::fake();

        $this->from('/cadastro')->post('/cadastro', [
            'name' => '',
            'email' => 'isso-nao-e-email',
            'password' => 'curta',
        ])
            ->assertRedirect('/cadastro')
            ->assertSessionHasErrors([
                'name' => 'Informe o seu nome.',
                'email' => 'Informe um e-mail válido.',
                'password' => 'A senha precisa ter pelo menos 8 caracteres.',
            ]);

        $this->assertSame(0, User::count());
        Queue::assertNothingPushed();
    }

    public function test_job_envia_o_mailable_certo_para_a_pessoa_certa(): void
    {
        Mail::fake();
        $usuario = User::factory()->create([
            'name' => 'Carla Mendes',
            'email' => 'carla@exemplo.com',
        ]);

        (new EnviarEmailBoasVindas($usuario->id))->handle();

        Mail::assertSent(BoasVindas::class, function (BoasVindas $mail) use ($usuario) {
            return $mail->hasTo('carla@exemplo.com')
                && $mail->usuario->id === $usuario->id
                && $mail->envelope()->subject === 'Bem-vindo(a), Carla Mendes';
        });
        Mail::assertSentCount(1);
    }

    public function test_job_com_usuario_apagado_nao_quebra_nem_envia(): void
    {
        Mail::fake();
        $usuario = User::factory()->create();
        $id = $usuario->id;
        $usuario->delete();

        // Não pode lançar exceção: só registra no log e encerra.
        (new EnviarEmailBoasVindas($id))->handle();

        Mail::assertNothingSent();
    }

    public function test_job_esta_configurado_para_tentar_de_novo(): void
    {
        $job = new EnviarEmailBoasVindas(1);

        $this->assertSame('emails', $job->queue);
        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 60, 300], $job->backoff);
    }

    public function test_entrada_malformada_nao_gera_erro_500(): void
    {
        Queue::fake();

        $this->from('/cadastro')->post('/cadastro', [
            'name' => ['Ana'],
            'email' => 'ana@exemplo.com',
            'password' => 'senha-forte-123',
        ])->assertRedirect('/cadastro')->assertSessionHasErrors('name');

        $this->from('/cadastro')->post('/cadastro', [
            'name' => 'Ana Souza',
            'email' => ['ana@exemplo.com'],
            'password' => 'senha-forte-123',
        ])->assertRedirect('/cadastro')->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 0);
    }
}
