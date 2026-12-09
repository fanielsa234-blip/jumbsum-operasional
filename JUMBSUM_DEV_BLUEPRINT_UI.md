# JUMBSUM — Blueprint Pengembangan Fullstack Laravel (Panduan & Konteks Antigravity IDE)

> **Cara Menggunakan File Ini di Antigravity IDE:**
> Simpan file ini di root folder project Laravel kamu. Setiap kali memulai sesi coding atau meminta bantuan AI Agent di Antigravity IDE, referensikan file ini (misal: *"Baca `@JUMBSUM_DEV_BLUEPRINT.md`, mari kerjakan Sprint 1 Langkah 1"*).

---

> **Wajib:** sebelum membuat atau mengubah view, baca **Bagian 9 (Panduan UI)**.

## 1. Gambaran Umum Proyek
- **Nama Sistem:** Sistem Informasi Manajemen Operasional JumbSum
- **Tech Stack:** Laravel (PHP MVC), Blade Template, MySQL/MariaDB
- **Tampilan & Bahasa:** Website responsif (desktop/laptop & smartphone untuk karyawan), seluruh antarmuka & pesan validasi menggunakan **Bahasa Indonesia**.
- **Layout Utama (SRS 3.1 & 5.1.1):**
  - **Sidebar Kiri:** Logo/identitas JumbSum, menu navigasi dinamis sesuai `role`, dan tombol **Keluar (Logout)** di bagian bawah sidebar.
  - **Area Konten Utama (Kanan):** Judul halaman, sapaan/identitas pengguna, kartu ringkasan, grafik/tabel/form.
  - **Standar Tombol:** `Tambah`, `Simpan`, `Edit`, `Hapus`, `Batal`, `Kembali`, dan `Login`.
  - **Feedback UI:** Tampilkan notifikasi sukses (simpan/ubah/hapus) dan pesan error validasi yang jelas dalam Bahasa Indonesia.

---

## 2. Keputusan Teknis & Sinkronisasi Dokumen
Berdasarkan konfirmasi atas SRS (87 hal.), Perencanaan Sprint, dan Template Dokumentasi (`NuwandaLestari`), berikut aturan main yang **wajib diikuti** selama coding:

1. **Fondasi di Luar 7 Fitur Sprint:**
   - Dokumen Perencanaan Sprint hanya mencantumkan 7 fitur bisnis utama. Namun fitur **Login, Logout, Dashboard (3 role), dan Profil** tetap wajib dibuat sebagai **fondasi di Sprint 1** agar RBAC dan alur aplikasi berjalan sesuai SRS.
2. **Penyelarasan ERD (13 Entitas) ↔ Class Diagram Laravel:**
   - Struktur database mengikuti **13 entitas ERD (SRS 4.5.1)**, sedangkan penamaan tabel, Model, Controller, dan View menggunakan **standar Bahasa Inggris Laravel (SRS 4.5.2)**.
   - Tabel master **`menus`** dibuat sebagai **tabel tersendiri** untuk menyimpan daftar produk/menu dimsum (referensi dropdown saat input penjualan).
   - Tabel **`employees`** wajib memiliki kolom **`user_id`** (nullable, foreign key ke `users.id`) untuk menghubungkan akun login Karyawan dengan data karyawan (penugasan event, pencatatan penjualan, dan riwayat upah pribadi).
   - Gunakan `ItemReturn` (`returns`) & `ItemReturnDetail` (`return_details`) atau relasi pengembalian dari `Borrowing` agar seluruh 13 entitas ERD tetap terpetakan rapi dan muncul saat screenshot relasi database (Dokumentasi Bagian D).
3. **Batasan Bisnis Krusial (Jangan Dilanggar):**
   - **Upah Karyawan:** Nominal upah harian ditentukan **langsung oleh Owner** (input manual oleh Owner/Admin). Sistem **TIDAK** menghitung upah berdasarkan persentase penjualan. `getTotalWage()` hanya menjumlahkan (`SUM`) nominal gaji yang sudah tersimpan.
   - **Pembatasan Event Karyawan:** Karyawan hanya boleh melihat event, mencatat penjualan, dan mengakses peminjaman/pengembalian pada **event yang ditugaskan kepadanya** (`event_assignments`).

---

## 3. Matriks Hak Akses (RBAC — 3 Role)

