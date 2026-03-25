<?php
// db.php
    $host = 'md394.wedos.net';
    $db   = 'd199169_cukrovi'; // DOPLТTE
    $user = 'w199169_cukrovi';       // DOPLТTE
    $pass = '3JdS9TXD';          // DOPLТTE
    $charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // V pшнpadм chyby vrбtнme JSON s chybou, aby to frontend pobral
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Chyba pшipojenн k databбzi.']);
    exit;
}
?>