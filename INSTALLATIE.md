# Nacht van Veghel – Installatiegids (Linux)

## 1. LAMP-stack installeren

```bash
sudo apt update
sudo apt install apache2 mysql-server php php-mysql php-mbstring -y
sudo systemctl enable apache2 mysql
```

---

## 2. Bestanden uploaden

Upload de projectmap naar `/var/www/html/nvv/` via SFTP (bijv. FileZilla of `scp`).

```bash
# Voorbeeld via scp vanaf je eigen pc:
scp -r ./DagVanVeghel-main user@jouwserver-ip:/var/www/html/nvv
```

---

## 3. Database aanmaken

```bash
sudo mysql -u root
```

```sql
CREATE DATABASE nvv_toernooien CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nvv'@'localhost' IDENTIFIED BY 'kiesEenWachtwoord';
GRANT ALL ON nvv_toernooien.* TO 'nvv'@'localhost';
EXIT;
```

```bash
sudo mysql nvv_toernooien < /var/www/html/nvv/Includes/install.sql
```

---

## 4. Database-instellingen aanpassen

Open `Includes/db.php` en pas de credentials aan:

```php
$host = 'localhost';
$db   = 'nvv_toernooien';
$user = 'nvv';
$pass = 'kiesEenWachtwoord'; // zelfde als hierboven
```

---

## 5. BASE_URL instellen

Open `Includes/db.php` en pas de BASE_URL aan:

```php
// Site draait op de root van je domein (bijv. http://nvv.duckdns.org/):
define('BASE_URL', '');

// Site draait in een submap (bijv. http://jouwserver.nl/nvv/):
define('BASE_URL', '/nvv');
```

---

## 6. Apache instellen

```bash
sudo nano /etc/apache2/sites-available/nvv.conf
```

Plak dit (pas `jouwdomein.nl` aan):

```apache
<VirtualHost *:80>
    ServerName jouwdomein.nl
    DocumentRoot /var/www/html/nvv
    <Directory /var/www/html/nvv>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

```bash
sudo a2ensite nvv.conf
sudo a2dissite 000-default.conf
sudo systemctl reload apache2
```

---

## 7. Van buiten af bereikbaar maken

### Stap A – Portforwarding op je router
Ga naar je routerbeheer (meestal http://192.168.1.1) en zet een regel:
- Poort **80** → jouw server-IP (bijv. 192.168.1.50)
- Poort **443** → zelfde server-IP

### Stap B – Gratis domeinnaam via DuckDNS
Als je geen vast IP-adres hebt bij je provider:
1. Ga naar https://www.duckdns.org en maak een account
2. Maak een subdomein aan, bijv. `nvv.duckdns.org`
3. Installeer de DuckDNS-updater op de server:

```bash
mkdir -p ~/duckdns
nano ~/duckdns/duck.sh
```

Plak dit (vervang TOKEN en SUBDOMEIN):
```bash
echo url="https://www.duckdns.org/update?domains=SUBDOMEIN&token=TOKEN&ip=" | curl -k -o ~/duckdns/duck.log -K -
```

```bash
chmod +x ~/duckdns/duck.sh
crontab -e
# Voeg toe: */5 * * * * ~/duckdns/duck.sh
```

### Stap C – HTTPS (gratis via Let's Encrypt)
```bash
sudo apt install certbot python3-certbot-apache -y
sudo certbot --apache -d nvv.duckdns.org
```

Certbot regelt het certificaat en de automatische verlenging.

---

## 8. Admin-paneel

Bereikbaar via: `http://jouwdomein/admin/admin.php?key=JOUWSLEUTEL`

**Verander de admin-sleutel** in `admin/admin.php` en `admin/participants.php`:

```php
$ADMIN_KEY = "KiesEenEigenGeheimeSleutel";
```

---

## Snel overzicht van alle instellingen op één plek

| Instelling | Bestand | Standaard |
|---|---|---|
| Database naam | `Includes/db.php` | `nvv_toernooien` |
| Database gebruiker | `Includes/db.php` | `nvv` |
| Database wachtwoord | `Includes/db.php` | *(zelf kiezen)* |
| Base URL | `Includes/db.php` | `/NachtvanVeghel` |
| Admin-sleutel | `admin/admin.php` + `admin/participants.php` | *(zelf kiezen)* |
