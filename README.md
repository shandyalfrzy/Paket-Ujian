# PaketUjian

Web berbasis agen AI yang mengubah satu bank soal PDF menjadi beberapa paket ujian pilihan ganda yang setara (materi, kompetensi, dan level kognitif sama), lengkap dengan kunci jawaban dan lembar jawab siap cetak.

Alur guru: **upload PDF → pilih jumlah versi → review (setuju/tolak) → download.**

Proyek akhir mata kuliah Pemrograman Web 2. Kebutuhan lengkap ada di [PRD.md](PRD.md).

## Teknologi

| Teknologi | Peran |
| --- | --- |
| Laravel | Backend: routing, database, antrean, pemanggilan LLM |
| Vue.js | Frontend: halaman upload, progres, review |
| Inertia.js | Penghubung Laravel dan Vue tanpa API REST terpisah |
| SQLite | Database development |

## Prasyarat

- PHP 8.2 atau lebih baru (cek versi minimum di `composer.json`)
- Composer
- Node.js 20 atau lebih baru dan npm
- Git
- **Untuk fitur koreksi OMR lokal (tanpa LLM & tanpa jaringan):**
  - Python 3.10 atau lebih baru (`python3` / `python`)
  - Pustaka Python: `opencv-python-headless` dan `numpy` (pasang lewat `pip install -r scripts/omr/requirements.txt`)
  - `pdftoppm` dari **Poppler**:
    - Windows: `winget install oschwartz10612.Poppler` (atau unduh rilis Poppler for Windows lalu tambahkan folder `Library\bin` ke `PATH`)
    - Ubuntu/Debian: `sudo apt install poppler-utils`
    - macOS: `brew install poppler`

## Cara Menjalankan (Lokal)

```bash
git clone https://github.com/shandyalfrzy/Paket-Ujian.git
cd Paket-Ujian

composer install
cp .env.example .env
php artisan key:generate

# SQLite: pastikan file database ada, lalu migrasi
touch database/database.sqlite
php artisan migrate

npm install
```

Jalankan aplikasi (server, antrean, dan Vite sekaligus):

```bash
composer run dev
```

Lalu buka `http://localhost:8000`.

Jika skrip `composer run dev` tidak tersedia, jalankan di tiga terminal terpisah:

```bash
php artisan serve
php artisan queue:work --timeout=300 --tries=1
npm run dev
```

## Konfigurasi LLM

Penyedia LLM dipilih lewat `.env` (akan ditambahkan saat pipeline agen dibangun). Jangan pernah meng-commit file `.env` atau API key.

## Koreksi Otomatis Lembar Jawab (OMR Lokal)

Pembaca lembar jawab bulatan berjalan sepenuhnya secara lokal menggunakan Python (`OpenCV` + `numpy`) tanpa memanggil LLM atau jaringan.

### Pasang dependensi Python

```bash
python3 -m pip install -r scripts/omr/requirements.txt
```

### Menjalankan pembaca OMR dari terminal

```bash
python3 scripts/omr/baca_lembar.py <path_gambar> <path_layout_json> <path_output_json> [path_debug_jpg]
```

Contoh:

```bash
python3 scripts/omr/baca_lembar.py foto_lembar.jpg storage/app/omr-uji/layout.json hasil.json debug.jpg
```

- Argumen ke-4 (`path_debug_jpg`) opsional; jika diberikan, skrip menyimpan lembar yang sudah diluruskan dengan lingkaran hijau (jawaban terbaca) dan merah (kosong/ganda/ragu).
- Semua ambang deteksi dan kegelapan tersimpan di `scripts/omr/omr_config.json` (bukan di-hardcode). **Catatan: nilai ambang awal di `scripts/omr/omr_config.json` masih berupa nilai awal dari uji sintetis dan belum dikalibrasi dengan foto lembar jawab nyata.**

### Menjalankan uji sintetis OMR

```bash
# 1. Ekspor 1 lembar contoh (PDF dari template asli) + layout.json
php artisan omr:contoh-lembar storage/app/omr-uji --soal=30

# 2. Render ke PNG (memakai pdftoppm), isi bulatan acak, beri variasi gangguan, lalu uji pembaca
python3 scripts/omr/uji/uji_sintetis.py storage/app/omr-uji --simpan-debug
```

## Struktur Dokumen

| Berkas | Isi |
| --- | --- |
| [PRD.md](PRD.md) | Kebutuhan produk, fitur, alur, dan rencana kerja |
| [docs/](docs/) | Dokumentasi hasil pengerjaan setiap pertemuan |

## Status

Tahap: inisiasi project. Lihat [docs/pertemuan-01.md](docs/pertemuan-01.md).

## Anggota Kelompok

| Nama | NIM | Peran |
| --- | --- | --- |
| (isi) | (isi) | (isi) |
