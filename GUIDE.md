# 🔐 User Auth Microservice — Complete Guide

Laravel 11 + JWT + SQLite | Docker Image siap pakai untuk microservice architecture

---

## 📁 Struktur Folder

```
user-auth-service/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php    ← Login, Register, Logout, Refresh, Me
│   │   │   └── UserController.php    ← CRUD Users
│   │   └── Middleware/
│   │       └── RoleMiddleware.php    ← Cek role admin/user dari JWT
│   ├── Models/
│   │   └── User.php                  ← Model + JWTSubject
│   └── Providers/
│       └── AppServiceProvider.php
├── bootstrap/
│   ├── app.php                       ← Register middleware alias 'role'
│   └── providers.php
├── config/
│   ├── auth.php                      ← Guard JWT untuk 'api'
│   └── jwt.php                       ← Konfigurasi JWT
├── database/
│   ├── migrations/
│   │   └── ..._create_users_table.php
│   └── seeders/
│       └── DatabaseSeeder.php        ← Default admin & user seeder
├── docker/
│   ├── nginx.conf
│   ├── default.conf
│   └── supervisord.conf
├── routes/
│   └── api.php                       ← Semua API endpoints
├── .env.docker                       ← .env khusus Docker
├── .env.example                      ← Template untuk local dev
├── .dockerignore
├── docker-compose.yml
└── Dockerfile
```

---

## 🚀 Quick Start — Build & Push ke Docker Hub

### Step 1: Masuk ke folder project
```bash
cd user-auth-service
```

### Step 2: Build Docker image
```bash
# Ganti 'namadockerhubmu' dengan username Docker Hub kamu
docker build -t namadockerhubmu/user-auth-service .
```

> ⏳ Build pertama sekitar 3-5 menit karena install dependencies

### Step 3: Push ke Docker Hub
```bash
docker push namadockerhubmu/user-auth-service
```

### Step 4: Teman bisa pull imagenya
```bash
docker pull namadockerhubmu/user-auth-service
```

---

## 🧪 Test Lokal Sebelum Push

```bash
# Jalankan container di port 8001
docker run -d -p 8000:80 --name auth-service namadockerhubmu/user-auth-service

# Test health check
curl http://localhost:8001/api/health
```

Response:
```json
{
  "status": "ok",
  "service": "user-auth-service",
  "version": "1.0.0",
  "time": "2024-01-01T00:00:00+00:00"
}
```

---

## 🔌 API Endpoints

Base URL: `http://localhost:8001/api`

### Authentication (Public — tanpa token)

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| POST | `/auth/register` | Register user baru (role selalu = `user`) |
| POST | `/auth/login` | Login, dapat JWT token |

### Authentication (Protected — perlu Bearer Token)

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/auth/me` | Info user yang sedang login |
| POST | `/auth/refresh` | Refresh JWT token |
| POST | `/auth/logout` | Logout, invalidate token |

### User CRUD

| Method | Endpoint | Role | Deskripsi |
|--------|----------|------|-----------|
| GET | `/users` | Admin | List semua user |
| POST | `/users` | Admin | Buat user baru (bisa set role) |
| GET | `/users/{id}` | Admin/User* | Detail user |
| PUT | `/users/{id}` | Admin/User* | Update user |
| DELETE | `/users/{id}` | Admin | Hapus user |

> *User biasa hanya bisa akses data dirinya sendiri

---

## 📝 Contoh Request & Response

### Register
```http
POST /api/auth/register
Content-Type: application/json

