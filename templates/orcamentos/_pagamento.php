<?php
/**
 * Bloco de pagamento da página do orçamento.
 *
 *  - Em aberto (sem condição escolhida): mostra TODAS as formas de pagamento.
 *    PIX, boleto e débito com desconto e total; o cartão de crédito só com o
 *    INTERVALO da taxa (o parcelamento é escolhido na aprovação).
 *  - Aprovado: mostra só a condição escolhida pelo cliente.
 *
 * Todos os valores vêm do domínio ($orcamento->totalPara(), parcelasPara()...):
 * o template só EXIBE, não calcula.
 *
 * @var \Thain\MyQuoteGenerator\Domain\Orcamento $orcamento
 */

use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;

$escolhida = $orcamento->condicaoPagamento();

$credito = FormaPagamento::CartaoCredito;
[$taxaMinima, $taxaMaxima] = $credito->faixaDeTaxa();

// PIX, boleto e débito: valor fixo, à vista. (O crédito tem linha própria.)
$semParcelamento = array_filter(
    CondicaoPagamento::todas(),
    fn (CondicaoPagamento $c) => !$c->forma->aceitaParcelamento(),
);
?>
<?php if ($escolhida !== null): ?>

    <section class="mt-4">
        <div class="text-uppercase small text-secondary mb-2">Forma de pagamento escolhida</div>
        <div class="border rounded p-3">
            <div class="fw-semibold"><?= e($escolhida->rotulo()) ?></div>
            <?php if ($escolhida->parcelas > 1): ?>
                <div><?= descrever_parcelas($orcamento->parcelasPara($escolhida)) ?></div>
            <?php endif ?>
            <?php if ($escolhida->temTaxa()): ?>
                <div class="alert alert-warning small mt-2 mb-0">
                    <strong>Atenção:</strong> o pagamento no cartão de crédito possui taxa de
                    <?= formatar_numero($escolhida->percentualTaxa()) ?>%
                    (<?= $orcamento->taxaPara($escolhida)->formatar() ?>), já incluída no total.
                </div>
            <?php endif ?>
        </div>
    </section>

<?php else: ?>

    <section class="mt-4">
        <div class="text-uppercase small text-secondary mb-2">Formas de pagamento</div>
        <table class="table table-sm small tabela-itens mb-2">
            <thead>
            <tr>
                <th>Forma de pagamento</th>
                <th class="text-end">Desconto / taxa</th>
                <th class="text-end">Total</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($semParcelamento as $condicao): ?>
                <tr>
                    <td><?= e($condicao->rotulo()) ?></td>
                    <td class="text-end text-nowrap text-success">
                        &minus; <?= formatar_numero($condicao->percentualDesconto()) ?>%
                    </td>
                    <td class="text-end text-nowrap fw-semibold"><?= $orcamento->totalPara($condicao)->formatar() ?></td>
                </tr>
            <?php endforeach ?>
            <tr class="table-warning">
                <td>
                    <?= e($credito->rotulo()) ?>
                    <span class="text-secondary">(à vista ou em até <?= $credito->parcelasMaximas() ?>x)</span>
                </td>
                <td class="text-end text-nowrap text-danger fw-semibold">
                    + <?= formatar_numero($taxaMinima) ?>% a <?= formatar_numero($taxaMaxima) ?>%
                </td>
                <td class="text-end text-nowrap text-secondary">conforme as parcelas</td>
            </tr>
            </tbody>
        </table>

        <!-- O DESTAQUE: aviso de que o cartão de crédito tem taxa. -->
        <div class="alert alert-warning small py-2 mb-0">
            <strong>Atenção:</strong> o pagamento no cartão de crédito possui <strong>taxa</strong>
            de <?= formatar_numero($taxaMinima) ?>% a <?= formatar_numero($taxaMaxima) ?>%,
            conforme o número de parcelas.
        </div>
    </section>

<?php endif ?>
