UniBite — οδηγίες εκτέλεσης στο XAMPP
=====================================

1. Αντιγράψτε αυτόν τον φάκελο στο:
   C:\xampp\htdocs\unibite

2. Ξεκινήστε Apache + MySQL από το XAMPP Control Panel.

3. Ανοίξτε phpMyAdmin (http://localhost/phpmyadmin) και εισάγετε με αυτή τη σειρά:
   - sql/schema.sql  (δημιουργεί τη βάση unibite και τους πίνακες)
   - sql/seed.sql    (demo χρήστες και αγγελίες)

   Εναλλακτικά έτοιμο dump: sql/unibite-dump.sql

   Από γραμμή εντολών (Command Prompt, με utf8mb4):
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < sql\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 unibite < sql\seed.sql

4. Άνοιγμα εφαρμογής:
   http://localhost/unibite/public/

Λογαριασμοί επίδειξης (κωδικός για όλους: password)
- admin@unibite.local     (Admin)
- cook@unibite.local      (Φοιτητής / μάγειρας)
- student@unibite.local   (Φοιτητής / καταναλωτής)
- giorgos@unibite.local, eleni@unibite.local, kostas@unibite.local,
  alexandra@unibite.local, petros@unibite.local, sofia@unibite.local,
  dimitris@unibite.local, anna@unibite.local

Έξτρα δεδομένα: C:\xampp\php\php.exe sql\seed-variety.php

Η ρύθμιση σύνδεσης MySQL είναι στο api/config.php
(προεπιλογή XAMPP: host=127.0.0.1, user=root, password κενό).

Το ER diagram είναι στο docs/er-diagram.md
