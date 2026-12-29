-- MIGRAÇÃO 001: a forma de pagamento passa a ser escolhida na aprovação.
--
-- Bancos novos já nascem certos (schema.sql). Esta migração serve para quem
-- já tinha um banco com a estrutura antiga, sem perder os orçamentos.
--
-- O SQLite não consegue tirar o NOT NULL de uma coluna com ALTER TABLE.
-- A receita oficial (https://sqlite.org/lang_altertable.html) é:
-- criar a tabela nova, copiar os dados, apagar a antiga e renomear a nova.
-- Quem executa este arquivo (Conexao::migrar) desliga as chaves estrangeiras
-- e abre uma transação em volta dele.

CREATE TABLE orcamentos_nova (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    ano               INTEGER NOT NULL,
    sequencial        INTEGER NOT NULL,
    numero            TEXT    NOT NULL UNIQUE,
    cliente_nome      TEXT    NOT NULL,
    cliente_email     TEXT,
    cliente_telefone  TEXT,
    cliente_documento TEXT,
    forma_pagamento   TEXT,
    parcelas          INTEGER,
    status            TEXT    NOT NULL,
    emitido_em        TEXT    NOT NULL,
    validade_em_dias  INTEGER NOT NULL,
    observacoes       TEXT,
    UNIQUE (ano, sequencial)
);

-- Regras da conversão:
--  * em aberto/recusado: a forma "pré-escolhida" deixa de existir (NULL);
--  * aprovado com forma que continua existindo: mantém, à vista (1x);
--  * aprovado com forma removida (espécie, crédito parcelado sem nº de parcelas):
--    volta para "enviado", para ser aprovado de novo escolhendo a forma.
INSERT INTO orcamentos_nova (
    id, ano, sequencial, numero,
    cliente_nome, cliente_email, cliente_telefone, cliente_documento,
    forma_pagamento, parcelas, status, emitido_em, validade_em_dias, observacoes
)
SELECT
    id, ano, sequencial, numero,
    cliente_nome, cliente_email, cliente_telefone, cliente_documento,
    CASE WHEN status = 'aprovado' AND forma_pagamento IN ('pix', 'boleto', 'cartao_debito', 'cartao_credito')
         THEN forma_pagamento END,
    CASE WHEN status = 'aprovado' AND forma_pagamento IN ('pix', 'boleto', 'cartao_debito', 'cartao_credito')
         THEN 1 END,
    CASE WHEN status = 'aprovado' AND forma_pagamento NOT IN ('pix', 'boleto', 'cartao_debito', 'cartao_credito')
         THEN 'enviado' ELSE status END,
    emitido_em, validade_em_dias, observacoes
FROM orcamentos;

DROP TABLE orcamentos;

ALTER TABLE orcamentos_nova RENAME TO orcamentos;
