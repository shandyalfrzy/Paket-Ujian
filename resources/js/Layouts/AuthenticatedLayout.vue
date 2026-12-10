<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const sidebarOpen = ref(false);

const tutorialDoneKey = computed(() => `paketujian_tutorial_done_${user.value.id || 'guest'}`);
const tutorialStepKey = computed(() => `paketujian_tutorial_step_${user.value.id || 'guest'}`);
const tutorialActive = ref(false);
const tutorialStep = ref(0);
const targetRect = ref({ top: 0, left: 0, width: 0, height: 0 });

const tutorialSteps = [
    {
        target: 'nav-create',
        scope: 'sidebar',
        routeName: null,
        title: 'Langkah 1: Buka Buat Paket Ujian',
        description: 'Klik menu Buat Paket Ujian yang disorot di sidebar (atau klik Lanjut) untuk melihat tempat mengunggah PDF bank soal.',
        actionLabel: 'Lanjut',
    },
    {
        target: 'upload-dropzone',
        scope: 'workspace',
        routeName: 'packages.create',
        title: 'Langkah 2: Tempat Mengunggah PDF',
        description: 'Seret atau klik area ini untuk memilih file PDF bank soal pilihan ganda (maks. 50 soal, teks terbaca, bukan hasil scan).',
        actionLabel: 'Lanjut',
    },
    {
        target: 'version-config',
        scope: 'workspace',
        routeName: 'packages.create',
        title: 'Langkah 3: Atur Judul & Jumlah Versi',
        description: 'Isi judul paket dan pilih jumlah versi ujian yang ingin dibuat (2 versi: A & B, atau 3 versi: A, B, & C), lalu kirim.',
        actionLabel: 'Lanjut',
    },
    {
        target: 'history-filters',
        scope: 'workspace',
        routeName: 'packages.index',
        title: 'Langkah 4: Pantau di Riwayat Paket',
        description: 'Semua paket yang diunggah muncul di Riwayat Paket. Kamu dapat mencari, memfilter status, dan membuka halaman tinjauan soal.',
        actionLabel: 'Lanjut',
    },
    {
        target: 'nav-profile',
        scope: 'sidebar',
        routeName: null,
        title: 'Langkah 5: Profil & Pengaturan',
        description: 'Perbarui nama, email, dan kata sandi akun kapan saja di sini. Klik Selesai untuk mulai menggunakan PaketUjian.',
        actionLabel: 'Selesai',
    },
];

const currentStep = computed(() => tutorialSteps[tutorialStep.value] || tutorialSteps[0]);
const isSidebarStep = computed(() => tutorialActive.value && currentStep.value.scope === 'sidebar');

const cardPosition = computed(() => {
    const rect = targetRect.value;
    if (typeof window === 'undefined' || !rect.width) {
        return { top: '50%', left: '50%', transform: 'translate(-50%, -50%)' };
    }
    const isDesktop = window.innerWidth >= 1024;
    if (currentStep.value.scope === 'sidebar' && isDesktop) {
        const top = Math.min(Math.max(16, rect.top - 12), window.innerHeight - 240);
        const left = Math.min(rect.left + rect.width + 20, window.innerWidth - 390);
        return { top: `${top}px`, left: `${left}px` };
    }
    const spaceBelow = window.innerHeight - (rect.top + rect.height);
    const top = spaceBelow > 220
        ? rect.top + rect.height + 16
        : Math.max(16, rect.top - 210);
    const left = isDesktop
        ? Math.min(Math.max(290, rect.left), window.innerWidth - 390)
        : 16;
    return { top: `${top}px`, left: `${left}px` };
});

function clearActiveHighlight() {
    document.querySelectorAll('.pu-tutorial-target-active').forEach((el) => {
        el.classList.remove('pu-tutorial-target-active');
    });
}

async function syncTutorialTarget() {
    if (!tutorialActive.value) {
        clearActiveHighlight();
        return;
    }

    const step = currentStep.value;
    if (step.routeName && !route().current(step.routeName)) {
        router.visit(route(step.routeName), { preserveScroll: false });
        return;
    }

    if (typeof window !== 'undefined' && window.innerWidth < 1024) {
        sidebarOpen.value = step.scope === 'sidebar';
    }

    await nextTick();
    setTimeout(() => {
        clearActiveHighlight();
        const el = document.querySelector(`[data-tutorial="${step.target}"]`);
        if (el) {
            el.classList.add('pu-tutorial-target-active');
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => {
                const rect = el.getBoundingClientRect();
                targetRect.value = {
                    top: rect.top,
                    left: rect.left,
                    width: rect.width,
                    height: rect.height,
                };
            }, 120);
        }
    }, 80);
}

