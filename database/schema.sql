-- Estrutura do banco. "IF NOT EXISTS" permite rodar este arquivo várias vezes sem erro.

CREATE TABLE IF NOT EXISTS orcamentos (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    ano               INTEGER NOT NULL,
    sequencial        INTEGER NOT NULL,
    numero            TEXT    NOT NULL UNIQUE,          -- ex.: ORC-2026-0001

    -- Os dados do cliente são COPIADOS para o orçamento (um "retrato").
    -- Se o cliente mudar de e-mail amanhã, o orçamento antigo continua
    -- mostrando os dados de quando foi emitido, como um documento deve ser.
    cliente_nome      TEXT    NOT NULL,
    cliente_email     TEXT,
    cliente_telefone  TEXT,
    cliente_documento TEXT,

    -- Escolhidos só na APROVAÇÃO: ficam NULL enquanto o orçamento está em aberto.
    forma_pagamento   TEXT,                             -- valor do enum FormaPagamento
    parcelas          INTEGER,                          -- 1 = à vista
    status            TEXT    NOT NULL,                 -- valor do enum StatusOrcamento
    emitido_em        TEXT    NOT NULL,                 -- 'Y-m-d H:i:s'
    validade_em_dias  INTEGER NOT NULL,
    observacoes       TEXT,

    UNIQUE (ano, sequencial)                            -- impede número repetido no mesmo ano
);

CREATE TABLE IF NOT EXISTS itens_orcamento (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    orcamento_id            INTEGER NOT NULL REFERENCES orcamentos (id) ON DELETE CASCADE,
    posicao                 INTEGER NOT NULL,           -- mantém a ordem dos itens
    descricao               TEXT    NOT NULL,
    quantidade              REAL    NOT NULL,
    valor_unitario_centavos INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_itens_orcamento ON itens_orcamento (orcamento_id);
