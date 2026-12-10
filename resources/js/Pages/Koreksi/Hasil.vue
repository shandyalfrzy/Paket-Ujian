<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    unggahan: {
        type: Object,
        required: true,
    },
    barisSiswa: {
        type: Array,
        default: () => [],
    },
    ringkasan: {
        type: Object,
        required: true,
    },
});

function formatNilai(val) {
    if (val === null || val === undefined) return '-';
    return Number(val).toFixed(2).replace(/\.00$/, '');
}
</script>

<template>
    <Head :title="`Hasil Koreksi: ${unggahan.bank_soal_judul}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Hasil Koreksi — Paket {{ unggahan.paket_kode }}</h1>
                    <p>{{ unggahan.bank_soal_judul }} · {{ unggahan.nama_berkas }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('koreksi.show', unggahan.id)" class="pu-btn pu-btn-secondary pu-btn-sm">
                        Kembali ke tinjau
                    </Link>
                    <a
                        v-if="barisSiswa.length > 0"
                        :href="route('koreksi.hasil.csv', unggahan.id)"
                        class="pu-btn pu-btn-primary pu-btn-sm"
                    >
                        Unduh CSV
                    </a>
                </div>
            </div>
        </template>

        <div class="pu-container space-y-6">
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Rata-rata nilai</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#1c1714]">{{ formatNilai(ringkasan.rata_rata) }}</p>
                </article>
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Nilai tertinggi</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#067647]">{{ formatNilai(ringkasan.tertinggi) }}</p>
                </article>
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Nilai terendah</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#b42318]">{{ formatNilai(ringkasan.terendah) }}</p>
                </article>
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Masih perlu dicek</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#c44e1e]">{{ ringkasan.perlu_cek }}</p>
                </article>
            </section>

            <div v-if="ringkasan.perlu_cek > 0" class="rounded-2xl border border-[#e4632a]/25 bg-[#fff7f1] p-4 text-sm text-[#5e564e] flex flex-wrap items-center justify-between gap-3">
                <span>
                    Masih ada <strong>{{ ringkasan.perlu_cek }} lembar</strong> yang belum dikonfirmasi. Hanya lembar yang sudah dikonfirmasi yang masuk ke tabel hasil di bawah.
                </span>
                <Link :href="route('koreksi.show', unggahan.id)" class="pu-btn pu-btn-secondary pu-btn-sm">
                    Periksa lembar
                </Link>
            </div>

            <section v-if="barisSiswa.length === 0" class="pu-card p-10 text-center">
                <h2 class="text-base font-semibold text-[#1c1714]">Belum ada lembar yang dikonfirmasi</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-[#5e564e]">
                    Buka halaman tinjau, periksa hasil baca tiap lembar, lalu tekan Konfirmasi agar nilai masuk ke rekap final.
                </p>
                <div class="mt-5">
                    <Link :href="route('koreksi.show', unggahan.id)" class="pu-btn pu-btn-primary pu-btn-sm">
                        Buka halaman tinjau
                    </Link>
                </div>
            </section>

            <section v-else class="pu-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#342418]/10 bg-white/50 text-xs font-semibold text-[#5e564e]">
                            <tr>
                                <th class="px-6 py-3.5">Nama Siswa</th>
                                <th class="px-4 py-3.5">Absen</th>
                                <th class="px-4 py-3.5 text-center">Benar</th>
                                <th class="px-4 py-3.5 text-center">Salah</th>
                                <th class="px-4 py-3.5 text-center">Kosong</th>
                                <th class="px-6 py-3.5 text-right">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#342418]/10">
                            <tr v-for="row in barisSiswa" :key="row.id" class="transition hover:bg-white/60">
                                <td class="px-6 py-3.5 font-semibold text-[#1c1714]">
                                    {{ row.nama_siswa || `Siswa Halaman ${row.halaman}` }}
                                </td>
                                <td class="px-4 py-3.5 text-[#5e564e]">
                                    {{ row.no_absen !== null ? String(row.no_absen).padStart(2, '0') : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-center font-medium text-[#067647]">{{ row.benar }}</td>
                                <td class="px-4 py-3.5 text-center font-medium text-[#b42318]">{{ row.salah }}</td>
                                <td class="px-4 py-3.5 text-center text-[#5e564e]">{{ row.kosong }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-[#1c1714]">
                                    {{ formatNilai(row.nilai) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
