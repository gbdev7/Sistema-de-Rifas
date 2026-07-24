-- Script de criação do Banco de Dados Atualizado
CREATE DATABASE IF NOT EXISTS sistema_rifas;
USE sistema_rifas;

-- 1. Tabela Única de Usuários com regras UNIQUE para CPF e Email
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(14) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('cliente', 'admin') DEFAULT 'cliente',
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insere automaticamente a conta do Gabriel como Administrador
INSERT IGNORE INTO usuarios (nome, cpf, email, senha, tipo) VALUES 
('teste', '000.000.000-00', 'admin@hotmail.com', '000000', 'admin');

-- 2. Tabela de Rifas (Prêmios criados pelo Admin)
CREATE TABLE IF NOT EXISTS rifas (
    id_rifa INT AUTO_INCREMENT PRIMARY KEY,
    nome_premio VARCHAR(150) NOT NULL,
    descricao TEXT,
    valor_numero DECIMAL(10,2) NOT NULL,
    quantidade_numeros INT DEFAULT 1000,
    status ENUM('ativo', 'sorteado') DEFAULT 'ativo',
    numero_sorteado INT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabela de Números Comprados
CREATE TABLE IF NOT EXISTS bilhetes (
    id_bilhete INT AUTO_INCREMENT PRIMARY KEY,
    id_rifa INT,
    id_usuario INT,
    numero_escolhido INT NOT NULL,
    data_compra TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_rifa) REFERENCES rifas(id_rifa),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    UNIQUE KEY numero_unico_por_rifa (id_rifa, numero_escolhido) 
);
