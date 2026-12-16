<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    examPackage: {
        type: Object,
        required: true,
    },
    questions: {
        type: Array,
        default: () => [],
    },
});

const packageLabels = computed(() => {
    return props.examPackage.version_count === 3 ? ['A', 'B', 'C'] : ['A', 'B'];
});

const selectedLabel = ref('A');
const selectedQuestionIndex = ref(0);
const savingId = ref(null);
const optimisticRegeneratingIds = ref([]);
const assembling = ref(false);
const approvingAll = ref(false);

const approvedCount = computed(() => {
    return props.questions.filter((q) => q.review_status === 'approved').length;
});

const selectedApprovedCount = computed(() => {
    return filteredQuestions.value.filter((q) => q.review_status === 'approved').length;
});

const hasUnapprovedQuestions = computed(() => {
    return props.questions.some(
        (q) => q.review_status !== 'approved' && q.verification_status !== 'failed',
    );
});

function prevQuestion() {
    if (selectedQuestionIndex.value > 0) {
        selectedQuestionIndex.value -= 1;
    }
}

function nextQuestion() {
    if (selectedQuestionIndex.value < filteredQuestions.value.length - 1) {
        selectedQuestionIndex.value += 1;
    }
}

function approveAllQuestions() {
    approvingAll.value = true;
    router.post(
        route('packages.questions.approve-all', props.examPackage.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => { approvingAll.value = false; },
        },
    );
}

function assemblePackages() {
    assembling.value = true;
    router.post(
        route('packages.assemble', props.examPackage.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => { assembling.value = false; },
        },
    );
}

function isQuestionRegenerating(question) {
    if (!question) {
        return false;
    }

    if (optimisticRegeneratingIds.value.includes(question.id)) {
        return true;
    }

    return (
        (question.review_status === 'rejected' && !question.already_regenerated) ||
        ['dibuat', 'diverifikasi', 'perlu_perbaikan'].includes(question.status)
    );
}

const hasPendingRegeneration = computed(() => {
    return props.questions.some((q) => isQuestionRegenerating(q));
});

let pollTimer = null;

