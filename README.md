# Janči kimči – objednávkový web

Jednoduchý **PHP** formulář na objednávku kimči, zápis do **MySQL**, notifikace e-mailem a **admin** přehled objednávek.

## Kódování

Soubory udržuj v **UTF-8** (bez BOM). V Cursoru / VS Code zkontroluj v pravém dolním rohu „UTF-8“. Soubor **`db.php`** je v `.gitignore` – při úpravách v editoru se někdy překóduje špatně; pak znovu ulož jako UTF-8 nebo zkopíruj z `db.example.php`.

## Nasazení

1. Zkopíruj **`db.example.php`** → **`db.php`** a doplň údaje k MySQL, heslo admina, e-maily a případně `From:` pro `mail()`.
2. Nahraj na server soubory včetně **`foto1-full.jpg` … `foto5-thumb.jpg`** (nejsou v repozitáři).
3. Ověř tabulku `orders` (sloupce odpovídají `send_order.php` / `admin.php`).

## GitHub

- **`db.php`** a **fotky `foto*-full.jpg` / `foto*-thumb.jpg`** se necommitují (`.gitignore`).
- Pokud byl `db.php` nebo hesla někdy v historii veřejně, **změň hesla** u DB i admina.

## CI / FTP

Volitelně workflow [`.github/workflows/deploy-ftp.yml`](.github/workflows/deploy-ftp.yml) – secrets `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`. Na hostingu musí zůstat vlastní **`db.php`** a obrázky.
