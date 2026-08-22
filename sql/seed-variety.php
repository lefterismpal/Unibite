<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/api/config.php';

$pdo = db();
$pdo->exec('SET NAMES utf8mb4');

$exists = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE email = 'giorgos@unibite.local'"
)->fetchColumn();
if ((int) $exists > 0) {
    echo "Τα επιπλέον demo δεδομένα υπάρχουν ήδη.\n";
    exit(0);
}

$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

$students = [
    ['Γιώργος Αντωνίου', 'giorgos@unibite.local'],
    ['Ελένη Δημητρίου', 'eleni@unibite.local'],
    ['Κώστας Βασιλείου', 'kostas@unibite.local'],
    ['Αλεξάνδρα Νικολάου', 'alexandra@unibite.local'],
    ['Πέτρος Ιωάννου', 'petros@unibite.local'],
    ['Σοφία Γεωργίου', 'sofia@unibite.local'],
    ['Δημήτρης Χατζής', 'dimitris@unibite.local'],
    ['Άννα Παππά', 'anna@unibite.local'],
];

$insUser = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role, credits, created_at)
     VALUES (?, ?, ?, \'student\', 5, DATE_SUB(NOW(), INTERVAL ? DAY))'
);
$insLedger = $pdo->prepare(
    'INSERT INTO credit_ledger (user_id, delta, reason, request_id, created_at)
     VALUES (?, 5, \'register\', NULL, DATE_SUB(NOW(), INTERVAL ? DAY))'
);

$ids = [];
foreach ($students as $i => $row) {
    [$name, $email] = $row;
    $days = 14 - $i;
    $insUser->execute([$name, $email, $hash, $days]);
    $id = (int) $pdo->lastInsertId();
    $ids[$email] = $id;
    $insLedger->execute([$id, $days]);
}

$g = $ids['giorgos@unibite.local'];
$e = $ids['eleni@unibite.local'];
$k = $ids['kostas@unibite.local'];
$a = $ids['alexandra@unibite.local'];
$p = $ids['petros@unibite.local'];
$s = $ids['sofia@unibite.local'];
$d = $ids['dimitris@unibite.local'];
$n = $ids['anna@unibite.local'];
$nikos = 2;
$maria = 3;

$insListing = $pdo->prepare(
    'INSERT INTO listings (
        cook_id, title, notes, photo_path,
        portions_total, portions_available, pickup_text,
        lat, lng, pickup_time, created_at, deleted_at
     ) VALUES (
        ?, ?, ?, NULL, ?, ?, ?, ?, ?,
        DATE_ADD(NOW(), INTERVAL ? HOUR),
        DATE_SUB(NOW(), INTERVAL ? HOUR),
        NULL
     )'
);
$insAllergen = $pdo->prepare(
    'INSERT INTO listing_allergens (listing_id, allergen_code) VALUES (?, ?)'
);

