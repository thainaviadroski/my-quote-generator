<?php
/**
 * Layout comum a todas as páginas.
 *
 * @var string $conteudo HTML da página (gerado pela View)
 * @var string $titulo
 * @var \Thain\MyQuoteGenerator\Http\Sessao $sessao
 */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Orçamentos') ?> · MyQuoteGenerator</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand navbar-dark bg-dark mb-4 d-print-none">
    <div class="container">
        <a class="navbar-brand" href="/orcamentos">MyQuoteGenerator</a>
        <div class="navbar-nav">
            <a class="nav-link" href="/orcamentos">Orçamentos</a>
            <a class="nav-link" href="/orcamentos/novo">Novo orçamento</a>
        </div>
    </div>
</nav>

<main class="container pb-5">
    <?php foreach ($sessao->consumirFlash() as [$tipo, $mensagem]): ?>
        <div class="alert alert-<?= e($tipo) ?> alert-dismissible fade show d-print-none" role="alert">
            <?= e($mensagem) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endforeach ?>

    <?= $conteudo /* já é HTML gerado por nós: NÃO escapar */ ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Vale para qualquer campo com data-mascara, em qualquer página -->
<script src="/js/mascaras.js"></script>
</body>
</html>