| Modul / Fitur | Owner | Admin | Karyawan |
| :--- | :---: | :---: | :---: |
| Login & Logout | ✅ | ✅ | ✅ |
| Dashboard | ✅ (Ringkasan Usaha) | ✅ (Keseluruhan Sistem) | ✅ (Event & Upah Pribadi) |
| Pengelolaan Data Event & Penugasan | ✅ (CRUD) | ✅ (CRUD) | ❌ (Hanya lihat event yg ditugaskan) |
| Pengelolaan Data Penjualan | ✅ (Lihat semua & kelola) | ✅ (Lihat semua & kelola) | ✅ (Input & lihat event yg ditugaskan) |
| Pengelolaan Inventory (Barang & Stok) | ✅ (CRUD + +/- Stok) | ✅ (CRUD + +/- Stok) | ❌ |
| Peminjaman & Pengembalian + Lapor Rusak/Hilang | ✅ (Pantau) | ✅ (Kelola & lihat semua) | ✅ (Konfirmasi pinjam/kembali & lapor) |
| Pengelolaan Data Karyawan | ✅ (CRUD + Penugasan) | ✅ (CRUD + Penugasan) | ❌ |
| Pengelolaan Informasi Upah Karyawan | ✅ (CRUD & lihat semua) | ✅ (CRUD & lihat semua) | ✅ (Hanya lihat riwayat & total pribadi) |
| Pengelolaan Akun & Hak Akses Pengguna | ❌ | ✅ (CRUD, Set Role, Aktif/Nonaktif) | ❌ |

---

## 4. Rancangan Skema Database (13 Tabel — Pemetaan ERD SRS 4.5.1)

1. **`users`** *(ERD: `AKUN`)*
   - `id`, `name`, `username` (nullable/unique), `email` (unique), `password` (hashed), `role` (`enum: owner, admin, karyawan`), `is_active` (`boolean`, default `true`), `remember_token`, `timestamps`.
2. **`employees`** *(ERD: `KARYAWAN`)*
   - `id`, `user_id` (`FK -> users.id`, nullable, unique), `name`, `phone` (10–15 digit), `address`, `status` (`enum: aktif, nonaktif`), `timestamps`.
3. **`events`** *(ERD: `EVENT`)*
   - `id`, `event_name` (max 100), `event_date` (`date`), `location` (max 255), `description` (`text`, max 500, nullable), `status` (`string`), `timestamps`.
4. **`event_assignments`** *(ERD: `EVENT_KARYAWAN`)*
   - `id`, `event_id` (`FK -> events.id`), `employee_id` (`FK -> employees.id`), `timestamps`. *(Unique composite `event_id, employee_id`)*.
5. **`menus`** *(ERD: `MENU` — tabel master)*
   - `id`, `menu_name`, `selling_price` (`decimal(12,2)`), `is_active` (`boolean`, default `true`), `timestamps`.
6. **`sales`** *(ERD: `PENJUALAN`)*
   - `id`, `event_id` (`FK -> events.id`), `employee_id` (`FK -> employees.id`), `sale_date` (`date/datetime`), `total_revenue` (`decimal(12,2)`), `timestamps`.
7. **`sale_details`** *(ERD: `DETAIL_PENJUALAN`)*
   - `id`, `sale_id` (`FK -> sales.id`), `menu_id` (`FK -> menus.id`), `quantity` (`integer`), `price` (`decimal(12,2)`), `subtotal` (`decimal(12,2)`), `timestamps`.
8. **`inventory_items`** *(ERD: `BARANG`)*
   - `id`, `item_name` (max 50), `description` (max 255, nullable), `stock` (`integer`), `condition` (`enum/string: baik, rusak, hilang` atau `tersedia, rusak, perlu perbaikan`), `timestamps`.
9. **`borrowings`** *(ERD: `PEMINJAMAN`)*
   - `id`, `event_id` (`FK -> events.id`), `employee_id` (`FK -> employees.id`), `borrowing_date` (`date`), `status` (`enum/string: dipinjam, dikembalikan, bermasalah`), `timestamps`.
10. **`borrowing_details`** *(ERD: `DETAIL_PEMINJAMAN`)*
    - `id`, `borrowing_id` (`FK -> borrowings.id`), `inventory_item_id` (`FK -> inventory_items.id`), `quantity_borrowed` (`integer`), `timestamps`.
11. **`item_returns`** *(ERD: `PENGEMBALIAN`)*
    - `id`, `borrowing_id` (`FK -> borrowings.id`), `return_date` (`date`), `timestamps`.
