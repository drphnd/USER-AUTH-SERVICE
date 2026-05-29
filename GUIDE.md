# 🔐 User Auth Microservice — MySQL Edition

Laravel 11 + JWT + MySQL | Docker Image untuk Microservice Architecture

---

## 📁 File yang Berubah dari Versi SQLite

| File | Perubahan |
|------|-----------|
| `Dockerfile` | Hapus `sqlite`, tambah `pdo_mysql` + `mysql-client` |
| `docker/entrypoint.sh` | **Baru** — tunggu MySQL ready sebelum migrate |
| `.env.docker` | DB config pakai variable MySQL |
| `.env.example` | DB config MySQL untuk local dev |
| `docker-compose.yml` | Tambah service `mysql` + volume + healthcheck |
| `database/migrations/...` | Tetap sama (Blueprint compatible MySQL) |

---

## 🚀 Setup & Jalankan (Pertama Kali)

### Step 1 — Stop container lama (kalau ada)
```powershell
docker stop user-auth-service
docker rm user-auth-service
```

### Step 2 — Build ulang image
```powershell
docker-compose build --no-cache
```

### Step 3 — Jalankan semua service
```powershell
docker-compose up -d
```

Ini akan menjalankan **2 container** sekaligus:
- `user-auth-mysql` — MySQL 8.0 server
- `user-auth-service` — Laravel app

### Step 4 — Monitor startup
```powershell
docker-compose logs -f
```

Kamu akan melihat urutan ini (normal):
```
user-auth-service  | ⏳ Waiting for MySQL to be ready...
user-auth-mysql    | ready for connections
user-auth-service  | ✅ MySQL is ready!
user-auth-service  | 🔄 Running migrations...
user-auth-service  | 🌱 Seeding database...
user-auth-service  | 🚀 Starting services...
```

Tekan `Ctrl+C` untuk stop monitoring (container tetap jalan).

---

## ✅ Testing Endpoints

### 1. Health Check
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/health" -Method GET
```
Response: `{"status":"ok","service":"user-auth-service",...}`

---

### 2. Login sebagai Admin
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/auth/login" `
  -Method POST `
  -Headers @{"Content-Type"="application/json"} `
  -Body '{"username":"admin","password":"admin123"}'
```
Response berisi JWT token. **Copy token ini** untuk dipakai di request berikutnya.

---

### 3. Register User Baru
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/auth/register" `
  -Method POST `
  -Headers @{"Content-Type"="application/json"} `
  -Body '{"username":"johndoe","name":"John Doe","password":"secret123","password_confirmation":"secret123"}'
```
Role otomatis = `user`.

---

### 4. Get Profile (Me)
```powershell
# Ganti TOKEN_DISINI dengan JWT token dari login
Invoke-WebRequest -Uri "http://localhost:8001/api/auth/me" `
  -Method GET `
  -Headers @{
    "Content-Type"="application/json"
    "Authorization"="Bearer TOKEN_DISINI"
  }
```

---

### 5. List Semua User (Admin Only)
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/users" `
  -Method GET `
  -Headers @{"Authorization"="Bearer TOKEN_ADMIN_DISINI"}
```

---

### 6. Update User
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/users/2" `
  -Method PUT `
  -Headers @{
    "Content-Type"="application/json"
    "Authorization"="Bearer TOKEN_ADMIN_DISINI"
  } `
  -Body '{"name":"John Updated","role":"admin"}'
```

---

### 7. Delete User (Admin Only)
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/users/2" `
  -Method DELETE `
  -Headers @{"Authorization"="Bearer TOKEN_ADMIN_DISINI"}
```

---

### 8. Logout
```powershell
Invoke-WebRequest -Uri "http://localhost:8001/api/auth/logout" `
  -Method POST `
  -Headers @{"Authorization"="Bearer TOKEN_DISINI"}
```

---

## 👥 Default Users (Seeder)

| Username | Password | Role |
|----------|----------|------|
| `admin` | `admin123` | admin |
| `testuser` | `user123` | user |

> ⚠️ Ganti password ini sebelum production!

---

## 🗄️ Akses Database MySQL Langsung

Untuk debug atau lihat isi database:

```powershell
# Masuk ke MySQL container
docker exec -it user-auth-mysql mysql -u auth_user -pauth_password user_auth_db

# Query di dalam MySQL shell
SELECT id, username, name, role FROM users;
EXIT;
```

Atau pakai GUI seperti **TablePlus**, **DBeaver**, **MySQL Workbench**:
- Host: `localhost`
- Port: `3306`
- Database: `user_auth_db`
- Username: `auth_user`
- Password: `auth_password`

---

## 🏗️ Integrasi dengan Microservices Lain

Ketika teman kamu pull image ini dan gabungkan dengan service lain, 
mereka perlu set environment variable MySQL di docker-compose mereka:

```yaml
services:
  user-auth-service:
    image: drphnd/user-auth-service   # pull dari Docker Hub
    environment:
      DB_HOST: nama-mysql-service     # sesuaikan
      DB_PORT: 3306
      DB_DATABASE: user_auth_db
      DB_USERNAME: auth_user
      DB_PASSWORD: auth_password
    networks:
      - microservices

networks:
  microservices:
    external: true
```

---

## 📦 Build & Push ke Docker Hub

```powershell
# Build
docker build -t drphnd/user-auth-service .

# Push
docker push drphnd/user-auth-service
```

---

## 🛠️ Troubleshooting

### Container restart terus / error MySQL
```powershell
# Lihat logs detail
docker-compose logs user-auth-service
docker-compose logs mysql
```

### Reset total (hapus data MySQL juga)
```powershell
docker-compose down -v   # -v hapus volume MySQL
docker-compose up -d --build
```

### Cek container berjalan
```powershell
docker ps
```

### Masuk ke dalam container Laravel
```powershell
docker exec -it user-auth-service sh
```
