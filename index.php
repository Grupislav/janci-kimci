<?php
$productConfig = [
    'productId'   => 'kimchi',
    'productName' => 'Kimči – velká sklenice (500 g)',
    'unitPrice'   => 150
];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Objednávkový formulář – Janči kimči</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="gallery-container">
        <a href="foto1-full.jpg"><img src="foto1-thumb.jpg" alt="Produktová fotografie 1"></a>
        <a href="foto2-full.jpg"><img src="foto2-thumb.jpg" alt="Produktová fotografie 2"></a>
        <a href="foto3-full.jpg"><img src="foto3-thumb.jpg" alt="Produktová fotografie 3"></a>
        <a href="foto4-full.jpg"><img src="foto4-thumb.jpg" alt="Produktová fotografie 4"></a>
        <a href="foto5-full.jpg"><img src="foto5-thumb.jpg" alt="Produktová fotografie 5"></a>
    </div>
    <div class="container">
        <h1>Objednej si Janči kimči (nebudeš litovat)</h1>

        <form id="order-form">
            <div class="form-group">
                <label for="full-name">Jméno a příjmení:</label>
                <input type="text" id="full-name" name="fullName" required>
            </div>

            <div class="form-group">
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" required>
            </div>

            <fieldset>
                <legend>Přidat produkt do objednávky</legend>

                <div class="product-adder">
                    <div class="form-group">
                        <label>Produkt:</label>
                        <input
                            type="text"
                            id="product-display"
                            value="<?= htmlspecialchars($productConfig['productName']) ?> (<?= (int)$productConfig['unitPrice'] ?> Kč)"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label for="quantity-input">Množství:</label>
                        <input type="number" id="quantity-input" value="1" min="1" max="10">
                    </div>

                    <button type="button" id="add-item-btn">Přidat</button>
                </div>
            </fieldset>

            <div class="order-total">
                <h2>Celková cena: <span id="total-price-display">0 Kč</span></h2>
            </div>

            <div class="order-summary">
                <h2>Položky v objednávce</h2>
                <div id="order-items-container">
                    <p>Zatím nebyly přidány žádné položky.</p>
                </div>
            </div>

            <div class="form-group" style="margin-top: 20px;">
                <label for="order-notes">Sem mi napiš, kdy zhruba chceš kimči vyzvednout, případně další poznámky:</label>
                <textarea id="order-notes" name="orderNotes" rows="4"></textarea>
            </div>

            <button type="submit" id="submit-btn">Odeslat</button>
            <div id="form-message"></div>
        </form>
    </div>

    <script>
        const PRODUCT_CONFIG = <?= json_encode($productConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="script.js"></script>
</body>
</html>

