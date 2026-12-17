# TokoKu

Toko online perlengkapan gaming dengan pembayaran Midtrans dan asisten belanja berbasis AI.

<img width="959" height="470" alt="image" src="https://github.com/user-attachments/assets/cdf11c9e-2f42-47d0-aade-553b92bd0f3e" />
<img width="371" height="386" alt="image" src="https://github.com/user-attachments/assets/89444a4f-52d2-44c6-82c1-a1cecab7166d" />
<img width="959" height="473" alt="image" src="https://github.com/user-attachments/assets/aca0c06a-6b47-4f2b-8922-a37192f7d5b9" />



## Fitur
- Katalog dengan pencarian, filter kategori, urutan harga, dan pagination
- Keranjang, alamat pengiriman, checkout dengan pencegahan overselling
- Pembayaran Midtrans Snap (sandbox) dengan webhook terverifikasi
- Riwayat pesanan dan pelacakan status
- Asisten belanja AI (tool use: cari produk, detail produk) dengan batas pemakaian
- Panel admin: dashboard penjualan, CRUD produk, kelola pesanan dan nomor resi

## Tech stack
Laravel · MySQL · Vue 3 + Inertia · Tailwind CSS · Midtrans Snap · Gemini API · Queue + Scheduler

## Akun demo (khusus sandbox, bukan data asli)
| Peran | Email | Password |
|---|---|---|
| Admin | admin@tokoku.test | [password demo] |
| Pelanggan | user@tokoku.test | [password demo] |

Pembayaran memakai **sandbox Midtrans**: tidak ada uang sungguhan.

## Keputusan desain
- **Anti-overselling:** checkout dalam `DB::transaction` dengan `lockForUpdate()` pada baris produk.
- **Snapshot harga:** `order_items` menyalin nama dan harga saat transaksi, jadi riwayat tidak berubah
  meski produk diedit atau dihapus.
- **Harga tidak dipercaya dari klien:** total selalu dihitung ulang dari database.
- **Webhook aman dan idempotent:** verifikasi signature SHA-512 (`hash_equals`), cek nominal,
  transisi status hanya dari `pending_payment`, notifikasi ganda tidak menggandakan efek.
- **Order kedaluwarsa:** Scheduler membatalkan dan mengembalikan stok, memakai lock yang sama dengan webhook.
- **Otorisasi:** Policy untuk pesanan, middleware role untuk area admin, kepemilikan dicek di setiap aksi.
- **AI yang aman:** kunci API hanya di server, tool read-only, maksimal 4 putaran per pertanyaan,
  throttle per menit dan per hari, log token, dan toko tetap berjalan bila API AI gagal.

## Menjalankan lokal
```bash
git clone [repo] && cd tokoku
composer install && npm install
cp .env.example .env && php artisan key:generate
# isi DB_*, MIDTRANS_*, GEMINI_API_KEY di .env
php artisan migrate --seed
php artisan db:seed --class=DemoProductSeeder
php artisan storage:link
npm run dev            # terminal 1
php artisan serve      # terminal 2
php artisan queue:work # terminal 3 (email)
```
Tanpa tunnel, simulasikan webhook: `php artisan midtrans:simulate KODE_ORDER settlement`

## Tes
```bash
php artisan test
```
Mencakup checkout (termasuk rollback), webhook (signature, idempotensi, restock, nominal),
otorisasi, alur status admin, dan asisten AI dengan `Http::fake`.

## Batasan dan rencana lanjutan
- Ongkir masih tarif tetap; refund otomatis dan voucher belum ada.
- Pembayaran memakai sandbox; untuk produksi perlu verifikasi bisnis Midtrans.
