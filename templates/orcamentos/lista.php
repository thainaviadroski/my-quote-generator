<?php
/**
 * @var list<\Thain\MyQuoteGenerator\Domain\Orcamento> $orcamentos
 * @var DateTimeImmutable $hoje
 */

use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Orçamentos</h1>
    <a href="/orcamentos/novo" class="btn btn-primary">+ Novo orçamento</a>
</div>

<?php if ($orcamentos === []): ?>
    <div class="card card-body text-center text-secondary py-5">
        <p class="mb-3">Nenhum orçamento cadastrado ainda.</p>
        <div><a href="/orcamentos/novo" class="btn btn-outline-primary">Criar o primeiro</a></div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Número</th>
                    <th>Cliente</th>
                    <th>Emissão</th>
                    <th>Validade</th>
                    <th>Pagamento</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orcamentos as $orcamento): ?>
                    <?php
                    // Só faz sentido avisar "expirado" enquanto o orçamento está em aberto.
                    $emAberto = in_array($orcamento->status(), [StatusOrcamento::Rascunho, StatusOrcamento::Enviado], true);
                    $expirado = $emAberto && $orcamento->estaExpirado($hoje);
                    ?>
                    <tr>
                        <td>
                            <a href="/orcamentos/<?= $orcamento->id() ?>" class="fw-semibold text-decoration-none">
                                <?= e($orcamento->numero()) ?>
                            </a>
                        </td>
                        <td><?= e($orcamento->cliente()->nome) ?></td>
                        <td><?= $orcamento->emitidoEm()->format('d/m/Y') ?></td>
                        <td class="<?= $expirado ? 'text-danger' : '' ?>">
                            <?= $orcamento->validoAte()->format('d/m/Y') ?>
                            <?php if ($expirado): ?><span class="badge text-bg-danger">expirado</span><?php endif ?>
                        </td>
                        <td><?= e($orcamento->formaPagamento()->rotulo()) ?></td>
                        <td class="text-end text-nowrap"><?= $orcamento->total()->formatar() ?></td>
                        <td>
                            <span class="badge text-bg-<?= cor_status($orcamento->status()) ?>">
                                <?= e($orcamento->status()->rotulo()) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>