12. **`return_details`** *(ERD: `DETAIL_PENGEMBALIAN`)*
    - `id`, `item_return_id` (`FK -> item_returns.id`), `inventory_item_id` (`FK -> inventory_items.id`), `quantity_returned` (`integer`), `return_condition` (`string: baik, rusak, hilang`), `notes` (`text`, max 255, nullable), `timestamps`.
13. **`daily_wages`** *(ERD: `UPAH`)*
    - `id`, `employee_id` (`FK -> employees.id`), `recorded_by` (`FK -> users.id`), `work_date` (`date`), `wage_amount` (`decimal(12,2)`), `description` (`string`, max 255, nullable), `timestamps`.

---

## 5. Rencana Struktur File Laravel (SRS 4.5.2)

- **Models (`app/Models/`):**
  `User.php`, `Employee.php`, `Event.php`, `EventAssignment.php`, `Menu.php`, `Sale.php`, `SaleDetail.php`, `InventoryItem.php`, `Borrowing.php`, `BorrowingDetail.php`, `ItemReturn.php`, `ReturnDetail.php`, `DailyWage.php`
- **Controllers (`app/Http/Controllers/`):**
  `AuthController.php`, `DashboardController.php`, `EventController.php`, `SalesController.php`, `InventoryController.php`, `BorrowingController.php`, `EmployeeController.php`, `WageController.php`, `AccountController.php`
- **Middleware (`app/Http/Middleware/`):**
  `RoleMiddleware.php` (memastikan pengguna aktif dan memiliki `role` yang diizinkan pada route tersebut)
- **Views (`resources/views/`):**
  `layouts/app.blade.php`, `auth/login.blade.php`, `dashboard/{owner,admin,karyawan}.blade.php`, `events/`, `sales/`, `inventory/`, `borrowings/`, `employees/`, `wages/`, `accounts/`
- **Routes:** `routes/web.php`

---

## 6. Keamanan & Aturan Validasi Wajib (SRS 5.1.2 & Bab 6)

### Keamanan & Performa
- **Password:** Disimpan menggunakan hash (`Hash::make()`).
- **Rate Limiting Login:** Blokir login sementara selama **15 menit** jika salah password **5 kali berturut-turut** dalam rentang 15 menit (gunakan `Illuminate\Support\Facades\RateLimiter`).
- **Auto-Logout:** Set `SESSION_LIFETIME=30` (30 menit tidak ada aktivitas otomatis logout).
- **Akun Nonaktif:** Tolak login jika `is_active == false`.

### Aturan Validasi Input (SRS 6.1 & 6.2)
- **Login (`AuthController`):**
  - Username (jika pakai username): huruf kecil & angka tanpa spasi (`regex:/^[a-z0-9]+$/`).
  - Email (jika pakai email): format email valid.
  - Password: wajib diisi, min 8 karakter kombinasi huruf & angka.
- **Pengelolaan Event (`EventController`):**
  - `event_name`: `required|string|max:100`
  - `event_date`: `required|date`
  - `location`: `required|string|max:255`
  - `description`: `nullable|string|max:500`
  - `employee_ids`: karyawan harus ada di tabel `employees` (`exists:employees,id`).
- **Pengelolaan Penjualan (`SalesController`):**
  - `event_id`: wajib ada di `events` & jika role `karyawan`, wajib terdaftar di `event_assignments` untuk user tsb.
  - `menu_id`: wajib ada di tabel `menus`.
  - `quantity`: `required|integer|min:1` (tidak boleh 0 atau negatif).
  - Harga & pendapatan: numerik `min:0`.
- **Pengelolaan Inventory (`InventoryController`):**
  - `item_name`: `required|string|max:50|regex:/^[a-zA-Z0-9\s]+$/` (huruf, angka, spasi saja).
  - `description`: `nullable|string|max:255`
  - `stock`: `required|integer|min:0`
  - Tambah/kurang stok: angka positif (`min:1`); saat pengurangan, pastikan `stock - qty >= 0`.
  - `condition`: pilih dari opsi yang tersedia.
- **Peminjaman & Pengembalian (`BorrowingController`):**
  - Barang dipilih dari `inventory_items` & event sesuai penugasan karyawan.
  - `quantity_borrowed`: `required|integer|min:1`.
  - `quantity_returned`: `required|integer|min:0` dan **tidak boleh > `quantity_borrowed`**.
  - Kondisi barang sesuai opsi; `notes` (keterangan rusak/hilang): `nullable|string|max:255`.
