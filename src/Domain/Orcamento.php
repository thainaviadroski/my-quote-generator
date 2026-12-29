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
 *
 * FORMA DE PAGAMENTO: o orçamento é enviado com TODAS as opções (veja
 * totalPara()). A escolha só acontece quando o cliente aprova: por isso
 * ela não está no construtor, e sim em aprovar(). Regra garantida aqui:
 * "aprovado" <=> "tem condição de pagamento".
 */
final class Orcamento
{
    /** @var list<ItemServico> */
    private array $itens = [];

    private StatusOrcamento $status = StatusOrcamento::Rascunho;

    /** Preenchidos pelo repositório ao salvar pela primeira vez. */
    private ?int $id = null;
    private ?string $numero = null;

    /** Definida só na aprovação. null = ainda não escolhida. */
    private ?CondicaoPagamento $condicaoPagamento = null;

    public function __construct(
        private readonly Cliente           $cliente,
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

    /** O cliente aprovou e escolheu como vai pagar. */
    public function aprovar(CondicaoPagamento $condicao): void
    {
        $this->status = StatusOrcamento::Aprovado;
        $this->condicaoPagamento = $condicao;
    }

    /**
     * Para Rascunho, Enviado ou Recusado. Aprovar exige a condição de
     * pagamento, então tem método próprio: assim é IMPOSSÍVEL existir
     * um orçamento aprovado sem forma de pagamento.
     */
    public function alterarStatus(StatusOrcamento $status): void
    {
        if ($status === StatusOrcamento::Aprovado) {
            throw new LogicException('Para aprovar, use aprovar() informando a condição de pagamento.');
        }

        $this->status = $status;
        $this->condicaoPagamento = null;   // saiu de "aprovado": a escolha deixa de valer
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

    /**
     * Total a pagar: com a condição escolhida, se já aprovado;
     * senão, o valor dos serviços (subtotal), sem desconto nem taxa.
     */
    public function total(): Dinheiro
    {
        return $this->condicaoPagamento === null
            ? $this->subtotal()
            : $this->totalPara($this->condicaoPagamento);
    }

    /**
     * "Quanto fica se o cliente pagar assim?" Serve para QUALQUER condição:
     * é com estes métodos que o orçamento mostra todas as opções, e é com
     * eles que total() calcula a escolhida. Uma regra só, num lugar só.
     */
    public function descontoPara(CondicaoPagamento $condicao): Dinheiro
    {
        return $this->subtotal()->percentual($condicao->percentualDesconto());
    }

    public function taxaPara(CondicaoPagamento $condicao): Dinheiro
    {
        return $this->subtotal()->percentual($condicao->percentualTaxa());
    }

    public function totalPara(CondicaoPagamento $condicao): Dinheiro
    {
        return $this->subtotal()
            ->somar($this->taxaPara($condicao))
            ->subtrair($this->descontoPara($condicao));
    }

    /** @return list<Dinheiro> o valor de cada parcela (somam exatamente o total) */
    public function parcelasPara(CondicaoPagamento $condicao): array
    {
        return $this->totalPara($condicao)->dividirEm($condicao->parcelas);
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

    public function condicaoPagamento(): ?CondicaoPagamento
    {
        return $this->condicaoPagamento;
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

    /** Aprovado/recusado é documento encerrado: não se altera mais o conteúdo. */
    public function podeSerEditado(): bool
    {
        return $this->status->estaEmAberto();
    }

    /**
     * Cria uma CÓPIA para reaproveitar um orçamento antigo (mesmo cliente,
     * mesmos itens), mas como um documento NOVO: sem id/número, emitido
     * agora, de volta ao status Rascunho e sem forma de pagamento escolhida.
     *
     * Por que não usar "clone"? O clone copiaria também id, número, status
     * e data de emissão, que são justamente o que NÃO queremos manter.
     * Os itens podem ser compartilhados sem medo porque ItemServico é
     * imutável (readonly): ninguém consegue alterar um item "por baixo".
     */
    public function duplicar(DateTimeImmutable $emitidoEm = new DateTimeImmutable()): self
    {
        $copia = new self(
            $this->cliente,
            $emitidoEm,
            $this->validadeEmDias,
            $this->observacoes,
        );

        foreach ($this->itens as $item) {
            $copia->adicionarItem($item);
        }

        return $copia;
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
