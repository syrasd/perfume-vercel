-- Hubb Perfumes : database setup (MySQL / MariaDB)
-- phpMyAdmin > Import > yeh file select karein
CREATE DATABASE IF NOT EXISTS perfume_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perfume_store;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS admins;

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);

-- LOGIN: yahan apni email likhein (chhote huroof). Password: Flora@123
INSERT INTO admins (email, password_hash) VALUES
('admin@hubb.com', '$2y$10$0jxmH8iUJFmtzWJFiDqi7uKS/lqK1Z7eUUtZbvDQbskEQzhpKYe5q');

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  brand VARCHAR(80) NOT NULL DEFAULT 'Hubb',
  category ENUM('Women','Men','Unisex') NOT NULL DEFAULT 'Unisex',
  notes VARCHAR(150) NOT NULL DEFAULT '',
  description VARCHAR(300) NOT NULL DEFAULT '',
  size_ml INT UNSIGNED NOT NULL DEFAULT 50,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  image_url VARCHAR(500) NOT NULL DEFAULT '',
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO products (name, brand, category, notes, description, size_ml, price, stock, image_url) VALUES
('Flora','Hubb','Women','Rose, Peony, Musk','A soft, fresh rose scent for everyday elegance.',50,3500,25,'#flora'),
('Gulab Noor','Hubb','Women','Taif Rose, Saffron, Amber','Rich rose warmed with saffron and amber.',50,4200,18,''),
('Oud Malik','Hubb','Men','Oud, Leather, Spice','Deep and bold oud for evenings.',100,6800,12,''),
('Velvet Musk','Hubb','Unisex','White Musk, Iris, Vanilla','Clean musk with a velvety finish.',50,3200,30,''),
('Midnight Amber','Hubb','Men','Amber, Tonka, Patchouli','Warm amber made for winter nights.',100,5400,9,''),
('Jasmine Dawn','Hubb','Women','Jasmine, Neroli, Pear','Bright white florals for the morning.',30,2400,40,''),
('Citrus Breeze','Hubb','Unisex','Bergamot, Lemon, Green Tea','Light and refreshing for summer.',100,2900,35,''),
('Royal Saffron','Hubb','Unisex','Saffron, Sandalwood, Rose','A regal blend with a long trail.',50,5900,7,''),
('Ocean Drift','Hubb','Men','Sea Salt, Sage, Cedar','Crisp aquatic freshness.',100,3600,22,''),
('Vanilla Bloom','Hubb','Women','Vanilla, Orchid, Caramel','Sweet, cosy and feminine.',50,3800,0,'');
