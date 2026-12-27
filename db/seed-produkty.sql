-- Produkty sklepu: fikcyjne kawy i akcesoria z cenami w groszach. Bez kont i zamówień,
-- więc ten plik można wgrać także na serwer (po db/schema.sql).
SET NAMES utf8mb4;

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
