-- ============================================================
--  fix_images.sql
--  Actualiza as imagens dos produtos na base de dados
--  Executa em: phpMyAdmin → tecshop → SQL → Executar
-- ============================================================

USE techshop;

UPDATE products SET image_url='https://picsum.photos/seed/samsung/400/300'  WHERE name='Samsung Galaxy S24';
UPDATE products SET image_url='https://picsum.photos/seed/iphone/400/300'   WHERE name='iPhone 15 Pro';
UPDATE products SET image_url='https://picsum.photos/seed/macbook/400/300'  WHERE name='MacBook Air M3';
UPDATE products SET image_url='https://picsum.photos/seed/dell/400/300'     WHERE name='Dell XPS 15';
UPDATE products SET image_url='https://picsum.photos/seed/sony/400/300'     WHERE name='Sony WH-1000XM5';
UPDATE products SET image_url='https://picsum.photos/seed/airpods/400/300'  WHERE name='AirPods Pro 2';
UPDATE products SET image_url='https://picsum.photos/seed/lgtv/400/300'     WHERE name='LG OLED C3 55"';
UPDATE products SET image_url='https://picsum.photos/seed/magsafe/400/300'  WHERE name='Carregador MagSafe 15W';

SELECT id, name, image_url FROM products;