$listings = [
    [$g, 'Μουσακάς φούρνου', 'Με κιμά, μελιτζάνα και μπεσαμέλ. Ζεστός μέχρι τις 21:00.', 5, 4, 'Κτίριο Χημικών Μηχανικών ΕΜΠ, είσοδος Α', 37.9838, 23.7325, 4, 3, ['gluten', 'milk', 'eggs']],
    [$g, 'Παστίτσιο', 'Κλασικό κυριακάτικο. Μερίδες σε πυρίμαχο τάπερ.', 4, 4, 'Πλατεία Καραϊσκάκη Πατησίων, στάση μετρό', 37.9855, 23.7284, 6, 1, ['gluten', 'milk', 'eggs']],
    [$e, 'Χορτόπιτα νηστίσιμη', 'Χωρίς τυρί. Σπανάκι, πράσο, άνηθος.', 6, 6, 'Εστία Ζωγράφου, πτέρυγα Β, ισόγειο', 37.9678, 23.7769, 5, 2, ['gluten']],
    [$e, 'Γεμιστά λαχανικών', 'Ντομάτα και πιπεριά, ρύζι και μυρωδικά. Vegan.', 4, 2, 'Πάρκο Γουδή, είσοδος Μεσογείων', 37.9832, 23.7688, 7, 4, []],
    [$e, 'Φαλάφελ με πίτα', 'Σπιτικά φαλάφελ, ταχίνι δίπλα. Δύο πίτες ανά μερίδα.', 3, 0, 'Κάντινα Πολυτεχνειούπολης, ουρά αριστερά', 37.9884, 23.7331, 2, 8, ['gluten', 'sesame']],
    [$k, 'Σουβλάκι χοιρινό', 'Τρεις καλαμάκια, πίτα και ντομάτα. Καυτερή σως προαιρετικά.', 8, 5, 'Κυλικείο Νομικής ΕΚΠΑ, πίσω αυλή', 37.9801, 23.7339, 3, 2, ['gluten']],
    [$k, 'Κοτόσουπα αυγολέμονο', 'Ζεστή κατσαρόλα. Περιέχει αυγό και σέλινο.', 5, 5, 'Δωματιο 312, εστία Ιλισίων', 37.9702, 23.7644, 8, 5, ['eggs', 'celery']],
    [$a, 'Ριζότο μανιταριών', 'Κρεμώδες, με παρμεζάνα. Μερίδα μεγάλο μπολ.', 3, 3, 'Βιβλιοθήκη ΕΜΠ, εξωτερικά τραπέζια', 37.9872, 23.7306, 4, 1, ['milk']],
    [$a, 'Μπράουνις σοκολάτας', 'Γλυκό μετά τη διάλεξη. Περιέχει αλεύρι, αυγά, βούτυρο.', 10, 7, 'Κτίριο Αρχιτεκτόνων, φουαγιέ', 37.9861, 23.7348, 5, 6, ['gluten', 'eggs', 'milk']],
    [$p, 'Χωριάτικη σαλάτα', 'Ντομάτα, αγγούρι, φέτα, ελιά. Ιδανικό για καύσωνα.', 4, 4, 'Πανεπιστημιούπολη Ζωγράφου, σιντριβάνι', 37.9669, 23.7812, 3, 0, ['milk']],
    [$p, 'Ψάρι πλακί', 'Τσιπούρα φούρνου με ντομάτα και πατάτα.', 2, 2, 'Στάση μετρό Κατεχάκη, έξοδος 1', 37.9921, 23.7764, 6, 3, ['fish']],
    [$s, 'Καρμπονάρα', 'Με αυγό και τυρί, χωρίς κρέμα. Φέρτε πιρούνι.', 4, 1, 'Κτίριο Πληροφορικής ΕΚΠΑ, αίθουσα Α1', 37.9688, 23.7665, 4, 2, ['gluten', 'eggs', 'milk']],
    [$s, 'Κέικ πορτοκάλι', 'Νηστίσιμο, χωρίς αυγά. Κομμάτια σε σακουλάκι.', 8, 8, 'Είσοδος Πανεπιστημιούπολης, φυλάκιο', 37.9695, 23.7718, 9, 4, ['gluten']],
    [$d, 'Τοστ γαλοπούλα-τυρί', 'Γρήγορο σνακ. Εξαντλήθηκαν.', 6, 0, 'Κυλικείο Φυσικής, ταμείο 2', 37.9864, 23.7298, 1, 10, ['gluten', 'milk']],
    [$n, 'Φακές με ρύζι', 'Νηστίσιμο πιάτο ημέρας, λάδι και ξίδι στο πλάι.', 5, 5, 'Εστία Ζωγράφου, είσοδος Γ', 37.9681, 23.7790, 5, 1, []],
    [$n, 'Σπανακόρυζο', 'Λεμονάτο, με άνηθο. Μεγάλη μερίδα.', 3, 3, 'Πλατεία Γουδή, παγκάκια', 37.9810, 23.7702, 6, 2, []],
    [$nikos, 'Γιουβέτσι μοσχάρι', 'Κριθαράκι φούρνου. Μία κατσαρόλα ακόμα ζεστή.', 4, 3, 'Κτίριο Ναυπηγών ΕΜΠ, ισόγειο', 37.9849, 23.7356, 5, 3, ['gluten', 'milk']],
    [$maria, 'Κολοκυθόπιτα', 'Γλυκιά, με κανέλα. Κομμάτια για καφέ.', 6, 6, 'Καφετέρια Νομικής, έξω τραπεζάκια', 37.9794, 23.7352, 4, 2, ['gluten', 'eggs', 'milk']],
];

$listingIds = [];
foreach ($listings as $row) {
    [
        $cookId, $title, $notes, $total, $avail, $pickup,
        $lat, $lng, $pickupIn, $ageHours, $allergens,
    ] = $row;
    $insListing->execute([
        $cookId, $title, $notes, $total, $avail, $pickup,
        $lat, $lng, $pickupIn, $ageHours,
    ]);
    $lid = (int) $pdo->lastInsertId();
    $listingIds[$title] = $lid;
    foreach ($allergens as $code) {
        $insAllergen->execute([$lid, $code]);
    }
}

