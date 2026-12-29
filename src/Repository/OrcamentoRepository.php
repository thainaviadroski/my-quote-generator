<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Repository;

use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

/**
 * INTERFACE: um "contrato" que diz O QUE um repositório de orçamentos
 * sabe fazer, sem dizer COMO.
 *
 * O resto da aplicação (controllers, geração de PDF...) vai depender
 * desta interface, e não da classe concreta PdoOrcamentoRepository.
 * Assim dá para trocar SQLite por MySQL, ou por uma versão em memória
 * nos testes, sem mexer em quem usa.
 */
interface OrcamentoRepository
{
    /** Insere (se novo) ou atualiza (se já tem id). Define id e número na 1ª vez. */
    public function salvar(Orcamento $orcamento): void;

    public function buscarPorId(int $id): ?Orcamento;

    /**
     * Mais recentes primeiro. Filtros opcionais (null = não filtra):
     *  - $busca: trecho do nome do cliente OU do número (ex.: "maria", "2026-00")
     *  - $status: só orçamentos neste status
     *
     * @return list<Orcamento>
     */
    public function listar(?string $busca = null, ?StatusOrcamento $status = null): array;

    /** Remove o orçamento e seus itens. Id inexistente: não faz nada. */
    public function excluir(int $id): void;
}