{
  "username": "johndoe",
  "name": "John Doe",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

Response `201`:
```json
{
  "status": "success",
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 3,
      "username": "johndoe",
      "name": "John Doe",
      "role": "user"
    },
    "token": "eyJ0eXAiOiJKV1QiLC...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

### Login
```http
POST /api/auth/login
Content-Type: application/json

{
  "username": "admin",
  "password": "admin123"
}
```

Response `200`:
```json
{
  "status": "success",
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "name": "Administrator",
      "role": "admin"
    },
    "token": "eyJ0eXAiOiJKV1QiLC...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

### Akses Protected Endpoint
```http
GET /api/auth/me
Authorization: Bearer eyJ0eXAiOiJKV1QiLC...
```

### Update User (Admin ubah role)
```http
PUT /api/users/3
Authorization: Bearer <admin-token>
Content-Type: application/json

{
  "name": "John Updated",
  "role": "admin"
}
```

---

## 🔑 JWT Token Structure

Token JWT yang digenerate berisi custom claims:
```json
{
  "iss": "http://localhost",
  "iat": 1700000000,
  "exp": 1700003600,
  "sub": "1",
  "username": "admin",
  "name": "Administrator",
  "role": "admin"
}
```

> Frontend / API Gateway bisa decode token untuk tahu role user **tanpa perlu hit endpoint** — efisien!

---

## 👥 Default Users (dari Seeder)

| Username | Password | Role |
|----------|----------|------|
| `admin` | `admin123` | admin |
| `testuser` | `user123` | user |

> ⚠️ **WAJIB ganti password ini di production!**

---

## 🏗️ Integrasi dengan API Gateway & Microservices

### Arsitektur

```
React Frontend
      │
      ▼
 API Gateway  ──────────────────────────┐
      │                                 │
      ├── /auth/*  → user-auth-service  │
      ├── /products/* → product-service │
      └── /orders/*  → order-service   │
                                        │
              Docker Network (shared)   │
```

### Docker Compose untuk semua services
```yaml
# docker-compose.yml di root project (buat oleh API Gateway owner)
version: '3.8'

services:
  api-gateway:
    image: namadockerhubmu/api-gateway
    ports:
      - "80:80"
    networks:
      - microservices

  user-auth-service:
    image: namadockerhubmu/user-auth-service   # ← image ini
    networks:
      - microservices

  product-service:
    image: temannya/product-service
    networks:
      - microservices

networks:
  microservices:
    driver: bridge
```

### Config API Gateway (contoh Nginx sebagai Gateway)
```nginx
# Route ke user-auth-service
location /api/auth/ {
    proxy_pass http://user-auth-service/api/auth/;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
}

location /api/users/ {
    proxy_pass http://user-auth-service/api/users/;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
}
```

---

## 🛡️ Role Middleware — Cara Pakai

Middleware `role` sudah diregister di `bootstrap/app.php`.

Di routes, tinggal tambahkan:
```php
// Admin only
Route::middleware(['auth:api', 'role:admin'])->group(function () {
    Route::get('/admin-only', ...);
});

// Admin atau User boleh
Route::middleware(['auth:api', 'role:admin,user'])->group(function () {
    Route::get('/both-ok', ...);
});
```

Response jika role tidak sesuai `403`:
```json
{
  "status": "error",
  "message": "Forbidden. Insufficient permissions.",
  "required_role": ["admin"],
  "your_role": "user"
}
```

---

## 🖥️ Setup Local Development (Laravel Herd)

### Prerequisites
- PHP 8.2+
- Composer
- Laravel Herd (sudah terinstall)

### Steps
```bash
# 1. Clone / masuk ke folder project
cd user-auth-service

# 2. Install dependencies
composer install

# 3. Copy .env
cp .env.example .env

# 4. Generate app key
php artisan key:generate

# 5. Buat SQLite database
touch database/database.sqlite

# 6. Generate JWT secret
php artisan jwt:secret

# 7. Jalankan migration & seeder
php artisan migrate --seed

# 8. Jalankan via Herd atau artisan
php artisan serve --port=8001
```

---

## ❗ Troubleshooting

### JWT Secret kosong
```bash
php artisan jwt:secret --force
```

### SQLite file tidak ada
```bash
touch database/database.sqlite
php artisan migrate --seed
```

### Permission error di Docker
```bash
docker exec -it auth-service chmod -R 775 /var/www/html/storage
```

### Token expired (401)
```http
POST /api/auth/refresh
Authorization: Bearer <expired-token>
```

---

## 📦 Summary Commands

```bash
# Build image
docker build -t namadockerhubmu/user-auth-service .

# Push ke Docker Hub
docker push namadockerhubmu/user-auth-service

# Run container
docker run -d -p 8001:80 namadockerhubmu/user-auth-service

# Pull image (teman-teman)
docker pull namadockerhubmu/user-auth-service

# Jalankan dengan docker-compose
docker-compose up -d

# Lihat logs
docker logs auth-service -f

# Masuk ke container
docker exec -it auth-service sh
```
