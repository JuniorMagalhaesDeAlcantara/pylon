ALTER TABLE fin_cobrancas
  ADD cancelado_por INT UNSIGNED NULL,
  ADD cancelado_em  DATETIME NULL;
ALTER TABLE fin_pagamentos
  ADD estornado_por INT UNSIGNED NULL,
  ADD estornado_em  DATETIME NULL;
