<?php
/**
 * @var list<\Thain\MyQuoteGenerator\Domain\Orcamento> $orcamentos
 * @var string $busca
 * @var ?StatusOrcamento $statusFiltro
 * @var DateTimeImmutable $hoje
 */

use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Orçamentos</h1>
    <a href="/orcamentos/novo" class="btn btn-primary">+ Novo orçamento</a>
</div>

<!--
    Formulário de FILTRO com method="get": os campos vão para a URL
    (/orcamentos?busca=maria&status=enviado). Assim o resultado pode ser
    favoritado/compartilhado e o F5 funciona. GET não altera nada no
    servidor, por isso não precisa de token CSRF.
-->
<form method="get" action="/orcamentos" class="row g-2 mb-3">
    <div class="col-sm-6 col-md-5">
        <input type="search" name="busca" value="<?= e($busca) ?>" class="form-control"
               placeholder="Buscar por cliente ou número" aria-label="Buscar">
    </div>
    <div class="col-sm-4 col-md-3">
        <select name="status" class="form-select" aria-label="Status">
            <option value="">Todos os status</option>
            <?php foreach (StatusOrcamento::cases() as $status): ?>
                <option value="<?= e($status->value) ?>" <?= $status === $statusFiltro ? 'selected' : '' ?>>
                    <?= e($status->rotulo()) ?>
                </option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary">Filtrar</button>
        <?php if ($busca !== '' || $statusFiltro !== null): ?>
            <a href="/orcamentos" class="btn btn-link">Limpar</a>
        <?php endif ?>
    </div>
</form>

<?php if ($orcamentos === [] && ($busca !== '' || $statusFiltro !== null)): ?>
    <div class="card card-body text-center text-secondary py-5">
        Nenhum orçamento encontrado com esses filtros.
    </div>
<?php elseif ($orcamentos === []): ?>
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
                    $expirado = $orcamento->status()->estaEmAberto() && $orcamento->estaExpirado($hoje);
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
                        <td>
                            <?php if ($orcamento->condicaoPagamento() !== null): ?>
                                <?= e($orcamento->condicaoPagamento()->rotulo()) ?>
                            <?php else: ?>
                                <span class="text-secondary">na aprovação</span>
                            <?php endif ?>
                        </td>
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
