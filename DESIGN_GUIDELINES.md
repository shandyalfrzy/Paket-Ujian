# PaketUjian — Design Guidelines

## Arah visual
Premium Hybrid Glassmorphism dengan fondasi hitam, putih, dan aksen oranye. Gunakan permukaan kaca secara selektif pada navigasi, overlay, dan elemen yang memang perlu memiliki kedalaman. Konten utama harus tetap bersih, kontras, dan mudah dibaca.

## Identitas visual
- Ink: `#171717`
- Paper: `#FBFAF8`
- White: `#FFFFFF`
- Orange: `#F47732`
- Orange deep: `#DD5E20`
- Muted text: `#77736F`
- Border: hitam dengan opacity rendah
- Typography: sans-serif modern; gunakan font sans yang sudah tersedia sebelum menambah dependency.
- Radius: 10–24px sesuai tingkat komponen; hindari semua elemen berbentuk pill.

## Hindari sepenuhnya
1. Arrows on every button.
2. Little dots between words.
3. Tiny all-caps eyebrows.
4. Numbered sections.
5. Pulsing dots sebagai dekorasi.
6. Instrument serif.
7. Colored left borders.
8. Pills above headlines.
9. Made-up stats atau klaim tanpa sumber.
10. Two-word sentences yang dibuat hanya untuk efek dramatis.
11. Fade-in scroll pada setiap section.
12. Emojis sebagai dekorasi UI.

## Komponen dan layout
- Heading lebih terkendali; hindari ukuran berlebihan.
- Gunakan spacing konsisten dan whitespace yang cukup.
- Tombol compact, premium, dengan hover, active, dan focus state yang jelas.
- Navbar menggunakan glass effect yang ringan dan tetap terbaca.
- Gunakan glassmorphism secara selektif, bukan pada semua card.
- Hapus dekorasi yang tidak membantu pemahaman atau tindakan pengguna.
- Gunakan ikon SVG yang konsisten, bukan emoji atau simbol teks acak.
- Mockup produk harus dibangun dari komponen UI Vue, bukan screenshot atau gambar dashboard palsu.
- Jangan gunakan stock image generik sebagai pengisi ruang.

## Motion
- Expressive tetapi terarah; setiap gerakan harus punya fungsi visual atau feedback interaksi.
- Gunakan easing dan durasi yang konsisten.
- Prioritaskan CSS transition/keyframes untuk interaksi sederhana.
- Tambahkan library animasi hanya jika kebutuhan kompleks membenarkannya.
- Hindari animasi scroll yang menghambat pembacaan.
- Hormati `prefers-reduced-motion`.

## Implementasi
- Stack: Laravel 12, Vue 3, Inertia.js, Tailwind CSS.
- Pertahankan routes, autentikasi, controller, validasi, dan business logic yang sudah ada.
- Jangan mengarang fitur backend atau data produk.
- Reuse komponen dan token desain.
- Hindari dependency yang tidak diperlukan.
- Periksa konfigurasi Tailwind/Vite sebelum mengubahnya.
- Semua halaman harus konsisten dan responsif.
- Jalankan production build dan cek interaksi setelah perubahan.

## Standar kualitas
Hasil akhir harus terasa seperti produk SaaS yang dirancang dengan art direction matang, bukan template landing page generik hasil generator AI.
