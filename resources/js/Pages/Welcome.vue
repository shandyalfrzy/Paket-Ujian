<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import '../../css/landing.css';

gsap.registerPlugin(ScrollTrigger);

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const menuOpen = ref(false);
const navSet = ref(false);
const activeNav = ref('beranda');
const activeCheck = ref(0);
const activeFaq = ref(0);
const year = new Date().getFullYear();

const primaryHref = computed(() => {
    if (user.value) return route('dashboard');
    if (props.canRegister) return route('register');
    if (props.canLogin) return route('login');
    return '#alur';
});

const primaryLabel = computed(() => {
    if (user.value) return 'Buka dasbor';
    if (props.canRegister) return 'Mulai buat paket';
    return 'Mulai sekarang';
});

const links = [
    { id: 'beranda', label: 'Beranda' },
    { id: 'alur', label: 'Alur' },
    { id: 'nilai', label: 'Nilai' },
    { id: 'pemeriksaan', label: 'Pemeriksaan' },
    { id: 'koreksi', label: 'Koreksi' },
    { id: 'pertanyaan', label: 'Pertanyaan' },
];

const faqs = [
    {
        question: 'Apa itu PaketUjian?',
        answer: 'PaketUjian membantu guru membuat beberapa versi paket ujian dari satu bank soal PDF. Bentuk soal dapat berbeda, sementara materi dan kompetensi yang diuji tetap sama.',
    },
    {
        question: 'File seperti apa yang bisa diunggah?',
        answer: 'PDF yang memiliki lapisan teks. Berkas hasil pindaian atau yang hanya berisi gambar belum didukung, karena soal perlu bisa dibaca sebagai teks.',
    },
    {
        question: 'Apakah tingkat kesulitan setiap paket dibuat setara?',
        answer: 'Varian disusun dengan materi, kompetensi, dan level kognitif yang dikunci dari soal sumber, supaya versi yang berbeda tidak menjadi lebih berat atau lebih ringan.',
    },
    {
        question: 'Apakah hasilnya langsung dipakai tanpa diperiksa?',
        answer: 'Tidak. Guru meninjau setiap variasi, lalu menyetujui atau menolaknya. Soal yang ditolak dapat diganti satu kali sebelum paket, kunci, dan lembar jawab diunduh.',
    },
    {
        question: 'Bagaimana cara kerja koreksi lembar jawab?',
        answer: 'Cetak lembar jawab bulatan dari paket yang sudah selesai. Setelah ujian, unggah foto (JPG/PNG) atau PDF hasil pindaian lembar siswa. Bulatan dibaca otomatis, dicocokkan dengan kunci paket, lalu nilai dirangkum dan bisa diunduh sebagai CSV.',
    },
    {
        question: 'Apakah hasil koreksi bisa salah baca?',
        answer: 'Bisa saja, misalnya pada foto yang miring atau bulatan yang terisi tipis. Karena itu lembar dengan jawaban kosong, ganda, atau ragu ditandai untuk dicek. Guru dapat memperbaiki hasil baca lalu mengonfirmasi sebelum nilai masuk ke rekap.',
    },
    {
        question: 'Apakah foto lembar jawab siswa dikirim ke AI?',
        answer: 'Tidak. Pembacaan lembar jawab berjalan di server PaketUjian sendiri tanpa memanggil layanan AI, jadi foto lembar siswa tidak dikirim ke pihak luar.',
    },
];

const omrRows = [
    { n: 1, pick: 1 },
    { n: 2, pick: 3 },
    { n: 3, pick: 0 },
    { n: 4, pick: 2, wrong: true },
    { n: 5, pick: 4 },
    { n: 6, pick: -1 },
];

const questions = [
    { n: '1', w: '92%' },
    { n: '2', w: '80%' },
    { n: '3', w: '88%' },
    { n: '4', w: '70%' },
];

let cleanups = [];

function closeMenu() {
    menuOpen.value = false;
}

function onKey(event) {
    if (event.key === 'Escape') closeMenu();
}