onMounted(() => {
    pollTimer = setInterval(() => {
        if (hasPendingRegeneration.value) {
            router.reload({
                only: ['questions'],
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

const filteredQuestions = computed(() => {
    return props.questions.filter((q) => q.package_label === selectedLabel.value);
});

const currentQuestion = computed(() => {
    return filteredQuestions.value[selectedQuestionIndex.value] || null;
});

function selectLabel(label) {
    selectedLabel.value = label;
    selectedQuestionIndex.value = 0;
}

function updateReview(question, status) {
    savingId.value = question.id;
    const willRegenerate = status === 'rejected' && !question.already_regenerated;
    if (willRegenerate && !optimisticRegeneratingIds.value.includes(question.id)) {
        optimisticRegeneratingIds.value = [...optimisticRegeneratingIds.value, question.id];
    }

    router.patch(
        route('packages.questions.review', { package: props.examPackage.id, question: question.id }),
        { review_status: status },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                optimisticRegeneratingIds.value = optimisticRegeneratingIds.value.filter(
                    (id) => id !== question.id,
                );
            },
            onError: () => {
                optimisticRegeneratingIds.value = optimisticRegeneratingIds.value.filter(
                    (id) => id !== question.id,
                );
            },
            onFinish: () => {
                savingId.value = null;
            },
        },
    );
}

const reviewStatusLabel = {
    pending: 'Belum ditinjau',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};
</script>

<template>
    <Head :title="`Tinjau: ${examPackage.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="pu-page-head-row">
                <div>
                    <h1>Tinjau Paket: {{ examPackage.title }}</h1>
                    <p>Periksa setiap soal varian, opsi jawaban, dan kunci sebelum paket dirakit.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="examPackage.status === 'completed'"
                        :href="route('koreksi.create', { bank_soal_id: examPackage.id, kode: selectedLabel })"
                        class="pu-btn pu-btn-primary pu-btn-sm"
                    >
                        Koreksi
                    </Link>
                    <Link :href="route('packages.show', examPackage.id)" class="pu-btn pu-btn-secondary pu-btn-sm">
                        Status proses
                    </Link>
                    <Link :href="route('packages.index')" class="pu-btn pu-btn-secondary pu-btn-sm">
                        Riwayat paket
                    </Link>
                </div>
            </div>
        </template>

        <div class="pu-container space-y-6">
            <div class="pu-glass flex flex-wrap items-center justify-between gap-4 p-3 sm:px-5">
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Pilih versi paket">
                    <button
                        v-for="label in packageLabels"
                        :key="label"
                        type="button"
                        role="tab"
                        :aria-selected="selectedLabel === label"
                        @click="selectLabel(label)"
                        :class="[
                            'pu-btn pu-btn-sm',
                            selectedLabel === label ? 'pu-btn-primary' : 'pu-btn-secondary'
                        ]"
                    >
                        Paket {{ label }}
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <p class="text-sm text-[#5e564e]">
                        {{ filteredQuestions.length }} soal pada Paket {{ selectedLabel }}
                    </p>
                    <button
                        v-if="props.questions.length > 0"
                        type="button"
                        class="pu-btn pu-btn-primary pu-btn-sm"
                        :disabled="approvingAll || !hasUnapprovedQuestions"
                        @click="approveAllQuestions"
                    >
                        {{ approvingAll ? 'Menyetujui...' : (hasUnapprovedQuestions ? 'Setujui semua soal' : 'Semua soal disetujui') }}
                    </button>
                </div>
            </div>

            <section v-if="filteredQuestions.length === 0" class="pu-card p-10 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#e4632a]/10 text-[#c44e1e]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M9 12h6M9 16h6M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-semibold text-[#1c1714]">Belum ada soal varian untuk Paket {{ selectedLabel }}</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-[#5e564e]">
                    Soal varian akan muncul di sini setelah proses ekstraksi, penyusunan, dan verifikasi di backend selesai dijalankan.
                </p>
                <div class="mt-5">
                    <Link :href="route('packages.show', examPackage.id)" class="pu-btn pu-btn-secondary pu-btn-sm">
                        Kembali ke status proses
                    </Link>
                </div>
            </section>

            <div v-else class="grid gap-6 lg:grid-cols-12">
                <aside class="pu-card p-5 lg:col-span-4">
                    <h2 class="text-sm font-semibold text-[#1c1714]">Navigasi nomor soal</h2>
                    <div class="mt-3 grid grid-cols-5 gap-2">
                        <button
                            v-for="(q, idx) in filteredQuestions"
                            :key="q.id"
                            type="button"
                            @click="selectedQuestionIndex = idx"
                            :class="[
                                'flex h-10 items-center justify-center rounded-xl border text-sm font-semibold transition',
                                isQuestionRegenerating(q) ? 'pu-ai-nav-pulse' : '',
                                selectedQuestionIndex === idx
                                    ? 'border-[#e4632a] bg-[#e4632a] text-white shadow-sm'
                                    : q.review_status === 'approved'
                                        ? 'border-[#12b76a]/30 bg-[#12b76a]/10 text-[#067647]'
                                        : q.review_status === 'rejected'
                                            ? 'border-[#f04438]/30 bg-[#f04438]/10 text-[#b42318]'
                                            : 'border-[#342418]/10 bg-white text-[#1c1714] hover:border-[#e4632a]/40'
                            ]"
                        >
                            {{ q.question_number }}
                        </button>
                    </div>
                </aside>

                <section
                    v-if="currentQuestion"
                    :class="[
                        'pu-card p-6 sm:p-7 space-y-6 lg:col-span-8 transition-all',
                        isQuestionRegenerating(currentQuestion) ? 'pu-ai-regenerating' : ''
                    ]"
                >
                    <div
                        v-if="isQuestionRegenerating(currentQuestion)"
                        class="flex items-center gap-3 rounded-2xl border border-[#e4632a]/25 bg-gradient-to-r from-[#e4632a]/10 via-[#fb923c]/10 to-[#a855f7]/10 px-4 py-3 text-sm font-medium text-[#9a3412]"
                    >
                        <svg class="h-5 w-5 shrink-0 animate-spin text-[#e4632a]" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
                        </svg>
                        <span>AI sedang meregenerasi dan memverifikasi ulang soal ini. Tampilan akan diperbarui otomatis...</span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#342418]/10 pb-4">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1c1714]">
                                Soal Nomor {{ currentQuestion.question_number }} — Paket {{ currentQuestion.package_label }}
                            </h2>
                            <p v-if="currentQuestion.topic || currentQuestion.cognitive_level" class="mt-1 text-xs text-[#5e564e]">
                                <span v-if="currentQuestion.topic">Materi: {{ currentQuestion.topic }}</span>
                                <span v-if="currentQuestion.topic && currentQuestion.cognitive_level"> — </span>
                                <span v-if="currentQuestion.cognitive_level">Level: {{ currentQuestion.cognitive_level }}</span>
                            </p>
                        </div>
                        <span :class="['pu-badge', `pu-badge-${currentQuestion.review_status}`]">
                            {{ reviewStatusLabel[currentQuestion.review_status] || currentQuestion.review_status }}
                        </span>
                    </div>

                    <div class="rounded-2xl border border-[#342418]/10 bg-white/70 p-4">
                        <p class="text-xs font-semibold text-[#5e564e]">Soal sumber</p>
                        <p class="mt-1.5 text-sm leading-relaxed text-[#1c1714]">{{ currentQuestion.source_stem }}</p>
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs font-semibold text-[#c44e1e]">Soal varian</p>
                        <p class="text-base leading-relaxed text-[#1c1714]">{{ currentQuestion.variant_stem }}</p>

                        <ul class="space-y-2 pt-2">
                            <li
                                v-for="(optText, optKey) in currentQuestion.options"
                                :key="optKey"
                                :class="[
                                    'flex items-start gap-3 rounded-xl border p-3 text-sm',
                                    optKey === currentQuestion.answer_key
                                        ? 'border-[#12b76a]/35 bg-[#12b76a]/10 text-[#067647] font-medium'
                                        : 'border-[#342418]/10 bg-white/80 text-[#1c1714]'
                                ]"
                            >
                                <span class="font-semibold">{{ optKey }}.</span>
                                <span>{{ optText }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#342418]/10 pt-5">
                        <p class="text-sm text-[#5e564e]">
                            Kunci jawaban: <strong class="text-[#1c1714]">{{ currentQuestion.answer_key }}</strong>
                        </p>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                                :disabled="selectedQuestionIndex <= 0"
                                @click="prevQuestion"
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                                :disabled="selectedQuestionIndex >= filteredQuestions.length - 1"
                                @click="nextQuestion"
                            >
                                Berikutnya
                            </button>
                            <button
                                type="button"
                                class="pu-btn pu-btn-danger pu-btn-sm"
                                :disabled="savingId === currentQuestion.id || isQuestionRegenerating(currentQuestion)"
                                @click="updateReview(currentQuestion, 'rejected')"
                            >
                                Tolak soal
                            </button>
                            <button
                                type="button"
                                class="pu-btn pu-btn-primary pu-btn-sm"
                                :disabled="savingId === currentQuestion.id || isQuestionRegenerating(currentQuestion)"
                                @click="updateReview(currentQuestion, 'approved')"
                            >
                                Setujui soal
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <section v-if="filteredQuestions.length > 0" class="pu-card p-6 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#342418]/10 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">
                            Rakit &amp; Unduh Paket {{ selectedLabel }}
                        </h2>
                        <p class="mt-0.5 text-sm text-[#5e564e]">
                            {{ selectedApprovedCount }} dari {{ filteredQuestions.length }} soal pada Paket {{ selectedLabel }} disetujui (total {{ approvedCount }} soal disetujui di semua paket).
                        </p>
                    </div>
                    <button
                        type="button"
                        class="pu-btn pu-btn-primary pu-btn-sm"
                        :disabled="assembling || approvedCount === 0"
                        @click="assemblePackages"
                    >
                        {{ assembling ? 'Merakit paket...' : (examPackage.status === 'completed' ? 'Rakit ulang paket' : 'Rakit & Selesaikan Paket') }}
                    </button>
                </div>

                <div v-if="selectedApprovedCount === 0" class="mt-4 text-sm text-[#5e564e]">
                    Setujui minimal 1 soal pada Paket {{ selectedLabel }} untuk mengunduh soal, kunci jawaban, dan lembar jawab.
                </div>

                <div v-else class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-[#342418]/10 bg-white/75 p-4 space-y-3">
                        <p class="text-sm font-semibold text-[#1c1714]">Naskah Soal (Paket {{ selectedLabel }})</p>
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="route('packages.export', { package: examPackage.id, paketKode: selectedLabel, type: 'soal', format: 'pdf' })"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                            >
                                Unduh PDF
                            </a>
                            <a
                                :href="route('packages.export', { package: examPackage.id, paketKode: selectedLabel, type: 'soal', format: 'docx' })"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                            >
                                Unduh Word
                            </a>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#342418]/10 bg-white/75 p-4 space-y-3">
                        <p class="text-sm font-semibold text-[#1c1714]">Kunci Jawaban (Paket {{ selectedLabel }})</p>
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="route('packages.export', { package: examPackage.id, paketKode: selectedLabel, type: 'kunci', format: 'pdf' })"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                            >
                                Unduh PDF
                            </a>
                            <a
                                :href="route('packages.export', { package: examPackage.id, paketKode: selectedLabel, type: 'kunci', format: 'docx' })"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                            >
                                Unduh Word
                            </a>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#342418]/10 bg-white/75 p-4 space-y-3">
                        <p class="text-sm font-semibold text-[#1c1714]">Lembar Jawab (Paket {{ selectedLabel }})</p>
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="route('packages.export', { package: examPackage.id, paketKode: selectedLabel, type: 'lembar_jawab', format: 'pdf' })"
                                class="pu-btn pu-btn-secondary pu-btn-sm"
                            >
                                Unduh PDF
                            </a>
                        </div>
                        <p class="text-xs text-[#5e564e]">Tersedia dalam PDF agar bisa dikoreksi otomatis.</p>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
