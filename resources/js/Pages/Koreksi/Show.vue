<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    unggahan: {
        type: Object,
        required: true,
    },
    lembarList: {
        type: Array,
        default: () => [],
    },
    soalMeta: {
        type: Array,
        default: () => [],
    },
});

const selectedLembarId = ref(props.lembarList[0]?.id ?? null);
const showOriginalImage = ref(false);
const saving = ref(false);
const saveMessage = ref('');

const formState = reactive({
    nama_siswa: '',
    no_absen: '',
    jawaban: {},
});

const selectedLembar = computed(() => {
    if (!props.lembarList.length) return null;
    return props.lembarList.find((l) => l.id === selectedLembarId.value) || props.lembarList[0];
});

const isProcessing = computed(() => {
    if (props.unggahan.status === 'antre' || props.unggahan.status === 'diproses') {
        return true;
    }
    return props.lembarList.some((l) => l.status === 'diproses');
});

const selesaiDibacaCount = computed(() => {
    return props.lembarList.filter((l) => l.status !== 'diproses').length;
});

const totalHalaman = computed(() => {
    return Math.max(props.lembarList.length, props.unggahan.jumlah_halaman || 0);
});

const dikonfirmasiCount = computed(() => {
    return props.lembarList.filter((l) => l.status === 'dikonfirmasi').length;
});

const perluCekCount = computed(() => {
    return props.lembarList.filter((l) => l.status === 'perlu_cek').length;
});

const imageSrc = computed(() => {
    const l = selectedLembar.value;
    if (!l) return null;
    if (!showOriginalImage.value && l.debug_url) {
        return l.debug_url;
    }
    return l.gambar_url;
});

function syncFormFromLembar(lembar) {
    saveMessage.value = '';
    if (!lembar) return;

    formState.nama_siswa = lembar.nama_siswa || '';
    formState.no_absen = lembar.no_absen !== null && lembar.no_absen !== undefined ? String(lembar.no_absen) : '';

    const nextJawaban = {};
    const finalMap = lembar.jawaban_final || null;
    const terbacaMap = lembar.jawaban_terbaca || {};

    for (const soal of props.soalMeta) {
        const key = String(soal.nomor);
        if (finalMap && Object.prototype.hasOwnProperty.call(finalMap, key)) {
            nextJawaban[key] = finalMap[key] || '';
        } else {
            const entri = terbacaMap[key];
            if (entri && entri.status === 'ok' && entri.huruf) {
                nextJawaban[key] = entri.huruf;
            } else {
                nextJawaban[key] = '';
            }
        }
    }
    formState.jawaban = nextJawaban;
}

watch(
    selectedLembar,
    (lembar) => {
        if (lembar) {
            selectedLembarId.value = lembar.id;
            syncFormFromLembar(lembar);
        }
    },
    { immediate: true },
);

let pollTimer = null;

