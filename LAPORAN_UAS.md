# Laporan UAS — Sistem Pemesanan & Manajemen Usaha "Batagor & Siomay Pak No"

Dokumen ini disusun berdasarkan analisis langsung terhadap kode sumber aplikasi web **Batagor & Siomay Pak No** yang dibangun menggunakan framework **Laravel 13.17** (`PHP ^8.3`), **Blade + Vite**, dan **MySQL** (`batagor_pak_no`).

---

## 1. Arsitektur MVC (Multi-Tier Architecture)

Aplikasi ini menerapkan pola arsitektur **MVC (Model–View–Controller)** yang berjalan di atas arsitektur **Multi-Tier (3-Tier)** secara logis:

### 1.1 Pembagian Layer MVC

| Layer | Lokasi di Codebase | Tanggung Jawab | Komponen Utama |
| :--- | :--- | :--- | :--- |
| **Model** | `app/Models/` & `app/Enums/` | Representasi tabel database, relasi Eloquent ORM, casting tipe data, kalkulasi HPP (`computedUnitCogs()`), dan enum status. | `User`, `Role`, `Category`, `Product`, `ProductVariant`, `ProductCustomization`, `ProductRecipe`, `Order`, `OrderItem`, `OrderItemCustomization`, `Payment`, `AuditLog`, `BusinessSetting`, `Expense`, `OrderStatus`, `PaymentStatus` |
| **View** | `resources/views/` | Antarmuka pengguna berbasis **Blade Template** untuk sisi pelanggan (`customer/*`), autentikasi (`auth/*`), dan portal pemilik (`internal/module.blade.php`, `layouts/internal.blade.php`). | `customer/menu.blade.php`, `customer/product.blade.php`, `customer/cart.blade.php`, `customer/checkout.blade.php`, `customer/order.blade.php`, `customer/payment.blade.php`, `customer/receipt.blade.php`, `customer/track-order.blade.php`, `auth/login.blade.php`, `internal/module.blade.php` |
| **Controller** | `app/Http/Controllers/` | Menerima HTTP request, memvalidasi input, menjalankan transaksi bisnis, dan mengembalikan View atau RedirectResponse. | `CatalogController`, `CartController`, `CheckoutController`, `OrderController`, `InternalAuthController`, `PasswordResetController`, `InternalModuleController` |

### 1.2 Arsitektur Multi-Tier (3-Tier)

1. **Presentation Tier (Client Layer)**
   - Browser pengguna mengakses halaman HTML hasil *Server-Side Rendering* (Blade) yang diperkaya aset frontend melalui Vite (`vite.config.js`).
2. **Application / Logic Tier (Web & App Server)**
   - **Routing** (`routes/web.php`): Mengarahkan request publik pelanggan dan request terproteksi `/owner/*`.
   - **Middleware** (`bootstrap/app.php`, `app/Http/Middleware/`): Menangani autentikasi, RBAC (`EnsureRole`, `EnsurePermission`), dan *rate limiting* (`throttle`).
   - **Controllers & Models**: Menjalankan logika bisnis seperti perhitungan harga varian/kustomisasi, `DB::transaction()` saat checkout dengan `lockForUpdate()` untuk nomor antrean harian, serta pencatatan `AuditLog`.
3. **Data Tier (Database & Storage Layer)**
   - **MySQL** (`DB_CONNECTION=mysql`, database `batagor_pak_no`): Menyimpan data transaksional, sesi (`SESSION_DRIVER=database`), cache (`CACHE_STORE=database`), dan antrean job (`QUEUE_CONNECTION=database`).
   - **Local Filesystem** (`FILESYSTEM_DISK=local`): Menyimpan bukti transfer QRIS secara privat di `storage/app/private/payment-evidence` dan foto produk di `public/images/menu`.

```mermaid
flowchart TD
    subgraph Presentation["1. Presentation Tier (Client)"]
        Browser["Web Browser (Pelanggan & Pemilik)"]
        Blade["Blade Views + Vite Assets (resources/views/)"]
    end

    subgraph Application["2. Application Tier (Laravel 13 / PHP 8.3)"]
        Router["Routing (routes/web.php)"]
        MW["Middleware (auth, role:owner, throttle)"]
        Ctrl["Controllers (Customer, Auth, InternalModule)"]
        Model["Models & Enums (Eloquent ORM)"]
    end

    subgraph Data["3. Data Tier (Persistence)"]
        MySQL[("MySQL: batagor_pak_no\n(Tabel Bisnis, sessions, cache, jobs)")]
        Storage["Local Storage\n(payment-evidence & images/menu)"]
    end

    Browser <--> Blade
    Blade <--> Router
    Router --> MW --> Ctrl --> Model
    Model <--> MySQL
    Ctrl <--> Storage
```

