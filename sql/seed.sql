-- UniBite demo data
-- Requires sql/schema.sql to have been imported first.
-- Demo password for ALL users: password
-- (PHP password_hash / password_verify compatible bcrypt)

USE unibite;
SET NAMES utf8mb4;

-- Laravel-known bcrypt hash of the string "password"
SET @pwd := '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

INSERT INTO users (id, name, email, password_hash, role, credits, created_at) VALUES
  (1, 'Διαχειριστής UniBite', 'admin@unibite.local', @pwd, 'admin', 5, NOW()),
  (2, 'Νίκος Παπαδόπουλος', 'cook@unibite.local', @pwd, 'student', 5, NOW()),
  (3, 'Μαρία Κωνσταντίνου', 'student@unibite.local', @pwd, 'student', 5, NOW());

INSERT INTO credit_ledger (user_id, delta, reason, request_id, created_at) VALUES
  (1, 5, 'register', NULL, NOW()),
  (2, 5, 'register', NULL, NOW()),
  (3, 5, 'register', NULL, NOW());

-- Campus pins: Πανεπιστήμιο Πατρών (Ρίο) και σημεία στην Πάτρα
INSERT INTO listings (
  id, cook_id, title, notes, photo_path,
  portions_total, portions_available, pickup_text,
  lat, lng, pickup_time, created_at, deleted_at
) VALUES
  (
    1, 2,
    'Μακαρόνια με κιμά',
    'Σπιτική μπολονέζ, λίγο τυρί από πάνω. Φέρτε δικό σας τάπερ αν γίνεται.',
    NULL,
    4, 3,
    'Κτίριο Ηλεκτρολόγων & Τεχνολογίας Υπολογιστών, Παν. Πατρών (Ρίο), ισόγειο',
    38.2890000, 21.7895000,
    DATE_ADD(NOW(), INTERVAL 3 HOUR),
    DATE_SUB(NOW(), INTERVAL 2 HOUR),
    NULL
  ),
  (
    2, 2,
    'Φακές σούπα',
    'Νηστίσιμη, χωρίς αλλεργιογόνα. Καυτερή προαιρετικά — πείτε το στο μήνυμα.',
    NULL,
    5, 5,
    'Φοιτητικές εστίες Ρίου, είσοδος Α, δίπλα στην καντίνα',
    38.2948000, 21.7882000,
    DATE_ADD(NOW(), INTERVAL 5 HOUR),
    DATE_SUB(NOW(), INTERVAL 1 HOUR),
    NULL
  ),
  (
    3, 2,
    'Ομελέτα λαχανικών',
    'Αυγά, πιπεριά, ντομάτα. Έτοιμη ζεστή μέχρι την ώρα παραλαβής.',
    NULL,
    2, 2,
    'Βιβλιοθήκη και Κέντρο Πληροφόρησης Παν. Πατρών, εξωτερικό καφέ',
    38.2883000, 21.7860000,
    DATE_ADD(NOW(), INTERVAL 4 HOUR),
    DATE_SUB(NOW(), INTERVAL 30 MINUTE),
    NULL
  ),
  (
    4, 2,
    'Πίτσα μαργαρίτα',
    'Εξαντλήθηκαν οι μερίδες — μένει ορατή (γκριζαρισμένη) στο feed.',
    NULL,
    6, 0,
    'Κτίριο Φυσικής, Παν. Πατρών, αίθουσα 201',
    38.2905000, 21.7928000,
    DATE_ADD(NOW(), INTERVAL 2 HOUR),
    DATE_SUB(NOW(), INTERVAL 6 HOUR),
    NULL
  ),
  (
    5, 2,
    'Κοτόπουλο λεμονάτο με ρύζι',
    'Μερίδες σε τάπερ. Περιέχει σέλινο στο ζωμό.',
    NULL,
    3, 3,
    'Κεντρική πύλη Πανεπιστημίου Πατρών, φυλάκιο',
    38.2848000, 21.7820000,
    DATE_ADD(NOW(), INTERVAL 6 HOUR),
    NOW(),
    NULL
  );

INSERT INTO listing_allergens (listing_id, allergen_code) VALUES
  (1, 'gluten'),
  (1, 'milk'),
  (1, 'eggs'),
  (3, 'eggs'),
  (3, 'milk'),
  (4, 'gluten'),
  (4, 'milk'),
  (5, 'celery');

-- Keep AUTO_INCREMENT in sync if more rows are added manually
ALTER TABLE users AUTO_INCREMENT = 4;
ALTER TABLE listings AUTO_INCREMENT = 6;
