-- ShopSphere v2 database. Import in phpMyAdmin (Import tab) or: mysql -u root < schema.sql
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS shopsphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopsphere;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS wishlist, reviews, order_items, orders, cart_items, products, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,                       -- bcrypt hash
  phone VARCHAR(20) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  icon VARCHAR(10) NOT NULL DEFAULT '🛍️'
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  old_price DECIMAL(10,2) DEFAULT NULL,                 -- when set (and higher than price) the product is "on sale"
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(120) DEFAULT NULL,                      -- file name inside uploads/products/
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_cart (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  UNIQUE KEY uq_wish (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review (product_id, user_id),           -- one review per user per product
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  shipping DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('pending','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  payment_method ENUM('cod','card') NOT NULL DEFAULT 'cod',
  address VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,                         -- price at the time of purchase
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO categories (name, icon) VALUES
('Electronics','💻'),('Fashion','👕'),('Home & Kitchen','🏠'),('Books','📚'),('Sports','⚽'),('Beauty','💄');

INSERT INTO products (category_id,name,description,price,old_price,stock) VALUES
(1,'Wireless Noise-Cancelling Headphones','Over-ear Bluetooth headphones with active noise cancelling, 30-hour battery and a built-in microphone for calls.',59.99,79.99,25),
(1,'Smart Watch Series X','Track your heart rate, sleep and workouts. Water resistant with a bright AMOLED display and 7-day battery.',89.50,NULL,15),
(1,'20000mAh Portable Charger','Fast-charging power bank with dual USB-A and USB-C ports. Charges a phone up to 5 times.',24.99,34.99,40),
(1,'Mechanical Gaming Keyboard','RGB backlit mechanical keyboard with hot-swappable switches and aluminium frame.',74.00,NULL,18),
(2,'Classic Denim Jacket','Comfortable unisex denim jacket with a timeless fit. Available in all sizes.',45.00,NULL,20),
(2,'Everyday Running Sneakers','Lightweight breathable sneakers with a cushioned sole, made for daily running.',64.90,79.90,30),
(2,'Leather Crossbody Bag','Genuine leather bag with adjustable strap and three compartments.',52.00,NULL,12),
(3,'Ceramic Coffee Mug Set (4)','Set of four handmade ceramic mugs, microwave and dishwasher safe.',19.99,NULL,50),
(3,'Non-Stick Frying Pan 28cm','Durable non-stick pan with a heat-resistant handle. Works on all hobs.',27.50,35.00,35),
(3,'Aroma Desk Lamp','Dimmable LED desk lamp with warm and cool light modes and a USB charging port.',31.00,NULL,22),
(4,'Learn PHP & MySQL the Easy Way','A beginner-friendly guide to building dynamic websites with PHP and MySQL.',15.00,NULL,60),
(4,'Clean Code Essentials','Practical advice for writing readable, maintainable code in any language.',22.50,29.00,45),
(5,'Yoga Mat Pro 6mm','Non-slip eco-friendly yoga mat with carrying strap.',21.00,NULL,38),
(6,'Vitamin C Face Serum','Brightening serum with 15% vitamin C and hyaluronic acid. 30ml.',17.50,22.00,0);
-- Admin + demo accounts and sample reviews are created by install.php (passwords are hashed by PHP).
