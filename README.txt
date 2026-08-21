UniBite — οδηγίες εκτέλεσης στο XAMPP
=====================================

1. Αντιγράψτε αυτόν τον φάκελο στο:
   C:\xampp\htdocs\unibite

2. Ξεκινήστε Apache + MySQL από το XAMPP Control Panel.

3. Ανοίξτε phpMyAdmin (http://localhost/phpmyadmin) και εισάγετε με αυτή τη σειρά:
   - sql/schema.sql  (δημιουργεί τη βάση unibite και τους πίνακες)
   - sql/seed.sql    (demo χρήστες και αγγελίες)

   Εναλλακτικά από γραμμή εντολών:
   C:\xampp\mysql\bin\mysql.exe -u root < sql\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root unibite < sql\seed.sql

4. Άνοιγμα εφαρμογής:
   http://localhost/unibite/public/

Λογαριασμοί επίδειξης (κωδικός για όλους: password)
- admin@unibite.local     (Admin)
- cook@unibite.local      (Φοιτητής / μάγειρας)
- student@unibite.local   (Φοιτητής / καταναλωτής)

Η ρύθμιση σύνδεσης MySQL είναι στο api/config.php
(προεπιλογή XAMPP: host=127.0.0.1, user=root, password κενό).

Το ER diagram είναι στο docs/er-diagram.md