---

## 2. Error Log dan Reporting Service

### 2.1 Implementasi Saat Ini di Codebase

1. **Application Error & System Logging (`config/logging.php` & `.env`)**
   - Laravel menggunakan pustaka **Monolog** dengan konfigurasi default pada `.env`:
     - `LOG_CHANNEL=stack`
     - `LOG_STACK=single`
     - `LOG_LEVEL=debug`
   - Seluruh error PHP, *unhandled exception*, dan log sistem ditulis ke berkas `storage/logs/laravel.log`.
   - File `config/logging.php` juga telah menyediakan driver alternatif siap pakai: `daily` (rotasi harian, retensi 14 hari), `monthly`, `slack` (notifikasi webhook untuk level `critical`), `papertrail`, `syslog`, dan `errorlog`.

2. **Exception Handling (`bootstrap/app.php`)**
   - Pada `bootstrap/app.php`, handler exception dikonfigurasi melalui `withExceptions()`:
     ```php
     $exceptions->shouldRenderJsonWhen(
         fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
     );
     ```
   - Saat ini `APP_DEBUG=true` (mode lokal), sehingga exception menampilkan detail stack trace di browser untuk request web dan JSON untuk request `api/*` / AJAX.

3. **Audit & Activity Reporting (`app/Models/AuditLog.php`)**
   - Untuk pelacakan aktivitas bisnis dan keamanan di tingkat aplikasi, kode sudah mengimplementasikan model `AuditLog` (`tabel audit_logs`) melalui metode statis `AuditLog::record(...)`.
   - Aktivitas yang tercatat meliputi:
     - Autentikasi: `auth.login`, `auth.logout`, `auth.password_reset`
     - Pesanan & Pembayaran: `order.status_updated`, `payment.cash_received`, `payment.qris_approved`, `payment.qris_rejected`
     - Produk, Pengeluaran & Pengaturan: `product.created`, `product.updated`, `product.toggled`, `expense.created`, `settings.updated`
   - Setiap entri merekam `user_id`, `role_name`, `action`, `auditable_type`, `auditable_id`, `description`, `old_values`, `new_values`, `ip_address`, `user_agent`, dan `created_at`.
   - Hasil pelaporan ini dapat dipantau langsung oleh Pemilik melalui modul `/owner/modul/audit` serta laporan ringkasan pendapatan/pengeluaran 7 hari terakhir di `/owner/modul/finance`.

### 2.2 Celah & Rancangan Error Reporting Service (Produksi)

Saat ini belum terdapat integrasi *external error reporting service* (seperti Sentry/Flare) maupun pencatatan *unhandled exception* ke tabel database khusus. Untuk lingkungan produksi, disarankan:
1. Mengubah `LOG_STACK=daily,slack` dan `APP_DEBUG=false` di `.env` agar log terotasi otomatis dan error kritis terkirim ke Slack.
2. Menambahkan callback `$exceptions->report(function (\Throwable $e) { ... })` di `bootstrap/app.php` untuk meneruskan exception ke layanan monitoring eksternal (misalnya Sentry) atau mencatat error kritis ke channel terpisah.

---

## 3. Database Level Error Log (Trigger)

### 3.1 Status Implementasi Saat Ini

Berdasarkan pemeriksaan pada seluruh berkas migrasi di `database/migrations/`, **belum terdapat SQL `TRIGGER`** yang didefinisikan di level database MySQL. Validasi integritas dan pencatatan log saat ini masih ditangani pada layer aplikasi (Laravel Validator, `DB::transaction`, dan `AuditLog::record()`).

### 3.2 Rancangan SQL Trigger untuk Database-Level Error Log

Untuk memenuhi kebutuhan **Database Level Error Log** pada database `batagor_pak_no` (MySQL), berikut rancangan tabel log error tingkat database beserta `TRIGGER` yang dapat ditambahkan melalui migrasi Laravel (`DB::unprepared()`):

