<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Http\Request;
use Thain\MyQuoteGenerator\Http\Response;
use Thain\MyQuoteGenerator\Http\Router;

final class RouterTest extends TestCase
{
    #[Test]
    public function chama_a_acao_da_rota_que_combina(): void
    {
        $router = new Router();
        $router->get('/orcamentos', fn () => Response::html('lista'));

        $response = $router->despachar(new Request('GET', '/orcamentos'));

        $this->assertSame('lista', $response->corpo);
    }

    #[Test]
    public function entrega_o_parametro_da_url_como_int(): void
    {
        $router = new Router();
        $router->get('/orcamentos/{id}', fn (Request $r, int $id) => Response::html("id={$id}"));

        $response = $router->despachar(new Request('GET', '/orcamentos/42'));

        $this->assertSame('id=42', $response->corpo);
    }

    #[Test]
    public function diferencia_get_de_post(): void
    {
        $router = new Router();
        $router->get('/orcamentos', fn () => Response::html('listar'));
        $router->post('/orcamentos', fn () => Response::html('criar'));

        $this->assertSame('criar', $router->despachar(new Request('POST', '/orcamentos'))->corpo);
    }

    #[Test]
    public function devolve_null_quando_nenhuma_rota_combina(): void
    {
        $router = new Router();
        $router->get('/orcamentos/{id}', fn () => Response::html('x'));

        $this->assertNull($router->despachar(new Request('GET', '/orcamentos/abc')));   // id não numérico
        $this->assertNull($router->despachar(new Request('GET', '/orcamentos/1/extra'))); // caminho maior
        $this->assertNull($router->despachar(new Request('POST', '/orcamentos/1')));      // método errado
    }
}
