<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const firstName = computed(() => (page.props.auth.user.name || 'Pengguna').trim().split(' ')[0]);
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout>
        <template #header>
            <div class="page-heading-copy">
                <p class="page-eyebrow">Ruang kerja</p>
                <h1>Dashboard</h1>
                <p>Semua yang kamu butuhkan untuk mulai menyiapkan paket ujian.</p>
            </div>
        </template>

        <div class="app-content-width dashboard-content">
            <section class="welcome-panel glass-panel">
                <div class="welcome-copy">
                    <span class="welcome-label">Selamat datang kembali</span>
                    <h2>Halo, {{ firstName }}.</h2>
                    <p>Ruang kerja PaketUjian siap membantumu menyiapkan variasi soal yang lebih terstruktur.</p>
                    <div class="welcome-note"><span class="welcome-note-icon" aria-hidden="true"></span><span>Mulai dari bank soal yang sudah kamu miliki.</span></div>
                </div>
                <div class="welcome-art" aria-hidden="true">
                    <div class="art-sheet art-sheet-back"></div>
                    <div class="art-sheet art-sheet-front"><span class="art-sheet-line long"></span><span class="art-sheet-line"></span><span class="art-sheet-line short"></span><span class="art-sheet-check" aria-hidden="true"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="m4 10 4 4 8-8" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                    <div class="art-orbit"></div>
                    
                </div>
            </section>

            <section class="dashboard-section">
                <div class="section-heading"><div><h2>Mulai bekerja</h2><p>Area utama untuk aktivitas PaketUjian.</p></div></div>
                <div class="workspace-card glass-panel">
                    <div class="workspace-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke-linejoin="round"/><path d="M14 4v5h5M9 14h6M9 17h6" stroke-linecap="round"/></svg></div>
                    <div class="workspace-copy"><h3>Bank soal dan paket ujian</h3><p>Area pembuatan paket ujian akan tersedia di sini setelah alur pemrosesan bank soal diaktifkan.</p></div>
                    <span class="workspace-status">Dalam pengembangan</span>
                </div>
            </section>

            <section class="dashboard-bottom glass-panel">
                <div><span class="bottom-kicker">Akun kamu</span><h2>Atur informasi profil</h2><p>Pastikan informasi akun dan keamanan tetap terkelola.</p></div>
                <Link :href="route('profile.edit')" class="premium-button premium-button-secondary">Pengaturan profil</Link>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
