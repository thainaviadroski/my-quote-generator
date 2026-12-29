<?php
/**
 * Template do PDF. É renderizado SEM o layout do site (View::render(..., layout: null))
 * e entregue ao Dompdf, que não entende Bootstrap nem flexbox.
 *
 * Por isso:
 *  - o CSS fica aqui mesmo, dentro de <style> (o Dompdf não busca /css/app.css);
 *  - o "lado a lado" (empresa à esquerda, número à direita) é feito com <table>,
 *    a ferramenta de layout que o Dompdf domina;
 *  - medidas em pt/mm, que fazem sentido no papel.
 *
 * @var \Thain\MyQuoteGenerator\Domain\Orcamento $orcamento
 * @var array $empresa
 */

use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;

$cliente = $orcamento->cliente();
$condicao = $orcamento->condicaoPagamento();
$credito = FormaPagamento::CartaoCredito;
[$taxaMinima, $taxaMaxima] = $credito->faixaDeTaxa();

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Orçamento <?= e($orcamento->numero()) ?></title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #222; }
        table { width: 100%; border-collapse: collapse; }
        .cabecalho td { vertical-align: top; }
        .cabecalho { border-bottom: 2px solid #222; margin-bottom: 18pt; }
        .cabecalho td { padding-bottom: 10pt; }
        .empresa-nome { font-size: 14pt; font-weight: bold; }
        .rotulo { font-size: 8pt; text-transform: uppercase; color: #777; }
        .numero { font-size: 16pt; font-weight: bold; }
        .suave { color: #555; }
        .direita { text-align: right; }
        .bloco { margin-bottom: 16pt; }
        .itens th { background: #eee; font-size: 9pt; text-align: left; padding: 6pt; }
        /* ESPECIFICIDADE: ".itens th" (classe + tag) vence ".direita" (só classe),
           então os títulos numéricos precisam de uma regra igualmente específica. */
        .itens th.direita { text-align: right; }
        .itens td { padding: 6pt; border-bottom: 1px solid #ddd; }
        .itens tfoot td { border-bottom: 0; }
        .total td { font-size: 12pt; font-weight: bold; border-top: 2px solid #222; }
        .desconto { color: #157347; }
        .pagamentos td, .pagamentos th { padding: 4pt 6pt; border-bottom: 1px solid #ddd; }
        .pagamentos th { background: #eee; font-size: 9pt; text-align: left; }
        .pagamentos th.direita { text-align: right; }
        .pagamentos .separador { border-bottom: 0; width: 4%; }
        .pagamentos .credito td { background: #fff8db; }
        /* nowrap: valores em dinheiro nunca quebram linha ("R$" numa linha, número na outra) */
        .direita { white-space: nowrap; }
        .taxa { color: #b02a37; }
        .aviso { border: 1px solid #e0b400; background: #fff8db; padding: 6pt 8pt; margin: 8pt 0; font-size: 9pt; }
        .escolhida { border: 1px solid #222; padding: 8pt; }
        .rodape { margin-top: 24pt; font-size: 8pt; color: #777; text-align: center; }
    </style>
</head>
<body>

<table class="cabecalho">
    <tr>
        <td>
            <div class="empresa-nome"><?= e($empresa['nome']) ?></div>
            <div class="suave">
                <?= e($empresa['documento']) ?><br>
                <?= e($empresa['endereco']) ?><br>
                <?= e($empresa['email']) ?> · <?= e($empresa['telefone']) ?>
            </div>
        </td>
        <td class="direita" style="width: 40%">
            <div class="rotulo">Orçamento</div>
            <div class="numero"><?= e($orcamento->numero()) ?></div>
            <div>Emissão: <?= $orcamento->emitidoEm()->format('d/m/Y') ?></div>
            <div>Válido até: <?= $orcamento->validoAte()->format('d/m/Y') ?></div>
        </td>
    </tr>
</table>

<div class="bloco">
    <div class="rotulo">Cliente</div>
    <strong><?= e($cliente->nome) ?></strong><br>
    <?php if ($cliente->documento): ?><?= e($cliente->documento) ?><br><?php endif ?>
    <?php if ($cliente->email): ?><?= e($cliente->email) ?><br><?php endif ?>
    <?php if ($cliente->telefone): ?><?= e($cliente->telefone) ?><?php endif ?>
</div>

<table class="itens bloco">
    <thead>
    <tr>
        <th>Descrição</th>
        <th class="direita" style="width: 12%">Qtd.</th>
        <th class="direita" style="width: 18%">Valor unit.</th>
        <th class="direita" style="width: 18%">Subtotal</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($orcamento->itens() as $item): ?>
        <tr>
            <td><?= e($item->descricao) ?></td>
            <td class="direita"><?= formatar_numero($item->quantidade) ?></td>
            <td class="direita"><?= $item->valorUnitario->formatar() ?></td>
            <td class="direita"><?= $item->subtotal()->formatar() ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
    <tfoot>
    <?php if ($condicao === null): ?>
        <tr class="total">
            <td colspan="3" class="direita">Valor dos serviços</td>
            <td class="direita"><?= $orcamento->subtotal()->formatar() ?></td>
        </tr>
    <?php else: ?>
        <tr>
            <td colspan="3" class="direita">Valor dos serviços</td>
            <td class="direita"><?= $orcamento->subtotal()->formatar() ?></td>
        </tr>
        <?php if ($condicao->percentualDesconto() > 0): ?>
            <tr>
                <td colspan="3" class="direita">
                    Desconto <?= e($condicao->rotulo()) ?> (<?= formatar_numero($condicao->percentualDesconto()) ?>%)
                </td>
                <td class="direita desconto">&minus; <?= $orcamento->descontoPara($condicao)->formatar() ?></td>
            </tr>
        <?php endif ?>
        <?php if ($condicao->temTaxa()): ?>
            <tr>
                <td colspan="3" class="direita">
                    Taxa <?= e($condicao->rotulo()) ?> (<?= formatar_numero($condicao->percentualTaxa()) ?>%)
                </td>
                <td class="direita taxa">+ <?= $orcamento->taxaPara($condicao)->formatar() ?></td>
            </tr>
        <?php endif ?>
        <tr class="total">
            <td colspan="3" class="direita">Total</td>
            <td class="direita"><?= $orcamento->total()->formatar() ?></td>
        </tr>
    <?php endif ?>
    </tfoot>
</table>

<?php if ($condicao !== null): ?>

    <div class="bloco escolhida">
        <div class="rotulo">Forma de pagamento escolhida</div>
        <strong><?= e($condicao->rotulo()) ?></strong>
        <?php if ($condicao->parcelas > 1): ?>
            &mdash; <?= descrever_parcelas($orcamento->parcelasPara($condicao)) ?>
        <?php endif ?>
        <?php if ($condicao->temTaxa()): ?>
            <div class="aviso">
                <strong>Atenção:</strong> o pagamento no cartão de crédito possui taxa de
                <?= formatar_numero($condicao->percentualTaxa()) ?>%
                (<?= $orcamento->taxaPara($condicao)->formatar() ?>), já incluída no total.
            </div>
        <?php endif ?>
    </div>

<?php else: ?>

    <div class="bloco">
        <div class="rotulo">Formas de pagamento</div>
        <table class="pagamentos">
            <thead>
            <tr>
                <th>Forma de pagamento</th>
                <th class="direita" style="width: 25%">Desconto / taxa</th>
                <th class="direita" style="width: 25%">Total</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach (FormaPagamento::cases() as $forma): ?>
                <?php if ($forma->aceitaParcelamento()) continue; ?>
                <?php $c = new CondicaoPagamento($forma); ?>
                <tr>
                    <td><?= e($c->rotulo()) ?></td>
                    <td class="direita desconto">&minus; <?= formatar_numero($c->percentualDesconto()) ?>%</td>
                    <td class="direita"><strong><?= $orcamento->totalPara($c)->formatar() ?></strong></td>
                </tr>
            <?php endforeach ?>
            <tr class="credito">
                <td>
                    <?= e($credito->rotulo()) ?>
                    <span class="suave">(à vista ou em até <?= $credito->parcelasMaximas() ?>x)</span>
                </td>
                <td class="direita taxa"><strong>+ <?= formatar_numero($taxaMinima) ?>% a <?= formatar_numero($taxaMaxima) ?>%</strong></td>
                <td class="direita suave">conforme as parcelas</td>
            </tr>
            </tbody>
        </table>

        <div class="aviso">
            <strong>Atenção:</strong> o pagamento no cartão de crédito possui <strong>taxa</strong>
            de <?= formatar_numero($taxaMinima) ?>% a <?= formatar_numero($taxaMaxima) ?>%,
            conforme o número de parcelas.
        </div>
    </div>

<?php endif ?>

<?php if ($orcamento->observacoes() !== null): ?>
    <div class="bloco">
        <div class="rotulo">Observações</div>
        <?= nl2br(e($orcamento->observacoes())) ?>
    </div>
<?php endif ?>

<div class="rodape">
    Orçamento válido até <?= $orcamento->validoAte()->format('d/m/Y') ?>.
    Gerado por MyQuoteGenerator.
</div>

</body>
</html>
