<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const menuOpen = ref(false);
const activeFaq = ref(0);
const primaryHref = computed(() => props.canRegister ? route('register') : (props.canLogin ? route('login') : '#cara-kerja'));
const primaryLabel = computed(() => props.canRegister ? 'Mulai Buat Paket' : 'Mulai Sekarang');

const features = [
    { icon: '✦', title: 'AI Multi-Agent', text: 'Beberapa agen AI bekerja bersama untuk menganalisis, menyusun, dan memeriksa soal.' },
    { icon: '◎', title: 'Verifikasi independen', text: 'Setiap soal hasil generasi diperiksa kembali agar kunci dan pertanyaannya tetap masuk akal.' },
    { icon: '↗', title: 'Tingkat kesulitan setara', text: 'Paket baru mempertahankan materi, kompetensi, dan level kognitif dari bank soal sumber.' },
    { icon: '▤', title: 'Siap ditinjau & dicetak', text: 'Tinjau hasilnya, pilih soal yang sesuai, lalu unduh paket dan kunci jawaban.' },
];

const steps = [
    { number: '01', title: 'Unggah bank soal', text: 'Masukkan PDF berisi soal pilihan ganda sebagai sumber pembuatan paket.' },
    { number: '02', title: 'AI menganalisis', text: 'Materi, kompetensi, dan tingkat kognitif dipetakan sebelum soal dikembangkan.' },
    { number: '03', title: 'Buat beberapa versi', text: 'Paket soal baru disusun dengan konteks dan bentuk pertanyaan yang bervariasi.' },
    { number: '04', title: 'Tinjau & unduh', text: 'Periksa hasil, setujui soal yang sesuai, kemudian unduh dokumennya.' },
];

const faqs = [
    { question: 'Apa itu PaketUjian?', answer: 'PaketUjian membantu guru membuat beberapa versi paket ujian dari satu bank soal PDF dengan bantuan AI.' },
    { question: 'File seperti apa yang bisa diunggah?', answer: 'Pada versi awal, PaketUjian ditujukan untuk PDF berbasis teks. PDF hasil scan atau gambar belum didukung.' },
    { question: 'Apakah tingkat kesulitan setiap paket akan sama?', answer: 'Sistem dirancang untuk mempertahankan materi, kompetensi, level kognitif, dan tingkat kesulitan dari soal sumber.' },
    { question: 'Apakah hasil soal langsung digunakan?', answer: 'Tidak harus. Guru tetap dapat meninjau setiap variasi soal dan menyetujui atau menolaknya sebelum mengunduh paket.' },
];
</script>

