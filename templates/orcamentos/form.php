<?php
/**
 * @var \Thain\MyQuoteGenerator\Http\OrcamentoFormulario $form
 * @var \Thain\MyQuoteGenerator\Http\Sessao $sessao
 * @var \Thain\MyQuoteGenerator\Http\View $this
 */

use Thain\MyQuoteGenerator\Domain\FormaPagamento;

$d = $form->dados();
$itens = $d['itens'] ?: [[]];   // sempre mostra pelo menos uma linha
?>
<h1 class="h3 mb-4">Novo orçamento</h1>

<?php if ($form->erros() !== []): ?>
    <div class="alert alert-danger">
        <strong>Corrija os itens abaixo:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($form->erros() as $erro): ?>
                <li><?= e($erro) ?></li>
            <?php endforeach ?>
        </ul>
    </div>
<?php endif ?>

<form method="post" action="/orcamentos">
    <input type="hidden" name="_csrf" value="<?= e($sessao->csrfToken()) ?>">

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">Cliente</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label" for="cliente-nome">Nome *</label>
                <input type="text" id="cliente-nome" name="cliente[nome]" class="form-control"
                       value="<?= e($d['cliente']['nome']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="cliente-documento">CPF / CNPJ</label>
                <input type="text" id="cliente-documento" name="cliente[documento]" class="form-control"
                       value="<?= e($d['cliente']['documento']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="cliente-email">E-mail</label>
                <input type="email" id="cliente-email" name="cliente[email]" class="form-control"
                       value="<?= e($d['cliente']['email']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="cliente-telefone">Telefone</label>
                <input type="tel" id="cliente-telefone" name="cliente[telefone]" class="form-control"
                       value="<?= e($d['cliente']['telefone']) ?>">
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
            Serviços
            <button type="button" id="adicionar-item" class="btn btn-sm btn-outline-primary">+ Adicionar item</button>
        </div>
        <div class="table-responsive">
            <table id="itens" class="table tabela-itens mb-0">
                <thead class="table-light">
                <tr>
                    <th>Descrição</th>
                    <th>Quantidade</th>
                    <th>Valor unitário</th>
                    <th></th>
                </tr>
                </thead>
                <tbody data-proximo="<?= count($itens) ?>">
                <?php foreach (array_values($itens) as $i => $item): ?>
                    <?= $this->parcial('orcamentos/_item', ['i' => $i, 'item' => $item]) ?>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">Condições</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label" for="forma-pagamento">Forma de pagamento *</label>
                <select id="forma-pagamento" name="forma_pagamento" class="form-select" required>
                    <?php foreach (FormaPagamento::cases() as $forma): ?>
                        <option value="<?= e($forma->value) ?>" <?= $forma->value === $d['forma_pagamento'] ? 'selected' : '' ?>>
                            <?= e($forma->rotulo()) ?>
                            <?= $forma->percentualDesconto() > 0 ? '(' . formatar_numero($forma->percentualDesconto()) . '% de desconto)' : '' ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="validade">Validade (dias) *</label>
                <input type="number" id="validade" name="validade_em_dias" class="form-control"
                       value="<?= e($d['validade_em_dias']) ?>" min="1" max="365" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="observacoes">Observações</label>
                <textarea id="observacoes" name="observacoes" class="form-control" rows="3"><?= e($d['observacoes']) ?></textarea>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Salvar orçamento</button>
        <a href="/orcamentos" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<!--
    <template>: HTML que o navegador NÃO exibe. O JavaScript copia este modelo
    a cada clique em "Adicionar item", trocando __i__ por um índice novo.
-->
<template id="modelo-item">
    <?= $this->parcial('orcamentos/_item', ['i' => '__i__', 'item' => []]) ?>
</template>

<script>
    const corpo = document.querySelector('#itens tbody');
    const modelo = document.querySelector('#modelo-item');
    let proximo = Number(corpo.dataset.proximo);

    document.querySelector('#adicionar-item').addEventListener('click', () => {
        corpo.insertAdjacentHTML('beforeend', modelo.innerHTML.replaceAll('__i__', proximo++));
        corpo.querySelector('tr.item:last-child input').focus();
    });

    // Um único "ouvinte" no tbody atende também as linhas criadas depois
    // (técnica chamada "event delegation").
    corpo.addEventListener('click', (evento) => {
        if (!evento.target.matches('.remover-item')) return;

        if (corpo.querySelectorAll('tr.item').length > 1) {
            evento.target.closest('tr').remove();
        }
    });
</script>
