<?php

namespace Tests\Unit;

use App\Mail\BoasVindas;
use App\Models\User;
use Tests\TestCase;

class BoasVindasTest extends TestCase
{
    public function test_assunto_e_views_do_email(): void
    {
        $usuario = new User(['name' => 'Diego', 'email' => 'diego@exemplo.com']);
        $mail = new BoasVindas($usuario);

        $this->assertSame('Bem-vindo(a), Diego', $mail->envelope()->subject);
        $this->assertSame('emails.boas-vindas', $mail->content()->view);
        $this->assertSame('emails.boas-vindas-texto', $mail->content()->text);
    }

    public function test_corpo_do_email_traz_nome_e_email(): void
    {
        $usuario = new User(['name' => 'Diego', 'email' => 'diego@exemplo.com']);

        $html = (new BoasVindas($usuario))->render();

        $this->assertStringContainsString('Olá, Diego!', $html);
        $this->assertStringContainsString('diego@exemplo.com', $html);
    }
}
