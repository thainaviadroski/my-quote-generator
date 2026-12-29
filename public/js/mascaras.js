/*
 * Máscaras de digitação, em JavaScript puro (sem biblioteca).
 *
 * Uso no HTML:  <input data-mascara="documento">  ou  data-mascara="telefone"
 *
 * Os padrões são os MESMOS da classe PHP src/Http/Mascara.php: cada "0"
 * recebe um dígito e o resto é copiado. O servidor reaplica a máscara,
 * então o JavaScript serve só para o conforto de quem digita.
 */
(() => {
    const apenasDigitos = (texto) => texto.replace(/\D/g, '');

    // Escolhe o padrão conforme a quantidade de dígitos digitados até agora.
    const padroes = {
        // Até 11 dígitos é CPF; a partir do 12º vira CNPJ.
        documento: (d) => (d.length <= 11 ? '000.000.000-00' : '00.000.000/0000-00'),
        // Até 10 dígitos é fixo; com 11 é celular (o 9 a mais).
        telefone: (d) => (d.length <= 10 ? '(00) 0000-0000' : '(00) 00000-0000'),
    };

    const limites = { documento: 14, telefone: 11 };   // máximo de dígitos

    function aplicarPadrao(digitos, padrao) {
        let resultado = '';
        let i = 0;

        for (const caractere of padrao) {
            if (i >= digitos.length) break;   // não deixa "(11) " pendurado no fim
            resultado += caractere === '0' ? digitos[i++] : caractere;
        }

        return resultado;
    }

    function formatar(campo) {
        const tipo = campo.dataset.mascara;
        const valorAntigo = campo.value;

        // Quantos dígitos havia ANTES do cursor? Depois de reformatar, o cursor
        // volta para logo após esse mesmo dígito (senão ele pularia para o fim
        // quando o usuário corrige algo no meio do número).
        const cursor = campo.selectionStart ?? valorAntigo.length;
        const digitosAntesDoCursor = apenasDigitos(valorAntigo.slice(0, cursor)).length;

        const digitos = apenasDigitos(valorAntigo).slice(0, limites[tipo]);
        const novoValor = aplicarPadrao(digitos, padroes[tipo](digitos));

        if (novoValor === valorAntigo) return;
        campo.value = novoValor;

        // Só reposiciona se o campo está em foco (na carga da página não está).
        if (document.activeElement !== campo) return;

        let posicao = 0;
        let contados = 0;
        while (posicao < novoValor.length && contados < digitosAntesDoCursor) {
            if (/\d/.test(novoValor[posicao])) contados++;
            posicao++;
        }
        campo.setSelectionRange(posicao, posicao);
    }

    document.querySelectorAll('[data-mascara]').forEach((campo) => {
        if (!padroes[campo.dataset.mascara]) return;   // tipo desconhecido: ignora

        // "input" dispara a cada tecla, ao colar e ao usar o autocompletar.
        campo.addEventListener('input', () => formatar(campo));
        formatar(campo);   // formata o valor que já veio preenchido (tela de edição)
    });
})();
