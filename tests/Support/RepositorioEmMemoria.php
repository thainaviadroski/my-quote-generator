<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Support;

use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;
use Thain\MyQuoteGenerator\Repository\OrcamentoRepository;

/**
 * DUBLÊ DE TESTE do tipo "fake": uma implementação de verdade da interface,
 * mas simplificada (guarda tudo num array, sem banco).
 *
 * É aqui que a interface OrcamentoRepository se paga: o controller aceita
 * QUALQUER coisa que cumpra o contrato, então nos testes dele não
 * precisamos de SQLite. O teste fica mais rápido e foca no controller.
 */
final class RepositorioEmMemoria implements OrcamentoRepository
{
    /** @var array<int, Orcamento> */
    private array $orcamentos = [];

    private int $proximoId = 1;

    public function salvar(Orcamento $orcamento): void
    {
        if ($orcamento->id() === null) {
            $id = $this->proximoId++;
            $ano = $orcamento->emitidoEm()->format('Y');
            $orcamento->definirIdentificacao($id, sprintf('ORC-%s-%04d', $ano, $id));
        }

        $this->orcamentos[$orcamento->id()] = $orcamento;
    }

    public function buscarPorId(int $id): ?Orcamento
    {
        return $this->orcamentos[$id] ?? null;
    }

    public function listar(?string $busca = null, ?StatusOrcamento $status = null): array
    {
        $resultado = array_filter(
            $this->orcamentos,
            fn (Orcamento $o) => ($status === null || $o->status() === $status)
                && ($busca === null || $busca === ''
                    || str_contains(mb_strtolower($o->cliente()->nome), mb_strtolower($busca))
                    || str_contains((string) $o->numero(), $busca)),
        );

        return array_values(array_reverse($resultado));   // mais recentes primeiro
    }

    public function excluir(int $id): void
    {
        unset($this->orcamentos[$id]);
    }
}