onMounted(() => {
    pollTimer = setInterval(() => {
        if (isProcessing.value) {
            router.reload({
                only: ['unggahan', 'lembarList'],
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

const lembarStatusMeta = {
    diproses: { label: 'Dibaca...', badge: 'pu-badge-processing' },
    perlu_cek: { label: 'Perlu dicek', badge: 'pu-badge-review_ready' },
    dikonfirmasi: { label: 'Dikonfirmasi', badge: 'pu-badge-completed' },
    gagal: { label: 'Gagal dibaca', badge: 'pu-badge-failed' },
};

const bacaStatusLabel = {
    ok: 'Terbaca',
    kosong: 'Kosong',
    ganda: 'Ganda',
    ragu: 'Ragu',
};

function statusBacaNomor(nomor) {
    const entri = selectedLembar.value?.jawaban_terbaca?.[String(nomor)];
    return entri?.status || 'kosong';
}

function hurufTerbacaNomor(nomor) {
    const entri = selectedLembar.value?.jawaban_terbaca?.[String(nomor)];
    return entri?.huruf || '-';
}

function isRowBermasalah(nomor) {
    const st = statusBacaNomor(nomor);
    return st === 'kosong' || st === 'ganda' || st === 'ragu';
}

function selectLembar(lembar) {
    selectedLembarId.value = lembar.id;
    showOriginalImage.value = false;
    syncFormFromLembar(lembar);
}

function konfirmasiLembar() {
    const lembar = selectedLembar.value;
    if (!lembar) return;

    saving.value = true;
    saveMessage.value = '';

    const payloadJawaban = {};
    for (const soal of props.soalMeta) {
        const key = String(soal.nomor);
        payloadJawaban[key] = formState.jawaban[key] || null;
    }

    const absenTrim = String(formState.no_absen ?? '').trim();
    const parsedAbsen = absenTrim === '' ? null : Number(absenTrim);

    router.patch(
        route('koreksi.lembar.konfirmasi', { unggahan: props.unggahan.id, lembar: lembar.id }),
        {
            nama_siswa: formState.nama_siswa || null,
            no_absen: Number.isNaN(parsedAbsen) ? null : parsedAbsen,
            jawaban: payloadJawaban,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                saveMessage.value = 'Lembar berhasil dikonfirmasi.';
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="`Tinjau Koreksi: ${unggahan.bank_soal_judul}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Tinjau Koreksi — Paket {{ unggahan.paket_kode }}</h1>
                    <p>
                        {{ unggahan.bank_soal_judul }} · {{ unggahan.nama_berkas }} ·
                        {{ dikonfirmasiCount }}/{{ lembarList.length }} lembar dikonfirmasi
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('koreksi.index')" class="pu-btn pu-btn-secondary pu-btn-sm">
                        Daftar koreksi
                    </Link>
                    <Link :href="route('koreksi.hasil', unggahan.id)" class="pu-btn pu-btn-primary pu-btn-sm">
                        Lihat hasil
                    </Link>
                </div>
            </div>
        </template>

        <div class="pu-container space-y-6">
            <section v-if="isProcessing" class="pu-card p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-[#1c1714]">Sedang membaca lembar jawab...</h2>
                    <span class="pu-badge pu-badge-processing">
                        {{ selesaiDibacaCount }} / {{ totalHalaman || '?' }} halaman
                    </span>
                </div>
                <p class="text-sm text-[#5e564e]">
                    Halaman ini akan diperbarui otomatis setiap beberapa detik. Lembar yang sudah selesai dibaca dapat langsung diperiksa di bawah.
                </p>
                <div v-if="totalHalaman > 0" class="h-2 w-full overflow-hidden rounded-full bg-[#342418]/10">
                    <div
                        class="h-full rounded-full bg-[#e4632a] transition-all duration-300"
                        :style="{ width: `${Math.min(100, Math.round((selesaiDibacaCount / totalHalaman) * 100))}%` }"
                    ></div>
                </div>
            </section>

            <section v-if="unggahan.status === 'gagal' && unggahan.pesan_error" class="rounded-2xl border border-[#f04438]/30 bg-[#fef3f2] p-5 text-sm text-[#b42318]">
                <p class="font-semibold">Unggahan mengalami kendala</p>
                <p class="mt-1">{{ unggahan.pesan_error }}</p>
            </section>

            <div v-if="lembarList.length > 0" class="grid gap-6 lg:grid-cols-12">
                <!-- Daftar lembar (perlu_cek di paling atas) -->
                <aside class="pu-card p-5 space-y-3 lg:col-span-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-[#1c1714]">Daftar lembar</h2>
                        <span v-if="perluCekCount > 0" class="text-xs font-semibold text-[#c44e1e]">
                            {{ perluCekCount }} perlu dicek
                        </span>
                    </div>

                    <div class="space-y-2 max-h-[680px] overflow-y-auto pr-1">
                        <button
                            v-for="l in lembarList"
                            :key="l.id"
                            type="button"
                            @click="selectLembar(l)"
                            :class="[
                                'w-full rounded-xl border p-3 text-left transition',
                                selectedLembar?.id === l.id
                                    ? 'border-[#e4632a] bg-[#fff7f1] shadow-sm'
                                    : 'border-[#342418]/10 bg-white/80 hover:border-[#342418]/25',
                            ]"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-[#1c1714]">
                                    Halaman {{ l.halaman }}
                                </span>
                                <span :class="['pu-badge', lembarStatusMeta[l.status]?.badge || 'pu-badge-queued']">
                                    {{ lembarStatusMeta[l.status]?.label || l.status }}
                                </span>
                            </div>
                            <p class="mt-1 truncate text-xs text-[#5e564e]">
                                <span v-if="l.nama_siswa">{{ l.nama_siswa }} · </span>
                                Absen: {{ l.no_absen !== null ? String(l.no_absen).padStart(2, '0') : 'belum terbaca' }}
                            </p>
                            <p v-if="l.status === 'perlu_cek' && l.jumlah_masalah > 0" class="mt-1 text-xs font-medium text-[#c44e1e]">
                                {{ l.jumlah_masalah }} nomor perlu diperiksa
                            </p>
                        </button>
                    </div>
                </aside>

                <!-- Detail satu lembar: gambar debug di satu sisi, tabel & konfirmasi di sisi lain -->
                <section v-if="selectedLembar" class="lg:col-span-9 grid gap-6 xl:grid-cols-12">
                    <div class="pu-card p-5 space-y-3 xl:col-span-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-sm font-semibold text-[#1c1714]">
                                Gambar lembar (Halaman {{ selectedLembar.halaman }})
                            </h2>
                            <button
                                v-if="selectedLembar.debug_url"
                                type="button"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                                @click="showOriginalImage = !showOriginalImage"
                            >
                                {{ showOriginalImage ? 'Lihat tanda baca' : 'Lihat gambar asli' }}
                            </button>
                        </div>

                        <p v-if="selectedLembar.debug_url && !showOriginalImage" class="text-xs text-[#5e564e]">
                            Lingkaran hijau = terbaca jelas · Lingkaran merah = kosong, ganda, atau ragu.
                        </p>

                        <div class="overflow-hidden rounded-xl border border-[#342418]/10 bg-white">
                            <img
                                v-if="imageSrc"
                                :src="imageSrc"
                                :alt="`Lembar jawab halaman ${selectedLembar.halaman}`"
                                class="w-full h-auto block"
                            />
                            <div v-else class="p-8 text-center text-sm text-[#5e564e]">
                                Gambar belum tersedia.
                            </div>
                        </div>
                    </div>

                    <div class="pu-card p-5 space-y-4 xl:col-span-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#342418]/10 pb-3">
                            <div>
                                <h2 class="text-base font-semibold text-[#1c1714]">Periksa &amp; Konfirmasi</h2>
                                <p class="text-xs text-[#5e564e]">
                                    Skor sementara: {{ selectedLembar.skor_benar }}/{{ selectedLembar.skor_total }} (Nilai {{ selectedLembar.nilai }})
                                </p>
                            </div>
                            <span :class="['pu-badge', lembarStatusMeta[selectedLembar.status]?.badge || 'pu-badge-queued']">
                                {{ lembarStatusMeta[selectedLembar.status]?.label || selectedLembar.status }}
                            </span>
                        </div>

                        <div v-if="selectedLembar.status === 'gagal' && selectedLembar.pesan_error" class="rounded-xl border border-[#f04438]/30 bg-[#fef3f2] p-3.5 text-xs text-[#b42318]">
                            {{ selectedLembar.pesan_error }} Kamu tetap dapat mengisi jawaban secara manual di bawah lalu menekan Konfirmasi.
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label for="nama_siswa" class="pu-label">Nama siswa</label>
                                <input
                                    id="nama_siswa"
                                    v-model="formState.nama_siswa"
                                    type="text"
                                    class="pu-input"
                                    placeholder="Ketik nama siswa..."
                                />
                            </div>
                            <div>
                                <label for="no_absen" class="pu-label">No. absen</label>
                                <input
                                    id="no_absen"
                                    v-model="formState.no_absen"
                                    type="number"
                                    min="0"
                                    max="99"
                                    class="pu-input"
                                    placeholder="00-99"
                                />
                            </div>
                        </div>

                        <div class="max-h-[420px] overflow-y-auto rounded-xl border border-[#342418]/10">
                            <table class="w-full text-left text-sm">
                                <thead class="sticky top-0 border-b border-[#342418]/10 bg-[#fffcf9] text-xs font-semibold text-[#5e564e]">
                                    <tr>
                                        <th class="px-3 py-2.5 w-12">No</th>
                                        <th class="px-3 py-2.5">Terbaca</th>
                                        <th class="px-3 py-2.5">Jawaban final</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#342418]/10">
                                    <tr
                                        v-for="soal in soalMeta"
                                        :key="soal.nomor"
                                        :class="isRowBermasalah(soal.nomor) ? 'bg-[#fff4ed]' : 'bg-white/80'"
                                    >
                                        <td class="px-3 py-2 font-semibold text-[#1c1714]">{{ soal.nomor }}</td>
                                        <td class="px-3 py-2 text-xs">
                                            <span class="font-semibold text-[#1c1714]">{{ hurufTerbacaNomor(soal.nomor) }}</span>
                                            <span
                                                :class="[
                                                    'ml-1.5 rounded-full px-2 py-0.5 font-medium',
                                                    isRowBermasalah(soal.nomor)
                                                        ? 'bg-[#f04438]/12 text-[#b42318]'
                                                        : 'bg-[#12b76a]/12 text-[#067647]',
                                                ]"
                                            >
                                                {{ bacaStatusLabel[statusBacaNomor(soal.nomor)] || statusBacaNomor(soal.nomor) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="flex flex-wrap gap-1">
                                                <button
                                                    v-for="opsi in soal.opsi"
                                                    :key="opsi"
                                                    type="button"
                                                    @click="formState.jawaban[String(soal.nomor)] = opsi"
                                                    :class="[
                                                        'h-7 w-7 rounded-lg border text-xs font-semibold transition',
                                                        formState.jawaban[String(soal.nomor)] === opsi
                                                            ? 'border-[#e4632a] bg-[#e4632a] text-white'
                                                            : 'border-[#342418]/15 bg-white text-[#1c1714] hover:border-[#e4632a]/50',
                                                    ]"
                                                >
                                                    {{ opsi }}
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="formState.jawaban[String(soal.nomor)] = ''"
                                                    :class="[
                                                        'h-7 rounded-lg border px-2 text-xs font-medium transition',
                                                        !formState.jawaban[String(soal.nomor)]
                                                            ? 'border-[#342418]/40 bg-[#342418]/10 text-[#1c1714]'
                                                            : 'border-[#342418]/15 bg-white text-[#5e564e] hover:border-[#342418]/35',
                                                    ]"
                                                >
                                                    Kosong
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p v-if="saveMessage" class="text-xs font-semibold text-[#067647]">
                            {{ saveMessage }}
                        </p>

                        <button
                            type="button"
                            class="pu-btn pu-btn-primary w-full"
                            :disabled="saving || selectedLembar.status === 'diproses'"
                            @click="konfirmasiLembar"
                        >
                            {{ saving ? 'Menyimpan...' : 'Konfirmasi' }}
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