- **Pengelolaan Karyawan (`EmployeeController`):**
  - `name`: `required|string|regex:/^[a-zA-Z\s]+$/` (huruf dan spasi saja).
  - `phone`: `required|digits_between:10,15` (angka 10–15 digit).
  - `address`: `required|string|max:255`
  - `status`: pilih dari opsi status yang tersedia.
- **Pengelolaan Informasi Gaji (`WageController`):**
  - `employee_id`: `required|exists:employees,id`
  - `work_date`: `required|date`
  - `wage_amount`: `required|numeric|gt:0` (positif, tidak boleh 0 atau negatif).
  - `description`: `nullable|string|max:255`
- **Pengelolaan Akun & Hak Akses (`AccountController`):**
  - `name`: `required|string|max:100`
  - `email`: `required|email|unique:users,email` (kecualikan id sendiri saat update).
  - `password`: minimal 8 karakter kombinasi huruf, angka, dan karakter khusus (`regex:/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/`).
  - `role`: `in:owner,admin,karyawan`
  - `is_active`: `boolean`

---

## 7. Roadmap Eksekusi Sprint (Standar 5 Hari/Sprint) & Pemetaan Dokumentasi

> **Rekomendasi Durasi:** Selaraskan seluruh sprint menjadi **5 hari per sprint** (memenuhi syarat minimal 5 hari, maksimal 7 hari), dengan database (1 hari) terintegrasi di awal Sprint 1.

### Sprint 1 (5 Hari) — Fondasi DB, Auth/Dashboard, Karyawan & Event
- **Hari 1 (Setup + Database):** Init Laravel + Git, buat 13 migrations + models + relasi + seeder akun awal (Owner, Admin, Karyawan) & master `menus`.
  - *Perintah UI:* Baca seluruh frame wireframe, buat daftar `frame -> route -> file Blade -> role`, laporkan frame yang belum ada. Belum perlu membuat view.
  - *Isi Dokumentasi:* Screenshot relasi DB (phpMyAdmin/DBeaver) -> **Bagian D & E**.
- **Hari 2 (Fondasi Auth, RBAC, Layout & Dashboard):** Buat `AuthController` (rate limit + cek aktif + session 30 mnt), `RoleMiddleware`, `layouts/app.blade.php` (sidebar kiri + konten kanan), dan `DashboardController` (3 role).
  - *Perintah UI:* Buat `jumbsum.css`, komponen dasar (9.4), `layouts/app.blade.php`, lalu halaman Login dan 3 Dashboard sesuai wireframe (data contoh boleh dipakai sementara). Buat juga halaman Profil.
- **Hari 3 (Fitur Data Karyawan):** CRUD `EmployeeController` + views + hubungkan dengan `user_id` jika punya akun + validasi SRS 6.1.g.
  - *Perintah UI:* Halaman daftar, tambah, dan edit Karyawan sesuai frame; pakai komponen yang sudah ada.
- **Hari 4 (Fitur Data Event & Penugasan):** CRUD `EventController` + assign `EventAssignment` (pilih banyak karyawan ke 1 event) + validasi SRS 6.1.c.
  - *Perintah UI:* Halaman Event dan pilihan banyak karyawan sesuai frame, termasuk tampilan event untuk role Karyawan.
- **Hari 5 (Integrasi, UI Polish & Dokumentasi Sprint 1):** Test manual alur Login -> Dashboard -> Karyawan -> Event.
  - *Perintah UI:* Cek checklist 9.7 untuk Login, Dashboard, Profil, Karyawan, dan Event.
  - *Isi Dokumentasi:* Screenshot UI & rancangan -> **Bagian B, C**; kode Model/Controller/View + fungsi -> **Bagian F & G**.

### Sprint 2 (5 Hari) — Fitur Inventory & Penjualan
- **Hari 1–2 (Pengelolaan Inventory):** CRUD `InventoryController` + fitur `addStock()` & `reduceStock()` dengan proteksi stok tidak boleh negatif.
  - *Perintah UI:* Halaman Inventory (daftar, form, tambah/kurang stok, badge kondisi) sesuai frame.
- **Hari 3–4 (Pengelolaan Penjualan):** CRUD `SalesController` dengan `DB::transaction` untuk `Sale` & `SaleDetail` (memilih `menus`), hitung subtotal & total otomatis, dan batasi karyawan hanya pada event yang ditugaskan.
  - *Perintah UI:* Halaman Penjualan: pilih event dan menu, baris item dinamis, subtotal dan total otomatis; nyaman dipakai di ponsel.
