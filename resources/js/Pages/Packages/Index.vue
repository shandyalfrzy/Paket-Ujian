<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    packages: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: 'all', sort: 'newest' }),
    },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');
const sort = ref(props.filters.sort || 'newest');

let debounceTimer = null;

function applyFilters() {
    router.get(
        route('packages.index'),
        {
            search: search.value || undefined,
            status: status.value !== 'all' ? status.value : undefined,
            sort: sort.value !== 'newest' ? sort.value : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}

watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 300);
});

watch([status, sort], applyFilters);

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
    <Head title="Riwayat Paket" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Riwayat Paket</h1>
                    <p>Daftar paket ujian yang telah kamu buat dari bank soal PDF.</p>
                </div>
                <Link :href="route('packages.create')" class="pu-btn pu-btn-primary">
                    Buat Paket Baru
                </Link>
            </div>
        </template>

        <div class="pu-container space-y-5">
            <section class="pu-glass p-4 sm:p-5" data-tutorial="history-filters">
                <div class="grid gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-6">
                        <label for="pkg-search" class="sr-only">Cari paket</label>
                        <input
                            id="pkg-search"
                            v-model="search"
                            type="search"
                            class="pu-input"
                            placeholder="Cari judul paket, mata pelajaran, atau nama berkas..."
                        />
                    </div>
                    <div class="sm:col-span-3">
                        <label for="pkg-status" class="sr-only">Filter status</label>
                        <select id="pkg-status" v-model="status" class="pu-select">
                            <option value="all">Semua status</option>
                            <option value="queued">Dalam antrean</option>
                            <option value="processing">Sedang diproses</option>
                            <option value="review_ready">Siap ditinjau</option>
                            <option value="completed">Selesai</option>
                            <option value="failed">Gagal</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="pkg-sort" class="sr-only">Urutkan</label>
                        <select id="pkg-sort" v-model="sort" class="pu-select">
                            <option value="newest">Terbaru</option>
                            <option value="oldest">Terlama</option>
                            <option value="title">Judul (A–Z)</option>
                        </select>
                    </div>
                </div>
            </section>

            <section v-if="packages.data.length === 0" class="pu-card p-10 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#e4632a]/10 text-[#c44e1e]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke-linejoin="round" />
                        <path d="M14 4v5h5M9 14h6M9 17h6" stroke-linecap="round" />
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-semibold text-[#1c1714]">Tidak ada paket ditemukan</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-[#5e564e]">
                    {{ search || status !== 'all' ? 'Coba ubah kata kunci pencarian atau filter status.' : 'Belum ada paket ujian yang dibuat. Mulai dengan mengunggah bank soal PDF.' }}
                </p>
                <div class="mt-5">
                    <Link :href="route('packages.create')" class="pu-btn pu-btn-primary pu-btn-sm">
                        Buat Paket Ujian
                    </Link>
                </div>
            </section>

            <section v-else class="pu-card overflow-hidden">
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#342418]/10 bg-white/50 text-xs font-semibold text-[#5e564e]">
                            <tr>
                                <th class="px-6 py-3.5">Paket Ujian</th>
                                <th class="px-4 py-3.5">Versi</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5">Tanggal</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#342418]/10">
                            <tr v-for="pkg in packages.data" :key="pkg.id" class="transition hover:bg-white/60">
                                <td class="px-6 py-4">
                                    <Link :href="route('packages.show', pkg.id)" class="font-semibold text-[#1c1714] hover:text-[#c44e1e]">
                                        {{ pkg.title }}
                                    </Link>
                                    <p class="mt-0.5 text-xs text-[#5e564e]">
                                        {{ pkg.source_filename }}
                                        <span v-if="pkg.subject"> — {{ pkg.subject }}</span>
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-[#1c1714]">{{ pkg.version_count }} versi</td>
                                <td class="px-4 py-4">
                                    <span :class="['pu-badge', `pu-badge-${pkg.status}`]">
                                        {{ statusLabels[pkg.status] || pkg.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-[#5e564e]">{{ formatDate(pkg.created_at) }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <Link
                                            v-if="pkg.status === 'review_ready' || pkg.status === 'completed'"
                                            :href="route('packages.review', pkg.id)"
                                            class="pu-btn pu-btn-primary pu-btn-sm"
                                        >
                                            Tinjau
                                        </Link>
                                        <Link :href="route('packages.show', pkg.id)" class="pu-btn pu-btn-secondary pu-btn-sm">
                                            Detail
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-[#342418]/10 md:hidden">
                    <div v-for="pkg in packages.data" :key="pkg.id" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <Link :href="route('packages.show', pkg.id)" class="font-semibold text-[#1c1714]">
                                    {{ pkg.title }}
                                </Link>
                                <p class="mt-0.5 truncate text-xs text-[#5e564e]">{{ pkg.source_filename }}</p>
                            </div>
                            <span :class="['pu-badge', `pu-badge-${pkg.status}`]">
                                {{ statusLabels[pkg.status] || pkg.status }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-[#5e564e]">
                            <span>{{ pkg.version_count }} versi — {{ formatDate(pkg.created_at) }}</span>
                            <Link :href="route('packages.show', pkg.id)" class="font-semibold text-[#c44e1e]">
                                Buka detail
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <nav v-if="packages.links && packages.links.length > 3" class="flex flex-wrap items-center justify-center gap-1.5" aria-label="Paginasi">
                <template v-for="(link, idx) in packages.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        :class="[
                            'pu-btn pu-btn-sm',
                            link.active ? 'pu-btn-primary' : 'pu-btn-secondary'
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
