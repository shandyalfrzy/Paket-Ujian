<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    recentPackages: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({ total: 0, active: 0, completed: 0 }),
    },
});

const page = usePage();
const firstName = computed(() => (page.props.auth.user.name || 'Pengguna').trim().split(' ')[0]);

const statusLabels = {
    queued: 'Dalam antrean',
    processing: 'Sedang diproses',
    review_ready: 'Siap ditinjau',
    completed: 'Selesai',
    failed: 'Gagal',
    cancelled: 'Dibatalkan',
};

function formatDate(dateString) {
    if (!dateString) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(dateString));
}
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Halo, {{ firstName }}</h1>
                    <p>Kelola bank soal PDF dan pantau penyusunan paket ujian dari satu tempat.</p>
                </div>
                <Link :href="route('packages.create')" class="pu-btn pu-btn-primary">
                    Buat Paket Ujian
                </Link>
            </div>
        </template>

        <div class="pu-container space-y-6">
            <section class="grid gap-4 sm:grid-cols-3">
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Total paket dibuat</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#1c1714]">{{ stats.total }}</p>
                </article>
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Sedang berjalan / perlu tinjauan</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#c44e1e]">{{ stats.active }}</p>
                </article>
                <article class="pu-card p-5">
                    <p class="text-sm font-medium text-[#5e564e]">Paket selesai</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#067647]">{{ stats.completed }}</p>
                </article>
            </section>

            <section class="pu-card p-6 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#342418]/10 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-[#1c1714]">Paket ujian terbaru</h2>
                        <p class="mt-0.5 text-sm text-[#5e564e]">Daftar pekerjaan penyusunan paket milik akunmu.</p>
                    </div>
                    <Link
                        v-if="recentPackages.length > 0"
                        :href="route('packages.index')"
                        class="pu-btn pu-btn-secondary pu-btn-sm"
                    >
                        Lihat semua riwayat
                    </Link>
                </div>

                <div v-if="recentPackages.length === 0" class="py-10 text-center">
                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#e4632a]/10 text-[#c44e1e]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke-linejoin="round" />
                            <path d="M14 4v5h5M9 14h6M9 17h6" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-[#1c1714]">Belum ada paket ujian</h3>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-[#5e564e]">
                        Unggah bank soal PDF pilihan ganda pertamamu (maksimal 50 soal) untuk disusun menjadi 2 atau 3 versi ujian yang setara.
                    </p>
                    <div class="mt-5">
                        <Link :href="route('packages.create')" class="pu-btn pu-btn-primary">
                            Unggah Bank Soal Pertama
                        </Link>
                    </div>
                </div>

                <div v-else class="divide-y divide-[#342418]/10">
                    <div
                        v-for="pkg in recentPackages"
                        :key="pkg.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-4"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <Link
                                    :href="route('packages.show', pkg.id)"
                                    class="truncate text-base font-semibold text-[#1c1714] hover:text-[#c44e1e]"
                                >
                                    {{ pkg.title }}
                                </Link>
                                <span :class="['pu-badge', `pu-badge-${pkg.status}`]">
                                    {{ statusLabels[pkg.status] || pkg.status }}
                                </span>
                            </div>
                            <p class="mt-1 truncate text-sm text-[#5e564e]">
                                {{ pkg.source_filename }} — {{ pkg.version_count }} versi
                                <span v-if="pkg.subject"> — {{ pkg.subject }}</span>
                                — {{ formatDate(pkg.created_at) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <Link
                                v-if="pkg.status === 'review_ready' || pkg.status === 'completed'"
                                :href="route('packages.review', pkg.id)"
                                class="pu-btn pu-btn-primary pu-btn-sm"
                            >
                                Tinjau hasil
                            </Link>
                            <Link
                                :href="route('packages.show', pkg.id)"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                            >
                                Buka status
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-2">
                <article class="pu-card flex items-center justify-between gap-4 p-6">
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">Siapkan paket baru</h2>
                        <p class="mt-1 text-sm text-[#5e564e]">Unggah PDF bank soal dengan lapisan teks dan pilih 2 atau 3 versi.</p>
                    </div>
                    <Link :href="route('packages.create')" class="pu-btn pu-btn-secondary pu-btn-sm shrink-0">
                        Mulai buat
                    </Link>
                </article>
                <article class="pu-card flex items-center justify-between gap-4 p-6">
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">Pengaturan akun</h2>
                        <p class="mt-1 text-sm text-[#5e564e]">Perbarui nama, email, atau kata sandi akun guru.</p>
                    </div>
                    <Link :href="route('profile.edit')" class="pu-btn pu-btn-secondary pu-btn-sm shrink-0">
                        Buka profil
                    </Link>
                </article>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
