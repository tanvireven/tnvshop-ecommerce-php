# TNVShop — Full-Stack E-Commerce Management System

A complete, responsive, and security-focused E-Commerce web application built with **Core PHP (PDO)**, **MySQL (InnoDB)**, **Bootstrap 5**, and **Vanilla JavaScript**—without external PHP frameworks.

### Live Link: https://tnvshop.rf.gd

---

## Key Features

### Customer Storefront
- **Responsive Homepage & Catalog:** Warm minimalist UI with category browsing, keyword search, and price/date sorting.
- **Product Details:** Full descriptions, real-time stock status, quantity validation, and related products.
- **Database-Backed Shopping Cart:** Persistent per-user cart with add, quantity update, remove, clear, and stock checks.
- **Atomic Checkout:** MySQL transaction (`BEGIN` / `FOR UPDATE` / `COMMIT` / `ROLLBACK`) that creates orders, records unit prices at purchase time, deducts stock safely, and clears the cart.
- **Authentication & Profile:** Registration, login, profile updates, password changes, and customer order history with live status badges.

### Admin Dashboard
- **Overview Metrics:** Live statistics for total products, registered customers, total orders, non-cancelled revenue, recent orders, and low-stock alerts.
- **Product Management (CRUD):** Create, edit, search, toggle visibility, and safely delete products with MIME-verified image uploads (JPG, PNG, WEBP up to 2 MB).
- **Category Management:** Full CRUD with foreign-key protection against deleting categories with assigned products.
- **Order Management:** Status filtering and updates (`Pending`, `Processing`, `Shipped`, `Delivered`, `Cancelled`) with automatic inventory restoration when orders are cancelled.
- **Customer Management:** Customer directory with order counts, total spending, and account activation/deactivation.
<img width="1437" height="554" alt="Screenshot 2026-12-18 211205" src="https://github.com/user-attachments/assets/eae32a7e-a6fc-466d-a97b-7ba8c1d95d9c" />


---

## Security Practices Implemented
- **SQL Injection Prevention:** 100% PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
- **Password Security:** `password_hash()` (bcrypt) and `password_verify()`—zero plaintext storage.
- **Session Hardening:** `session_regenerate_id(true)` on login to prevent session fixation; role-based route guards (`requireLogin()`, `requireAdmin()`).
- **XSS Prevention:** All dynamic output escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **CSRF Protection:** Cryptographically random session tokens (`random_bytes(32)`) verified via `hash_equals()` on all state-changing forms.
- **Safe File Uploads:** Binary MIME inspection via `finfo`, 2 MB size cap, randomized filenames, and Apache `.htaccess` blocking PHP execution inside `uploads/`.

---

## Tech Stack
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, JavaScript
- **Backend:** Core PHP 8.x (Procedural / Structured)
- **Database:** MySQL (InnoDB) via PDO
- **Local Server:** Apache & MySQL (XAMPP)

## Screenshots

<img width="1469" height="950" alt="Screenshot 2026-12-18 210711" src="https://github.com/user-attachments/assets/344ce321-0437-43b0-9e8e-36299a3c911e" />

<img width="1452" height="936" alt="Screenshot 2026-12-18 210126" src="https://github.com/user-attachments/assets/32a24f38-4d7b-4541-a4d5-17b86e93b3e0" />

<img width="1444" height="943" alt="Screenshot 2026-12-18 210151" src="https://github.com/user-attachments/assets/332a7eeb-0374-4b34-a8eb-a5b4ae2b2479" />

<img width="1395" height="943" alt="Screenshot 2026-12-18 210212" src="https://github.com/user-attachments/assets/3f598ef2-7bab-4cb6-8b3d-927f08ef53be" />

<img width="1394" height="954" alt="Screenshot 2026-12-18 210252" src="https://github.com/user-attachments/assets/edd9dd66-7d26-49d1-a730-f2ae804530d0" />

<img width="1101" height="922" alt="Screenshot 2026-12-18 210313" src="https://github.com/user-attachments/assets/ffb1096c-3fc1-438e-b599-42f738aed370" />






---

## Folder Structure

```text
tnvshop/
├── admin/
│   ├── includes/
│   │   ├── header.php
│   │   └── footer.php
│   ├── index.php
│   ├── dashboard.php
│   ├── products.php
│   ├── add-product.php
│   ├── edit-product.php
│   ├── categories.php
│   ├── orders.php
│   └── customers.php
├── assets/
│   ├── css/style.css
│   ├── js/main.js
│   └── images/
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   └── auth.php
├── uploads/
│   ├── .htaccess
│   └── products/
├── index.php
├── products.php
├── product-details.php
├── cart.php
├── checkout.php
├── login.php
├── register.php
├── profile.php
├── my-orders.php
├── logout.php
├── database.sql
└── README.md
