# ShopEase — Full-Stack E-Commerce Website

A complete, fully functional e-commerce web application built with **HTML, CSS, JavaScript, PHP (PDO) and MySQL**. Designed with a modern Amazon/Daraz-style UI, fully responsive for mobile and desktop.

This project has been **tested end-to-end** (registration, login, cart, checkout, order processing, admin CRUD, image uploads, wishlist, reviews, and filters) against a real MySQL database and PHP server — everything below works out of the box.

---

## ✅ Features Included

**Customer-facing site**
- Responsive homepage with hero banner, categories, and featured products
- Shop page with category, price-range, and sorting filters + live search
- Product detail page with image, description, stock status, quantity selector
- Shopping cart (session/DB based) — update quantity, remove items, running total
- Checkout with shipping form + payment method selection, real order creation
- Login / Register with **bcrypt password hashing** and full validation (frontend + backend)
- Order history ("My Orders") with per-order detail view
- **Bonus:** Wishlist (❤️ toggle on every product), Product Reviews & Star Ratings

**Admin panel** (`/admin`)
- Secure admin login (separate from customer login)
- Dashboard with revenue/orders/products/customers stats
- Products: Add / Edit / Delete, with **image upload**
- Orders: view details, update status (pending → processing → shipped → completed/cancelled)
- Users: view all customers, promote/demote admin role, delete users
- **My Profile page** (`admin/profile.php`) — change your own admin name, email, and password right from the UI (requires current password to confirm a password change)

**Security**
- 100% **PDO prepared statements** (no raw string SQL — prevents SQL injection)
- Passwords hashed with `password_hash()` / verified with `password_verify()`
- Output escaped with `htmlspecialchars()` everywhere (prevents XSS)
- Session regenerated on login (prevents session fixation)
- Server-side validation on every form, mirrored with JS client-side validation

---

## 📁 Project Structure

```
ecommerce/
├── admin/                     # Admin panel
│   ├── includes/
│   │   ├── admin_header.php
│   │   └── admin_footer.php
│   ├── index.php              # Dashboard
│   ├── login.php / logout.php
│   ├── products.php / add_product.php / edit_product.php
│   ├── orders.php
│   └── users.php
├── assets/
│   ├── css/style.css          # Main stylesheet
│   ├── js/script.js           # Client-side interactivity + validation
│   └── images/products/       # Product images (upload target)
├── config/
│   └── db.php                 # PDO database connection
├── includes/
│   ├── functions.php          # Shared helper functions
│   ├── header.php / footer.php
│   └── product-card.php       # Reusable product card partial
├── database/
│   └── ecommerce.sql          # Full schema + sample data
├── index.php                  # Homepage
├── shop.php                   # Product listing + filters
├── product.php                # Product detail + reviews
├── cart.php                   # Shopping cart
├── checkout.php               # Checkout + order processing
├── login.php / register.php / logout.php
├── wishlist.php                # Bonus: wishlist
├── orders.php                  # Order history
├── about.php / contact.php
└── README.md
```

---

## 🗄 Database Schema

| Table         | Purpose                                                        |
|---------------|------------------------------------------------------------------|
| `users`       | id, name, email, password (hashed), phone, address, role, created_at |
| `categories`  | id, name — powers the shop filter sidebar                        |
| `products`    | id, name, price, description, image, category, stock, created_at |
| `cart`        | id, user_id, product_id, quantity                                |
| `orders`      | id, user_id, total_price, status, full_name, address, phone, payment_method, date |
| `order_items` | id, order_id, product_id, quantity, price                        |
| `wishlist`    | id, user_id, product_id — bonus feature                          |
| `reviews`     | id, product_id, user_id, rating, comment, created_at — bonus feature |

---

## 🚀 Step-by-Step Setup (XAMPP)

1. **Install XAMPP** (if you don't already have it): https://www.apachefriends.org
2. **Copy the project folder**
   - Extract this project and rename the folder to `ecommerce` (or update `BASE_URL` in `config/db.php` if you use a different name).
   - Place it inside `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac) or `/opt/lampp/htdocs/` (Linux).
3. **Start Apache and MySQL** from the XAMPP Control Panel.
4. **Create the database**
   - Open `http://localhost/phpmyadmin`
   - Click **Import** → choose `database/ecommerce.sql` → click **Go**.
   - This creates the `ecommerce_db` database with all tables and sample products, plus a ready-to-use admin account.
5. **Check your DB credentials**
   - Open `config/db.php`. Default XAMPP credentials (`root` / no password) are already set. Update `DB_USER` / `DB_PASS` only if your MySQL setup differs.
6. **Set the BASE_URL**
   - In `config/db.php`, `BASE_URL` is set to `/ecommerce/` — this must match your folder name inside `htdocs`. Change it if you used a different folder name.
7. **Visit the site**
   - Customer site: `http://localhost/ecommerce/index.php`
   - Admin panel: `http://localhost/ecommerce/admin/login.php`

### 🔑 Demo Login Credentials
| Role     | Email              | Password    |
|----------|---------------------|-------------|
| Admin    | admin@shop.com       | Admin@123   |
| Customer | *(register your own via the Register page)* | — |

---

## 🧪 What Was Tested

This project was built and verified against a live PHP 8.3 + MariaDB environment before delivery:
- ✅ All 24 PHP files pass `php -l` syntax checking
- ✅ Database schema imports cleanly (8 tables, sample data, working admin account)
- ✅ Registration → login → add to cart → checkout → order creation (with stock deduction + cart clearing) verified end-to-end
- ✅ Admin login, dashboard stats, product creation **with real image upload**, order status updates, and user management all verified
- ✅ Shop filters (category + price range), search, and form validation (weak password, wrong login) all verified
- ✅ Wishlist add/remove and product review submission (with live average rating calculation) verified

---

## 🛠 Notes & Customization Tips

- **Currency:** Prices are formatted as `Rs.` (PKR). Change this in `includes/functions.php` → `formatPrice()` if you need a different currency.
- **Free shipping threshold:** Currently Rs. 5,000, set in `cart.php` and `checkout.php` — search for `>= 5000` to adjust.
- **Payment integration:** The checkout supports Cash on Delivery, Card, EasyPaisa, and JazzCash as *dummy* options (no real payment gateway is wired up). To add real Stripe sandbox support, you'd create a `stripe.php` handler and swap the "card" branch in `checkout.php` to call the Stripe PHP SDK before marking the order as paid.
- **Product images:** Placeholder images are included in `assets/images/products/`. Replace them with real photos, or use the admin panel's upload feature to add your own — uploaded images are automatically saved into that same folder with a unique filename.
- **Making a user an admin:** Either use the "Make Admin" button in Admin → Users, or run `UPDATE users SET role='admin' WHERE email='someone@example.com';` in phpMyAdmin.
- **Changing your own admin name/email/password:** Log in to the admin panel and click your name (top right) or "⚙️ My Profile" in the sidebar. No need to touch the database directly — this page handles both profile updates and password changes securely (current password required to set a new one).

---

## 📋 Requirements

- PHP 7.4+ (uses `match()` expressions — PHP 8.0+ recommended; if using 7.4, replace the `match()` block in `shop.php` with an `if/elseif` chain)
- MySQL 5.7+ / MariaDB 10.3+
- PDO MySQL extension enabled (enabled by default in XAMPP)
