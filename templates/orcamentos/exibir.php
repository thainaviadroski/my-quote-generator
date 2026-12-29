<?php
/**
 * Página do orçamento: serve para consulta E para impressão (Ctrl+P).
 * Tudo com "d-print-none" some no papel.
 *
 * @var \Thain\MyQuoteGenerator\Domain\Orcamento $orcamento
 * @var array $empresa
 * @var DateTimeImmutable $hoje
 * @var \Thain\MyQuoteGenerator\Http\Sessao $sessao
 */

use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

$cliente = $orcamento->cliente();
$condicao = $orcamento->condicaoPagamento();
?>
<div class="documento d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 d-print-none">
    <a href="/orcamentos" class="btn btn-link px-0">&larr; Voltar</a>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($orcamento->podeSerEditado()): ?>
            <!-- data-bs-toggle/target: o JavaScript do Bootstrap abre a janela (modal) abaixo -->
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modal-aprovar">
                Aprovar
            </button>
            <a href="/orcamentos/<?= $orcamento->id() ?>/editar" class="btn btn-outline-primary">Editar</a>
        <?php endif ?>

        <form method="post" action="/orcamentos/<?= $orcamento->id() ?>/duplicar">
            <input type="hidden" name="_csrf" value="<?= e($sessao->csrfToken()) ?>">
            <button type="submit" class="btn btn-outline-secondary">Duplicar</button>
        </form>

        <!-- Links comuns (GET): gerar o PDF só LÊ dados, não precisa de CSRF. -->
        <div class="btn-group">
            <a href="/orcamentos/<?= $orcamento->id() ?>/pdf" target="_blank" class="btn btn-outline-secondary">PDF</a>
            <a href="/orcamentos/<?= $orcamento->id() ?>/pdf?baixar=1" class="btn btn-outline-secondary" title="Baixar PDF">&darr;</a>
        </div>

        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Imprimir</button>

        <form method="post" action="/orcamentos/<?= $orcamento->id() ?>/status" class="d-flex gap-2">
            <input type="hidden" name="_csrf" value="<?= e($sessao->csrfToken()) ?>">
            <select name="status" class="form-select" aria-label="Novo status">
                <?php if ($orcamento->status() === StatusOrcamento::Aprovado): ?>
                    <option selected disabled>Aprovado</option>
                <?php endif ?>
                <?php foreach (StatusOrcamento::cases() as $status): ?>
                    <?php if ($status === StatusOrcamento::Aprovado) continue; // aprovar é pelo botão "Aprovar" ?>
                    <option value="<?= e($status->value) ?>" <?= $status === $orcamento->status() ? 'selected' : '' ?>>
                        <?= e($status->rotulo()) ?>
                    </option>
                <?php endforeach ?>
            </select>
            <button type="submit" class="btn btn-outline-primary text-nowrap">Alterar status</button>
        </form>

        <form method="post" action="/orcamentos/<?= $orcamento->id() ?>/excluir"
              onsubmit="return confirm('Excluir o orçamento <?= e($orcamento->numero()) ?>? Esta ação não pode ser desfeita.')">
            <input type="hidden" name="_csrf" value="<?= e($sessao->csrfToken()) ?>">
            <button type="submit" class="btn btn-outline-danger">Excluir</button>
        </form>
    </div>
</div>

