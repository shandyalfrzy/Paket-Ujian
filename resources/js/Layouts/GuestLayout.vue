<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="guest-shell">
        <div class="guest-orb guest-orb-a" aria-hidden="true"></div>
        <div class="guest-orb guest-orb-b" aria-hidden="true"></div>
        <header class="guest-topbar">
            <Link href="/" class="app-brand">
                <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" class="app-brand-image" />
            </Link>
            <Link href="/" class="guest-back-link">Kembali ke beranda</Link>
        </header>
        <main class="guest-main">
            <section class="guest-intro">
                <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" class="guest-logo-large" />
                <p class="guest-kicker">Ruang kerja PaketUjian</p>
                <h1>Persiapkan evaluasi dengan <span>lebih terarah.</span></h1>
                <p class="guest-description">Kelola akun dan lanjutkan perjalanan menyusun paket ujian dalam satu ruang kerja.</p>
            </section>
            <section class="guest-card"><slot /></section>
        </main>
        <footer class="guest-footer">© {{ new Date().getFullYear() }} PaketUjian. Semua hak dilindungi.</footer>
    </div>
</template>
