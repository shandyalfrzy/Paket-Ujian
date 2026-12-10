<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    mapelOptions: {
        type: Array,
        default: () => [],
    },
    mapelHitungWarning: {
        type: String,
        default: '',
    },
});

const form = useForm({
    title: '',
    subject: '',
    version_count: 2,
    pdf_file: null,
});

const isDragging = ref(false);
const clientError = ref('');
const fileInput = ref(null);

function escapeRegExp(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

const isMapelHitung = computed(() => {
    const input = form.subject.trim();
    if (!input) return false;

    for (const item of props.mapelOptions) {
        const candidates = [item.nama, ...(item.alias || [])];
        for (const candidate of candidates) {
            const pattern = new RegExp(`(?<![\\p{L}\\p{N}_])${escapeRegExp(candidate)}(?![\\p{L}\\p{N}_])`, 'iu');
            if (pattern.test(input)) {
                return item.kelompok === 'hitung';
            }
        }
    }

    return false;
});

function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const sizes = ['B', 'KB', 'MB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), sizes.length - 1);
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${sizes[i]}`;
}

function validateAndSetFile(file) {
    clientError.value = '';
    if (!file) return;

    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    if (!isPdf) {
        clientError.value = 'Format berkas harus berupa PDF.';
        return;
    }

    if (file.size > 10 * 1024 * 1024) {
        clientError.value = 'Ukuran berkas maksimal 10 MB.';
        return;
    }

    form.pdf_file = file;
    form.clearErrors('pdf_file');

    if (!form.title.trim()) {
        form.title = file.name.replace(/\.pdf$/i, '');
    }
}

function onFileChange(event) {
    const file = event.target.files?.[0];
    validateAndSetFile(file);
}

function onDrop(event) {
    isDragging.value = false;
    const file = event.dataTransfer?.files?.[0];
    validateAndSetFile(file);
}

function removeFile() {
    form.pdf_file = null;
    clientError.value = '';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function submit() {
    clientError.value = '';
    if (!form.pdf_file) {
        clientError.value = 'Pilih berkas PDF bank soal terlebih dahulu.';
        return;
    }

    form.post(route('packages.store'), {
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Buat Paket Ujian" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Buat Paket Ujian</h1>
                    <p>Unggah satu bank soal PDF pilihan ganda untuk disusun menjadi 2 atau 3 versi yang setara.</p>
                </div>
                <Link :href="route('packages.index')" class="pu-btn pu-btn-secondary pu-btn-sm">
                    Lihat riwayat
                </Link>
            </div>
        </template>

        <div class="pu-container">
            <form @submit.prevent="submit" class="grid gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <section class="pu-card p-6 sm:p-7" data-tutorial="upload-dropzone">
                        <h2 class="text-base font-semibold text-[#1c1714]">Berkas bank soal PDF</h2>
                        <p class="mt-1 text-sm text-[#5e564e]">
                            Gunakan PDF dengan lapisan teks (bukan hasil scan atau foto), maksimal 50 soal pilihan ganda dan ukuran berkas 10 MB.
                        </p>

                        <div class="mt-5">
                            <input
                                ref="fileInput"
                                type="file"
                                accept="application/pdf,.pdf"
                                class="sr-only"
                                @change="onFileChange"
                            />

                            <div
                                v-if="!form.pdf_file"
                                class="pu-dropzone"
                                :class="{ 'is-dragover': isDragging }"
                                tabindex="0"
                                role="button"
                                aria-label="Pilih atau seret berkas PDF bank soal"
                                @click="fileInput?.click()"
                                @keydown.enter.space.prevent="fileInput?.click()"
                                @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="onDrop"
                            >
                                <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#e4632a]/10 text-[#c44e1e]">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 16V4m0 0-4 4m4-4 4 4" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M4 16.5v1.75A1.75 1.75 0 0 0 5.75 20h12.5A1.75 1.75 0 0 0 20 18.25V16.5" stroke-linecap="round" />
                                    </svg>
                                </div>
                                <p class="mt-3 text-sm font-semibold text-[#1c1714]">
                                    Seret PDF ke sini atau klik untuk memilih berkas
                                </p>
                                <p class="mt-1 text-xs text-[#5e564e]">
                                    Format .pdf dengan teks terbaca, ukuran maksimal 10 MB
                                </p>
                            </div>

                            <div v-else class="pu-dropzone has-file text-left">
                                <div class="flex w-full flex-wrap items-center justify-between gap-4">
                                    <div class="flex min-w-0 items-center gap-3.5">
                                        <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#e4632a]/12 text-[#c44e1e]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke-linejoin="round" />
                                                <path d="M14 4v5h5" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-[#1c1714]">{{ form.pdf_file.name }}</p>
                                            <p class="mt-0.5 text-xs text-[#5e564e]">{{ formatBytes(form.pdf_file.size) }} — Siap diunggah</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" class="pu-btn pu-btn-secondary pu-btn-sm" @click="fileInput?.click()">
                                            Ganti berkas
                                        </button>
                                        <button type="button" class="pu-btn pu-btn-danger pu-btn-sm" @click="removeFile">
                                            Hapus
                                        </button>
                                    </div>
                                </div>

                                <div v-if="form.progress" class="mt-4 w-full">
                                    <div class="flex justify-between text-xs text-[#5e564e]">
                                        <span>Mengunggah berkas...</span>
                                        <span>{{ form.progress.percentage }}%</span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#342418]/10">
                                        <div
                                            class="h-full rounded-full bg-[#e4632a] transition-all duration-200"
                                            :style="{ width: `${form.progress.percentage}%` }"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <p v-if="clientError" class="pu-error">{{ clientError }}</p>
                            <p v-if="form.errors.pdf_file" class="pu-error">{{ form.errors.pdf_file }}</p>
                        </div>
                    </section>

                    <section class="pu-card p-6 sm:p-7 space-y-5" data-tutorial="version-config">
                        <div>
                            <h2 class="text-base font-semibold text-[#1c1714]">Detail dan konfigurasi paket</h2>
                            <p class="mt-1 text-sm text-[#5e564e]">Tentukan nama paket dan jumlah versi ujian yang ingin disusun.</p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="title" class="pu-label">Judul paket ujian</label>
                                <input
                                    id="title"
                                    v-model="form.title"
                                    type="text"
                                    class="pu-input"
                                    placeholder="Contoh: UAS Sejarah Kelas XI"
                                    required
                                />
                                <p v-if="form.errors.title" class="pu-error">{{ form.errors.title }}</p>
                            </div>

                            <div>
                                <label for="subject" class="pu-label">Mata pelajaran (opsional)</label>
                                <input
                                    id="subject"
                                    v-model="form.subject"
                                    type="text"
                                    list="mapel-options"
                                    class="pu-input"
                                    placeholder="Contoh: Sejarah, Biologi, atau mapel lain"
                                />
                                <datalist id="mapel-options">
                                    <option v-for="item in mapelOptions" :key="item.nama" :value="item.nama" />
                                </datalist>
                                <p class="mt-1 text-xs text-[#5e564e]">
                                    Semua mata pelajaran bisa diproses. Pilih dari daftar atau ketik langsung nama mata pelajaran.
                                </p>
                                <p
                                    v-if="isMapelHitung && mapelHitungWarning"
                                    class="mt-2 rounded-xl border border-amber-300/80 bg-amber-50/90 px-3 py-2 text-xs text-amber-900"
                                >
                                    {{ mapelHitungWarning }}
                                </p>
                                <p v-if="form.errors.subject" class="pu-error">{{ form.errors.subject }}</p>
                            </div>
                        </div>

                        <div>
                            <span class="pu-label">Jumlah versi paket</span>
                            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                <button
                                    type="button"
                                    @click="form.version_count = 2"
                                    :class="[
                                        'rounded-2xl border p-4 text-left transition',
                                        form.version_count === 2
                                            ? 'border-[#e4632a] bg-[#fff7f1] shadow-sm'
                                            : 'border-[#342418]/10 bg-white/75 hover:border-[#342418]/25'
                                    ]"
                                >
                                    <span class="block text-sm font-semibold text-[#1c1714]">2 Versi (Paket A & B)</span>
                                    <span class="mt-1 block text-xs text-[#5e564e]">Cocok untuk dua kelompok ruang atau jadwal susulan.</span>
                                </button>

                                <button
                                    type="button"
                                    @click="form.version_count = 3"
                                    :class="[
                                        'rounded-2xl border p-4 text-left transition',
                                        form.version_count === 3
                                            ? 'border-[#e4632a] bg-[#fff7f1] shadow-sm'
                                            : 'border-[#342418]/10 bg-white/75 hover:border-[#342418]/25'
                                    ]"
                                >
                                    <span class="block text-sm font-semibold text-[#1c1714]">3 Versi (Paket A, B & C)</span>
                                    <span class="mt-1 block text-xs text-[#5e564e]">Variasi lebih banyak untuk mencegah contek di kelas padat.</span>
                                </button>
                            </div>
                            <p v-if="form.errors.version_count" class="pu-error">{{ form.errors.version_count }}</p>
                        </div>
                    </section>
                </div>

                <aside class="space-y-4 lg:col-span-4">
                    <div class="pu-glass p-6 space-y-4">
                        <h2 class="text-base font-semibold text-[#1c1714]">Ringkasan pengajuan</h2>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2 border-b border-[#342418]/10 pb-2.5">
                                <dt class="text-[#5e564e]">Format soal</dt>
                                <dd class="font-medium text-[#1c1714]">Pilihan ganda A–E</dd>
                            </div>
                            <div class="flex justify-between gap-2 border-b border-[#342418]/10 pb-2.5">
                                <dt class="text-[#5e564e]">Batas soal sumber</dt>
                                <dd class="font-medium text-[#1c1714]">Maksimal 50 soal</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#5e564e]">Jumlah versi</dt>
                                <dd class="font-medium text-[#c44e1e]">{{ form.version_count }} paket</dd>
                            </div>
                        </dl>

                        <div class="rounded-xl bg-white/70 p-3.5 text-xs leading-relaxed text-[#5e564e]">
                            PDF hasil pindaian (gambar), soal esai, rumus kompleks, dan soal bergambar belum didukung pada versi ini.
                        </div>

                        <button
                            type="submit"
                            class="pu-btn pu-btn-primary w-full"
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing">Mengunggah dan menyimpan...</span>
                            <span v-else>Kirim dan Buat Paket</span>
                        </button>
                    </div>
                </aside>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
