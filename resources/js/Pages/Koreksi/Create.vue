<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    paketTersedia: {
        type: Array,
        default: () => [],
    },
    selectedPaketId: {
        type: Number,
        default: null,
    },
    batas: {
        type: Object,
        default: () => ({ max_mb: 20, max_halaman: 60 }),
    },
});

const form = useForm({
    paket_id: props.selectedPaketId ?? (props.paketTersedia[0]?.id ?? ''),
    berkas: null,
});

const isDragging = ref(false);
const clientError = ref('');
const fileInput = ref(null);

function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const sizes = ['B', 'KB', 'MB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), sizes.length - 1);
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${sizes[i]}`;
}

function validateAndSetFile(file) {
    clientError.value = '';
    if (!file) return;

    const name = file.name.toLowerCase();
    const okType = ['image/jpeg', 'image/png', 'application/pdf'].includes(file.type)
        || name.endsWith('.jpg')
        || name.endsWith('.jpeg')
        || name.endsWith('.png')
        || name.endsWith('.pdf');

    if (!okType) {
        clientError.value = 'Format berkas harus JPG, PNG, atau PDF.';
        return;
    }

    if (file.size > props.batas.max_mb * 1024 * 1024) {
        clientError.value = `Ukuran berkas maksimal ${props.batas.max_mb} MB.`;
        return;
    }

    form.berkas = file;
    form.clearErrors('berkas');
}

function onFileChange(event) {
    validateAndSetFile(event.target.files?.[0]);
}

function onDrop(event) {
    isDragging.value = false;
    validateAndSetFile(event.dataTransfer?.files?.[0]);
}

function removeFile() {
    form.berkas = null;
    clientError.value = '';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function submit() {
    clientError.value = '';
    if (!form.paket_id) {
        clientError.value = 'Pilih paket ujian terlebih dahulu.';
        return;
    }
    if (!form.berkas) {
        clientError.value = 'Pilih foto atau PDF lembar jawab terlebih dahulu.';
        return;
    }

    form.post(route('koreksi.store'), {
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Unggah Koreksi" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Unggah Lembar Jawab</h1>
                    <p>Pilih paket ujian yang sudah selesai, lalu unggah foto (JPG/PNG) atau PDF lembar jawab siswa.</p>
                </div>
                <Link :href="route('koreksi.index')" class="pu-btn pu-btn-secondary pu-btn-sm">
                    Daftar koreksi
                </Link>
            </div>
        </template>

        <div class="pu-container">
            <section v-if="paketTersedia.length === 0" class="pu-card p-10 text-center">
                <h2 class="text-base font-semibold text-[#1c1714]">Belum ada paket yang siap dikoreksi</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-[#5e564e]">
                    Selesaikan peninjauan dan perakitan minimal satu paket ujian terlebih dahulu agar kunci jawabannya tersedia.
                </p>
                <div class="mt-5">
                    <Link :href="route('packages.index')" class="pu-btn pu-btn-primary pu-btn-sm">
                        Buka Riwayat Paket
                    </Link>
                </div>
            </section>

            <form v-else @submit.prevent="submit" class="grid gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <section class="pu-card p-6 sm:p-7 space-y-4">
                        <div>
                            <h2 class="text-base font-semibold text-[#1c1714]">1. Pilih paket ujian</h2>
                            <p class="mt-1 text-sm text-[#5e564e]">
                                Pilih paket yang sesuai dengan kode paket tercetak di lembar jawab siswa.
                            </p>
                        </div>

                        <div>
                            <label for="paket_id" class="pu-label">Paket ujian</label>
                            <select id="paket_id" v-model="form.paket_id" class="pu-select" required>
                                <option value="" disabled>Pilih paket...</option>
                                <option v-for="p in paketTersedia" :key="p.id" :value="p.id">
                                    {{ p.judul }} — Paket {{ p.kode }} ({{ p.jumlah_soal }} soal){{ p.mata_pelajaran ? ` · ${p.mata_pelajaran}` : '' }}
                                </option>
                            </select>
                            <p v-if="form.errors.paket_id" class="pu-error">{{ form.errors.paket_id }}</p>
                        </div>
                    </section>

                    <section class="pu-card p-6 sm:p-7">
                        <h2 class="text-base font-semibold text-[#1c1714]">2. Unggah berkas lembar jawab</h2>
                        <p class="mt-1 text-sm text-[#5e564e]">
                            Terima JPG, PNG (1 lembar), atau PDF multi-halaman (1 halaman = 1 siswa, maks. {{ batas.max_halaman }} halaman, {{ batas.max_mb }} MB).
                        </p>

                        <div class="mt-5">
                            <input
                                ref="fileInput"
                                type="file"
                                accept="image/jpeg,image/png,application/pdf,.jpg,.jpeg,.png,.pdf"
                                class="sr-only"
                                @change="onFileChange"
                            />

                            <div
                                v-if="!form.berkas"
                                class="pu-dropzone"
                                :class="{ 'is-dragover': isDragging }"
                                tabindex="0"
                                role="button"
                                aria-label="Pilih atau seret berkas lembar jawab"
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
                                    Seret berkas ke sini atau klik untuk memilih
                                </p>
                                <p class="mt-1 text-xs text-[#5e564e]">
                                    JPG, PNG, atau PDF · Maksimal {{ batas.max_mb }} MB dan {{ batas.max_halaman }} halaman
                                </p>
                            </div>

                            <div v-else class="pu-dropzone has-file text-left">
                                <div class="flex w-full flex-wrap items-center justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-[#1c1714]">{{ form.berkas.name }}</p>
                                        <p class="mt-0.5 text-xs text-[#5e564e]">{{ formatBytes(form.berkas.size) }} — Siap diunggah</p>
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
                            </div>

                            <p v-if="clientError" class="pu-error">{{ clientError }}</p>
                            <p v-if="form.errors.berkas" class="pu-error">{{ form.errors.berkas }}</p>
                        </div>
                    </section>
                </div>

                <aside class="space-y-4 lg:col-span-4">
                    <div class="pu-glass p-6 space-y-4">
                        <h2 class="text-base font-semibold text-[#1c1714]">Petunjuk foto lembar jawab</h2>
                        <ul class="space-y-2.5 text-sm text-[#5e564e]">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#e4632a]"></span>
                                <span>Foto lurus dari atas, tidak terlalu miring.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#e4632a]"></span>
                                <span>Empat kotak hitam di sudut kertas terlihat jelas seluruhnya.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#e4632a]"></span>
                                <span>Cahaya merata dan tidak tertutup bayangan gelap.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#e4632a]"></span>
                                <span>Gambar fokus dan tidak buram.</span>
                            </li>
                        </ul>

                        <div class="rounded-xl bg-white/70 p-3.5 text-xs leading-relaxed text-[#5e564e]">
                            Semua lembar diproses secara lokal tanpa mengirim data siswa ke internet.
                        </div>

                        <button
                            type="submit"
                            class="pu-btn pu-btn-primary w-full"
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing">Mengunggah...</span>
                            <span v-else>Mulai Baca Lembar</span>
                        </button>
                    </div>
                </aside>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
