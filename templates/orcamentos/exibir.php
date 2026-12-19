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

use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

$cliente = $orcamento->cliente();
$forma = $orcamento->formaPagamento();
?>
<div class="documento d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 d-print-none">
    <a href="/orcamentos" class="btn btn-link px-0">&larr; Voltar</a>

    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Imprimir</button>

        <form method="post" action="/orcamentos/<?= $orcamento->id() ?>/status" class="d-flex gap-2">
            <input type="hidden" name="_csrf" value="<?= e($sessao->csrfToken()) ?>">
            <select name="status" class="form-select" aria-label="Novo status">
                <?php foreach (StatusOrcamento::cases() as $status): ?>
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
                    <?php if ($orcamento->estaExpirado($hoje)): ?>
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
            <tr>
                <td colspan="3" class="text-end">Subtotal</td>
                <td class="text-end text-nowrap"><?= $orcamento->subtotal()->formatar() ?></td>
            </tr>
            <?php if ($orcamento->desconto()->centavos > 0): ?>
                <tr>
                    <td colspan="3" class="text-end">
                        Desconto <?= e($forma->rotulo()) ?> (<?= formatar_numero($forma->percentualDesconto()) ?>%)
                    </td>
                    <td class="text-end text-nowrap text-success">&minus; <?= $orcamento->desconto()->formatar() ?></td>
                </tr>
            <?php endif ?>
            <tr class="fw-bold fs-5">
                <td colspan="3" class="text-end">Total</td>
                <td class="text-end text-nowrap"><?= $orcamento->total()->formatar() ?></td>
            </tr>
            </tfoot>
        </table>

        <section class="small mt-4">
            <p class="mb-1"><span class="text-secondary">Forma de pagamento:</span> <?= e($forma->rotulo()) ?></p>
            <?php if ($orcamento->observacoes() !== null): ?>
                <p class="mb-0"><span class="text-secondary">Observações:</span></p>
                <!-- nl2br APÓS e(): primeiro escapa, depois transforma quebras de linha em <br> -->
                <p><?= nl2br(e($orcamento->observacoes())) ?></p>
            <?php endif ?>
        </section>
    </div>
</article>
