<?php
/**
 * Uma linha de item do formulário. O "_" no nome indica que é um pedaço
 * (parcial), não uma página inteira.
 *
 * Os nomes "itens[0][descricao]" fazem o PHP montar $_POST['itens'] como
 * um ARRAY de arrays: [['descricao' => ..., 'quantidade' => ...], ...]
 *
 * @var int|string $i     índice da linha ('__i__' no modelo usado pelo JavaScript)
 * @var array      $item  valores digitados
 */
$i = e((string) $i);
?>
<tr class="item">
    <td>
        <input type="text" name="itens[<?= $i ?>][descricao]" class="form-control"
               value="<?= e($item['descricao'] ?? '') ?>" placeholder="Ex.: Desenvolvimento de landing page" required>
    </td>
    <td style="width: 9rem">
        <input type="number" name="itens[<?= $i ?>][quantidade]" class="form-control"
               value="<?= e($item['quantidade'] ?? '1') ?>" step="0.01" min="0.01" required>
    </td>
    <td style="width: 12rem">
        <div class="input-group">
            <span class="input-group-text">R$</span>
            <input type="number" name="itens[<?= $i ?>][valor_unitario]" class="form-control"
                   value="<?= e($item['valor_unitario'] ?? '') ?>" step="0.01" min="0" required>
        </div>
    </td>
    <td class="text-end" style="width: 6rem">
        <button type="button" class="btn btn-sm btn-outline-danger remover-item" title="Remover item">Remover</button>
    </td>
</tr>
