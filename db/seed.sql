-- Dane testowe. Wszystkie osoby, adresy i ceny są fikcyjne, adresy e-mail w domenie .test.
-- Hasła kont (TYLKO LOKALNIE, na hostingu inne):
--   klient@kavka.test      klient-kavka-1
--   sprzedawca@kavka.test  sprzedawca-kavka-1
--   admin@kavka.test       admin-kavka-1
SET NAMES utf8mb4;

INSERT INTO users (id, email, password_hash, role, first_name, last_name, phone, street, postal_code, city, is_active) VALUES
(1, 'klient@kavka.test', '$2y$12$MeLecAK77wiWfFSQxX7SkOAP7PIQmQqMWNbFaiP2A8UMqO1KAK2yq', 'klient',
    'Józef', 'Kowal', '600 100 200', 'ul. Zamkowa 3/4', '60-101', 'Poznań', 1),
(2, 'sprzedawca@kavka.test', '$2y$12$/rNwGQrHVgRSl1CD5D0InewJ.AY5n.Fd9u67/XOH5IGOWodPJ3tH2', 'sprzedawca',
    'Greta', 'Samsa', '', '', '', '', 1),
(3, 'admin@kavka.test', '$2y$12$iaQbOtvCr5e.mWKaTmH/uuXrFzYKdFYSLKHDZCnTW4ZQJeF3ALP42', 'admin',
    'Karol', 'Rossmann', '', '', '', '', 1);

INSERT INTO products (id, name, type, description, origin, price_gr, stock, image, is_visible) VALUES
(1, 'Proces', 'kawa',
    'Firmowy blend do espresso, palony średnio-ciemno. Gorzka czekolada, orzech laskowy i długi, gęsty finisz. Opakowanie 250 g, ziarno.',
    'Brazylia i Gwatemala', 4900, 40, NULL, 1),
(2, 'Przemiana', 'kawa',
    'Jasno palona kawa z południa Etiopii. Jaśmin, bergamotka i morela, lekka jak herbata. Najlepsza z dripa. Opakowanie 250 g, ziarno.',
    'Etiopia, Yirgacheffe', 6200, 25, NULL, 1),
(3, 'Zamek', 'kawa',
    'Ciemno palona, ciężka i dymna. Kakao, melasa, przyprawy korzenne. Dla tych, którzy lubią, gdy kawa nie wpuszcza światła. Opakowanie 250 g, ziarno.',
    'Indonezja, Sumatra', 4500, 30, NULL, 1),
(4, 'Ameryka', 'kawa',
    'Łagodna i słodka kawa na co dzień. Orzechy, karmel i mleczna czekolada. Dobrze znosi mleko. Opakowanie 250 g, ziarno.',
    'Brazylia, Minas Gerais', 4200, 50, NULL, 1),
(5, 'Nora', 'kawa',
    'Bezkofeinowa, na wieczór, kiedy chce się zaszyć w ciepłym kącie. Kofeinę usunięto metodą wodną. Suszona śliwka i ciasto drożdżowe. Opakowanie 250 g, ziarno.',
    'Kolumbia, Huila', 4800, 20, NULL, 1),
(6, 'Drip ceramiczny', 'akcesoria',
    'Ceramiczny drip na jedną lub dwie filiżanki, szkliwiony na czarno. Pasuje do filtrów rozmiaru 02.',
    '', 8900, 12, NULL, 1),
(7, 'Młynek ręczny', 'akcesoria',
    'Ręczny młynek ze stalowymi żarnami stożkowymi i regulacją grubości mielenia. Od espresso po french press.',
    '', 22900, 6, NULL, 1),
(8, 'Filtry papierowe 02', 'akcesoria',
    'Białe filtry papierowe w rozmiarze 02, opakowanie 100 sztuk.',
    '', 2400, 0, NULL, 1);

INSERT INTO orders (id, user_id, status, total_gr, ship_name, ship_street, ship_postal_code, ship_city, created_at) VALUES
(1, 1, 'zrealizowane', 9800, 'Józef Kowal', 'ul. Zamkowa 3/4', '60-101', 'Poznań', '2026-11-20 10:15:00'),
(2, 1, 'wysłane', 8600, 'Józef Kowal', 'ul. Zamkowa 3/4', '60-101', 'Poznań', '2026-12-05 18:40:00'),
(3, 1, 'przyjęte', 4500, 'Józef Kowal', 'ul. Zamkowa 3/4', '60-101', 'Poznań', '2026-12-12 09:05:00'),
(4, 1, 'anulowane', 22900, 'Józef Kowal', 'ul. Zamkowa 3/4', '60-101', 'Poznań', '2026-12-01 20:30:00');

INSERT INTO order_items (order_id, product_id, product_name, unit_price_gr, quantity) VALUES
(1, 1, 'Proces', 4900, 2),
(2, 2, 'Przemiana', 6200, 1),
(2, 8, 'Filtry papierowe 02', 2400, 1),
(3, 3, 'Zamek', 4500, 1),
(4, 7, 'Młynek ręczny', 22900, 1);