onMounted(() => {
    const navEl = document.querySelector('.lx-nav');
    const stage = document.querySelector('.lx-stage');

    const onScroll = () => {
        navSet.value = window.scrollY > 10;
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('keydown', onKey);
    cleanups.push(() => {
        window.removeEventListener('scroll', onScroll);
        window.removeEventListener('keydown', onKey);
    });

    const onNavMove = (event) => {
        const rect = navEl.getBoundingClientRect();
        navEl.style.setProperty('--mx', `${((event.clientX - rect.left) / rect.width) * 100}%`);
        navEl.style.setProperty('--my', `${((event.clientY - rect.top) / rect.height) * 100}%`);
    };
    navEl.addEventListener('pointermove', onNavMove);
    cleanups.push(() => navEl.removeEventListener('pointermove', onNavMove));

    const sections = links.map((item) => document.getElementById(item.id)).filter(Boolean);
    const updateActiveNav = () => {
        const triggerY = window.innerHeight * 0.35;
        let current = sections[0]?.id || 'beranda';
        for (const section of sections) {
            const rect = section.getBoundingClientRect();
            if (rect.top <= triggerY) {
                current = section.id;
            }
        }
        activeNav.value = current;
    };
    updateActiveNav();
    window.addEventListener('scroll', updateActiveNav, { passive: true });
    cleanups.push(() => window.removeEventListener('scroll', updateActiveNav));

    let heroDone = false;
    const motion = gsap.matchMedia();

    motion.add('(prefers-reduced-motion: no-preference)', () => {
        heroDone = false;
        const intro = gsap.timeline({
            defaults: { ease: 'power3.out' },
            onComplete: () => { heroDone = true; },
        });
        intro
            .from('.lx-line', { yPercent: 110, duration: 0.95, stagger: 0.09 })
            .from('.lx-hero-lead, .lx-hero-actions', { y: 22, autoAlpha: 0, duration: 0.7, stagger: 0.1 }, 0.42)
            .from('.lx-pdf', { y: 54, rotation: -13, autoAlpha: 0, duration: 1.15, ease: 'power4.out' }, 0.18)
            .from('.lx-slab', { y: 40, autoAlpha: 0, duration: 1 }, 0.4)
            .fromTo('.lx-pack', {
                y: 26,
                autoAlpha: 0,
                rotation: (index) => [-6, 2, 7][index],
            }, {
                y: (index) => (index === 1 ? -6 : 0),
                autoAlpha: 1,
                rotation: (index) => [-6, 2, 7][index],
                stagger: 0.08,
                duration: 0.65,
            }, 0.68);

        gsap.timeline({
            defaults: { ease: 'power3.out' },
            scrollTrigger: { trigger: '.lx-koreksi', start: 'top 72%', once: true },
        })
            .from('.lx-koreksi-steps li', { y: 20, autoAlpha: 0, duration: 0.6, stagger: 0.1 })
            .from('.lx-omr', { y: 40, rotation: -9, autoAlpha: 0, duration: 0.9 }, 0)
            .from('.lx-omr-row span.is-fill', { scale: 0, duration: 0.35, stagger: 0.08, ease: 'back.out(2.4)' }, 0.45)
            .from('.lx-score', { y: 30, rotation: 6, autoAlpha: 0, duration: 0.8 }, 0.55);
    });

    motion.add('(min-width: 1024px) and (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)', () => {
        const pdfX = gsap.quickTo('.lx-pdf', 'x', { duration: 0.7, ease: 'power3.out' });
        const pdfY = gsap.quickTo('.lx-pdf', 'y', { duration: 0.7, ease: 'power3.out' });
        const pdfR = gsap.quickTo('.lx-pdf', 'rotation', { duration: 0.7, ease: 'power3.out' });
        const slabX = gsap.quickTo('.lx-slab', 'x', { duration: 0.75, ease: 'power3.out' });
        const slabY = gsap.quickTo('.lx-slab', 'y', { duration: 0.75, ease: 'power3.out' });
        const packX = gsap.quickTo('.lx-packs', 'x', { duration: 0.8, ease: 'power3.out' });
        const packY = gsap.quickTo('.lx-packs', 'y', { duration: 0.8, ease: 'power3.out' });

        const move = (event) => {
            if (!heroDone) return;
            const rect = stage.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            pdfX(x * -22);
            pdfY(y * -14);
            pdfR(-6 + x * 5);
            slabX(x * 18);
            slabY(y * 14);
            packX(x * 10);
            packY(y * 16);
            stage.style.setProperty('--mx', `${(x + 0.5) * 100}%`);
            stage.style.setProperty('--my', `${(y + 0.5) * 100}%`);
        };
        const leave = () => {
            pdfX(0);
            pdfY(0);
            pdfR(-6);
            slabX(0);
            slabY(0);
            packX(0);
            packY(0);
        };
        stage.addEventListener('pointermove', move);
        stage.addEventListener('pointerleave', leave);
        return () => {
            stage.removeEventListener('pointermove', move);
            stage.removeEventListener('pointerleave', leave);
        };
    });

    motion.add('(min-width: 1024px) and (prefers-reduced-motion: no-preference)', () => {
        const steps = gsap.utils.toArray('.lx-step');
        const visuals = gsap.utils.toArray('.lx-vis');
        gsap.set([...steps.slice(1), ...visuals.slice(1)], { autoAlpha: 0, y: 18 });

        const story = gsap.timeline({
            scrollTrigger: {
                trigger: '.lx-story',
                start: 'top top',
                end: '+=210%',
                pin: true,
                scrub: 0.65,
                anticipatePin: 1,
                invalidateOnRefresh: true,
            },
        });

        story
            .to({}, { duration: 0.2 })
            .to(steps[0], { autoAlpha: 0, y: -16, duration: 0.35 }, 'mid')
            .to(visuals[0], { autoAlpha: 0, y: -24, duration: 0.35 }, 'mid')
            .to(steps[1], { autoAlpha: 1, y: 0, duration: 0.4 }, 'mid+=0.12')
            .to(visuals[1], { autoAlpha: 1, y: 0, duration: 0.45 }, 'mid+=0.08')
            .to({}, { duration: 0.45 })
            .to(steps[1], { autoAlpha: 0, y: -16, duration: 0.35 }, 'end')
            .to(visuals[1], { autoAlpha: 0, y: -16, duration: 0.3 }, 'end')
            .to(steps[2], { autoAlpha: 1, y: 0, duration: 0.4 }, 'end+=0.1')
            .fromTo('.lx-story .lx-fan', {
                y: 30,
                autoAlpha: 0,
                rotation: (index) => [-10, 0, 10][index],
            }, {
                y: 0,
                autoAlpha: 1,
                rotation: (index) => [-10, 0, 10][index],
                stagger: 0.07,
                duration: 0.45,
            }, 'end+=0.05')
            .to(visuals[2], { autoAlpha: 1, duration: 0.2 }, 'end')
            .to({}, { duration: 0.35 });

        gsap.fromTo('.lx-close-plate', { y: 36 }, {
            y: 0,
            ease: 'none',
            scrollTrigger: {
                trigger: '.lx-close',
                start: 'top 92%',
                end: 'top 48%',
                scrub: true,
            },
        });
    });

    cleanups.push(() => motion.revert());
    document.fonts?.ready?.then(() => ScrollTrigger.refresh());
});

onUnmounted(() => {
    cleanups.forEach((fn) => fn());
    cleanups = [];
});
</script>

<template>
    <Head title="Satu bank soal, berbagai paket ujian">
        <link rel="preconnect" href="https://fonts.bunny.net" head-key="bunny-preconnect" />
        <link href="https://fonts.bunny.net/css?family=outfit:400,500,600" rel="stylesheet" head-key="outfit-font" />
        <meta head-key="description" name="description" content="PaketUjian membantu guru mengubah satu PDF bank soal pilihan ganda menjadi dua atau tiga paket ujian yang setara, lalu mengoreksi lembar jawab siswa langsung dari foto." />
    </Head>

    <div class="lx">
        <svg class="lx-svg" aria-hidden="true">
            <defs>
                <filter id="lx-refract" x="-20%" y="-20%" width="140%" height="140%" color-interpolation-filters="sRGB">
                    <feTurbulence type="fractalNoise" baseFrequency="0.012 0.02" numOctaves="2" seed="4" result="noise" />
                    <feGaussianBlur in="noise" stdDeviation="0.45" result="map" />
                    <feDisplacementMap in="SourceGraphic" in2="map" scale="18" xChannelSelector="R" yChannelSelector="G" />
                </filter>
                <filter id="lx-refract-deep" x="-20%" y="-20%" width="140%" height="140%" color-interpolation-filters="sRGB">
                    <feTurbulence type="fractalNoise" baseFrequency="0.015 0.028" numOctaves="2" seed="9" result="noise" />
                    <feGaussianBlur in="noise" stdDeviation="0.4" result="map" />
                    <feDisplacementMap in="SourceGraphic" in2="map" scale="42" xChannelSelector="R" yChannelSelector="B" />
                </filter>
            </defs>
        </svg>

        <div class="lx-bg" aria-hidden="true">
            <span class="lx-orb lx-orb-a"></span>
            <span class="lx-orb lx-orb-b"></span>
            <span class="lx-orb lx-orb-c"></span>
            <span class="lx-grain"></span>
        </div>

        <a class="lx-skip" href="#konten">Lewati ke isi</a>

        <header class="lx-nav" :class="{ 'is-set': navSet, 'is-open': menuOpen }">
            <div class="lx-warp" aria-hidden="true"><div class="lx-warp__blur"></div></div>
            <div class="lx-tint" aria-hidden="true"></div>
            <div class="lx-spec" aria-hidden="true"></div>
            <div class="lx-rim" aria-hidden="true"></div>

            <div class="lx-nav__bar">
                <a class="lx-logo" href="#beranda" aria-label="PaketUjian, kembali ke beranda">
                    <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" width="1324" height="377" />
                </a>
                <nav class="lx-nav__links" aria-label="Utama">
                    <a
                        v-for="item in links"
                        :key="item.id"
                        class="lx-link"
                        :class="{ 'is-active': activeNav === item.id }"
                        :href="`#${item.id}`"
                    >{{ item.label }}</a>
                </nav>
                <div class="lx-nav__actions">
                    <Link v-if="canLogin && !user" :href="route('login')" class="lx-btn-quiet">Masuk</Link>
                    <Link :href="primaryHref" class="lx-btn lx-btn-primary">{{ primaryLabel }}</Link>
                </div>
                <button
                    class="lx-nav__toggle"
                    type="button"
                    :aria-expanded="menuOpen"
                    aria-controls="nav-menu"
                    :aria-label="menuOpen ? 'Tutup navigasi' : 'Buka navigasi'"
                    @click="menuOpen = !menuOpen"
                >
                    <span></span>
                </button>
            </div>

            <div id="nav-menu" class="lx-nav__menu" :inert="!menuOpen">
                <div class="lx-nav__menu-inner">
                    <nav aria-label="Seluler">
                        <a v-for="item in links" :key="`m-${item.id}`" :href="`#${item.id}`" @click="closeMenu">{{ item.label }}</a>
                        <Link v-if="canLogin && !user" :href="route('login')" @click="closeMenu">Masuk</Link>
                        <Link :href="primaryHref" class="lx-btn lx-btn-primary" @click="closeMenu">{{ primaryLabel }}</Link>
                    </nav>
                </div>
            </div>
        </header>

        <main id="konten">
            <section id="beranda" class="lx-hero">
                <div class="lx-wrap lx-hero-grid">
                    <div>
                        <h1>
                            <span class="lx-mask"><span class="lx-line">Satu bank soal</span></span>
                            <span class="lx-mask"><span class="lx-line">menjadi beberapa paket</span></span>
                            <span class="lx-mask"><span class="lx-line"><em>yang setara.</em></span></span>
                        </h1>
                        <p class="lx-hero-lead">
                            Ubah satu PDF bank soal pilihan ganda menjadi dua atau tiga versi ujian yang setara, lalu koreksi lembar jawab siswa cukup dari foto.
                        </p>
                        <div class="lx-hero-actions">
                            <Link :href="primaryHref" class="lx-btn lx-btn-primary">{{ primaryLabel }}</Link>
                            <a href="#alur" class="lx-btn lx-btn-ghost">Lihat alurnya</a>
                        </div>
                    </div>

                    <div class="lx-stage" aria-hidden="true">
                        <div class="lx-stage__glow"></div>
                        <article class="lx-pdf">
                            <header>
                                <span>Bank soal</span>
                                <span>Semua mapel</span>
                            </header>
                            <div v-for="item in questions" :key="item.n" class="lx-q">
                                <b>{{ item.n }}</b>
                                <div>
                                    <i class="lx-q-line" :style="{ width: item.w }"></i>
                                    <i class="lx-q-line short"></i>
                                    <div class="lx-opts">
                                        <span>A</span><span>B</span><span>C</span><span>D</span><span>E</span>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <div class="lx-slab">
                            <div class="lx-warp lx-warp-deep"><div class="lx-warp__blur"></div></div>
                            <div class="lx-tint"></div>
                            <div class="lx-spec"></div>
                            <div class="lx-rim"></div>
                            <span class="lx-beam"></span>
                            <div class="lx-slab__body">
                                <p class="lx-slab-title">Penyusunan paket</p>
                                <p>Dari berkas yang sama</p>
                                <ul>
                                    <li>
                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 8.2 6.2 11.4 13 4.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <span>Soal diurai dari PDF</span>
                                    </li>
                                    <li>
                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 8.2 6.2 11.4 13 4.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <span>Kompetensi dikunci</span>
                                    </li>
                                    <li>
                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="4.2"/></svg>
                                        <span>Kunci sedang diperiksa</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="lx-packs">
                            <article class="lx-pack">
                                <strong>Paket A</strong>
                                <span>Siap ditinjau</span>
                                <i></i>
                            </article>
                            <article class="lx-pack">
                                <strong>Paket B</strong>
                                <span>Siap ditinjau</span>
                                <i></i>
                            </article>
                            <article class="lx-pack">
                                <strong>Paket C</strong>
                                <span>Siap ditinjau</span>
                                <i></i>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <section id="alur" class="lx-story">
                <div class="lx-story-sticky">
                    <div class="lx-wrap lx-story-grid">
                        <div>
                            <h2>Dari satu berkas menjadi beberapa ujian.</h2>
                            <div class="lx-steps">
                                <article class="lx-step">
                                    <h3>Unggah bank soal</h3>
                                    <p>Guru memasukkan PDF pilihan ganda yang teksnya bisa dibaca. Jumlah versi yang dibuat bisa dua atau tiga.</p>
                                    <div class="lx-only-mobile" aria-hidden="true">
                                        <article class="lx-doc">
                                            <header><span>Bank soal</span><span>PDF</span></header>
                                            <div class="lx-doc-lines">
                                                <i class="lx-bar"></i><i class="lx-bar w2"></i><i class="lx-bar w3"></i><i class="lx-bar"></i>
                                            </div>
                                        </article>
                                    </div>
                                </article>
                                <article class="lx-step">
                                    <h3>Soal diurai, lalu disusun ulang</h3>
                                    <p>Setiap soal sumber diberi materi, kompetensi, dan level kognitif. Varian mengikuti label itu, kemudian diperiksa sebelum sampai ke guru.</p>
                                    <div class="lx-only-mobile" aria-hidden="true">
                                        <div class="lx-scan">
                                            <div class="lx-scan-row"><b>Materi</b><span>dikunci dari sumber</span></div>
                                            <div class="lx-scan-row"><b>Kognitif</b><span>level yang sama</span></div>
                                            <div class="lx-scan-row"><b>Kunci</b><span>diperiksa tanpa melihat jawaban</span></div>
                                        </div>
                                    </div>
                                </article>
                                <article class="lx-step">
                                    <h3>Tinjau, lalu unduh</h3>
                                    <p>Guru menyetujui atau menolak tiap soal. Setelah itu paket, kunci jawaban, dan lembar jawab dapat diunduh.</p>
                                    <div class="lx-only-mobile lx-fans" aria-hidden="true">
                                        <article class="lx-fan"><strong>Paket A</strong><p>Siap ditinjau</p><i class="lx-bar w2"></i></article>
                                        <article class="lx-fan"><strong>Paket B</strong><p>Siap ditinjau</p><i class="lx-bar w3"></i></article>
                                        <article class="lx-fan"><strong>Paket C</strong><p>Siap ditinjau</p><i class="lx-bar"></i></article>
                                    </div>
                                </article>
                            </div>
                        </div>

                        <div class="lx-story-stage" aria-hidden="true">
                            <div class="lx-vis">
                                <article class="lx-doc">
                                    <header><span>Bank soal sumber</span><span>PDF</span></header>
                                    <div class="lx-doc-lines">
                                        <i class="lx-bar"></i>
                                        <i class="lx-bar w2"></i>
                                        <i class="lx-bar w3"></i>
                                        <i class="lx-bar"></i>
                                        <i class="lx-bar w2"></i>
                                        <i class="lx-bar w3"></i>
                                    </div>
                                </article>
                            </div>
                            <div class="lx-vis">
                                <div class="lx-scan">
                                    <span class="lx-beam-story"></span>
                                    <div class="lx-scan-row"><b>Mengurai</b><span>soal dan opsi</span></div>
                                    <div class="lx-scan-row"><b>Menandai</b><span>materi dan kognitif</span></div>
                                    <div class="lx-scan-row"><b>Menyusun</b><span>varian dengan label terkunci</span></div>
                                    <div class="lx-scan-row"><b>Memeriksa</b><span>jawaban tanpa melihat kunci</span></div>
                                </div>
                            </div>
                            <div class="lx-vis">
                                <div class="lx-fans">
                                    <article class="lx-fan"><strong>Paket A</strong><p>Siap ditinjau guru</p><i class="lx-bar"></i><i class="lx-bar w2"></i></article>
                                    <article class="lx-fan"><strong>Paket B</strong><p>Siap ditinjau guru</p><i class="lx-bar w2"></i><i class="lx-bar w3"></i></article>
                                    <article class="lx-fan"><strong>Paket C</strong><p>Siap ditinjau guru</p><i class="lx-bar w3"></i><i class="lx-bar"></i></article>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="nilai" class="lx-nilai">
                <div class="lx-wrap lx-nilai-grid">
                    <div>
                        <h2>Variasi ujian tanpa menulis ulang setiap soal.</h2>
                        <p class="lx-nilai-lead">Bank soal yang sudah ada menjadi titik mulai. Guru tetap memutuskan soal mana yang masuk ke paket.</p>
                    </div>
                    <div>
                        <article class="lx-nilai-item">
                            <h3>Persiapan lebih ringkas</h3>
                            <p>Satu berkas sumber menghasilkan beberapa versi tanpa mengetik ulang soal.</p>
                        </article>
                        <article class="lx-nilai-item">
                            <h3>Kesetaraan terjaga</h3>
                            <p>Materi, kompetensi, dan level kognitif dikunci agar bobot tiap paket tetap seimbang.</p>
                        </article>
                        <article class="lx-nilai-item">
                            <h3>Keputusan di tangan guru</h3>
                            <p>Tinjau, setujui, atau tolak tiap soal sebelum paket dan kunci diunduh.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section id="pemeriksaan" class="lx-rail">
                <div class="lx-wrap">
                    <div class="lx-rail-head">
                        <h2>Pemeriksaan sebelum soal sampai ke guru.</h2>
                        <p>Bukan satu prompt sekali jalan. Empat tahap bekerja berurutan sebelum guru meninjau hasilnya.</p>
                    </div>
                    <div class="lx-bento-shell">
                        <div class="lx-bento-grid">
                            <article
                                class="lx-panel"
                                :class="{ 'is-selected': activeCheck === 0 }"
                                tabindex="0"
                                @click="activeCheck = 0"
                                @keydown.enter.space.prevent="activeCheck = 0"
                            >
                                <h3>Beberapa agen, satu alur</h3>
                                <p>Pekerjaan terbagi ke tahap yang jelas dari unggah hingga siap periksa.</p>
                                <ul class="lx-flow">
                                    <li>Mengurai teks PDF</li>
                                    <li>Menandai soal sumber</li>
                                    <li>Menyusun varian</li>
                                    <li>Memeriksa dan memperbaiki</li>
                                </ul>
                            </article>
                            <article
                                class="lx-panel"
                                :class="{ 'is-selected': activeCheck === 1 }"
                                tabindex="0"
                                @click="activeCheck = 1"
                                @keydown.enter.space.prevent="activeCheck = 1"
                            >
                                <h3>Diperiksa tanpa melihat kunci</h3>
                                <p>Pemeriksa menjawab soal secara terpisah dan menandai opsi yang ambigu.</p>
                                <div class="lx-pair">
                                    <div>
                                        <strong>Soal varian</strong>
                                        <i class="lx-bar"></i>
                                        <i class="lx-bar w2"></i>
                                    </div>
                                    <div>
                                        <strong>Jawaban pemeriksa</strong>
                                        <i class="lx-bar w3"></i>
                                    </div>
                                </div>
                            </article>
                            <article
                                class="lx-panel"
                                :class="{ 'is-selected': activeCheck === 2 }"
                                tabindex="0"
                                @click="activeCheck = 2"
                                @keydown.enter.space.prevent="activeCheck = 2"
                            >
                                <h3>Label sumber ikut terbawa</h3>
                                <p>Materi, kompetensi, dan level kognitif dikunci saat varian dibuat.</p>
                                <div class="lx-pair">
                                    <div>
                                        <strong>Soal asal</strong>
                                        <div class="lx-mini"><span>Materi</span><span>Kognitif</span></div>
                                    </div>
                                    <div>
                                        <strong>Varian</strong>
                                        <div class="lx-mini"><span>Materi</span><span>Kognitif</span></div>
                                    </div>
                                </div>
                            </article>
                            <article
                                class="lx-panel"
                                :class="{ 'is-selected': activeCheck === 3 }"
                                tabindex="0"
                                @click="activeCheck = 3"
                                @keydown.enter.space.prevent="activeCheck = 3"
                            >
                                <h3>Diunduh setelah disetujui</h3>
                                <p>Paket hanya merakit soal yang disetujui, lengkap dengan kunci dan lembar jawab.</p>
                                <ul class="lx-files">
                                    <li>Paket ujian <span>PDF atau Word</span></li>
                                    <li>Kunci jawaban <span>siap cetak</span></li>
                                    <li>Lembar jawab <span>bulatan siap koreksi</span></li>
                                </ul>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <section id="koreksi" class="lx-koreksi">
                <div class="lx-wrap lx-koreksi-grid">
                    <div>
                        <h2>Koreksi lembar jawab cukup dari foto.</h2>
                        <p class="lx-koreksi-lead">Setelah ujian selesai, tidak perlu mencocokkan jawaban satu per satu. Unggah foto lembar jawab siswa, periksa hasil bacanya, dan nilai langsung terekap.</p>
                        <ol class="lx-koreksi-steps">
                            <li>
                                <h3>Cetak lembar bulatan</h3>
                                <p>Lembar jawab diunduh bersama paket, sudah memuat kode paket dan penanda sudut untuk dibaca.</p>
                            </li>
                            <li>
                                <h3>Unggah foto atau PDF</h3>
                                <p>Foto JPG/PNG atau PDF hasil pindaian, satu lembar maupun banyak halaman sekaligus.</p>
                            </li>
                            <li>
                                <h3>Tinjau, lalu konfirmasi</h3>
                                <p>Jawaban kosong, ganda, atau ragu ditandai. Guru memperbaiki bila perlu, lalu nilai masuk rekap dan bisa diunduh sebagai CSV.</p>
                            </li>
                        </ol>
                    </div>

                    <div class="lx-koreksi-stage" aria-hidden="true">
                        <article class="lx-omr">
                            <header>
                                <span>Lembar jawab</span>
                                <span>Paket B</span>
                            </header>
                            <div class="lx-omr-name"><i class="lx-bar w2"></i></div>
                            <div v-for="row in omrRows" :key="row.n" class="lx-omr-row">
                                <b>{{ row.n }}</b>
                                <span
                                    v-for="(opt, idx) in ['A', 'B', 'C', 'D', 'E']"
                                    :key="opt"
                                    :class="{ 'is-fill': idx === row.pick, 'is-wrong': idx === row.pick && row.wrong }"
                                >{{ opt }}</span>
                                <em v-if="row.pick === -1">kosong</em>
                            </div>
                            <span class="lx-omr-scan"></span>
                            <i class="lx-omr-corner tl"></i><i class="lx-omr-corner tr"></i><i class="lx-omr-corner bl"></i><i class="lx-omr-corner br"></i>
                        </article>

                        <article class="lx-score">
                            <p class="lx-score-label">Nilai siswa</p>
                            <p class="lx-score-num">86,7</p>
                            <ul>
                                <li><span>Benar</span><b class="ok">26</b></li>
                                <li><span>Salah</span><b class="bad">3</b></li>
                                <li><span>Kosong</span><b>1</b></li>
                            </ul>
                            <div class="lx-score-foot">
                                <span>Rekap kelas</span>
                                <span>Unduh CSV</span>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="pertanyaan" class="lx-faq">
                <div class="lx-wrap">
                    <h2>Sebelum mulai</h2>
                    <div class="lx-faq-list">
                        <article v-for="(faq, index) in faqs" :key="faq.question" class="lx-faq-item" :class="{ 'is-open': activeFaq === index }">
                            <h3>
                                <button type="button" :aria-expanded="activeFaq === index" @click="activeFaq = activeFaq === index ? -1 : index">
                                    {{ faq.question }}
                                    <svg class="lx-plus" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path d="M8 2.5v11M2.5 8h11" stroke-linecap="round" />
                                    </svg>
                                </button>
                            </h3>
                            <div class="lx-faq-a">
                                <div><p>{{ faq.answer }}</p></div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="lx-close">
                <div class="lx-wrap">
                    <div class="lx-close-plate">
                        <div class="lx-warp lx-warp-deep" aria-hidden="true"><div class="lx-warp__blur"></div></div>
                        <div class="lx-tint" aria-hidden="true"></div>
                        <div class="lx-spec" aria-hidden="true"></div>
                        <div class="lx-rim" aria-hidden="true"></div>
                        <div class="lx-close-copy">
                            <img src="/images/Logo-PaketUjian.png" alt="" width="1324" height="377" />
                            <h2>Siapkan beberapa versi ujian dari bank soal yang sudah kamu miliki.</h2>
                            <p>Mulai dari PDF pilihan ganda. PaketUjian menemani proses dari unggah, penyusunan, tinjauan guru, berkas siap cetak, sampai koreksi lembar jawab siswa.</p>
                            <Link :href="primaryHref" class="lx-btn lx-btn-primary">{{ primaryLabel }}</Link>
                        </div>
                        <div class="lx-close-fans" aria-hidden="true">
                            <article class="lx-fan"><strong>Paket A</strong><p>Setara</p><i class="lx-bar"></i></article>
                            <article class="lx-fan"><strong>Paket B</strong><p>Setara</p><i class="lx-bar w2"></i></article>
                            <article class="lx-fan"><strong>Paket C</strong><p>Setara</p><i class="lx-bar w3"></i></article>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="lx-foot">
            <div class="lx-wrap lx-foot-grid">
                <div>
                    <a href="#beranda" aria-label="PaketUjian">
                        <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" width="1324" height="377" />
                    </a>
                    <p>Asisten penyusunan variasi paket ujian dan koreksi lembar jawab untuk guru.</p>
                </div>
                <nav aria-label="Footer">
                    <a href="#alur">Alur</a>
                    <a href="#nilai">Nilai</a>
                    <a href="#pemeriksaan">Pemeriksaan</a>
                    <a href="#koreksi">Koreksi</a>
                    <a href="#pertanyaan">Pertanyaan</a>
                    <Link v-if="canLogin && !user" :href="route('login')">Masuk</Link>
                </nav>
                <p class="lx-copy">© {{ year }} PaketUjian</p>
            </div>
        </footer>
    </div>
</template>
