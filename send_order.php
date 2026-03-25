<?php
// send_order.php

require 'db.php';

if (defined('JANCI_DEBUG') && JANCI_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

header('Content-Type: application/json');

if (!isset($ownerEmail, $mailFrom, $supportPhone)) {
    echo json_encode(['success' => false, 'message' => 'Chybí nastavení v db.php (ownerEmail / mailFrom / supportPhone).']);
    exit;
}

$response = ['success' => false, 'message' => 'Došlo k neznámé chybě.'];

try {
    // Zdroj pravdy na serveru
    $PRODUCT = [
        'productId'   => 'kimchi',
        'productName' => 'Kimči – velká sklenice (500 g)',
        'unitPrice'   => 150.0
    ];

    $input = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Chyba při čtení odeslaných dat.');
    }

    if (
        !$input ||
        empty($input['fullName']) ||
        !filter_var($input['email'], FILTER_VALIDATE_EMAIL) ||
        empty($input['items']) ||
        !is_array($input['items'])
    ) {
        throw new Exception('Neplatná nebo nekompletní data odeslaná z formuláře.');
    }

    $fullName = htmlspecialchars($input['fullName']);
    $customerEmail = $input['email'];
    $itemsFromClient = $input['items'];
    $notes = isset($input['notes']) ? htmlspecialchars($input['notes']) : '';

    $validatedItems = [];
    $grandTotal = 0.0;

    foreach ($itemsFromClient as $item) {
        $clientProductId = $item['productId'] ?? '';
        
        // Validace produktu
        if ($clientProductId !== $PRODUCT['productId']) {
            throw new Exception('Nalezen neplatný produkt v objednávce.');
        }

        $quantity = (int)($item['quantity'] ?? 0);
        if ($quantity < 1 || $quantity > 10) {
            throw new Exception('Nalezeno neplatné množství (povoleno 1 až 10).');
        }

        $trueUnitPrice = (float)$PRODUCT['unitPrice'];
        $lineTotal = $trueUnitPrice * $quantity;
        $grandTotal += $lineTotal;

        $validatedItems[] = [
            'name' => htmlspecialchars($PRODUCT['productName']),
            'quantity' => $quantity,
            'unitPrice' => $trueUnitPrice,
            'lineTotal' => $lineTotal
        ];
    }

    // --- NOVÉ: ZÁPIS DO DATABÁZE ---
    // Uložíme objednávku ještě před odesláním emailu
    $itemsJson = json_encode($validatedItems, JSON_UNESCAPED_UNICODE);
    
    // SQL dotaz pro vložení
    $stmt = $pdo->prepare("INSERT INTO orders (full_name, email, notes, items_json, total_price, status) VALUES (?, ?, ?, ?, ?, 'new')");
    
    // Provedení vložení
    if (!$stmt->execute([$fullName, $customerEmail, $notes, $itemsJson, $grandTotal])) {
        throw new Exception('Nepodařilo se uložit objednávku do databáze.');
    }
    // -------------------------------

    $tableRowsHtml = "";
    foreach ($validatedItems as $item) {
        $tableRowsHtml .= "
            <tr>
                <td>{$item['name']}</td>
                <td>{$item['quantity']} ks</td>
                <td>" . number_format($item['unitPrice'], 2, ',', ' ') . " Kč</td>
                <td>" . number_format($item['lineTotal'], 2, ',', ' ') . " Kč</td>
            </tr>
        ";
    }

    $notesHtml = "";
    if (!empty($notes)) {
        $notesHtml = "
            <h3 style='margin-top: 25px;'>Datum/jiná poznámka:</h3>
            <p style='border:1px solid #ddd; padding:10px; background:#f9f9f9; border-radius: 4px;'>" .
            nl2br($notes) .
            "</p>
        ";
    }

    $emailStyles = "
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
            th { background-color: #f2f2f2; }
            .total-row th { text-align: right; font-size: 1.2em; }
            .total-row td { font-weight: bold; font-size: 1.2em; }
        </style>
    ";

    $emailBody = "
    <html><head>{$emailStyles}</head><body>
        <h2>Kotě, je tu nová objednávka kimči od: {$fullName}</h2>
        <p><strong>E-mail zákazníka:</strong> {$customerEmail}</p>
        {$notesHtml}
        <h3>Objednané položky:</h3>
        <table>
            <thead>
                <tr>
                    <th>Produkt</th>
                    <th>Množství</th>
                    <th>Cena/ks</th>
                    <th>Cena celkem</th>
                </tr>
            </thead>
            <tbody>
                {$tableRowsHtml}
                <tr class='total-row'>
                    <th colspan='3'>CELKEM K ÚHRADĚ:</th>
                    <td>" . number_format($grandTotal, 2, ',', ' ') . " Kč</td>
                </tr>
            </tbody>
        </table>
    </body></html>
    ";

    $emailCustomerBody = "
    <html><head>{$emailStyles}</head><body>
        <h3>Děkuji za objednávku kimči, ozvu se co nejdříve! Rekapitulace:</h3>
        <table>
            <thead>
                <tr>
                    <th>Produkt</th>
                    <th>Množství</th>
                    <th>Cena/ks</th>
                    <th>Cena celkem</th>
                </tr>
            </thead>
            <tbody>
                {$tableRowsHtml}
                <tr class='total-row'>
                    <th colspan='3'>CELKEM K ÚHRADĚ:</th>
                    <td>" . number_format($grandTotal, 2, ',', ' ') . " Kč</td>
                </tr>
            </tbody>
        </table>
        {$notesHtml}
    </body></html>
    ";

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= 'From: ' . $mailFrom . "\r\n";
    $headers .= "Reply-To: {$customerEmail}\r\n";

    $subjectToOwner = "Nová objednávka kimči (" . number_format($grandTotal, 0, '', ' ') . " Kč) od {$fullName}";
    $subjectToCustomer = "Potvrzení objednávky kimči";

    $mailToOwnerSuccess = @mail($ownerEmail, $subjectToOwner, $emailBody, $headers);
    $mailToCustomerSuccess = @mail($customerEmail, $subjectToCustomer, $emailCustomerBody, $headers);

    if ($mailToOwnerSuccess && $mailToCustomerSuccess) {
        $response['success'] = true;
        $response['message'] = 'Objednávka byla úspěšně odeslána!';
    } else {
        error_log("Selhalo odeslání e-mailu pro objednávku od: " . $customerEmail);
        throw new Exception('E-maily se nepodařilo odeslat. Zkus to prosím později nebo mě kontaktuj na čísle ' . $supportPhone . '.');
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>