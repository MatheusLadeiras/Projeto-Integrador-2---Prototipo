CREATE DATABASE IF NOT EXISTS marketplacedehardware
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE marketplacedehardware;

CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    cpf VARCHAR(11) NOT NULL,
    email VARCHAR(255) NOT NULL,
    nome_completo VARCHAR(255) NOT NULL,
    hash_senha VARCHAR(255) NOT NULL,
    saldo_disponivel DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    saldo_bloqueado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    reputacao_vendas DECIMAL(3,1) NOT NULL DEFAULT 5.0,
    role VARCHAR(20) NOT NULL DEFAULT 'CLIENTE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias (
    slug_categoria VARCHAR(100) PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modeloshardware (
    id_parte INT AUTO_INCREMENT PRIMARY KEY,
    fabricante VARCHAR(100) NOT NULL,
    linha_modelo VARCHAR(100) NOT NULL,
    especificacao_tecnica VARCHAR(255) NOT NULL,
    preco_mediano_historico DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    categoria VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anuncios (
    id_anuncio INT AUTO_INCREMENT PRIMARY KEY,
    codigo_anuncio VARCHAR(100) NOT NULL UNIQUE,
    vendedor INT NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    preco_venda DECIMAL(10,2) NOT NULL,
    aliquota_taxa_aplicada DECIMAL(5,2) NOT NULL DEFAULT 5.00,
    valor_taxa_plataforma DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    valor_liquido_vendedor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estado_item VARCHAR(50) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'ATIVO',
    id_parte INT NOT NULL,
    CONSTRAINT fk_anuncios_vendedor FOREIGN KEY (vendedor) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_anuncios_parte FOREIGN KEY (id_parte) REFERENCES modeloshardware(id_parte) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_anuncio INT NOT NULL UNIQUE,
    id_comprador INT NOT NULL,
    data_hora_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    valor_total_transacao DECIMAL(10,2) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'AGUARDANDO_ENVIO',
    data_limite_homologacao DATETIME NULL,
    CONSTRAINT fk_pedidos_anuncio FOREIGN KEY (id_anuncio) REFERENCES anuncios(id_anuncio) ON DELETE RESTRICT,
    CONSTRAINT fk_pedidos_comprador FOREIGN KEY (id_comprador) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_custodia (
    id_custodia_transacao INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT NOT NULL UNIQUE,
    montante_retido DECIMAL(10,2) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'RETIDA',
    CONSTRAINT fk_custodia_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS envios (
    id_envio INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT NOT NULL,
    codigo_rastreamento VARCHAR(100) NOT NULL UNIQUE,
    transportadora VARCHAR(120) NOT NULL,
    data_despacho DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_entrega_efetiva DATETIME NULL,
    CONSTRAINT fk_envios_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS disputas (
    protocolo_disputa VARCHAR(40) PRIMARY KEY,
    id_pedido INT NOT NULL UNIQUE,
    id_moderador INT NULL,
    motivo VARCHAR(40) NOT NULL,
    relatorio_comprador TEXT NOT NULL,
    data_abertura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(30) NOT NULL DEFAULT 'ABERTA',
    veredito VARCHAR(30) NOT NULL DEFAULT 'PENDENTE',
    justificativa_veredito TEXT NULL,
    CONSTRAINT fk_disputas_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    CONSTRAINT fk_disputas_moderador FOREIGN KEY (id_moderador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evidencias_disputa (
    id_evidencia INT AUTO_INCREMENT PRIMARY KEY,
    protocolo_disputa VARCHAR(40) NOT NULL,
    hash_arquivo VARCHAR(64) NOT NULL,
    url_armazenamento VARCHAR(255) NOT NULL,
    tipo_mime VARCHAR(100) NOT NULL,
    data_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_evidencias_disputa FOREIGN KEY (protocolo_disputa) REFERENCES disputas(protocolo_disputa) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