$insReq = $pdo->prepare(
    'INSERT INTO requests (listing_id, consumer_id, status, created_at, decided_at, picked_up_at)
     VALUES (?, ?, ?, DATE_SUB(NOW(), INTERVAL ? HOUR), ?, ?)'
);
$insRating = $pdo->prepare(
    'INSERT INTO ratings (request_id, stars, created_at)
     VALUES (?, ?, DATE_SUB(NOW(), INTERVAL ? HOUR))'
);
$insCredit = $pdo->prepare(
    'INSERT INTO credit_ledger (user_id, delta, reason, request_id, created_at)
     VALUES (?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? HOUR))'
);

function add_request(
    PDO $pdo,
    PDOStatement $insReq,
    PDOStatement $insCredit,
    ?PDOStatement $insRating,
    int $listingId,
    int $consumerId,
    string $status,
    int $ageHours,
    int $cookId,
    ?int $stars = null
): void {
    $decided = in_array($status, ['approved', 'rejected', 'picked_up', 'no_show'], true)
        ? date('Y-m-d H:i:s', time() - ($ageHours - 1) * 3600)
        : null;
    $picked = $status === 'picked_up'
        ? date('Y-m-d H:i:s', time() - max(1, $ageHours - 2) * 3600)
        : null;
    $insReq->execute([$listingId, $consumerId, $status, $ageHours, $decided, $picked]);
    $rid = (int) $pdo->lastInsertId();
    $bump = $pdo->prepare('UPDATE users SET credits = credits + ? WHERE id = ?');
    $insCredit->execute([$consumerId, -1, 'request', $rid, $ageHours]);
    $bump->execute([-1, $consumerId]);
    if ($status === 'rejected') {
        $insCredit->execute([$consumerId, 1, 'reject', $rid, max(0, $ageHours - 1)]);
        $bump->execute([1, $consumerId]);
    }
    if ($status === 'picked_up') {
        $insCredit->execute([$cookId, 1, 'pickup', $rid, max(0, $ageHours - 2)]);
        $bump->execute([1, $cookId]);
        if ($stars !== null) {
            $insRating->execute([$rid, $stars, max(0, $ageHours - 3)]);
            if ($stars > 3) {
                $insCredit->execute([$cookId, 1, 'rating_bonus', $rid, max(0, $ageHours - 3)]);
                $bump->execute([1, $cookId]);
            }
        }
    }
    if ($status === 'no_show') {
        $insCredit->execute([$consumerId, -1, 'no_show', $rid, max(0, $ageHours - 1)]);
        $bump->execute([-1, $consumerId]);
    }
}

add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Μουσακάς φούρνου'], $k, 'picked_up', 20, $g, 5);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Μουσακάς φούρνου'], $p, 'picked_up', 18, $g, 4);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Παστίτσιο'], $maria, 'pending', 2, $g);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Χορτόπιτα νηστίσιμη'], $d, 'picked_up', 12, $e, 5);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Γεμιστά λαχανικών'], $s, 'picked_up', 10, $e, 3);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Γεμιστά λαχανικών'], $n, 'approved', 3, $e);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Σουβλάκι χοιρινό'], $e, 'picked_up', 8, $k, 2);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Σουβλάκι χοιρινό'], $a, 'pending', 1, $k);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Ριζότο μανιταριών'], $nikos, 'rejected', 6, $a);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Μπράουνις σοκολάτας'], $k, 'picked_up', 15, $a, 5);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Μπράουνις σοκολάτας'], $n, 'picked_up', 14, $a, 4);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Καρμπονάρα'], $p, 'picked_up', 9, $s, 4);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Καρμπονάρα'], $g, 'approved', 2, $s);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Χωριάτικη σαλάτα'], $d, 'no_show', 7, $p);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Φακές με ρύζι'], $a, 'pending', 1, $n);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Γιουβέτσι μοσχάρι'], $e, 'picked_up', 11, $nikos, 5);
add_request($pdo, $insReq, $insCredit, $insRating, $listingIds['Κολοκυθόπιτα'], $g, 'picked_up', 5, $maria, 4);

echo "Προστέθηκαν χρήστες:\n";
foreach ($ids as $email => $id) {
    echo "  {$email} (id {$id}) κωδικός password\n";
}
echo 'Αγγελίες: ' . count($listingIds) . PHP_EOL;
echo 'Αιτήματα/βαθμολογίες demo για το Admin dashboard.' . PHP_EOL;