#### A. Tabel `db_error_logs`
```sql
CREATE TABLE db_error_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(64) NOT NULL,
    operation VARCHAR(16) NOT NULL,
    record_id BIGINT UNSIGNED NULL,
    error_code VARCHAR(16) NOT NULL,
    error_message TEXT NOT NULL,
    payload JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### B. Trigger Validasi & Pencatatan Error pada Tabel `orders` dan `payments`
Trigger berikut mencegah inkonsistensi data finansial (misalnya `total_amount` negatif atau `paid_amount` melebihi `expected_amount`) dan mencatat pelanggaran ke `db_error_logs` sebelum membatalkan transaksi dengan `SIGNAL SQLSTATE '45000'`:

```sql
DELIMITER $$

CREATE TRIGGER trg_orders_before_update_validate
BEFORE UPDATE ON orders
FOR EACH ROW
BEGIN
    IF NEW.total_amount < 0 THEN
        INSERT INTO db_error_logs (table_name, operation, record_id, error_code, error_message, payload)
        VALUES (
            'orders',
            'UPDATE',
            OLD.id,
            'ERR_NEG_TOTAL',
            'Total amount pesanan tidak boleh bernilai negatif.',
            JSON_OBJECT('order_number', OLD.order_number, 'old_total', OLD.total_amount, 'new_total', NEW.total_amount)
        );
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Database Error: total_amount tidak boleh negatif.';
    END IF;
END$$

CREATE TRIGGER trg_payments_before_update_validate
BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
    IF NEW.paid_amount > NEW.expected_amount THEN
        INSERT INTO db_error_logs (table_name, operation, record_id, error_code, error_message, payload)
        VALUES (
            'payments',
            'UPDATE',
            OLD.id,
            'ERR_OVERPAY',
            'Jumlah bayar melebihi nominal tagihan.',
            JSON_OBJECT('payment_code', OLD.payment_code, 'expected', NEW.expected_amount, 'paid', NEW.paid_amount)
        );
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Database Error: paid_amount melebihi expected_amount.';
    END IF;
END$$

DELIMITER ;
```
> **Catatan:** Pada MySQL, jika trigger memanggil `SIGNAL SQLSTATE '45000'`, seluruh transaksi termasuk `INSERT` ke `db_error_logs` akan ikut di-rollback kecuali menggunakan *stored procedure* atau engine log terpisah; oleh karena itu untuk audit non-blocking yang tetap tersimpan, `AFTER UPDATE` trigger atau pencatatan tanpa rollback digunakan untuk merekam anomali/perubahan status secara permanen.

---

## 4. System Documentation

### 4.1 App Flow

1. **Alur Pelanggan (Customer Flow)**
   - Membuka halaman utama `/` atau `/menu` (`CatalogController@index`), mencari/memfilter kategori menu.
   - Membuka detail produk `/menu/{slug}` (`CatalogController@show`), memilih varian dan kustomisasi, lalu menambahkan ke keranjang (`POST /cart`).
   - Mengelola keranjang `/cart` (`CartController`) dan melanjutkan ke `/checkout` (`CheckoutController@index`).
   - Mengisi data diri (`customer_name`, `customer_phone`), tipe pesanan (`dine_in` + `table_number` atau `takeaway`), dan metode bayar (`cash` atau `qris`) melalui `POST /checkout`.
   - Sistem membuat `Order` dengan nomor antrean harian (`queue_code`) di dalam `DB::transaction()`.
     - Jika **QRIS**: diarahkan ke `/order/{orderNumber}/payment` untuk mengunggah bukti transfer (`POST /order/{orderNumber}/payment/evidence`).
     - Jika **Tunai (Cash)**: diarahkan ke `/order/{orderNumber}` dengan status `waiting_processing` untuk dibayar di kasir.
   - Pelanggan dapat melacak status pesanan melalui `/lacak-pesanan` (validasi `order_number` + `customer_phone`) dan mencetak struk di `/order/{orderNumber}/receipt`.

2. **Alur Pemilik / Owner (Internal Flow)**
   - Login melalui `/owner/login` (`InternalAuthController@loginOwner`).
   - Masuk ke `/owner/dashboard` yang mengarahkan ke `/owner/modul/orders`.
   - Memverifikasi pembayaran QRIS (`POST /owner/payments/{payment}/verify` — `approve`/`reject`), melihat bukti transfer (`GET /owner/payments/{payment}/evidence`), menandai pembayaran tunai lunas (`POST /owner/orders/{order}/cash-paid`), dan memperbarui status pesanan (`PATCH /owner/orders/{order}/status`).
   - Memantau ringkasan keuangan & grafik 7 hari terakhir (`/owner/modul/finance`), melihat riwayat audit (`/owner/modul/audit`), serta mengelola produk & pengaturan usaha (`/owner/modul/settings`).

```mermaid
flowchart TD
    Start(["Pelanggan Buka /menu"]) --> Detail["Pilih Menu, Varian & Kustomisasi\n(POST /cart)"]
    Detail --> Cart["Lihat & Ubah Keranjang (/cart)"]
    Cart --> Checkout["Checkout (/checkout)\nIsi Data & Pilih Metode Bayar"]
    Checkout --> Tx{"Metode Pembayaran?"}
    Tx -- "QRIS" --> PayPage["Halaman Pembayaran QRIS\nUpload Bukti (POST /evidence)"]
    Tx -- "Tunai" --> OrderPage["Halaman Status Pesanan\n(/order/{orderNumber})"]
    PayPage --> OwnerVerify["Owner Login (/owner/login)\nVerifikasi Bukti QRIS"]
    OrderPage --> OwnerCash["Owner Tandai Lunas Tunai\n& Update Status Pesanan"]
    OwnerVerify --> StatusUpdate["Update Status: Diproses -> Siap Diambil -> Selesai"]
    OwnerCash --> StatusUpdate
    StatusUpdate --> Receipt["Pelanggan Lacak Pesanan & Cetak Struk\n(/order/{orderNumber}/receipt)"]
