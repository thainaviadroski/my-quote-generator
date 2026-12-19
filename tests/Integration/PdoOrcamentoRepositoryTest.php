<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Integration;

use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;
use Thain\MyQuoteGenerator\Infra\Database\Conexao;
use Thain\MyQuoteGenerator\Repository\PdoOrcamentoRepository;

/**
 * Teste de INTEGRAÇÃO: diferente dos unitários, usa um banco de verdade.
 * O ':memory:' cria um SQLite só na memória: rápido, e cada teste
 * começa com um banco novo e vazio.
 */
final class PdoOrcamentoRepositoryTest extends TestCase
{
    private PDO $pdo;  // guardado para consultar as tabelas direto nos testes
    private PdoOrcamentoRepository $repositorio;

    /** setUp() roda ANTES de cada teste. */
    protected function setUp(): void
    {
        $this->pdo = Conexao::sqlite(':memory:');
        Conexao::criarEstrutura($this->pdo);

        $this->repositorio = new PdoOrcamentoRepository($this->pdo);
    }

    private function novoOrcamento(string $emitidoEm = '2026-12-01 10:00:00'): Orcamento
    {
        $orcamento = new Orcamento(
            new Cliente('Maria Souza', 'maria@exemplo.com', '(11) 99999-0000'),
            FormaPagamento::Pix,
            new DateTimeImmutable($emitidoEm),
            observacoes: 'Pagamento em até 5 dias.',
        );
        $orcamento->adicionarItem(new ItemServico('Landing page', 8, Dinheiro::deReais(120)));
        $orcamento->adicionarItem(new ItemServico('Hospedagem', 1.5, Dinheiro::deReais(80)));

        return $orcamento;
    }

    #[Test]
    public function salvar_define_id_e_numero(): void
    {
        $orcamento = $this->novoOrcamento();

        $this->repositorio->salvar($orcamento);

        $this->assertNotNull($orcamento->id());
        $this->assertSame('ORC-2026-0001', $orcamento->numero());
    }

    #[Test]
    public function numeracao_e_sequencial_e_reinicia_a_cada_ano(): void
    {
        $a = $this->novoOrcamento('2026-03-01');
        $b = $this->novoOrcamento('2026-07-01');
        $c = $this->novoOrcamento('2027-01-02');

        $this->repositorio->salvar($a);
        $this->repositorio->salvar($b);
        $this->repositorio->salvar($c);

        $this->assertSame('ORC-2026-0001', $a->numero());
        $this->assertSame('ORC-2026-0002', $b->numero());
        $this->assertSame('ORC-2027-0001', $c->numero());
    }

    #[Test]
    public function recupera_o_orcamento_completo(): void
    {
        $original = $this->novoOrcamento();
        $this->repositorio->salvar($original);

        $carregado = $this->repositorio->buscarPorId($original->id());

        $this->assertNotNull($carregado);
        $this->assertSame($original->numero(), $carregado->numero());
        $this->assertSame('Maria Souza', $carregado->cliente()->nome);
        $this->assertSame('(11) 99999-0000', $carregado->cliente()->telefone);
        $this->assertSame(FormaPagamento::Pix, $carregado->formaPagamento());
        $this->assertSame('Pagamento em até 5 dias.', $carregado->observacoes());
        $this->assertEquals($original->emitidoEm(), $carregado->emitidoEm());
        $this->assertCount(2, $carregado->itens());
        $this->assertSame('Landing page', $carregado->itens()[0]->descricao);
        $this->assertSame(1.5, $carregado->itens()[1]->quantidade);
        // A prova final: os cálculos batem.
        $this->assertSame($original->total()->centavos, $carregado->total()->centavos);
    }

    #[Test]
    public function buscar_id_inexistente_devolve_null(): void
    {
        $this->assertNull($this->repositorio->buscarPorId(999));
    }

    #[Test]
    public function salvar_de_novo_atualiza_sem_duplicar(): void
    {
        $orcamento = $this->novoOrcamento();
        $this->repositorio->salvar($orcamento);

        $orcamento->alterarStatus(StatusOrcamento::Aprovado);
        $orcamento->removerItem(1);
        $this->repositorio->salvar($orcamento);

        $carregado = $this->repositorio->buscarPorId($orcamento->id());
        $this->assertSame(StatusOrcamento::Aprovado, $carregado->status());
        $this->assertCount(1, $carregado->itens());
        $this->assertSame('ORC-2026-0001', $carregado->numero());  // número não muda
        $this->assertCount(1, $this->repositorio->listar());       // não duplicou
    }

    #[Test]
    public function listar_traz_os_mais_recentes_primeiro(): void
    {
        $this->repositorio->salvar($this->novoOrcamento('2026-01-10'));
        $this->repositorio->salvar($this->novoOrcamento('2026-02-10'));

        $numeros = array_map(fn(Orcamento $o) => $o->numero(), $this->repositorio->listar());

        $this->assertSame(['ORC-2026-0002', 'ORC-2026-0001'], $numeros);
    }

    #[Test]
    public function texto_malicioso_e_gravado_como_texto_comum(): void
    {
        // Se o SQL fosse montado por concatenação, isto apagaria a tabela.
        $nomeMalicioso = "Robert'); DROP TABLE orcamentos; --";
        $orcamento = new Orcamento(new Cliente($nomeMalicioso), FormaPagamento::Boleto);

        $this->repositorio->salvar($orcamento);

        $this->assertSame($nomeMalicioso, $this->repositorio->buscarPorId($orcamento->id())->cliente()->nome);
    }

    #[Test]
    public function excluir_remove_o_orcamento(): void
    {
        // Arrange: grava um orçamento no banco (em memória)
        $orcamento = $this->novoOrcamento();
        $this->repositorio->salvar($orcamento);
        $id = $orcamento->id();

        // Act: executa o que está sendo testado
        $this->repositorio->excluir($id);

        // Assert: se foi excluído, buscar pelo id não encontra nada
        $this->assertNull($this->repositorio->buscarPorId($id));

        $total = $this->pdo->query('SELECT COUNT(*) FROM itens_orcamento')->fetchColumn();
        $this->assertSame(0, (int)$total);
    }
}
