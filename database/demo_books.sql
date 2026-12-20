-- Optional demo catalogue: 30 books using the cover images already in /uploads.
-- Run after schema.sql:  mysql -u root -p nbooks_db < database/demo_books.sql

INSERT IGNORE INTO categories (name, description) VALUES
  ('Biography', NULL),
  ('Business', NULL),
  ('Computing', NULL),
  ('Science', NULL),
  ('Self-help', NULL),
  ('Textbooks', NULL);

INSERT INTO products (title, author, description, price, stock, image, isbn, category_id) VALUES
  ('Atomic Habits', 'James Clear', NULL, 2450.00, 14, 'book_69a3c5d39d81f.jpg', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('107 Days', 'Kamala Harris', NULL, 3200.00, 6, 'book_69a3c7d740907.webp', '', (SELECT id FROM categories WHERE name='Biography' LIMIT 1)),
  ('The Psychology of Money', 'Morgan Housel', NULL, 2700.00, 11, 'book_69a3c8c2a0163.webp', '', (SELECT id FROM categories WHERE name='Business' LIMIT 1)),
  ('Clean Code', 'Robert C. Martin', NULL, 4900.00, 8, 'book_69a3cb5a67751.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('A Student''s Guide to Quantum Computing', 'Stefano Olivares', NULL, 6200.00, 4, 'book_69a3cc39b7975.jpg', '', (SELECT id FROM categories WHERE name='Science' LIMIT 1)),
  ('Basic Pathology', 'Vinay Kumar, Abul K. Abbas, Jon C. Aster', NULL, 8900.00, 3, 'book_69a3cd3edb9dc.jpg', '', (SELECT id FROM categories WHERE name='Textbooks' LIMIT 1)),
  ('Data Mining with Python', 'Di Wu', NULL, 7400.00, 5, 'book_69a3cdc266e82.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('An Introduction to Software Design', 'Chengjie Hu', NULL, 5300.00, 7, 'book_69a3ce1141caf.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('Elon Musk', 'Ashlee Vance', NULL, 3100.00, 9, 'book_69a3ceb316ea0.webp', '', (SELECT id FROM categories WHERE name='Biography' LIMIT 1)),
  ('Computer Systems: A Programmer''s Perspective', 'Randal E. Bryant, David R. O''Hallaron', NULL, 9400.00, 2, 'book_69a3cfa2b4712.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('Introduction to Algorithms, 2nd Edition', 'Cormen, Leiserson, Rivest & Stein', NULL, 6100.00, 0, 'book_69a3d16aa7785.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('Introduction to Algorithms, 4th Edition', 'Cormen, Leiserson, Rivest & Stein', NULL, 8800.00, 6, 'book_69a3d2360cc46.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('How to Take Smart Notes', 'Sönke Ahrens', NULL, 2300.00, 12, 'book_69a3d34533458.jpg', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('Thinking, Fast and Slow', 'Daniel Kahneman', NULL, 2900.00, 10, 'book_69a3d6abc7129.jpg', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('The Design of Everyday Things', 'Donald A. Norman', NULL, 3600.00, 5, 'book_69a3d7732f5a5.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('Hutchison''s Clinical Methods', 'Michael Glynn & William Drake', NULL, 9200.00, 3, 'book_69a3d886e5b6f.jpg', '', (SELECT id FROM categories WHERE name='Textbooks' LIMIT 1)),
  ('You Become What You Think', 'Shubham Kumar Singh', NULL, 1800.00, 15, 'book_69a3d8f5e930a.webp', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('Dopamine Detox', 'Thibaut Meurisse', NULL, 1900.00, 13, 'book_69a3d95a5ee90.webp', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('Better Than Before', 'Gretchen Rubin', NULL, 2400.00, 8, 'book_69a3da1b0346b.webp', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('The Well-Lived Life', 'Dr. Gladys McGarey', NULL, 2600.00, 7, 'book_69a3da5ddaac2.webp', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('AI in Chemical Engineering', 'Ramagopal, Briceño-Mena & Manee', NULL, 8100.00, 4, 'book_69a3dabc9c518.jpg', '', (SELECT id FROM categories WHERE name='Textbooks' LIMIT 1)),
  ('The Blockchain Developer', 'Elad Elrom', NULL, 5800.00, 6, 'book_69a3db56643e9.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('Cloud Computing with Security and Scalability', 'Sehgal, Bhatt & Acken', NULL, 7200.00, 5, 'book_69a3db8f34744.jpg', '', (SELECT id FROM categories WHERE name='Computing' LIMIT 1)),
  ('How to Become a Straight-A Student', 'Cal Newport', NULL, 2200.00, 9, 'book_69a3dcca2ecf8.jpg', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('Peak', 'Anders Ericsson & Robert Pool', NULL, 2500.00, 8, 'book_69a3dd1619dbc.jpg', '', (SELECT id FROM categories WHERE name='Self-help' LIMIT 1)),
  ('The Power of Explicit Teaching and Direct Instruction', 'Greg Ashman', NULL, 4100.00, 6, 'book_69a3dd21e4b3a.jpg', '', (SELECT id FROM categories WHERE name='Textbooks' LIMIT 1)),
  ('How We Learn', 'Stanislas Dehaene', NULL, 3000.00, 7, 'book_69a3dd83bc8ab.jpg', '', (SELECT id FROM categories WHERE name='Science' LIMIT 1)),
  ('Economics 101', 'Alfred Mill', NULL, 2100.00, 11, 'book_69a3df93bbcb7.webp', '', (SELECT id FROM categories WHERE name='Business' LIMIT 1)),
  ('How to Build Passive Income with AI', 'Chuck Little', NULL, 1700.00, 14, 'book_69a3e0e3f372d.jpg', '', (SELECT id FROM categories WHERE name='Business' LIMIT 1)),
  ('How Economics Can Save the World', 'Erik Angner', NULL, 2800.00, 5, 'book_69a3e1733a0f3.jpg', '', (SELECT id FROM categories WHERE name='Business' LIMIT 1));
