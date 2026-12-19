<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use OutOfBoundsException;

/**
 * Entidade principal. Diferente de Dinheiro/Cliente, NÃO é readonly:
 * um orçamento muda ao longo da vida (ganha itens, muda de status).
 * Mesmo assim, o estado é PRIVADO e só muda pelos métodos da classe,
 * o que se chama ENCAPSULAMENTO: ninguém de fora consegue, por exemplo,
 * colocar um item inválido direto no array.
 */
final class Orcamento
{
    /** @var list<ItemServico> */
    private array $itens = [];

    private StatusOrcamento $status = StatusOrcamento::Rascunho;

    /** Preenchidos pelo repositório ao salvar pela primeira vez. */
    private ?int $id = null;
    private ?string $numero = null;

    public function __construct(
        private readonly Cliente           $cliente,
        private FormaPagamento             $formaPagamento,
        private readonly DateTimeImmutable $emitidoEm = new DateTimeImmutable(),
        private readonly int               $validadeEmDias = 15,
        private readonly ?string           $observacoes = null,
    )
    {
        if ($validadeEmDias < 1) {
            throw new InvalidArgumentException('A validade deve ser de pelo menos 1 dia.');
        }
    }

    /**
     * Um orçamento recebe id e número UMA única vez (quando é salvo).
     * Tentar trocar depois é um erro de programação, por isso a exceção.
     */
    public function definirIdentificacao(int $id, string $numero): void
    {
        if ($this->id !== null) {
            throw new LogicException("Orçamento já possui identificação ({$this->numero}).");
        }

        $this->id = $id;
        $this->numero = $numero;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function numero(): ?string
    {
        return $this->numero;
    }

    public function validadeEmDias(): int
    {
        return $this->validadeEmDias;
    }

    public function adicionarItem(ItemServico $item): void
    {
        $this->itens[] = $item;
    }

    public function alterarFormaPagamento(FormaPagamento $forma): void
    {
        $this->formaPagamento = $forma;
    }

    public function alterarStatus(StatusOrcamento $status): void
    {
        $this->status = $status;
    }

    // ---------- Cálculos ----------

    public function subtotal(): Dinheiro
    {
        $soma = Dinheiro::zero();

        foreach ($this->itens as $item) {
            $soma = $soma->somar($item->subtotal()); // imutável: reatribui
        }

        return $soma;
    }

    public function desconto(): Dinheiro
    {
        return $this->subtotal()->percentual(
            $this->formaPagamento->percentualDesconto()
        );
    }

    public function total(): Dinheiro
    {
        return $this->subtotal()->subtrair($this->desconto());
    }

    public function validoAte(): DateTimeImmutable
    {
        // Vale até o FIM do último dia (23:59:59), não até a hora exata da emissão.
        return $this->emitidoEm
            ->modify("+{$this->validadeEmDias} days")
            ->setTime(23, 59, 59);
    }

    // ---------- Getters ----------

    public function cliente(): Cliente
    {
        return $this->cliente;
    }

    /** @return list<ItemServico> */
    public function itens(): array
    {
        return $this->itens; // arrays são copiados ao retornar: o original fica protegido
    }

    public function formaPagamento(): FormaPagamento
    {
        return $this->formaPagamento;
    }

    public function status(): StatusOrcamento
    {
        return $this->status;
    }

    public function emitidoEm(): DateTimeImmutable
    {
        return $this->emitidoEm;
    }

    public function observacoes(): ?string
    {
        return $this->observacoes;
    }

    public function estaExpirado(DateTimeImmutable $hoje): bool
    {
        return $hoje > $this->validoAte();
    }

    public function removerItem(int $indice): void
    {
        if (!array_key_exists($indice, $this->itens)) {
            throw new OutOfBoundsException("Item de índice {$indice} não existe no orçamento.");
        }

        unset($this->itens[$indice]);
        $this->itens = array_values($this->itens);
    }
}
