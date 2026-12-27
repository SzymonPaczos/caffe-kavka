-- Konta i zamówienia testowe: TYLKO LOKALNIE, na serwer tego pliku nie wgrywamy.
-- Plik wczytuje się po db/seed-produkty.sql, bo zamówienia odwołują się do produktów.
-- Wszystkie osoby i adresy są fikcyjne, adresy e-mail w domenie .test. Hasła kont:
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