- **Hari 5 (Integrasi Dashboard & Dokumentasi Sprint 2):** Sambungkan data asli Penjualan & Inventory ke `DashboardController`.
  - *Perintah UI:* Kartu dan grafik Dashboard memakai data asli dengan warna palet; cek checklist 9.7.
  - *Isi Dokumentasi:* Lengkapi **Bagian B, C, F, G** untuk Inventory & Penjualan.

### Sprint 3 (5 Hari) — Fitur Gaji, Akun & Hak Akses, serta Peminjaman & Pengembalian
- **Hari 1–2 (Pengelolaan Informasi Gaji):** CRUD `WageController` (input manual oleh Owner/Admin, riwayat & `SUM` total untuk Karyawan pribadi).
  - *Perintah UI:* Halaman Upah untuk Owner/Admin dan riwayat serta total pribadi untuk Karyawan.
- **Hari 3 (Pengelolaan Akun & Hak Akses):** CRUD `AccountController` khusus `Admin` (set role, aktif/nonaktif akun, link ke `Employee`, validasi password huruf+angka+karakter khusus).
  - *Perintah UI:* Halaman Akun & Hak Akses: badge role dan status aktif/nonaktif.
- **Hari 4 (Peminjaman & Pengembalian Barang):** Buat `BorrowingController` (daftar barang perlu dibawa, konfirmasi pinjam, konfirmasi kembali dengan validasi `qty_returned <= qty_borrowed`, laporan hilang/rusak, update kondisi/stok barang).
  - *Perintah UI:* Halaman Peminjaman & Pengembalian, termasuk form lapor rusak/hilang; utamakan tampilan ponsel.
- **Hari 5 (Integrasi Penuh & Dokumentasi Sprint 3):** Pastikan seluruh 7 fitur + Login/Dashboard terhubung penuh.
  - *Perintah UI:* Cek konsistensi seluruh halaman dengan wireframe dan checklist 9.7.
  - *Isi Dokumentasi:* Lengkapi **Bagian B, C, F, G** untuk Gaji, Akun, dan Peminjaman/Pengembalian.

### Sprint 4 (5 Hari) — Pengujian White Box & Black Box + Perbaikan Bug
- **Hari 1–2 (White Box Testing):** Buat Feature/Unit Test (`tests/Feature/`) di Laravel untuk menguji seluruh cabang logika & aturan **Ketentuan Data (SRS 6.1)** serta **Validasi (SRS 6.2)** pada semua controller.
  - *Perintah UI:* Pastikan pesan error validasi tampil benar di view.
- **Hari 3–4 (Black Box Testing + Bug Fixing):** Uji setiap skenario **Use Case (SRS 4.3)** (Alur Utama & Alur Alternatif) langsung di browser sebagai Owner, Admin, dan Karyawan; perbaiki bug yang ditemukan.
  - *Perintah UI:* Sekaligus uji tampilan di 360px, 768px, dan 1366px untuk ketiga role.
- **Hari 5 (Finalisasi Dokumentasi):**
  - *Perintah UI:* Siapkan daftar halaman yang perlu di-screenshot untuk dokumentasi.
  - *Isi Dokumentasi:* Masukkan hasil White Box & Black Box + screenshot ke **Bagian H**, dan catat tabel Review Pengujian di **Bagian I**.

---

## 8. Aturan Kerja untuk AI Agent di Antigravity IDE
Jika kamu (AI Agent) membantu user mengerjakan proyek ini:
1. Selalu ikuti skema tabel, nama file Laravel, RBAC, dan aturan validasi pada dokumen ini.
2. Kerjakan **satu modul/fitur sampai tuntas** (Migration/Model -> Controller/Validation -> Routes/Middleware -> Blade View -> Feature Test) sebelum pindah ke fitur berikutnya.
3. Jangan menambahkan logika perhitungan gaji otomatis dari persentase penjualan (gaji harus input manual sesuai SRS).
4. Gunakan bahasa Indonesia untuk seluruh label UI, tombol, placeholder, dan pesan validasi error.
5. Setiap selesai 1 fitur, ingatkan user file/halaman mana yang perlu di-screenshot untuk mengisi laporan `NuwandaLestari_Dokumentasi`.
6. Untuk setiap view, ikuti Bagian 9 dan *Perintah UI* pada hari sprint terkait. Urutan fitur di Bagian 7 tidak boleh diubah.