<template>
    <Head title="PaketUjian — Satu Bank Soal, Berbagai Paket Ujian" />
    <div class="min-h-screen overflow-hidden bg-white text-[#171717]">
        <!-- Navigation -->
        <header class="relative z-30 mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-10">
            <a href="#beranda" class="flex items-center gap-2.5" aria-label="PaketUjian beranda">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#f26a35] text-lg font-black text-white shadow-sm">P</span>
                <span class="text-lg font-bold tracking-tight">Paket<span class="text-[#f26a35]">Ujian</span></span>
            </a>
            <nav class="hidden items-center gap-8 text-sm font-medium text-[#737373] md:flex">
                <a href="#beranda" class="transition hover:text-[#171717]">Beranda</a>
                <a href="#fitur" class="transition hover:text-[#171717]">Fitur</a>
                <a href="#cara-kerja" class="transition hover:text-[#171717]">Cara Kerja</a>
                <a href="#faq" class="transition hover:text-[#171717]">FAQ</a>
            </nav>
            <div class="hidden items-center gap-3 md:flex">
                <Link v-if="canLogin" :href="route('login')" class="rounded-full px-5 py-2.5 text-sm font-semibold transition hover:bg-neutral-100">Masuk</Link>
                <Link :href="primaryHref" class="rounded-full bg-[#171717] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#333]">{{ primaryLabel }} <span class="ml-1">↗</span></Link>
            </div>
            <button class="rounded-xl border border-neutral-200 p-2 md:hidden" aria-label="Buka navigasi" @click="menuOpen = !menuOpen">
                <svg v-if="!menuOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
            <div v-if="menuOpen" class="absolute left-4 right-4 top-[72px] rounded-2xl border border-neutral-200 bg-white p-4 shadow-xl md:hidden">
                <div class="flex flex-col gap-1 text-sm font-medium">
                    <a href="#beranda" class="rounded-lg px-3 py-2.5" @click="menuOpen = false">Beranda</a>
                    <a href="#fitur" class="rounded-lg px-3 py-2.5" @click="menuOpen = false">Fitur</a>
                    <a href="#cara-kerja" class="rounded-lg px-3 py-2.5" @click="menuOpen = false">Cara Kerja</a>
                    <a href="#faq" class="rounded-lg px-3 py-2.5" @click="menuOpen = false">FAQ</a>
                    <Link v-if="canLogin" :href="route('login')" class="rounded-lg px-3 py-2.5">Masuk</Link>
                    <Link :href="primaryHref" class="mt-2 rounded-full bg-[#171717] px-4 py-3 text-center text-white">{{ primaryLabel }} ↗</Link>
                </div>
            </div>
        </header>

        <main>
            <!-- Hero -->
            <section id="beranda" class="relative mx-auto max-w-7xl px-5 pb-16 pt-14 text-center sm:px-8 sm:pt-20 lg:px-10 lg:pb-24">
                <div class="pointer-events-none absolute left-1/2 top-40 -z-0 h-[420px] w-[min(850px,95vw)] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse_at_center,rgba(242,106,53,0.10),rgba(255,255,255,0)_68%)]"></div>
                <div class="relative z-10 mx-auto max-w-4xl">
                    <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#f5d5c8] bg-[#fff8f4] px-4 py-2 text-xs font-semibold tracking-wide text-[#d65a2b]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#f26a35]"></span> ASISTEN PENYUSUNAN PAKET UJIAN BERBASIS AI
                    </div>
                    <h1 class="text-4xl font-semibold leading-[1.12] tracking-[-0.045em] sm:text-6xl lg:text-[72px]">Satu Bank Soal,<br /><span class="text-[#f26a35]">Berbagai Paket Ujian.</span></h1>
                    <p class="mx-auto mt-6 max-w-2xl text-base leading-7 text-[#777] sm:text-lg sm:leading-8">Buat beberapa versi ujian dengan bantuan AI. Lebih praktis, terstruktur, dan tetap menjaga kesetaraan materi serta tingkat kesulitan.</p>
                    <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <Link :href="primaryHref" class="inline-flex items-center justify-center gap-3 rounded-full bg-[#171717] px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-black/10 transition hover:-translate-y-1 hover:bg-[#333]">{{ primaryLabel }} <span class="text-lg">↗</span></Link>
                        <a href="#cara-kerja" class="inline-flex items-center gap-2 rounded-full border border-neutral-200 bg-white px-7 py-3.5 text-sm font-semibold transition hover:border-neutral-400">Lihat cara kerja <span>↓</span></a>
                    </div>
                </div>

                <!-- Product preview, built from UI elements -->
                <div class="relative z-10 mx-auto mt-14 max-w-5xl sm:mt-20">
                    <div class="absolute -inset-x-10 bottom-0 top-16 -z-10 rounded-[48px] bg-gradient-to-b from-[#fff2eb] via-[#fafafa] to-white blur-2xl"></div>
                    <div class="overflow-hidden rounded-[26px] border border-neutral-200 bg-white p-2 shadow-[0_28px_90px_-35px_rgba(35,25,20,0.24)] sm:rounded-[30px] sm:p-3">
                        <div class="flex items-center justify-between rounded-t-[18px] border-b border-neutral-100 px-3 py-3 sm:px-5">
                            <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#ff8b75]"></span><span class="h-2.5 w-2.5 rounded-full bg-[#ffd16c]"></span><span class="h-2.5 w-2.5 rounded-full bg-[#72c99a]"></span></div>
                            <div class="rounded-full bg-neutral-50 px-5 py-1.5 text-[10px] text-neutral-400 sm:px-16">app.paketujian.id / hasil-generasi</div>
                            <span class="text-[10px] text-neutral-400">•••</span>
                        </div>
                        <div class="grid gap-4 bg-[#fafafa] p-4 text-left sm:grid-cols-[0.85fr_1.8fr] sm:gap-5 sm:p-6 lg:p-8">
                            <aside class="hidden rounded-2xl border border-neutral-100 bg-white p-5 sm:block">
                                <div class="mb-8 flex items-center gap-2 text-sm font-bold"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#fff0e9] text-[#f26a35]">P</span> PaketUjian</div>
                                <p class="mb-3 text-[10px] font-semibold uppercase tracking-wider text-neutral-400">Workspace</p>
                                <div class="space-y-2 text-xs"><div class="rounded-xl bg-[#fff3ed] px-3 py-2.5 font-semibold text-[#d65a2b]">▤　Paket ujian saya</div><div class="px-3 py-2.5 text-neutral-500">◷　Riwayat proses</div><div class="px-3 py-2.5 text-neutral-500">⚙　Pengaturan</div></div>
                                <div class="mt-16 rounded-xl bg-[#faf7f5] p-3"><div class="text-[10px] font-semibold">Butuh bantuan?</div><p class="mt-1 text-[9px] leading-4 text-neutral-500">Pelajari cara membuat paket ujian pertamamu.</p></div>
                            </aside>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-[10px] font-medium text-[#f26a35]">HASIL GENERASI</p><h3 class="mt-1 text-base font-bold tracking-tight sm:text-xl">Paket Ujian PPKn</h3><p class="mt-1 text-[10px] text-neutral-500 sm:text-xs">Bank soal sumber · 50 pertanyaan</p></div><span class="rounded-full bg-[#e9f8ef] px-3 py-1.5 text-[9px] font-semibold text-[#25834d] sm:text-[10px]">✓ Selesai dibuat</span></div>
                                <div class="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                                    <div v-for="(pkg, i) in ['Paket A','Paket B','Paket C']" :key="pkg" class="rounded-xl border border-neutral-200 bg-white p-2.5 sm:rounded-2xl sm:p-4" :class="i === 0 ? 'border-[#f2b49b] ring-1 ring-[#f9e1d6]' : ''"><div class="flex items-center justify-between"><span class="text-[9px] font-bold sm:text-xs">{{ pkg }}</span><span class="text-[9px] text-[#f26a35]">{{ i === 0 ? '★' : '✓' }}</span></div><div class="mt-3 space-y-1.5"><div v-for="n in 3" :key="n" class="h-1.5 rounded-full bg-neutral-100" :style="{ width: `${100 - n * (i + 2) * 7}%` }"></div></div><div class="mt-3 border-t border-neutral-100 pt-2 text-[8px] text-neutral-400 sm:text-[9px]">50 soal pilihan ganda</div></div>
                                </div>
                                <div class="mt-4 rounded-xl border border-neutral-200 bg-white p-3 sm:mt-5 sm:rounded-2xl sm:p-4"><div class="flex items-center justify-between"><span class="text-[10px] font-bold sm:text-xs">Ringkasan pemeriksaan</span><span class="text-[9px] font-semibold text-[#25834d]">Terverifikasi</span></div><div class="mt-3 grid grid-cols-3 gap-2"><div><p class="text-[8px] text-neutral-400 sm:text-[9px]">Variasi dibuat</p><p class="mt-1 text-sm font-bold sm:text-lg">3</p></div><div><p class="text-[8px] text-neutral-400 sm:text-[9px]">Soal diperiksa</p><p class="mt-1 text-sm font-bold sm:text-lg">150</p></div><div><p class="text-[8px] text-neutral-400 sm:text-[9px]">Status</p><p class="mt-1 text-[10px] font-bold text-[#25834d] sm:text-xs">Siap ditinjau</p></div></div></div>
                            </div>
                        </div>
                    </div>
                    <div class="mx-auto mt-5 flex max-w-2xl flex-wrap items-center justify-center gap-x-7 gap-y-2 text-[10px] font-medium text-neutral-400 sm:text-xs"><span>✦ Dibantu AI</span><span>✓ Tetap ditinjau guru</span><span>▤ Siap diunduh</span></div>
                </div>
            </section>

            <!-- Value proposition -->
            <section class="mx-auto max-w-7xl px-5 py-14 sm:px-8 lg:px-10 lg:py-20">
                <div class="rounded-[28px] bg-[#f6f6f5] p-5 sm:rounded-[34px] sm:p-9 lg:p-12">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end"><div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#e16a3b]">Lebih praktis untuk guru</p><h2 class="mt-3 max-w-xl text-2xl font-semibold tracking-tight sm:text-4xl">Satu pekerjaan berulang, kini lebih sederhana.</h2></div><p class="max-w-sm text-sm leading-6 text-neutral-500">Buat variasi paket ujian tanpa harus menyusun ulang setiap pertanyaan dari awal.</p></div>
                    <div class="mt-8 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl bg-white p-5 sm:p-6"><div class="text-2xl">⌁</div><h3 class="mt-7 text-base font-semibold">Hemat waktu persiapan</h3><p class="mt-2 text-sm leading-6 text-neutral-500">Mulai dari bank soal yang sudah dimiliki, lalu biarkan AI membantu membuat variasinya.</p></div>
                        <div class="rounded-2xl bg-white p-5 sm:p-6"><div class="text-2xl text-[#f26a35]">◈</div><h3 class="mt-7 text-base font-semibold">Tetap sejalan dengan tujuan</h3><p class="mt-2 text-sm leading-6 text-neutral-500">Variasi soal diarahkan untuk menjaga materi, kompetensi, dan level kognitif sumber.</p></div>
                        <div class="rounded-2xl bg-white p-5 sm:p-6"><div class="text-2xl">▤</div><h3 class="mt-7 text-base font-semibold">Guru tetap memegang kendali</h3><p class="mt-2 text-sm leading-6 text-neutral-500">Setiap hasil dapat diperiksa dan dipilih sebelum menjadi dokumen ujian.</p></div>
                    </div>
                </div>
            </section>

            <!-- Features -->
            <section id="fitur" class="mx-auto max-w-7xl scroll-mt-20 px-5 py-14 sm:px-8 lg:px-10 lg:py-20">
                <div class="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:items-center">
                    <div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#e16a3b]">Dibangun dengan proses terarah</p><h2 class="mt-4 text-3xl font-semibold leading-tight tracking-tight sm:text-5xl">Bukan sekadar mengganti susunan kata.</h2><p class="mt-5 max-w-md text-sm leading-7 text-neutral-500 sm:text-base">PaketUjian membantu menghasilkan variasi soal dengan memperhatikan karakteristik soal sumber, lalu memeriksanya kembali sebelum ditinjau oleh guru.</p><a href="#cara-kerja" class="mt-7 inline-flex items-center gap-2 text-sm font-semibold text-[#d65a2b]">Kenali prosesnya <span>↗</span></a></div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <article v-for="(feature, index) in features" :key="feature.title" class="rounded-[22px] border border-neutral-200 bg-white p-5 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-neutral-200/50 sm:p-6" :class="index === 1 ? 'bg-[#fff8f4]' : ''"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fff0e9] text-xl text-[#e66a37]">{{ feature.icon }}</span><h3 class="mt-6 text-base font-semibold">{{ feature.title }}</h3><p class="mt-2 text-sm leading-6 text-neutral-500">{{ feature.text }}</p></article>
                    </div>
                </div>
            </section>

            <!-- How it works -->
            <section id="cara-kerja" class="scroll-mt-20 bg-[#171717] py-16 text-white sm:py-24">
                <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                    <div class="mx-auto max-w-2xl text-center"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#ff9b72]">Alur sederhana</p><h2 class="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">Dari satu PDF menjadi beberapa paket.</h2><p class="mt-4 text-sm leading-7 text-neutral-400 sm:text-base">Proses yang terstruktur, dengan guru sebagai pengambil keputusan akhir.</p></div>
                    <div class="mt-12 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <article v-for="step in steps" :key="step.number" class="rounded-2xl border border-white/10 bg-white/[0.05] p-5 sm:p-6"><div class="flex items-center justify-between"><span class="text-3xl font-light tracking-tight text-[#ff9b72]">{{ step.number }}</span><span class="text-neutral-500">↗</span></div><h3 class="mt-8 text-base font-semibold">{{ step.title }}</h3><p class="mt-2 text-sm leading-6 text-neutral-400">{{ step.text }}</p></article>
                    </div>
                    <div class="mt-10 text-center"><Link :href="primaryHref" class="inline-flex items-center gap-3 rounded-full bg-[#f26a35] px-7 py-3.5 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#df5b2a]">Coba PaketUjian <span>↗</span></Link></div>
                </div>
            </section>

            <!-- FAQ -->
            <section id="faq" class="scroll-mt-20 mx-auto max-w-4xl px-5 py-16 sm:px-8 sm:py-24">
                <div class="text-center"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#e16a3b]">FAQ</p><h2 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Pertanyaan yang sering diajukan.</h2><p class="mt-3 text-sm text-neutral-500">Hal yang perlu diketahui sebelum mulai menggunakan PaketUjian.</p></div>
                <div class="mt-9 space-y-3">
                    <article v-for="(faq, index) in faqs" :key="faq.question" class="overflow-hidden rounded-2xl border border-neutral-200 bg-white transition" :class="activeFaq === index ? 'border-[#f1c2ae] shadow-sm' : ''"><button class="flex w-full items-center justify-between gap-5 px-5 py-4 text-left sm:px-6" @click="activeFaq = activeFaq === index ? -1 : index"><span class="text-sm font-semibold sm:text-base">{{ faq.question }}</span><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-lg" :class="activeFaq === index ? 'bg-[#171717] text-white' : 'bg-neutral-100 text-neutral-700'">{{ activeFaq === index ? '−' : '+' }}</span></button><div v-if="activeFaq === index" class="px-5 pb-5 text-sm leading-6 text-neutral-500 sm:px-6">{{ faq.answer }}</div></article>
                </div>
            </section>

            <!-- CTA -->
            <section class="mx-auto max-w-7xl px-5 pb-16 sm:px-8 lg:px-10 lg:pb-24">
                <div class="relative overflow-hidden rounded-[28px] bg-[#fff2eb] px-6 py-12 text-center sm:rounded-[34px] sm:px-12 sm:py-16"><div class="absolute -right-12 -top-28 h-64 w-64 rounded-full border-[38px] border-white/50"></div><div class="absolute -bottom-36 -left-16 h-64 w-64 rounded-full border-[38px] border-white/50"></div><div class="relative mx-auto max-w-2xl"><span class="inline-flex rounded-full bg-white px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#d65a2b]">Mulai lebih praktis</span><h2 class="mt-5 text-3xl font-semibold tracking-tight sm:text-5xl">Siapkan variasi ujian dengan lebih mudah.</h2><p class="mx-auto mt-4 max-w-lg text-sm leading-7 text-neutral-600">Mulai dari bank soal yang sudah kamu punya. PaketUjian membantu proses berikutnya.</p><Link :href="primaryHref" class="mt-7 inline-flex items-center gap-3 rounded-full bg-[#171717] px-7 py-3.5 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#333]">{{ primaryLabel }} <span>↗</span></Link></div></div>
            </section>
        </main>

        <footer class="border-t border-neutral-100 bg-[#fafafa]">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-9 sm:px-8 md:flex-row md:items-center md:justify-between lg:px-10">
                <div><a href="#beranda" class="flex items-center gap-2.5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#f26a35] font-black text-white">P</span><span class="font-bold tracking-tight">Paket<span class="text-[#f26a35]">Ujian</span></span></a><p class="mt-3 max-w-sm text-xs leading-5 text-neutral-500">Asisten penyusunan variasi paket ujian untuk membantu pekerjaan guru.</p></div>
                <div class="flex flex-wrap gap-x-6 gap-y-3 text-xs font-medium text-neutral-500"><a href="#fitur" class="hover:text-neutral-900">Fitur</a><a href="#cara-kerja" class="hover:text-neutral-900">Cara Kerja</a><a href="#faq" class="hover:text-neutral-900">FAQ</a><Link v-if="canLogin" :href="route('login')" class="hover:text-neutral-900">Masuk</Link></div>
                <p class="text-xs text-neutral-400">© {{ new Date().getFullYear() }} PaketUjian. Dibuat untuk pendidikan.</p>
            </div>
        </footer>
    </div>
</template>