function startTutorial() {
    tutorialStep.value = 0;
    tutorialActive.value = true;
    try {
        sessionStorage.setItem(tutorialStepKey.value, '0');
    } catch {
        // Ignore storage errors
    }
    syncTutorialTarget();
}

function advanceTutorial() {
    if (tutorialStep.value < tutorialSteps.length - 1) {
        const nextIndex = tutorialStep.value + 1;
        tutorialStep.value = nextIndex;
        try {
            sessionStorage.setItem(tutorialStepKey.value, String(nextIndex));
        } catch {
            // Ignore storage errors
        }
        const nextStep = tutorialSteps[nextIndex];
        if (nextStep.routeName && !route().current(nextStep.routeName)) {
            router.visit(route(nextStep.routeName));
        } else {
            syncTutorialTarget();
        }
    } else {
        completeTutorial();
    }
}

function completeTutorial() {
    tutorialActive.value = false;
    sidebarOpen.value = false;
    clearActiveHighlight();
    try {
        localStorage.setItem(tutorialDoneKey.value, '1');
        sessionStorage.removeItem(tutorialStepKey.value);
    } catch {
        // Ignore storage errors
    }
    if (!route().current('dashboard')) {
        router.visit(route('dashboard'));
    }
}

function onTargetClick(targetKey, event) {
    if (!tutorialActive.value) return;
    event.preventDefault();
    if (currentStep.value.target === targetKey) {
        advanceTutorial();
    }
}

function onResize() {
    if (tutorialActive.value) syncTutorialTarget();
}

onMounted(() => {
    window.addEventListener('resize', onResize);
    try {
        const savedStep = sessionStorage.getItem(tutorialStepKey.value);
        if (savedStep !== null) {
            tutorialStep.value = Math.min(Math.max(0, Number(savedStep) || 0), tutorialSteps.length - 1);
            tutorialActive.value = true;
            syncTutorialTarget();
        } else if (!localStorage.getItem(tutorialDoneKey.value)) {
            startTutorial();
        }
    } catch {
        // Ignore storage errors
    }
});

onUnmounted(() => {
    window.removeEventListener('resize', onResize);
    clearActiveHighlight();
});

