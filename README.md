# 🛒 E-Commerce Laravel 12 Backend API

Full-featured RESTful API — **Laravel 12 · MySQL · Laravel Sanctum**

---

## ⚙️ Setup (Windows / Linux / Mac)

### 1. Extract the zip then install dependencies

```bash
cd ecommerce-backend
composer install
```

### 2. Create `.env` file

**Windows (Command Prompt):**
```cmd
copy .env.example .env
```

**Windows (PowerShell):**
```powershell
Copy-Item .env.example .env
```

**Linux / Mac:**
```bash
cp .env.example .env
```

### 3. Generate app key

```bash
php artisan key:generate
```

### 4. Configure database

Open `.env` and set:
```env
DB_DATABASE=ecommerce_db
DB_USERNAME=root
DB_PASSWORD=your_password
```

> Create the database first in MySQL:
> ```sql
> CREATE DATABASE ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
> ```

### 5. Run migrations + seed

```bash
php artisan migrate --seed
```

### 6. Create storage symlink

```bash
php artisan storage:link
```

### 7. Start the server

```bash
php artisan serve
```

API is live at: **http://localhost:8000/api**

---

### 🚀 One-command setup (after creating `.env`)

```bash
composer run setup
```

This runs: install → key:generate → storage:link → migrate --seed

---

## 🔑 Default Accounts (after seeding)

| Role     | Email                     | Password |
|----------|---------------------------|----------|
| Admin    | admin@ecommerce.com       | password |
| Seller   | seller@ecommerce.com      | password |
| Customer | customer@ecommerce.com    | password |

---

## 🌐 API Endpoints

Base URL: `http://localhost:8000/api`

Add this header to all protected requests:
```
Authorization: Bearer {token}
```

### Auth
| Method | Endpoint         | Auth | Description       |
|--------|------------------|------|-------------------|
| POST   | /auth/register   | ❌   | Register          |
| POST   | /auth/login      | ❌   | Login             |
| POST   | /auth/logout     | ✅   | Logout            |
| GET    | /auth/me         | ✅   | Current user      |
| POST   | /auth/refresh    | ✅   | Refresh token     |

### Products
| Method | Endpoint                          | Auth   | Description           |
|--------|-----------------------------------|--------|-----------------------|
| GET    | /products                         | ❌     | List (filter/search)  |
| GET    | /products/featured                | ❌     | Featured products     |
| GET    | /products/{id}                    | ❌     | Product detail        |
| POST   | /products                         | Seller | Create product        |
| POST   | /products/{id}/update             | Seller | Update product        |
| DELETE | /products/{id}                    | Seller | Delete product        |
| GET    | /my-products                      | Seller | My products           |

**Product filters:** `?search=&category_id=&category=&min_price=&max_price=&min_rating=&sort_by=price&sort_direction=asc&per_page=12`

### Cart
| Method | Endpoint              | Auth | Description    |
|--------|-----------------------|------|----------------|
| GET    | /cart                 | ✅   | View cart      |
| POST   | /cart                 | ✅   | Add item       |
| PUT    | /cart/items/{id}      | ✅   | Update qty     |
| DELETE | /cart/items/{id}      | ✅   | Remove item    |
| DELETE | /cart                 | ✅   | Clear cart     |

### Orders
| Method | Endpoint               | Auth | Description     |
|--------|------------------------|------|-----------------|
| GET    | /orders                | ✅   | Order history   |
| POST   | /orders/checkout       | ✅   | Place order     |
| GET    | /orders/{id}           | ✅   | Order details   |
| POST   | /orders/{id}/cancel    | ✅   | Cancel order    |

**Checkout body:**
```json
{
  "shipping_address": {
    "full_name": "John Doe",
    "street": "123 Main St",
    "city": "Algiers",
    "state": "Algiers",
    "zip": "16000",
    "country": "Algeria",
    "phone": "+213555000000"
  },
  "payment_method": "cod",
  "notes": "Leave at door"
}
```

### Wishlist
| Method | Endpoint                      | Auth | Description    |
|--------|-------------------------------|------|----------------|
| GET    | /wishlist                     | ✅   | Get wishlist   |
| POST   | /wishlist/{id}/toggle         | ✅   | Add/remove     |
| GET    | /wishlist/{id}/check          | ✅   | Check status   |

### Reviews
| Method | Endpoint                    | Auth | Description   |
|--------|-----------------------------|------|---------------|
| GET    | /products/{id}/reviews      | ❌   | List reviews  |
| POST   | /products/{id}/reviews      | ✅   | Post review   |
| DELETE | /reviews/{id}               | ✅   | Delete review |

### Notifications
| Method | Endpoint                          | Auth | Description       |
|--------|-----------------------------------|------|-------------------|
| GET    | /notifications                    | ✅   | All notifications |
| GET    | /notifications/unread             | ✅   | Unread only       |
| POST   | /notifications/{id}/read          | ✅   | Mark as read      |
| POST   | /notifications/read-all           | ✅   | Mark all read     |
| DELETE | /notifications/{id}               | ✅   | Delete            |

### Admin (require Admin role)
| Method | Endpoint                            | Description             |
|--------|-------------------------------------|-------------------------|
| GET    | /admin/analytics                    | Dashboard stats         |
| GET    | /admin/users                        | All users               |
| POST   | /admin/users/{id}/ban               | Ban / Unban             |
| PUT    | /admin/users/{id}/role              | Change role             |
| GET    | /admin/products                     | All products            |
| POST   | /admin/products/{id}/approve        | Approve product         |
| POST   | /admin/products/{id}/reject         | Reject product          |
| POST   | /admin/categories                   | Create category         |
| GET    | /admin/orders                       | All orders              |
| PUT    | /admin/orders/{id}/status           | Update order status     |
| PUT    | /admin/orders/{id}/payment-status   | Update payment status   |

---

## 🗄️ Database Tables

```
users                 — id, name, email, password, role, avatar, phone, address, is_banned
categories            — id, name, slug, description, image, is_active
products              — id, user_id, category_id, name, slug, description, price, stock, rating, status
product_images        — id, product_id, image_url, is_primary, sort_order
carts / cart_items    — shopping cart per user
orders / order_items  — order records with items snapshot
wishlists             — user ↔ product
notifications         — in-app notifications with read/unread state
reviews               — purchase-verified ratings
personal_access_tokens — Sanctum tokens
sessions / cache / jobs — Laravel infrastructure tables
```

---

## 🔒 Role Permissions

| Feature                 | Customer | Seller | Admin |
|-------------------------|----------|--------|-------|
| Browse & buy products   | ✅       | ✅     | ✅    |
| Create/edit products    | ❌       | ✅     | ✅    |
| Approve products        | ❌       | ❌     | ✅    |
| Manage users            | ❌       | ❌     | ✅    |
| View all orders         | ❌       | ❌     | ✅    |
| Analytics dashboard     | ❌       | ❌     | ✅    |

---

## 🛠 Useful Commands

```bash
# Fresh start (drops all tables)
php artisan migrate:fresh --seed

# Clear all caches
php artisan optimize:clear

# List all API routes
php artisan route:list --path=api

# Check app status
php artisan about
```