<article class="documento card shadow-sm">
    <div class="card-body p-4 p-md-5">

        <header class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h2 class="h5 mb-1"><?= e($empresa['nome']) ?></h2>
                <div class="small text-secondary">
                    <?= e($empresa['documento']) ?><br>
                    <?= e($empresa['endereco']) ?><br>
                    <?= e($empresa['email']) ?> · <?= e($empresa['telefone']) ?>
                </div>
            </div>
            <div class="text-end">
                <div class="text-uppercase small text-secondary">Orçamento</div>
                <div class="h4 mb-1"><?= e($orcamento->numero()) ?></div>
                <span class="badge text-bg-<?= cor_status($orcamento->status()) ?> d-print-none">
                    <?= e($orcamento->status()->rotulo()) ?>
                </span>
            </div>
        </header>

        <section class="row mb-4">
            <div class="col-sm-7">
                <div class="text-uppercase small text-secondary mb-1">Cliente</div>
                <div class="fw-semibold"><?= e($cliente->nome) ?></div>
                <div class="small">
                    <?php if ($cliente->documento): ?><?= e($cliente->documento) ?><br><?php endif ?>
                    <?php if ($cliente->email): ?><?= e($cliente->email) ?><br><?php endif ?>
                    <?php if ($cliente->telefone): ?><?= e($cliente->telefone) ?><?php endif ?>
                </div>
            </div>
            <div class="col-sm-5 text-sm-end small mt-3 mt-sm-0">
                <div><span class="text-secondary">Emissão:</span> <?= $orcamento->emitidoEm()->format('d/m/Y') ?></div>
                <div>
                    <span class="text-secondary">Válido até:</span> <?= $orcamento->validoAte()->format('d/m/Y') ?>
                    <?php if ($orcamento->status()->estaEmAberto() && $orcamento->estaExpirado($hoje)): ?>
                        <span class="badge text-bg-danger d-print-none">expirado</span>
                    <?php endif ?>
                </div>
            </div>
        </section>

        <table class="table tabela-itens">
            <thead>
            <tr>
                <th>Descrição</th>
                <th class="text-end">Qtd.</th>
                <th class="text-end">Valor unit.</th>
                <th class="text-end">Subtotal</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($orcamento->itens() as $item): ?>
                <tr>
                    <td><?= e($item->descricao) ?></td>
                    <td class="text-end"><?= formatar_numero($item->quantidade) ?></td>
                    <td class="text-end text-nowrap"><?= $item->valorUnitario->formatar() ?></td>
                    <td class="text-end text-nowrap"><?= $item->subtotal()->formatar() ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <tfoot>
            <?php if ($condicao === null): ?>
                <!-- Ainda sem forma de pagamento: o valor final depende da escolha (ver abaixo). -->
                <tr class="fw-bold fs-5">
                    <td colspan="3" class="text-end">Valor dos serviços</td>
                    <td class="text-end text-nowrap"><?= $orcamento->subtotal()->formatar() ?></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="text-end">Valor dos serviços</td>
                    <td class="text-end text-nowrap"><?= $orcamento->subtotal()->formatar() ?></td>
                </tr>
                <?php if ($condicao->percentualDesconto() > 0): ?>
                    <tr>
                        <td colspan="3" class="text-end">
                            Desconto <?= e($condicao->rotulo()) ?> (<?= formatar_numero($condicao->percentualDesconto()) ?>%)
                        </td>
                        <td class="text-end text-nowrap text-success">&minus; <?= $orcamento->descontoPara($condicao)->formatar() ?></td>
                    </tr>
                <?php endif ?>
                <?php if ($condicao->temTaxa()): ?>
                    <tr>
                        <td colspan="3" class="text-end">
                            Taxa <?= e($condicao->rotulo()) ?> (<?= formatar_numero($condicao->percentualTaxa()) ?>%)
                        </td>
                        <td class="text-end text-nowrap text-danger">+ <?= $orcamento->taxaPara($condicao)->formatar() ?></td>
                    </tr>
                <?php endif ?>
                <tr class="fw-bold fs-5">
                    <td colspan="3" class="text-end">Total</td>
                    <td class="text-end text-nowrap"><?= $orcamento->total()->formatar() ?></td>
                </tr>
            <?php endif ?>
            </tfoot>
        </table>

        <?= $this->parcial('orcamentos/_pagamento', ['orcamento' => $orcamento]) ?>

        <section class="small mt-4">
            <?php if ($orcamento->observacoes() !== null): ?>
                <p class="mb-0"><span class="text-secondary">Observações:</span></p>
                <!-- nl2br APÓS e(): primeiro escapa, depois transforma quebras de linha em <br> -->
                <p><?= nl2br(e($orcamento->observacoes())) ?></p>
            <?php endif ?>
        </section>
    </div>
</article>

<?php if ($orcamento->podeSerEditado()): ?>
    <!--
        Janela de APROVAÇÃO. Só aqui se escolhe a forma de pagamento:
        o cliente já viu todas as opções no orçamento e decidiu.
        Os textos das opções já trazem os valores (calculados no PHP).
    -->
    <div class="modal fade d-print-none" id="modal-aprovar" tabindex="-1" aria-labelledby="titulo-aprovar" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" action="/orcamentos/<?= $orcamento->id() ?>/aprovar" class="modal-content">
                <input type="hidden" name="_csrf" value="<?= e($sessao->csrfToken()) ?>">

                <div class="modal-header">
                    <h2 class="modal-title h5" id="titulo-aprovar">Aprovar <?= e($orcamento->numero()) ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <label class="form-label" for="aprovar-forma">Forma de pagamento escolhida pelo cliente</label>
                    <select id="aprovar-forma" name="forma_pagamento" class="form-select mb-3" required>
                        <option value="">Selecione...</option>
                        <?php foreach (FormaPagamento::cases() as $forma): ?>
                            <?php $avista = new CondicaoPagamento($forma); ?>
                            <option value="<?= e($forma->value) ?>">
                                <?= e($forma->rotulo()) ?>
                                <?= $forma->aceitaParcelamento()
                                    ? '(à vista ou parcelado, com taxa)'
                                    : '&mdash; ' . $orcamento->totalPara($avista)->formatar()
                                      . ' (' . formatar_numero($forma->percentualDesconto()) . '% de desconto)' ?>
                            </option>
                        <?php endforeach ?>
                    </select>

                    <!-- "hidden": só aparece quando a forma escolhida é o cartão de crédito -->
                    <div id="aprovar-credito" hidden>
                        <div class="alert alert-warning small py-2">
                            <strong>Atenção:</strong> o pagamento no cartão de crédito possui <strong>taxa</strong>,
                            que aumenta com o número de parcelas.
                        </div>

                        <label class="form-label" for="aprovar-parcelas">Número de parcelas</label>
                        <select id="aprovar-parcelas" name="parcelas" class="form-select">
                            <?php foreach (range(1, FormaPagamento::CartaoCredito->parcelasMaximas()) as $n): ?>
                                <?php $c = new CondicaoPagamento(FormaPagamento::CartaoCredito, $n); ?>
                                <option value="<?= $n ?>">
                                    <?= $n === 1 ? '1x (à vista)' : resumir_parcelas($orcamento->parcelasPara($c)) ?>
                                    &mdash; total <?= $orcamento->totalPara($c)->formatar() ?>
                                    (taxa <?= formatar_numero($c->percentualTaxa()) ?>%)
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Confirmar aprovação</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mostra o seletor de parcelas (e o aviso de taxa) só para o cartão de crédito.
        const selectForma = document.querySelector('#aprovar-forma');
        const blocoCredito = document.querySelector('#aprovar-credito');

        selectForma.addEventListener('change', () => {
            blocoCredito.hidden = selectForma.value !== '<?= FormaPagamento::CartaoCredito->value ?>';
        });
    </script>
<?php endif ?>
