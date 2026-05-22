# Inventory ERP — Deployment Guide (cPanel)
Version 1.0 | PHP 7.4+ | MySQL 5.7+ / MariaDB 10.3+

---

## 📦 Project Parts

| Part | Contents | Status |
|------|----------|--------|
| Part 1 | DB Schema, Settings (Dropdown, Groups, Companies, Profile, Appearance), Stock In | ✅ |
| Part 2 | Stock Out, Inventory, Resin, .htaccess | ✅ |
| Part 3 | Bug fixes, polish, final ZIP | Next |

---

## 🚀 Installation Steps

### 1. Upload Files
Upload the entire `erp/` folder to your cPanel `public_html` or a subdirectory  
(e.g. `public_html/erp/`).

### 2. Create MySQL Database
In **cPanel → MySQL Databases**:
1. Create a new database (e.g. `mysite_erp`)
2. Create a database user and assign **all privileges**
3. Note your credentials

### 3. Import Database Schema
In **cPanel → phpMyAdmin**:
1. Select your database
2. Click **Import** → choose `database.sql`
3. Click **Go**

### 4. Configure DB Credentials
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');      // ← from step 2
define('DB_PASS', 'your_db_password');  // ← from step 2
define('DB_NAME', 'mysite_erp');        // ← from step 2
```

### 5. Set Folder Permissions
In cPanel File Manager, set `uploads/logos/` folder permissions to **755**:
```
chmod 755 uploads/logos/
```

### 6. Access the ERP
Open your browser: `https://yourdomain.com/erp/`

---

## 📁 Folder Structure

```
erp/
├── index.php               ← Dashboard
├── database.sql            ← Full DB schema
├── .htaccess               ← Apache config
├── includes/
│   ├── config.php          ← DB config + helpers
│   ├── header.php          ← Layout header
│   └── footer.php          ← Layout footer
├── assets/
│   ├── css/app.css         ← Stylesheet
│   └── js/app.js           ← JavaScript
├── uploads/
│   └── logos/              ← Company logo uploads
└── modules/
    ├── settings/           ← All settings tabs
    ├── stock_in/           ← Stock In module
    ├── stock_out/          ← Stock Out module
    ├── inventory/          ← Inventory manager
    └── resin/              ← Resin data module
```

---

## 🔑 First-Time Setup

1. Go to **Settings → Dropdown Values** and add:
   - **Products** (e.g. PP Bag, HDPE Granule)
   - **MFG** (e.g. Local, Imported)
   - **Qty UoM** (e.g. Pcs, KG, LBS)
   - **Pkg UoM** (e.g. Cartons, Bags, Dopes)
   - **Sources** (for Resin — e.g. Supplier A, Transfer)

2. Go to **Settings → Company Profile** and fill in your company details + logo.

3. Add **Customer Companies** in **Settings → Company Manager**.

4. Optionally define **Group Products** in **Settings → Group Products**.

5. Start creating **Stock In** and **Stock Out** records!

---

## 💡 Key Features

- **Inventory** is computed live from Stock In minus Stock Out (no manual stock count)
- **Group Product Availability** = min(Product 1 stock, Product 2 stock)
- **Auto Invoice** generates sequential INV-000001 format
- **Resin**: 1 Bag = 25 KG (auto-calculated)
- **Dark/Light theme** toggle (persisted per browser)
- **Print views** open in new tab with auto-print

---

## 🛠 Troubleshooting

| Issue | Fix |
|-------|-----|
| Blank page | Check `config.php` DB credentials |
| Logo not uploading | Set `uploads/logos/` to chmod 755 |
| AJAX errors | Check PHP error log in cPanel |
| Foreign key errors on delete | Related records exist; delete children first |
| `.htaccess` not working | Enable `mod_rewrite` in cPanel → Apache Settings |

---

## Login System

All pages are protected by a login wall.

### Default Credentials
| Username | Password  | Role  |
|----------|-----------|-------|
| admin    | admin123  | admin |

> **Important:** Change the default password after first login via Settings → User Management *(or directly in the database)*.

### How It Works
- `login.php` – login form (public, no auth required)
- `logout.php` – destroys session and redirects to login
- `includes/auth.php` – session guard included by every protected page
  - Regular pages redirect to `login.php`
  - AJAX endpoints return `{"success":false,"error":"Unauthenticated"}` with HTTP 401
- `database.sql` now includes the `users` table

### Adding Users (SQL)
```sql
INSERT INTO users (username, password_hash, full_name, role)
VALUES ('jane', PASSWORD_HASH_HERE, 'Jane Doe', 'user');
```
Generate a bcrypt hash in PHP: `password_hash('yourpassword', PASSWORD_DEFAULT)`