```

### 4.2 App Feature

| Kategori | Fitur | Endpoint / Controller |
| :--- | :--- | :--- |
| **Pelanggan** | Katalog Menu, Pencarian & Filter Kategori | `GET /`, `GET /menu`, `GET /menu/{slug}` (`CatalogController`) |
| **Pelanggan** | Keranjang Belanja Berbasis Session (Varian & Kustomisasi) | `GET/POST /cart`, `PATCH/DELETE /cart/{key}` (`CartController`) |
| **Pelanggan** | Checkout Transaksional & Penomoran Antrean Harian | `GET/POST /checkout` (`CheckoutController`) |
| **Pelanggan** | Pembayaran QRIS Manual & Unggah Bukti Transfer | `GET /order/{orderNumber}/payment`, `POST .../evidence` (`OrderController`) |
| **Pelanggan** | Lacak Pesanan (Verifikasi No. Pesanan + WhatsApp) & Struk | `GET/POST /lacak-pesanan`, `GET /order/{orderNumber}`, `GET .../receipt` |
| **Owner** | Autentikasi Portal Pemilik & Reset Password | `GET/POST /owner/login`, `POST /internal/logout`, `/internal/forgot-password` |
| **Owner** | Manajemen Pesanan & Verifikasi Pembayaran (QRIS & Tunai) | `GET /owner/modul/orders`, `PATCH /owner/orders/{order}/status`, `POST .../cash-paid`, `POST .../verify` |
| **Owner** | Ringkasan Keuangan & Grafik Pendapatan vs Pengeluaran (7 Hari) | `GET /owner/modul/finance` (`InternalModuleController`) |
| **Owner** | Audit Log Aktivitas Sistem | `GET /owner/modul/audit` (`InternalModuleController`) |
| **Owner** | Manajemen Produk (Tambah, Ubah, Toggle Aktif) & Pengaturan Usaha | `GET /owner/modul/settings`, `POST/PATCH /owner/products*`, `POST /owner/settings` |

### 4.3 Use Case Diagram

```mermaid
flowchart LR
    Customer(["Pelanggan"])
    Owner(["Pemilik (Owner)"])

    subgraph System["Sistem Batagor & Siomay Pak No"]
        UC1["Lihat & Cari Menu"]
        UC2["Kelola Keranjang Belanja"]
        UC3["Checkout Pesanan"]
        UC4["Unggah Bukti Bayar QRIS"]
        UC5["Lacak Pesanan & Cetak Struk"]
        UC6["Login & Reset Password"]
        UC7["Kelola & Update Status Pesanan"]
        UC8["Verifikasi QRIS & Pembayaran Tunai"]
        UC9["Pantau Laporan Keuangan"]
        UC10["Lihat Audit Log"]
        UC11["Kelola Produk & Pengaturan Usaha"]
    end

    Customer --> UC1
    Customer --> UC2
    Customer --> UC3
    Customer --> UC4
    Customer --> UC5

    Owner --> UC6
    Owner --> UC7
    Owner --> UC8
    Owner --> UC9
    Owner --> UC10
    Owner --> UC11
