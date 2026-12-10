<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    examPackage: {
        type: Object,
        required: true,
    },
});

const confirmDeleteOpen = ref(false);
const cancelling = ref(false);
const deleting = ref(false);

let pollTimer = null;

onMounted(() => {
    pollTimer = setInterval(() => {
        if (props.examPackage.status === 'queued' || props.examPackage.status === 'processing') {
            router.reload({
                only: ['examPackage'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 4000);
});

onUnmounted(() => {
    if (pollTimer) {
        clearInterval(pollTimer);
    }
});

const statusMeta = computed(() => {
    const map = {
        queued: {
            label: 'Dalam antrean',
            summary: 'Berkas PDF berhasil diunggah dan tersimpan di server. Menunggu pipeline pemrosesan AI/PDF dijalankan.',
        },
        processing: {
            label: 'Sedang diproses',
            summary: 'Sistem sedang mengurai soal sumber dan menyusun variasi paket.',
        },
        review_ready: {
            label: 'Siap ditinjau',
            summary: 'Penyusunan selesai. Tinjau setiap soal varian untuk menyetujui atau menolaknya.',
        },
        completed: {
            label: 'Selesai',
            summary: 'Paket ujian telah selesai ditinjau.',
        },
        failed: {
            label: 'Gagal',
            summary: props.examPackage.error_message || 'Pemrosesan berkas tidak dapat diselesaikan.',
        },
        cancelled: {
            label: 'Dibatalkan',
            summary: 'Pekerjaan penyusunan paket ini telah dibatalkan oleh pengguna.',
        },
    };
    return map[props.examPackage.status] || { label: props.examPackage.status, summary: '' };
});

const stages = computed(() => {
    const status = props.examPackage.status;
    return [
        {
            name: 'Unggah dan validasi PDF',
            detail: `${props.examPackage.source_filename} tersimpan.`,
            state: 'done',
        },
        {
            name: 'Ekstraksi & analisis soal sumber',
            detail: 'Mengurai soal pilihan ganda dan memberi label materi serta level kognitif.',
            state: status === 'processing' ? 'active' : (status === 'review_ready' || status === 'completed' ? 'done' : 'waiting'),
        },
        {
            name: 'Penyusunan & verifikasi varian',
            detail: `Menyusun ${props.examPackage.version_count} versi setara dan memeriksa kunci jawaban.`,
            state: status === 'review_ready' || status === 'completed' ? 'done' : 'waiting',
        },
        {
            name: 'Tinjauan guru',
            detail: 'Guru menyetujui atau menolak tiap soal varian sebelum paket dirakit.',
            state: status === 'completed' ? 'done' : (status === 'review_ready' ? 'active' : 'waiting'),
        },
    ];
});

function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const sizes = ['B', 'KB', 'MB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), sizes.length - 1);
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${sizes[i]}`;
}

function cancelPackage() {
    cancelling.value = true;
    router.post(route('packages.cancel', props.examPackage.id), {}, {
        onFinish: () => { cancelling.value = false; },
    });
}

function deletePackage() {
    deleting.value = true;
    router.delete(route('packages.destroy', props.examPackage.id), {
        onFinish: () => {
            deleting.value = false;
            confirmDeleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="`Status: ${examPackage.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1>{{ examPackage.title }}</h1>
                        <span :class="['pu-badge', `pu-badge-${examPackage.status}`]">
                            {{ statusMeta.label }}
                        </span>
                    </div>
                    <p>
                        {{ examPackage.source_filename }} ({{ formatBytes(examPackage.source_size) }}) —
                        {{ examPackage.version_count }} versi paket
                        <span v-if="examPackage.subject"> — {{ examPackage.subject }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('packages.index')" class="pu-btn pu-btn-secondary pu-btn-sm">
                        Kembali ke riwayat
                    </Link>
                    <Link
                        v-if="examPackage.status === 'completed'"
                        :href="route('koreksi.create', { bank_soal_id: examPackage.id })"
                        class="pu-btn pu-btn-secondary pu-btn-sm"
                    >
                        Koreksi
                    </Link>
                    <Link
                        :href="route('packages.review', examPackage.id)"
                        class="pu-btn pu-btn-primary pu-btn-sm"
                    >
                        Buka halaman tinjauan
                    </Link>
                </div>
            </div>
        </template>

        <div class="pu-container grid gap-6 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                <section class="pu-card p-6 sm:p-7">
                    <h2 class="text-base font-semibold text-[#1c1714]">Status pemrosesan saat ini</h2>
                    <p class="mt-2 text-sm leading-relaxed text-[#5e564e]">
                        {{ statusMeta.summary }}
                    </p>

                    <div v-if="examPackage.status === 'queued'" class="mt-4 rounded-xl border border-[#e4632a]/20 bg-[#fff7f1] p-4 text-xs leading-relaxed text-[#5e564e]">
                        Catatan teknis: Berkas dan konfigurasi sudah tersimpan di database. Pipeline otomatis (ekstraksi teks PDF & pemanggilan agen LLM) belum diaktifkan di backend, sehingga status tetap berada pada antrean hingga worker pemrosesan dijalankan.
                    </div>

                    <ol class="mt-6 space-y-4">
                        <li
                            v-for="stage in stages"
                            :key="stage.name"
                            class="flex items-start gap-3.5 rounded-2xl border border-[#342418]/10 bg-white/75 p-4"
                        >
                            <span
                                :class="[
                                    'mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full text-xs font-semibold',
                                    stage.state === 'done'
                                        ? 'bg-[#067647]/15 text-[#067647]'
                                        : stage.state === 'active'
                                            ? 'bg-[#e4632a]/15 text-[#c44e1e]'
                                            : 'bg-[#342418]/10 text-[#5e564e]'
                                ]"
                            >
                                <svg v-if="stage.state === 'done'" class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 8.2 6.2 11.4 13 4.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span v-else class="h-2 w-2 rounded-full bg-current"></span>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-[#1c1714]">{{ stage.name }}</p>
                                <p class="mt-0.5 text-xs text-[#5e564e]">{{ stage.detail }}</p>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>

            <aside class="space-y-4 lg:col-span-4">
                <section class="pu-glass p-6 space-y-4">
                    <h2 class="text-base font-semibold text-[#1c1714]">Informasi berkas</h2>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-2 border-b border-[#342418]/10 pb-2.5">
                            <dt class="text-[#5e564e]">Berkas sumber</dt>
                            <dd class="truncate font-medium text-[#1c1714] max-w-[180px]" :title="examPackage.source_filename">
                                {{ examPackage.source_filename }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-[#342418]/10 pb-2.5">
                            <dt class="text-[#5e564e]">Ukuran</dt>
                            <dd class="font-medium text-[#1c1714]">{{ formatBytes(examPackage.source_size) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-[#342418]/10 pb-2.5">
                            <dt class="text-[#5e564e]">Versi target</dt>
                            <dd class="font-medium text-[#1c1714]">{{ examPackage.version_count }} paket</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#5e564e]">Soal varian tersimpan</dt>
                            <dd class="font-medium text-[#1c1714]">{{ examPackage.questions_count ?? 0 }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-2 pt-2">
                        <button
                            v-if="examPackage.status === 'queued' || examPackage.status === 'processing'"
                            type="button"
                            class="pu-btn pu-btn-secondary w-full"
                            :disabled="cancelling"
                            @click="cancelPackage"
                        >
                            {{ cancelling ? 'Membatalkan...' : 'Batalkan antrean' }}
                        </button>
                        <button
                            type="button"
                            class="pu-btn pu-btn-danger w-full"
                            @click="confirmDeleteOpen = true"
                        >
                            Hapus paket ini
                        </button>
                    </div>
                </section>
            </aside>
        </div>

        <Modal :show="confirmDeleteOpen" @close="confirmDeleteOpen = false">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-[#1c1714]">Hapus paket ujian?</h2>
                <p class="mt-2 text-sm text-[#5e564e]">
                    Berkas PDF sumber dan seluruh data terkait <strong>{{ examPackage.title }}</strong> akan dihapus permanen.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="pu-btn pu-btn-secondary pu-btn-sm" @click="confirmDeleteOpen = false">
                        Batal
                    </button>
                    <button type="button" class="pu-btn pu-btn-danger pu-btn-sm" :disabled="deleting" @click="deletePackage">
                        {{ deleting ? 'Menghapus...' : 'Ya, hapus' }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
