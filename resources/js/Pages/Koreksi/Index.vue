<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    unggahanList: {
        type: Object,
        required: true,
    },
});

const statusMeta = {
    antre: { label: 'Menunggu', badge: 'pu-badge-queued' },
    diproses: { label: 'Sedang dibaca', badge: 'pu-badge-processing' },
    selesai: { label: 'Selesai dibaca', badge: 'pu-badge-completed' },
    gagal: { label: 'Gagal', badge: 'pu-badge-failed' },
};

function formatDate(dateString) {
    if (!dateString) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(dateString));
}
</script>

<template>
    <Head title="Koreksi Lembar Jawab" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Koreksi</h1>
                    <p>Unggah foto atau PDF lembar jawab bulatan, periksa hasil baca, dan lihat rekap nilai siswa.</p>
                </div>
                <Link :href="route('koreksi.create')" class="pu-btn pu-btn-primary">
                    Koreksi baru
                </Link>
            </div>
        </template>

        <div class="pu-container space-y-5">
            <section v-if="unggahanList.data.length === 0" class="pu-card p-10 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#e4632a]/10 text-[#c44e1e]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="5" y="4" width="14" height="16.5" rx="2.2" stroke-linejoin="round" />
                        <path d="m8.75 12.25 2.15 2.15 4.35-4.4" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-semibold text-[#1c1714]">Belum ada unggahan koreksi</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-[#5e564e]">
                    Mulai koreksi dengan memilih paket ujian yang sudah selesai, lalu unggah foto atau PDF lembar jawab siswa.
                </p>
                <div class="mt-5">
                    <Link :href="route('koreksi.create')" class="pu-btn pu-btn-primary pu-btn-sm">
                        Koreksi baru
                    </Link>
                </div>
            </section>

            <section v-else class="pu-card overflow-hidden">
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#342418]/10 bg-white/50 text-xs font-semibold text-[#5e564e]">
                            <tr>
                                <th class="px-6 py-3.5">Paket &amp; Berkas</th>
                                <th class="px-4 py-3.5">Jumlah Lembar</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5">Tanggal</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#342418]/10">
                            <tr v-for="item in unggahanList.data" :key="item.id" class="transition hover:bg-white/60">
                                <td class="px-6 py-4">
                                    <Link :href="route('koreksi.show', item.id)" class="font-semibold text-[#1c1714] hover:text-[#c44e1e]">
                                        {{ item.bank_soal_judul }} — Paket {{ item.paket_kode }}
                                    </Link>
                                    <p class="mt-0.5 text-xs text-[#5e564e]">
                                        {{ item.nama_berkas }}
                                        <span v-if="item.mata_pelajaran"> — {{ item.mata_pelajaran }}</span>
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-[#1c1714]">
                                    <p class="font-medium">{{ item.lembar_count || item.jumlah_halaman }} lembar</p>
                                    <p class="text-xs text-[#5e564e]">
                                        {{ item.dikonfirmasi_count }} dikonfirmasi
                                        <span v-if="item.perlu_cek_count > 0"> · {{ item.perlu_cek_count }} perlu dicek</span>
                                    </p>
                                </td>
                                <td class="px-4 py-4">
                                    <span :class="['pu-badge', statusMeta[item.status]?.badge || 'pu-badge-queued']">
                                        {{ statusMeta[item.status]?.label || item.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-[#5e564e]">{{ formatDate(item.created_at) }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <Link :href="route('koreksi.show', item.id)" class="pu-btn pu-btn-primary pu-btn-sm">
                                            Tinjau
                                        </Link>
                                        <Link :href="route('koreksi.hasil', item.id)" class="pu-btn pu-btn-secondary pu-btn-sm">
                                            Hasil
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-[#342418]/10 md:hidden">
                    <div v-for="item in unggahanList.data" :key="item.id" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <Link :href="route('koreksi.show', item.id)" class="font-semibold text-[#1c1714]">
                                    {{ item.bank_soal_judul }} — Paket {{ item.paket_kode }}
                                </Link>
                                <p class="mt-0.5 truncate text-xs text-[#5e564e]">{{ item.nama_berkas }}</p>
                            </div>
                            <span :class="['pu-badge', statusMeta[item.status]?.badge || 'pu-badge-queued']">
                                {{ statusMeta[item.status]?.label || item.status }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-[#5e564e]">
                            <span>{{ item.lembar_count || item.jumlah_halaman }} lembar · {{ formatDate(item.created_at) }}</span>
                            <div class="flex items-center gap-3">
                                <Link :href="route('koreksi.show', item.id)" class="font-semibold text-[#c44e1e]">Tinjau</Link>
                                <Link :href="route('koreksi.hasil', item.id)" class="font-semibold text-[#1c1714]">Hasil</Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <nav v-if="unggahanList.links && unggahanList.links.length > 3" class="flex flex-wrap items-center justify-center gap-1.5" aria-label="Paginasi">
                <template v-for="(link, idx) in unggahanList.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        :class="[
                            'pu-btn pu-btn-sm',
                            link.active ? 'pu-btn-primary' : 'pu-btn-secondary',
                        ]"
                    />
                    <span
                        v-else
                        v-html="link.label"
                        class="inline-flex min-h-[36px] items-center px-3 text-xs text-[#5e564e]/60"
                    />
                </template>
            </nav>
        </div>
    </AuthenticatedLayout>
</template>