```

### 4.4 Class Diagram

```mermaid
classDiagram
    class Role {
        +string OWNER
        +string name
        +string display_name
        +array default_permissions
        +users() HasMany
    }

    class User {
        +string name
        +string username
        +string email
        +string phone
        +int role_id
        +bool is_active
        +array permissions
        +datetime last_login_at
        +role() BelongsTo
        +auditLogs() HasMany
        +isOwner() bool
        +hasRole(roles) bool
        +hasPermission(permission) bool
        +effectivePermissions() array
    }

    class Category {
        +string name
        +string slug
        +bool is_active
        +products() HasMany
    }

    class Product {
        +int category_id
        +string name
        +string slug
        +decimal price
        +decimal cost_price
        +bool is_available
        +bool is_active
        +category() BelongsTo
        +variants() HasMany
        +customizations() HasMany
        +recipes() HasMany
        +computedUnitCogs() float
    }

    class Order {
        +string order_number
        +date queue_date
        +int queue_number
        +string queue_code
        +string order_type
        +string customer_name
        +string customer_phone
        +OrderStatus status
        +PaymentStatus payment_status
        +string payment_method
        +decimal total_amount
        +array status_history
        +items() HasMany
        +payments() HasMany
        +appendStatusHistory() void
    }

    class OrderItem {
        +int order_id
        +int product_id
        +string product_name
        +int quantity
        +decimal unit_price
        +decimal line_subtotal
        +order() BelongsTo
        +product() BelongsTo
        +customizations() HasMany
    }

    class Payment {
        +int order_id
        +string payment_code
        +string gateway
        +string payment_method
        +decimal expected_amount
        +decimal paid_amount
        +string status
        +string evidence_path
        +int verified_by
        +order() BelongsTo
        +transactions() HasMany
    }

    class AuditLog {
        +int user_id
        +string role_name
        +string action
        +string auditable_type
        +int auditable_id
        +string description
        +array old_values
        +array new_values
        +record() AuditLog
    }

    class BusinessSetting {
        +string key
        +string value
        +string type
        +getValue(key, default) mixed
        +setValue(key, value) BusinessSetting
    }

    class Expense {
        +string expense_number
        +string category
        +string title
        +decimal amount
        +date expense_date
        +creator() BelongsTo
    }

    Role "1" --> "*" User
    User "1" --> "*" AuditLog
    User "1" --> "*" Expense
    Category "1" --> "*" Product
    Product "1" --> "*" OrderItem
    Order "1" --> "*" OrderItem
    Order "1" --> "*" Payment
