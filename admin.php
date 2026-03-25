<?php
// admin.php
session_start();
require 'db.php';

// === KONFIGURACE ===
$adminPassword = 'jancikimci'; // <--- ZMĚŇ SI HESLO!
// ===================

// Odhlášení
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// Zpracování přihlášení
if (isset($_POST['password'])) {
    if ($_POST['password'] === $adminPassword) {
        $_SESSION['logged_in'] = true;
        header("Location: admin.php"); // Refresh pro odstranění POST dat
        exit;
    } else {
        $error = "Špatné heslo.";
    }
}

// Pokud není uživatel přihlášen, zobrazíme login form
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    ?>
    <!DOCTYPE html>
    <html lang="cs">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Přihlášení - Kimči Admin</title>
        <style>
            body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f4f9; margin: 0; }
            .login-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: center; }
            input { padding: 10px; width: 200px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 4px; }
            button { padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
            button:hover { background: #2980b9; }
            .error { color: #e74c3c; margin-bottom: 10px; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>Správa kimči</h2>
            <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>
            <form method="post">
                <input type="password" name="password" placeholder="Zadej heslo" required autofocus>
                <br>
                <button type="submit">Vstoupit</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit; // Ukončíme skript, aby se nenačetl zbytek stránky
}

// --- LOGIKA PRO ZMĚNU STAVU ---
if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $orderId = (int)$_POST['order_id'];
    $currentStatus = $_POST['current_status'];
    $newStatus = ($currentStatus === 'new') ? 'completed' : 'new';
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $orderId]);
    
    header("Location: admin.php"); // Refresh
    exit;
}

// --- NAČTENÍ OBJEDNÁVEK ---
// Seřadíme od nejnovějších
$stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Přehled objednávek</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #f4f4f9; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        h1 { margin: 0; color: #2c3e50; }
        .logout-btn { background: #e74c3c; color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-size: 0.9em; font-weight: bold; }
        
        /* Tabulka */
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top; }
        th { background-color: #f8f9fa; font-weight: bold; color: #555; }
        
        /* Styly řádků */
        tr.status-new { background-color: #ffffff; }
        tr.status-completed { background-color: #f8f9fa; color: #999; }
        tr.status-completed td { opacity: 0.7; }
        
        /* Indikátory stavu */
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: bold; text-transform: uppercase; }
        .badge-new { background: #e8f8f5; color: #27ae60; border: 1px solid #2ecc71; }
        .badge-completed { background: #eee; color: #777; border: 1px solid #ccc; }

        /* Položky a poznámky */
        .items-list { list-style: none; padding: 0; margin: 0; }
        .items-list li { margin-bottom: 4px; }
        .note-box { margin-top: 5px; background: #fffbe6; padding: 8px; border-radius: 4px; border: 1px solid #ffe58f; font-size: 0.9em; color: #555; font-style: italic; }

        /* Tlačítka akcí */
        .btn-action { cursor: pointer; border: none; padding: 8px 12px; border-radius: 4px; font-weight: bold; font-size: 0.9em; transition: 0.2s; }
        .btn-check { background: #2ecc71; color: white; }
        .btn-check:hover { background: #27ae60; }
        .btn-undo { background: #95a5a6; color: white; }
        .btn-undo:hover { background: #7f8c8d; }

    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>Objednávky Kimči</h1>
        <a href="admin.php?logout=1" class="logout-btn">Odhlásit se</a>
    </header>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">ID</th>
                    <th style="width: 140px;">Datum</th>
                    <th>Zákazník</th>
                    <th>Obsah objednávky</th>
                    <th style="width: 100px;">Cena</th>
                    <th style="width: 100px;">Stav</th>
                    <th style="width: 120px;">Akce</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): 
                    $items = json_decode($order['items_json'], true);
                    $isNew = ($order['status'] === 'new');
                ?>
                <tr class="<?= $isNew ? 'status-new' : 'status-completed' ?>">
                    <td><strong>#<?= $order['id'] ?></strong></td>
                    <td>
                        <?= date('d.m.Y', strtotime($order['created_at'])) ?><br>
                        <small><?= date('H:i', strtotime($order['created_at'])) ?></small>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($order['full_name']) ?></strong><br>
                        <a href="mailto:<?= htmlspecialchars($order['email']) ?>" style="color: inherit;"><?= htmlspecialchars($order['email']) ?></a>
                    </td>
                    <td>
                        <ul class="items-list">
                            <?php if($items): foreach ($items as $item): ?>
                                <li>
                                    <strong><?= $item['quantity'] ?>x</strong> <?= htmlspecialchars($item['name']) ?>
                                </li>
                            <?php endforeach; endif; ?>
                        </ul>
                        <?php if (!empty($order['notes'])): ?>
                            <div class="note-box">"<?= nl2br(htmlspecialchars($order['notes'])) ?>"</div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight: bold; color: #2c3e50;">
                        <?= number_format($order['total_price'], 0, ',', ' ') ?> Kč
                    </td>
                    <td>
                        <?php if ($isNew): ?>
                            <span class="badge badge-new">Nová</span>
                        <?php else: ?>
                            <span class="badge badge-completed">Hotovo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <input type="hidden" name="current_status" value="<?= $order['status'] ?>">
                            
                            <?php if ($isNew): ?>
                                <button type="submit" class="btn-action btn-check" title="Označit jako vyřízené">✓ Vyřídit</button>
                            <?php else: ?>
                                <button type="submit" class="btn-action btn-undo" title="Vrátit mezi nové">↩ Vrátit</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>