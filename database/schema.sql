-- Sistema Web de Gestão de Pedidos e Entregas de um Restaurante
-- Execute UMA vez no phpMyAdmin (separador SQL) ou: mysql -u root < schema.sql
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS restaurante CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurante;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  telefone VARCHAR(30) DEFAULT NULL,
  senha VARCHAR(255) NOT NULL,
  perfil ENUM('cliente','administrador','funcionario','entregador') NOT NULL DEFAULT 'cliente',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  descricao VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pratos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT NOT NULL,
  nome VARCHAR(120) NOT NULL,
  descricao TEXT,
  preco DECIMAL(10,2) NOT NULL,
  imagem VARCHAR(255) DEFAULT NULL,
  disponivel TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promocoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(120) NOT NULL,
  prato_id INT NOT NULL,
  desconto DECIMAL(5,2) NOT NULL,           -- percentagem (ex.: 15 = 15%)
  data_inicio DATE NOT NULL,
  data_fim DATE NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (prato_id) REFERENCES pratos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  taxa_entrega DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  estado ENUM('recebido','confirmado','em_preparacao','pronto','saiu_entrega','entregue','concluido','cancelado','rejeitado') NOT NULL DEFAULT 'recebido',
  tipo_entrega ENUM('levantamento','delivery') NOT NULL,
  morada VARCHAR(255) DEFAULT NULL,
  contacto VARCHAR(30) NOT NULL,
  observacoes VARCHAR(255) DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS itens_pedido (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  prato_id INT DEFAULT NULL,
  nome_prato VARCHAR(120) NOT NULL,         -- guarda o nome no momento da compra
  quantidade INT NOT NULL,
  preco_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (prato_id) REFERENCES pratos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagamentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL UNIQUE,
  metodo ENUM('numerario','transferencia','movel') NOT NULL,
  estado ENUM('pendente','pago','falhado') NOT NULL DEFAULT 'pendente',
  referencia VARCHAR(100) DEFAULT NULL,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entregas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL UNIQUE,
  entregador_id INT NOT NULL,
  morada VARCHAR(255) NOT NULL,
  estado ENUM('atribuida','saiu','entregue') NOT NULL DEFAULT 'atribuida',
  atribuida_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  entregue_em DATETIME DEFAULT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (entregador_id) REFERENCES usuarios(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  pedido_id INT DEFAULT NULL,
  mensagem VARCHAR(255) NOT NULL,
  lida TINYINT(1) NOT NULL DEFAULT 0,
  criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historico_estados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  estado VARCHAR(30) NOT NULL,
  usuario_id INT DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS atividades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT DEFAULT NULL,
  acao VARCHAR(255) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS configuracoes (
  chave VARCHAR(50) PRIMARY KEY,
  valor TEXT
) ENGINE=InnoDB;

-- ===== Dados iniciais (menu real do restaurante Buvane) =====
INSERT IGNORE INTO configuracoes (chave, valor) VALUES
('nome_restaurante', 'Buvane'),
('slogan', 'Bom comer, boa música, boas memórias!'),
('endereco', 'Belo Horizonte, Rua das Hortênsias (paragem Palhota)'),
('telefone', '845 177 958 / 843 015 233'),
('horario', 'Faça já a sua reserva: 845 177 958 / 843 015 233'),
('taxa_entrega', '100'),
('aviso_promocao', 'Domingo é dia de pizza: paga uma, leva duas — todos os domingos!'),
('info_transferencia', 'Dados bancários por definir (Administrador > Definições).'),
('info_movel', 'Número M-Pesa / e-Mola por definir (Administrador > Definições).');

INSERT INTO categorias (nome, descricao) VALUES
('Sandes','Hambúrgueres, tostas e sandes'),
('Pratos Principais','Pratos servidos com acompanhante'),
('Grelhados por Kg','Carnes e peixe grelhados ao peso'),
('Petiscos','Petiscos e porções'),
('Combos de Porções','Combos de porções para 2 e 4 pessoas'),
('Pizzas','Pizza artesanal'),
('Doses Extras','Acompanhantes em dose extra'),
('Extras de Pizza','Ingredientes extra para pizzas'),
('Bebidas e Bar','Cervejas, refrigerantes, sumos e águas'),
('Promoções e Combos','Combos e ofertas especiais');

INSERT INTO pratos (categoria_id, nome, descricao, preco, disponivel) VALUES
(1,'Hambúrguer simples','',200.00,1),
(1,'Hambúrguer completo','',250.00,1),
(1,'Prego no pão','',300.00,1),
(1,'Bifana','',350.00,1),
(1,'Tosta de frango','',250.00,1),
(1,'Tosta de atum','',250.00,1),
(1,'Sandes de ovo','',100.00,1),
(1,'Omolete misto','',200.00,1),
(2,'Bife à Buvane c/ batata','',600.00,1),
(2,'Prego no prato','',550.00,1),
(2,'Tibone 250g c/ batata','',850.00,1),
(2,'Costeletas de porco c/ batata','',800.00,1),
(2,'Lulas c/ legumes','',800.00,1),
(2,'Camarão grelhado c/ batata','',900.00,1),
(2,'Posta de peixe pedra c/ batata','',750.00,1),
(2,'Frango inteiro c/ batata','',850.00,1),
(2,'1/2 Frango c/ batata','',450.00,1),
(2,'1/4 Frango c/ batata','',300.00,1),
(3,'1kg Carne de porco','',850.00,1),
(3,'500g Carne de porco','',550.00,1),
(3,'1kg Tchac','',950.00,1),
(3,'500g Tchac','',450.00,1),
(3,'1kg de Picanha','',2200.00,1),
(3,'500g de Picanha','',1100.00,1),
(3,'1kg Peixe pedra','',1200.00,1),
(3,'500g Peixe pedra','',650.00,1),
(4,'Dose de 4 azinhas c/ batata','',400.00,1),
(4,'Chouriço c/ batata','',450.00,1),
(4,'Dose de 6 babalazas c/ batata','',350.00,1),
(4,'Camarão alhinho','',500.00,1),
(4,'Água e sal de frango','',250.00,1),
(4,'Dobrada','',300.00,1),
(4,'Rabada','',350.00,1),
(4,'Mix mariscos','',400.00,1),
(4,'Mix carnes','',400.00,1),
(5,'Combo porções 2 pessoas (azinhas / babalaza / porco / tchac)','',1500.00,1),
(5,'Combo porções 4 pessoas (azinhas / babalaza / porco / tchac)','',2800.00,1),
(5,'Combo porções 2 pessoas (picanha / barriga de porco / azinhas / babalaza)','',2200.00,1),
(5,'Combo porções 4 pessoas (picanha / barriga de porco / azinhas / babalaza)','',4000.00,1),
(6,'Pizza Margarita','Tomate cereja, manjericão, queijo',500.00,1),
(6,'Pizza Vegetariana','Cebola, pimento, cogumelos, azeitona, milho doce, queijo',550.00,1),
(6,'Pizza Frango','Frango, cebola, pimento, cogumelo, azeitona, queijo',750.00,1),
(6,'Pizza Atum','Atum, cebola, azeitona, queijo',700.00,1),
(6,'Pizza Regina','Fiambre, cogumelos, queijo',750.00,1),
(6,'Pizza Mexicana','Carne, chouriço, azeitona, picante, queijo',850.00,1),
(6,'Pizza Pepperoni','Pepperoni, azeitona, alho, mozarela, parmesão',850.00,1),
(6,'Pizza Buvane','Frango, carne, salame, cogumelos, molho BBQ, queijo',850.00,1),
(6,'Pizza 4 Estações','Frango, atum, fiambre, carne, chouriço, cogumelos, azeitonas, queijo',900.00,1),
(6,'Pizza Mariscos','Camarão, lulas, miolo de caranguejo, queijo',900.00,1),
(7,'Xima (dose extra)','',100.00,1),
(7,'Batata (dose extra)','',150.00,1),
(7,'Arroz (dose extra)','',200.00,1),
(7,'Legumes (dose extra)','',300.00,1),
(7,'Salada (dose extra)','',200.00,1),
(8,'Extra vegetais e molhos','',150.00,1),
(8,'Extra queijos','',200.00,1),
(8,'Extra carnes','',250.00,1),
(10,'Combo Família (2 pizzas diferentes + 1 frango inteiro)','Promoção de sábado e domingo. Indique os sabores das pizzas nas observações.',1500.00,1),
(10,'Combo Especial (pizza da casa + pizza tradicional + lasanha 400g)','Sábado e domingo. Indique os sabores das pizzas nas observações.',1500.00,1),
(10,'Hambúrguer completo + azinhas','Promoção Buvane.',650.00,1);
