<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="pu-guest-shell">
        <header class="pu-guest-topbar">
            <Link href="/" class="pu-brand" aria-label="PaketUjian, kembali ke beranda">
                <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" />
            </Link>
            <Link href="/" class="pu-guest-back">Kembali ke beranda</Link>
        </header>

        <main class="pu-guest-main">
            <section class="pu-guest-intro">
                <h1>Persiapkan variasi ujian dengan <em>lebih terarah.</em></h1>
                <p>
                    Masuk ke ruang kerja PaketUjian untuk mengunggah bank soal PDF, memantau penyusunan, dan meninjau setiap paket ujian.
                </p>
            </section>

            <section class="pu-guest-card">
                <slot />
            </section>
        </main>

        <footer class="pu-guest-footer">
            © {{ new Date().getFullYear() }} PaketUjian
        </footer>
    </div>
</template>
