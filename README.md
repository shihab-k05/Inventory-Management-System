# Inventory Management System
### Built with CodeIgniter 3 + Bootstrap 5 + jQuery + AJAX

---

## 📋 SETUP INSTRUCTIONS

### Step 1: Download CodeIgniter 3
1. Go to https://codeigniter.com/download
2. Download CodeIgniter 3.x
3. Extract and rename the folder to `inventory_system`

### Step 2: Copy Project Files
Copy these files/folders INTO your CodeIgniter folder:
```
inventory_system/
├── application/
│   ├── config/
│   │   ├── config.php          ← replace existing
│   │   ├── autoload.php        ← replace existing
│   │   ├── database.php        ← replace existing
│   │   └── routes.php          ← replace existing
│   ├── controllers/
│   │   ├── MY_Controller.php   ← NEW - base controller
│   │   ├── Auth.php
│   │   ├── Dashboard.php
│   │   ├── Users.php
│   │   ├── Permissions.php
│   │   ├── Categories.php
│   │   ├── Subcategories.php
│   │   └── Items.php
│   └── views/
│       ├── auth/login.php
│       ├── layouts/ (header, sidebar, footer)
│       ├── dashboard/index.php
│       ├── users/index.php
│       ├── permissions/index.php
│       ├── categories/index.php
│       ├── subcategories/index.php
│       └── items/index.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
└── .htaccess                   ← for clean URLs
```

### Step 3: Create the Database
1. Open phpMyAdmin
2. Create a new database: `inventory_db`
3. Import `inventory_db.sql`

### Step 4: Update Config Files
**application/config/config.php** — Line 17:
```php
$config['base_url'] = 'http://localhost/inventory_system/';
```

**application/config/database.php** — Update your DB credentials:
```php
'username' => 'root',    // your MySQL username
'password' => '',        // your MySQL password
```

### Step 5: Create Sessions Table
Run this SQL (required for database sessions):
```sql
CREATE TABLE IF NOT EXISTS `ci_sessions` (
    `id`         varchar(128) NOT NULL,
    `ip_address` varchar(45)  NOT NULL,
    `timestamp`  int(10) unsigned DEFAULT 0 NOT NULL,
    `data`       blob NOT NULL,
    KEY `ci_sessions_timestamp` (`timestamp`)
);
```

### Step 6: Enable mod_rewrite (for clean URLs)
In XAMPP: httpd.conf → uncomment `LoadModule rewrite_module`

---

## 🔐 DEFAULT LOGIN CREDENTIALS
| Role  | Email           | Password |
|-------|-----------------|----------|
| Admin | admin@ims.com   | password |
| Staff | staff@ims.com   | password |

---

## 📦 MODULES INCLUDED

| Module       | Description                          |
|-------------|--------------------------------------|
| Login        | AJAX-based login with session        |
| Dashboard    | Stats cards for counts               |
| Users        | Add / Edit / Delete users            |
| Permissions  | Role-based access per module         |
| Categories   | Top-level item grouping              |
| Subcategories| Second-level under each category     |
| Items        | Items with Category→Sub→Item chain   |

---

## 🏗️ ARCHITECTURE (No Models used - direct DB in controllers)
- `MY_Controller.php` — Base controller with login check + permission helper
- All controllers extend `MY_Controller`
- Views use AJAX for add/edit/delete (no page refresh)
- DataTables for search/sort/pagination

---

## 🎨 TECH STACK
- **Backend**: PHP / CodeIgniter 3
- **Frontend**: Bootstrap 5, Font Awesome 6
- **JS**: jQuery 3.7, DataTables
- **Database**: MySQL
- **Session**: CodeIgniter Database Sessions
