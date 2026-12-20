-- For databases created BEFORE this version. Run once:  mysql -u root -p nbooks_db < database/migrate_existing.sql
-- Adds the phone number to orders (used at checkout) and a unique cart row per customer+book.
ALTER TABLE orders ADD COLUMN IF NOT EXISTS phone VARCHAR(30) NOT NULL DEFAULT '' AFTER delivery_address;
-- Remove duplicate cart rows first (keeps the newest), then enforce uniqueness.
DELETE c1 FROM cart c1 JOIN cart c2 ON c1.customer_id=c2.customer_id AND c1.product_id=c2.product_id AND c1.id<c2.id;
ALTER TABLE cart ADD UNIQUE KEY uq_cart_customer_product (customer_id, product_id);
-- Old versions HTML-escaped text before saving (O&#039;Reilly, Data &amp; AI). Undo that once:
UPDATE products SET title=REPLACE(REPLACE(REPLACE(REPLACE(title,'&amp;','&'),'&#039;',''''),'&quot;','"'),'&lt;','<'),
  author=REPLACE(REPLACE(REPLACE(REPLACE(author,'&amp;','&'),'&#039;',''''),'&quot;','"'),'&lt;','<'),
  description=REPLACE(REPLACE(REPLACE(REPLACE(description,'&amp;','&'),'&#039;',''''),'&quot;','"'),'&lt;','<');
