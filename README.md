# ChimeWorks Creamery — Complete Project File Structure

```
chimeworks_creamery/
│
├── config.php                        ← DB connection, seed data, helper functions
│                                       (required by ALL pages — always include first)
│
├── ── Public / Guest Pages ──────────────────────────────────────────────────────────
│
├── index.php                         ← Home / landing page (hero, featured products, offers)
├── menu.php                          ← Full product catalogue with category filter
├── offers.php                        ← Special offers listing
├── login.php                         ← Sign-in page (Customer & Admin tabs)
├── logout.php                        ← Destroys session → redirects to login
├── register.php                      ← New customer registration form
├── toggle_theme.php                  ← Flips light/dark theme in session → redirects back
│
├── ── Customer Pages (login required) ──────────────────────────────────────────────
│
├── products.php                      ← Product listing / search (customer-facing view)
├── customize.php                     ← Build-your-scoop: size, scoops, flavours, toppings, offer
├── cart.php                          ← Shopping cart + inline checkout form
├── checkout.php                      ← Standalone checkout (alternative to cart.php checkout)
├── payment_redirect.php              ← Bridge page → redirect to GCash / card gateway
├── payment_confirm.php               ← Marks order as paid on return from gateway
├── order_confirmation.php            ← Post-order thank-you / confirmation page
├── order_details.php                 ← Single order detail view (customer)
├── orders.php                        ← Customer order history list
├── receipt.php                       ← Printable order receipt (accessible by customer & admin)
├── profile.php                       ← Edit profile info, change password, view stats
├── feedback.php                      ← Customer feedback / contact form
│
├── ── Admin Panel ───────────────────────────────────────────────────────────────────
│
└── admin/
    ├── dashboard.php                 ← Overview: revenue stats, charts, recent orders
    ├── orders.php                    ← Manage all orders (filter, search, update status)
    ├── products.php                  ← Add / edit / delete products with image upload
    ├── flavors.php                   ← Manage ice cream flavours (CRUD)
    ├── toppings.php                  ← Manage toppings with pricing (CRUD)
    ├── sizes.php                     ← Manage cup/cone sizes and extra prices (CRUD)
    ├── offers.php                    ← Create and manage special discount offers (CRUD)
    ├── customers.php                 ← View all registered customers and their spend
    ├── update_status.php             ← POST endpoint: update a single order's status
    │
    └── includes/
        ├── admin_layout.php          ← open_admin_layout() / close_admin_layout() functions,
        │                               admin sidebar, flash messages, simple_crud_table() helper
        └── admin_page_helper.php     ← Legacy: adminPageHeader() / adminPageFooter() functions
                                        (use admin_layout.php for all new pages)
│
├── ── Shared Partials ───────────────────────────────────────────────────────────────
│
└── includes/
    ├── head.php                      ← <html><head>, Bootstrap CSS, custom styles, opens <body>
    ├── navbar.php                    ← Top navigation bar (responsive, theme toggle, cart badge)
    ├── sidebar.php                   ← Customer left sidebar (visible lg+, menu/cart/profile links)
    ├── footer.php                    ← Site footer (links, contact, socials, Bootstrap JS, </html>)
    ├── layout_open.php               ← Opens page-wrapper + sidebar-layout + main-content div,
    │                                   calls showFlash()
    ├── layout_close.php              ← Closes main-content + sidebar-layout, includes footer.php
    ├── shared_header.php             ← All-in-one alternative: navbar + layout open (single include)
    └── shared_footer.php             ← All-in-one alternative: layout close + footer (single include)
│
├── ── Static Assets ─────────────────────────────────────────────────────────────────
│
├── css/
│   └── style.css                     ← All custom styles: themes, cards, navbar, sidebar,
│                                       admin layout, print styles, animations
│
├── uploads/
│   └── products/                     ← Uploaded product images (written by admin/products.php)
│
└── assets/
    ├── js/                           ← Custom JavaScript (future use)
    └── images/                       ← Static branding / decorative images (future use)
│
├── ── Setup & Maintenance ── ⚠️ Restrict or delete after first run ──────────────────
│
└── setup/
    ├── database_setup.php            ← Creates all tables and seeds initial data
    ├── create_admin.php              ← (Re)creates the admin user account
    ├── fix_connection.php            ← DB connection diagnostics and auto-fix
    ├── fix_user.php                  ← Resets admin user password
    ├── test_db.php                   ← Tests DB connection and password verification
    ├── update_db.php                 ← Column migration (e.g. adds full_name if missing)
    ├── update_order_status.php       ← Legacy POST endpoint for order status (see admin/update_status.php)
    └── update_roles.php              ← Adds role column and seeds role data (migration)
```

---

## Page Include Order (customer pages)
```php
require_once 'config.php';          // always first
include 'includes/head.php';        // opens <html><head><body>
include 'includes/navbar.php';      // top nav bar
include 'includes/layout_open.php'; // sidebar + main-content wrapper + showFlash()
  // ... page-specific HTML ...
include 'includes/layout_close.php';// closes wrappers, includes footer.php + Bootstrap JS
```

## Page Include Order (admin pages)
```php
require_once '../config.php';
requireAdmin();
require_once 'includes/admin_layout.php';
open_admin_layout('dashboard.php', 'Dashboard — ChimeWorks Admin');
admin_flash();
  // ... page-specific HTML ...
close_admin_layout();
```

---

## Setup Instructions
1. Copy `chimeworks_creamery/` into your XAMPP `htdocs/` folder.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Visit: `http://localhost/chimeworks_creamery/setup/database_setup.php`
4. Log in at: `http://localhost/chimeworks_creamery/login.php`

| Role     | Username | Password  |
|----------|----------|-----------|
| Admin    | admin    | admin123  |
| Customer | demo     | demo123   |

> ⚠️ **Security:** Restrict or delete the `setup/` directory after the first run.
> Never leave diagnostic scripts exposed in a production environment.
