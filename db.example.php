<?php
/**
 * Zkopíruj jako db.php a doplň hodnoty. Soubor db.php je v .gitignore.
 */
// define('JANCI_DEBUG', true); // odkomentuj jen lokálně – výpisy chyb v send_order.php

$host    = 'localhost';
$db      = 'databaze';
$user    = 'uzivatel';
$pass    = 'heslo';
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
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Chyba připojení k databázi.']);
    exit;
}

/** Heslo pro přihlášení do admin.php */
$adminPassword = 'zmen_si_heslo';

/** E-mail(y) pro notifikaci o objednávce – více adres odděl čárkou */
$ownerEmail = 'vas@email.cz';

/** Hlavička From: u odesílaných e-mailů (musí být z domény hostingu, pokud to vyžaduje SMTP) */
$mailFrom = 'Kimči objednávky <info@example.com>';

/** Telefon v textu chyb pro zákazníka */
$supportPhone = '777 000 000';
