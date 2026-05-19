-- ====================================================================
-- BANCO DE DADOS: SHELEGANZ E-COMMERCE (Fast Fashion & Global Lifestyle)
-- SISTEMA GERENCIADOR: MySQL / MariaDB
-- ====================================================================

CREATE DATABASE IF NOT EXISTS sheleganz_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sheleganz_db;

-- 1. TABELA DE UTILIZADORES (Usuários)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    phone VARCHAR(20) NULL,
    address TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. TABELA DE CATEGORIAS
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) UNIQUE NOT NULL,
    name_pt VARCHAR(50) NOT NULL,
    name_en VARCHAR(50) NOT NULL,
    icon VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. TABELA DE PRODUTOS (Suporte a operações CRUD completo)
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    sku VARCHAR(30) UNIQUE NOT NULL,
    title_pt VARCHAR(150) NOT NULL,
    title_en VARCHAR(150) NOT NULL,
    description_pt TEXT NOT NULL,
    description_en TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    old_price DECIMAL(10, 2) NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(255) NOT NULL,
    rating DECIMAL(3, 1) DEFAULT 4.5,
    reviews_count INT DEFAULT 0,
    is_flash_sale BOOLEAN DEFAULT FALSE,
    is_trending BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- 4. TABELA DE PEDIDOS
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'USD',
    shipping_address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    status ENUM('pending', 'paid', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    tracking_code VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. TABELA DE ITENS DO PEDIDO
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    size VARCHAR(10) NOT NULL DEFAULT 'M',
    color VARCHAR(30) NOT NULL DEFAULT 'Standard',
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- ====================================================================
-- DADOS DE EXEMPLO (SEED DATA)
-- ====================================================================

-- Inserção de Usuários Padrão (Senha padrão: 'senha123' -> hash fictício para seed)
INSERT INTO users (name, email, password_hash, role, phone, address) VALUES
('Administrador Global', 'admin@sheleganz.com', '$2y$10$Y14Egh4c/R/yD0mZ9a3.teuK72eC0iP4QvK8vJ7/E3P0Fv6zM4Ua2', 'admin', '+55 11 99999-0000', 'Av. Paulista, 1000 - São Paulo, SP'),
('Maria Oliveira Silva', 'maria@cliente.com', '$2y$10$Y14Egh4c/R/yD0mZ9a3.teuK72eC0iP4QvK8vJ7/E3P0Fv6zM4Ua2', 'customer', '+55 21 98888-1111', 'Rua das Flores, 42, Apto 302 - Copacabana, Rio de Janeiro, RJ');

-- Inserção de Categorias
INSERT INTO categories (id, slug, name_pt, name_en, icon) VALUES
(1, 'vestidos', 'Vestidos de Verão', 'Summer Dresses', 'Sparkles'),
(2, 'tops', 'Blusas & Tops', 'Blouses & Tops', 'Shirt'),
(3, 'calcados', 'Sapatos & Tênis', 'Shoes & Sneakers', 'Footwear'),
(4, 'acessorios', 'Bolsas & Óculos', 'Bags & Glasses', 'ShoppingBag'),
(5, 'beleza', 'Maquiagem & Beleza', 'Makeup & Beauty', 'Smile');

-- Inserção de Produtos Inspirados na SHEIN (Moda Rápida, Alta Tendência)
INSERT INTO products (category_id, sku, title_pt, title_en, description_pt, description_en, price, old_price, stock, image_url, rating, reviews_count, is_flash_sale, is_trending) VALUES
(1, 'DRS-901', 'Vestido Midi Plissado Floral Elegante', 'Elegant Floral Pleated Midi Dress', 'Vestido leve com estampa floral estilo romântico, alças ajustáveis e cintura elástica. Perfeito para festas de verão e passeios ao pôr do sol.', 'Lightweight dress with romantic floral print, adjustable straps and elastic waist. Perfect for summer parties and sunset walks.', 28.99, 45.00, 85, 'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?auto=format&fit=crop&q=80&w=800', 4.8, 1420, 1, 1),
(1, 'DRS-902', 'Vestido Canelado Justo Gola Alta Preto', 'Black Ribbed Bodycon Turtleneck Dress', 'Vestido de malha canelada premium que modela o corpo. Toque super macio e caimento impecável para looks noturnos.', 'Premium ribbed knit bodycon dress. Super soft touch and flawless fit for night out outfits.', 19.50, 32.00, 120, 'https://images.unsplash.com/photo-1539008835657-9e8e9680c956?auto=format&fit=crop&q=80&w=800', 4.6, 890, 0, 1),
(2, 'TOP-304', 'Cropped Corset de Cetim com Renda', 'Satin Corset Crop Top with Lace', 'Corset estruturado com barbatanas flexíveis e acabamento em renda delicada no decote. Fechamento em zíper nas costas.', 'Structured corset with flexible boning and delicate lace trim on the neckline. Back zipper closure.', 15.99, 25.00, 200, 'https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?auto=format&fit=crop&q=80&w=800', 4.9, 2350, 1, 1),
(2, 'TOP-305', 'Blusa de Tricô Modal com Mangas Bufantes', 'Modal Knit Blouse with Puff Sleeves', 'Blusa charmosa em tricô leve com mangas bufantes em organza transparente. Sofisticação imediata ao seu visual.', 'Charming light knit blouse with sheer organza puff sleeves. Immediate sophistication for your look.', 22.00, 35.00, 60, 'https://images.unsplash.com/photo-1554568218-0f1715e72254?auto=format&fit=crop&q=80&w=800', 4.7, 412, 0, 0),
(3, 'SHO-101', 'Sandália de Salto Bloco com Tiras de Strass', 'Rhinestone Strappy Block Heel Sandals', 'Sandália glamourosa com tiras brilhantes de strass e salto bloco confortável de 7cm. Ideal para casamentos e balada.', 'Glamorous sandals with shiny rhinestone straps and comfortable 7cm block heel. Ideal for weddings and clubbing.', 34.50, 55.00, 45, 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?auto=format&fit=crop&q=80&w=800', 4.8, 670, 1, 1),
(3, 'SHO-102', 'Tênis Plataforma Chunky Branco Minimalista', 'Minimalist White Chunky Platform Sneakers', 'Tênis urbano com solado plataforma super leve de 5cm. Palmilha anatômica acolchoada para uso diário sem cansar.', 'Urban sneakers with ultra-light 5cm platform sole. Cushioned anatomic insole for daily wear without fatigue.', 39.99, 60.00, 150, 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&q=80&w=800', 4.9, 3100, 0, 1),
(4, 'ACC-502', 'Bolsa Tiracolo Matelassê com Corrente Dourada', 'Quilted Crossbody Bag with Gold Chain', 'Bolsa elegante em couro sintético premium com costura matelassê geométrica e alça de corrente dourada trançada.', 'Elegant bag in premium synthetic leather with geometric quilted stitching and braided gold chain strap.', 24.99, 40.00, 95, 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&q=80&w=800', 4.7, 1280, 1, 1),
(4, 'ACC-505', 'Óculos de Sol Vintage Cat-Eye Tartaruga', 'Vintage Tortoiseshell Cat-Eye Sunglasses', 'Óculos de sol estilo gatinho com armação em acetato estampa tartaruga e lentes com proteção UV400 máxima.', 'Cat-eye sunglasses with tortoiseshell acetate frame and lenses with maximum UV400 protection.', 12.50, 20.00, 300, 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&q=80&w=800', 4.5, 930, 0, 0),
(5, 'BEU-701', 'Paleta de Sombras Sunset Glow 18 Cores', 'Sunset Glow 18-Color Eyeshadow Palette', 'Paleta hiperpigmentada com acabamentos matte aveludado e brilho duocromático. Longa duração e fácil esfumado.', 'Hyper-pigmented palette with velvety matte and duochrome shimmer finishes. Long-lasting and easy blending.', 18.00, 30.00, 110, 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?auto=format&fit=crop&q=80&w=800', 4.9, 5400, 1, 1);

-- Inserção de Pedido de Exemplo
INSERT INTO orders (user_id, total_amount, currency, shipping_address, payment_method, status, tracking_code) VALUES
(2, 69.48, 'USD', 'Rua das Flores, 42, Apto 302 - Copacabana, Rio de Janeiro, RJ', 'Cartão de Crédito (•••• 4321)', 'shipped', 'SHN987654321BR');

INSERT INTO order_items (order_id, product_id, quantity, unit_price, size, color) VALUES
(1, 1, 1, 28.99, 'M', 'Estampa Floral'),
(1, 3, 1, 15.99, 'P', 'Preto Renda'),
(1, 7, 1, 24.50, 'Único', 'Dourado');
