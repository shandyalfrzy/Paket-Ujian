<?php

return [
    'default' => [
        'nama' => 'Umum',
        'kelompok' => 'teks',
        'catatan' => 'Gunakan bahasa Indonesia yang baku, jelas, dan sesuai konteks mata pelajaran pada soal sumber.',
    ],

    'daftar' => [
        [
            'nama' => 'PPKn',
            'alias' => ['ppkn', 'pkn', 'pendidikan pancasila', 'kewarganegaraan', 'pancasila'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan istilah konstitusi, norma, lembaga negara, dan nilai Pancasila akurat sesuai konteks kewarganegaraan.',
        ],
        [
            'nama' => 'Bahasa Indonesia',
            'alias' => ['bahasa indonesia', 'b. indonesia', 'b indonesia', 'bindo', 'b.indo'],
            'kelompok' => 'teks',
            'catatan' => 'Perhatikan kaidah PUEBI/EYD, struktur teks, makna kata, dan kesesuaian wacana tanpa mengubah inti bacaan.',
        ],
        [
            'nama' => 'Bahasa Inggris',
            'alias' => ['bahasa inggris', 'b. inggris', 'b inggris', 'bing', 'english'],
            'kelompok' => 'teks',
            'catatan' => 'Pertahankan tata bahasa (grammar), kosakata, dan konteks teks berbahasa Inggris jika soal sumber berbahasa Inggris.',
        ],
        [
            'nama' => 'Sejarah',
            'alias' => ['sejarah', 'sejarah indonesia', 'sejarah peminatan', 'sejarah wajib'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan tahun, tokoh, tempat, dan kronologi peristiwa sejarah faktual serta tidak menimbulkan tafsir ganda.',
        ],
        [
            'nama' => 'Geografi',
            'alias' => ['geografi', 'geo'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan konsep keruangan, fenomena geosfer, wilayah, dan istilah geografi digunakan secara tepat.',
        ],
        [
            'nama' => 'Ekonomi',
            'alias' => ['ekonomi', 'akuntansi'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan konsep ekonomi, kebijakan moneter/fiskal, pasar, dan angka perhitungan sederhana konsisten dan logis.',
        ],
        [
            'nama' => 'Sosiologi',
            'alias' => ['sosiologi', 'sosio'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan konsep interaksi sosial, struktur sosial, dan teori sosiologi sesuai konteks kasus masyarakat.',
        ],
        [
            'nama' => 'Biologi',
            'alias' => ['biologi', 'bio'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan istilah ilmiah, proses biologis, struktur organ/sel, dan klasifikasi organisme akurat secara ilmiah.',
        ],
        [
            'nama' => 'Pendidikan Agama',
            'alias' => ['pendidikan agama', 'agama', 'pai', 'pak', 'pabp'],
            'kelompok' => 'teks',
            'catatan' => 'Pastikan ajaran, dalil, istilah keagamaan, dan nilai moral disampaikan secara santun, akurat, dan tidak bias.',
        ],
        [
            'nama' => 'Matematika',
            'alias' => ['matematika', 'mtk', 'math', 'matematika wajib', 'matematika peminatan'],
            'kelompok' => 'hitung',
            'catatan' => 'Pastikan seluruh langkah perhitungan, rumus, satuan, dan hasil numerik tepat serta hanya ada satu opsi bernilai benar.',
        ],
        [
            'nama' => 'Fisika',
            'alias' => ['fisika', 'fis'],
            'kelompok' => 'hitung',
            'catatan' => 'Pastikan hukum fisika, rumus, besaran, satuan SI, dan hasil perhitungan konsisten secara matematis dan fisis.',
        ],
        [
            'nama' => 'Kimia',
            'alias' => ['kimia', 'kim'],
            'kelompok' => 'hitung',
            'catatan' => 'Pastikan rumus kimia, stoikiometri, persamaan reaksi, dan satuan perhitungan akurat secara ilmiah.',
        ],
    ],

    'peringatan_hitung' => 'Perhatian: soal mata pelajaran hitung yang berisi rumus kompleks, simbol matematika/kimia, atau gambar/grafik bisa terbaca keliru karena sistem saat ini hanya membaca teks PDF.',
];
