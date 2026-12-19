<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Http\Sessao;

final class SessaoTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];   // no terminal não há sessão real: simulamos com um array
    }

    #[Test]
    public function token_csrf_e_o_mesmo_durante_a_sessao(): void
    {
        $sessao = new Sessao();

        $this->assertSame($sessao->csrfToken(), $sessao->csrfToken());
        $this->assertSame(64, strlen($sessao->csrfToken()));   // 32 bytes em hexadecimal
    }

    #[Test]
    public function valida_apenas_o_token_correto(): void
    {
        $sessao = new Sessao();
        $token = $sessao->csrfToken();

        $this->assertTrue($sessao->csrfValido($token));
        $this->assertFalse($sessao->csrfValido('token-falso'));
        $this->assertFalse($sessao->csrfValido(null));
        $this->assertFalse($sessao->csrfValido(['array']));
    }

    #[Test]
    public function sem_token_gerado_nada_e_valido(): void
    {
        $this->assertFalse((new Sessao())->csrfValido(''));
    }

    #[Test]
    public function mensagem_flash_aparece_uma_unica_vez(): void
    {
        $sessao = new Sessao();
        $sessao->flash('success', 'Salvo!');

        $this->assertSame([['success', 'Salvo!']], $sessao->consumirFlash());
        $this->assertSame([], $sessao->consumirFlash());
    }
}