```

### 4.5 User Role

Berdasarkan `database/seeders/RoleAndUserSeeder.php` dan migrasi `2026_12_03_000001_normalize_customer_owner_roles.php`, sistem memiliki dua role utama:

1. **`customer` (`User / Pelanggan`)**
   - Role dasar untuk pelanggan website.
   - `default_permissions`: `[]` (kosong).
   - Pelanggan dapat mengakses seluruh fitur pemesanan publik tanpa perlu login.
2. **`owner` (`Pemilik`)**
   - Role eksklusif pemilik usaha (akun default: username `pakno`, nama `Pak No`).
   - Memiliki seluruh `default_permissions`:
     - `view_financials`, `view_audit_logs`, `manage_settings`, `manage_products`, `manage_orders`, `manage_inventory`, `manage_purchases`, `manage_expenses`.
   - Akun `admin` lama telah dinonaktifkan dan dipindahkan ke role `customer` sesuai `RoleAndUserSeeder`.

### 4.6 Authorization

Mekanisme otorisasi diterapkan berlapis pada routing, middleware, model, dan controller:

1. **Middleware RBAC (`app/Http/Middleware/`)**
   - `EnsureRole` (`alias: 'role'`): Memeriksa apakah user sudah login, berstatus `is_active === true` (jika nonaktif, sesi di-invalidate dan di-logout otomatis), serta memiliki role yang sesuai (`$user->hasRole($roles)`). Jika tidak sesuai, mengembalikan HTTP `403`.
   - `EnsurePermission` (`alias: 'permission'`): Memeriksa `$user->hasPermission($permission)` dengan menggabungkan `role.default_permissions` dan override per-user (`User::effectivePermissions()`), sementara `owner` selalu lolos (`isOwner()` mengembalikan `true`).
2. **Proteksi Route (`routes/web.php`)**
   - Seluruh endpoint internal berada di dalam grup `Route::prefix('owner')->middleware(['auth', 'role:owner'])`.
   - Endpoint sensitif publik dilindungi *rate limiting*:
     - `POST /cart` (`throttle:30,1`)
     - `POST /checkout` & `POST /lacak-pesanan` & `POST /owner/login` (`throttle:10,1`)
     - `POST /order/{orderNumber}/payment/evidence` & `POST /internal/forgot-password` (`throttle:5,1`)
3. **Otorisasi Tingkat Data & File**
   - Pelacakan pesanan dan unggah bukti QRIS oleh pelanggan memvalidasi kecocokan `order_number` dan `customer_phone`.
   - Berkas bukti transfer QRIS disimpan di disk `local` (`storage/app/private/payment-evidence`) sehingga tidak dapat diakses langsung via URL publik, dan hanya dapat dilihat melalui `InternalModuleController::paymentEvidence()` yang memverifikasi `abort_unless(auth()->user()->isOwner(), 403)`.

---

## 5. Skalabilitas Aplikasi

### 5.1 Evaluasi Kesiapan Skalabilitas Saat Ini

- **Keunggulan yang Sudah Ada:**
  - **Session, Cache, & Queue Berbasis Database** (`.env`: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`): Sudah terpusat di database sehingga lebih siap dijalankan pada lebih dari satu instance web server dibanding driver `file`.
  - **Concurrency Safety saat Checkout** (`CheckoutController::store`): Menggunakan `DB::transaction(..., 3)` dengan `lockForUpdate()` saat menghitung `queue_number` harian, mencegah duplikasi nomor antrean ketika banyak pelanggan checkout bersamaan.
  - **Caching Pengaturan Usaha** (`BusinessSetting::getValue()`): Menggunakan `Cache::remember('business_settings.all', 3600, ...)` untuk mengurangi query berulang ke tabel `business_settings`.
  - **Rate Limiting**: Route kritis sudah dibatasi dengan middleware `throttle`.

- **Potensi Bottleneck pada Trafik Tinggi:**
  - **Database sebagai Session/Cache/Queue Store**: Pada lonjakan trafik, penulisan sesi dan cache ke MySQL akan bersaing dengan transaksi `orders` dan `payments`.
  - **Query Analitik Sinkron** (`InternalModuleController::renderModule('finance')`): Menghitung agregasi 7 hari terakhir secara langsung tanpa caching.
  - **Penyimpanan File Lokal**: Bukti pembayaran QRIS dan foto menu tersimpan di disk lokal satu server (`local` & `public/images/menu`), sehingga tidak langsung sinkron jika dilakukan *horizontal scaling* multi-server.

### 5.2 Strategi Peningkatan Skalabilitas

1. **Vertical & Horizontal Scaling Web Tier**
   - Menjalankan aplikasi di belakang *Load Balancer* (Nginx / HAProxy) dengan beberapa instance PHP-FPM atau Laravel Octane (Swoole/FrankenPHP).
2. **Migrasi Session, Cache, & Queue ke Redis**
   - Mengubah `.env` menjadi `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, dan `QUEUE_CONNECTION=redis` (dengan Laravel Horizon) untuk memindahkan beban I/O non-transaksional keluar dari MySQL.
3. **Database Scaling & Optimasi Query**
   - Memastikan index pada kolom yang sering di-filter (`orders.order_number`, `orders.queue_date`, `orders.customer_phone`, `orders.payment_status`, `audit_logs.created_at`).
   - Menerapkan *Read/Write Splitting* (MySQL Primary-Replica) agar query laporan keuangan dan audit log di panel Owner tidak membebani database transaksi utama.
   - Melakukan *caching* atau pra-agregasi untuk metrik dashboard keuangan.
4. **Object Storage & CDN**
   - Memindahkan penyimpanan `payment-evidence` (private bucket) dan foto menu (public bucket + CDN) ke S3-compatible storage (AWS S3 / MinIO) agar aplikasi benar-benar *stateless* dan siap di-scale secara horizontal.