---

## 9. Panduan UI (Sesuai Wireframe Figma, Tema Oranye-Putih)

### 9.1 Sumber Desain
- **Wireframe:** https://www.figma.com/design/45OplTjzOqggwYNNntBvzg/UI-Aplikasi-JumbSum?node-id=258-699&m=dev
- **Cara membaca:** gunakan Figma MCP (ambil design context + screenshot per frame). Jika MCP tidak tersedia, gunakan gambar ekspor di `docs/wireframe/`.
- **Jika frame tidak bisa dibaca atau belum ada:** BERHENTI dan minta screenshot ke user. Jangan menebak atau mengarang layout.

### 9.2 Urutan Prioritas Jika Ada Perbedaan
1. **Data, validasi, hak akses, logika bisnis:** ikuti Bagian 1–8.
2. **Tata letak, posisi komponen, urutan field/kolom, alur halaman:** ikuti wireframe.
3. **Warna:** ikuti palet di 9.3, walaupun wireframe memakai warna lain.
4. Jika wireframe memuat field/menu/tombol yang tidak ada di blueprint (atau sebaliknya), laporkan ke user dan tunggu keputusan.

### 9.3 Palet Warna (CSS Variables)
```css
:root {
  --primary: #ffbd99ff;        /* aksen, ikon, garis aktif */
  --primary-strong: #fd8556ff; /* tombol utama & link (teks putih terbaca) */
  --primary-hover: #9A3412;
  --primary-soft: #FFEDD5;   /* menu aktif, badge */
  --bg: #FFF7ED;             /* latar halaman */
  --surface: #FFFFFF;        /* kartu, tabel, form, sidebar */
  --border: #FED7AA;
  --text: #1F2937;
  --text-muted: #6B7280;
  --success: #15803D;
  --warning: #A16207;
  --danger: #B91C1C;
}
```
- Warna dominan putih; oranye untuk aksi utama dan penanda aktif.
- Hijau, kuning, merah hanya untuk status dan notifikasi.

### 9.4 Aturan Teknis
- Blade + satu file `public/css/jumbsum.css` berisi variabel di atas. Jika project sudah memakai Tailwind, petakan variabel ini ke konfigurasi tema.
- Dilarang menulis kode warna langsung di view.
- Komponen Blade reusable di `resources/views/components/`: `sidebar`, `page-header`, `stat-card`, `button`, `input`, `select`, `table`, `badge`, `alert`, `confirm-modal`, `empty-state`.
- Font, ukuran, jarak, radius, dan ikon mengikuti wireframe. Jika wireframe tidak menentukan, pakai satu skala yang konsisten di semua halaman.

### 9.5 Perilaku Komponen
- **Sidebar:** kiri, menu sesuai `role` (Bagian 3), menu aktif berlatar `--primary-soft`, tombol **Keluar** di bawah.
- **Tombol:** utama (`Tambah`, `Simpan`, `Login`) oranye solid; sekunder (`Batal`, `Kembali`) putih bergaris; `Edit` bergaris oranye; `Hapus` merah.
- **Form:** label di atas input, pesan error Bahasa Indonesia di bawah field, nilai lama tetap terisi (`old()`), kecuali password.
- **Tabel:** ada tampilan data kosong, pagination, dan format `Rp 15.000` serta tanggal Indonesia.
- **Hapus:** selalu minta konfirmasi lewat modal.
- **Notifikasi:** tampil setelah simpan, ubah, dan hapus.

### 9.6 Responsif
- Desktop (≥1024px): sidebar tetap terbuka.
- Di bawah 1024px: sidebar menjadi drawer dengan tombol menu.
- Ponsel (360px): kartu satu kolom, tabel bisa digeser horizontal, tombol minimal tinggi 44px. Utamakan halaman Karyawan.
- Jika wireframe punya versi mobile, ikuti versi tersebut.

### 9.7 Checklist UI per Halaman (wajib sebelum lanjut fitur)
- [ ] Sudah dibandingkan berdampingan dengan frame wireframe
- [ ] Warna hanya dari variabel palet
- [ ] Menu dan tombol sesuai role
- [ ] Ada keadaan kosong, error, dan sukses
- [ ] Rapi di lebar 360px dan 1366px
- [ ] Seluruh teks Bahasa Indonesia