watch(tutorialStep, () => {
    if (tutorialActive.value) syncTutorialTarget();
});

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="pu-shell pu-layout">
        <div
            v-if="sidebarOpen && !tutorialActive"
            class="pu-sidebar-backdrop"
            @click="sidebarOpen = false"
        ></div>

        <aside
            :class="[
                'pu-sidebar',
                {
                    'is-open': sidebarOpen,
                    'is-tutorial-sidebar': isSidebarStep,
                },
            ]"
            aria-label="Navigasi samping"
        >
            <div class="pu-sidebar-head">
                <Link :href="route('dashboard')" class="pu-brand" aria-label="PaketUjian, ke dashboard">
                    <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" />
                </Link>
                <button
                    type="button"
                    class="pu-mobile-toggle"
                    aria-label="Tutup navigasi"
                    @click="sidebarOpen = false"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <nav class="pu-sidebar-nav" aria-label="Menu utama">
                <Link
                    :href="route('dashboard')"
                    data-tutorial="nav-dashboard"
                    :class="['pu-side-link', { 'is-active': route().current('dashboard') }]"
                    @click="onTargetClick('nav-dashboard', $event); sidebarOpen = false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3.5" y="3.5" width="7" height="7" rx="1.8" />
                        <rect x="13.5" y="3.5" width="7" height="7" rx="1.8" />
                        <rect x="3.5" y="13.5" width="7" height="7" rx="1.8" />
                        <rect x="13.5" y="13.5" width="7" height="7" rx="1.8" />
                    </svg>
                    <span>Dashboard</span>
                </Link>

                <Link
                    :href="route('packages.create')"
                    data-tutorial="nav-create"
                    :class="['pu-side-link', { 'is-active': route().current('packages.create') }]"
                    @click="onTargetClick('nav-create', $event); sidebarOpen = false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" stroke-linecap="round" />
                    </svg>
                    <span>Buat Paket Ujian</span>
                </Link>

                <Link
                    :href="route('packages.index')"
                    data-tutorial="nav-history"
                    :class="['pu-side-link', { 'is-active': route().current('packages.index') || route().current('packages.show') || route().current('packages.review') }]"
                    @click="onTargetClick('nav-history', $event); sidebarOpen = false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke-linejoin="round" />
                        <path d="M14 4v5h5M9 14h6M9 17h4" stroke-linecap="round" />
                    </svg>
                    <span>Riwayat Paket</span>
                </Link>

                <Link
                    :href="route('koreksi.index')"
                    data-tutorial="nav-koreksi"
                    :class="['pu-side-link', { 'is-active': route().current('koreksi.*') }]"
                    @click="onTargetClick('nav-koreksi', $event); sidebarOpen = false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="5" y="4" width="14" height="16.5" rx="2.2" stroke-linejoin="round" />
                        <path d="M9 4.5h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v.5a1 1 0 0 0 1 1Z" stroke-linejoin="round" />
                        <path d="m8.75 12.25 2.15 2.15 4.35-4.4" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>Koreksi</span>
                </Link>

                <Link
                    :href="route('profile.edit')"
                    data-tutorial="nav-profile"
                    :class="['pu-side-link', { 'is-active': route().current('profile.edit') }]"
                    @click="onTargetClick('nav-profile', $event); sidebarOpen = false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="8.5" r="3.2" />
                        <path d="M5.5 19.5c.8-3.2 3-4.8 6.5-4.8s5.7 1.6 6.5 4.8" stroke-linecap="round" />
                    </svg>
                    <span>Profil & Pengaturan</span>
                </Link>
            </nav>

            <div class="pu-sidebar-foot">
                <button type="button" class="pu-tutorial-replay" @click="startTutorial">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M9.75 9.5a2.25 2.25 0 1 1 3.3 2c-.75.45-1.05.9-1.05 1.75m0 3h.01" stroke-linecap="round" />
                    </svg>
                    <span>Panduan singkat</span>
                </button>

                <div class="pu-user-card">
                    <span class="pu-user-avatar" aria-hidden="true">
                        {{ (user.name || 'U').charAt(0).toUpperCase() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-[#1c1714]">{{ user.name }}</p>
                        <p class="truncate text-xs text-[#5e564e]">{{ user.email }}</p>
                    </div>
                </div>

                <button
                    type="button"
                    class="pu-btn pu-btn-secondary pu-btn-sm w-full"
                    @click="logout"
                >
                    Keluar
                </button>
            </div>
        </aside>

        <div class="pu-workspace">
            <header class="pu-mobile-bar">
                <Link :href="route('dashboard')" class="pu-brand" aria-label="PaketUjian, ke dashboard">
                    <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" />
                </Link>
                <button
                    class="pu-mobile-toggle"
                    type="button"
                    @click="sidebarOpen = true"
                    :aria-expanded="sidebarOpen"
                    aria-label="Buka navigasi"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                    </svg>
                </button>
            </header>

            <header v-if="$slots.header" class="pu-page-head">
                <div class="pu-container">
                    <slot name="header" />
                </div>
            </header>

            <main class="pu-main flex-1">
                <slot />
            </main>

            <footer class="pu-footer">
                <span>© {{ new Date().getFullYear() }} PaketUjian</span>
                <span>Asisten penyusunan variasi paket ujian dari bank soal PDF.</span>
            </footer>
        </div>

        <template v-if="tutorialActive">
            <div class="pu-tutorial-blocker" aria-hidden="true"></div>
            <div
                class="pu-tutorial-card"
                role="dialog"
                aria-modal="true"
                :aria-label="currentStep.title"
                :style="cardPosition"
            >
                <p class="text-xs font-semibold text-[#c44e1e]">
                    Panduan {{ tutorialStep + 1 }} dari {{ tutorialSteps.length }}
                </p>
                <h2 class="mt-1.5 text-base font-semibold text-[#1c1714]">{{ currentStep.title }}</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-[#5e564e]">{{ currentStep.description }}</p>
                <div class="mt-4 flex items-center justify-end">
                    <button
                        type="button"
                        class="pu-btn pu-btn-primary pu-btn-sm shrink-0"
                        @click="advanceTutorial"
                    >
                        {{ currentStep.actionLabel }}
                    </button>
                </div>
            </div>
        </template>
    </div>
</template>
