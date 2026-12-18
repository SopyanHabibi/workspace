<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, type Directive } from 'vue';

const isLoading = ref(true);
const isNavigating = ref(false);
const openFaqIndex = ref<number | null>(0);

const faqs = [
    {
        question: 'Apakah StudySync gratis untuk mahasiswa?',
        answer: 'Ya. Fitur inti seperti kalender, tasks, notes, dan project tersedia gratis untuk mahasiswa.',
    },
    {
        question: 'Bisakah saya mengunggah file selain notes?',
        answer: 'Tentu. Kamu bisa mengunggah PDF, PPT, DOCX, serta gambar lalu merapikannya dalam folder bertingkat di dalam project.',
    },
    {
        question: 'Bagaimana progres project dihitung?',
        answer: 'Progres dihitung secara otomatis berdasarkan persentase task yang sudah kamu centang selesai di dalam project tersebut.',
    },
    {
        question: 'Apakah data saya aman?',
        answer: 'Semua jadwal, catatan, dan file kuliahmu tersimpan dengan aman dan hanya dapat diakses melalui akunmu sendiri.',
    },
];

const toggleFaq = (index: number) => {
    openFaqIndex.value = openFaqIndex.value === index ? null : index;
};

let observer: IntersectionObserver | null = null;

const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, binding) {
        const delayMs = binding.value ?? 0;
        el.style.setProperty('--stagger-delay', `${delayMs}ms`);
        el.classList.add('reveal-item');

        if (!observer) {
            observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer?.unobserve(entry.target);
                        }
                    }
                },
                { threshold: 0.14, rootMargin: '0px 0px -40px 0px' },
            );
        }

        observer.observe(el);
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

const unsubStart = router.on('start', (event) => {
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }
    isNavigating.value = true;
});

const unsubFinish = router.on('finish', () => {
    isNavigating.value = false;
});

const unsubError = router.on('error', () => {
    isNavigating.value = false;
});

let loadingTimer: number | undefined;

onMounted(() => {
    loadingTimer = window.setTimeout(() => {
        isLoading.value = false;
    }, 850);
});

onBeforeUnmount(() => {
    window.clearTimeout(loadingTimer);
    observer?.disconnect();
    unsubStart();
    unsubFinish();
    unsubError();
});
</script>

<template>
    <Head title="StudySync — Kelola perkuliahan dengan presisi dan ketenangan" />

    <!-- Top Page Transition Bar -->
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[60] h-0.5 overflow-hidden bg-[#0F1F42]/40"
    >
        <div class="skeleton-shimmer h-full w-full"></div>
    </div>

    <div class="initial-load-enter min-h-screen bg-[#FBF8F1] text-[#111D35] antialiased selection:bg-[#D4A843]/30 selection:text-[#0F1F42]">
        <!-- NAVBAR -->
        <header class="sticky top-0 z-50 border-b border-white/10 bg-[#0B1730]/95 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <Link href="/" class="group flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-md border border-[#D4A843]/70 bg-[#142548] text-sm font-bold text-[#D4A843] transition-transform duration-300 group-hover:scale-105">
                        S
                    </div>
                    <span class="text-base font-semibold tracking-tight text-white">StudySync</span>
                </Link>

                <nav class="hidden items-center gap-8 text-sm text-slate-300 md:flex">
                    <a href="#fitur" class="transition-colors duration-200 hover:text-white">Fitur</a>
                    <a href="#alur-kerja" class="transition-colors duration-200 hover:text-white">Alur kerja</a>
                    <a href="#pertanyaan" class="transition-colors duration-200 hover:text-white">Pertanyaan</a>
                    <a href="#kontak" class="transition-colors duration-200 hover:text-white">Kontak</a>
                </nav>

                <div class="flex items-center gap-4">
                    <Link
                        href="/login"
                        class="text-sm font-medium text-slate-200 transition-colors duration-200 hover:text-white"
                    >
                        Masuk
                    </Link>
                    <Link
                        href="/register"
                        class="btn-gold relative overflow-hidden rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                    >
                        Mulai
                    </Link>
                </div>
            </div>
        </header>

        <!-- HERO SECTION -->
        <section class="relative overflow-hidden bg-[#0F1F42] pb-28 pt-16 text-white lg:pb-36 lg:pt-24">
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.07]"
                style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"
            ></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-6 lg:grid-cols-12">
                <!-- Left Copy (Staggered Initial Load) -->
                <div class="lg:col-span-5">
                    <div
                        v-reveal="0"
                        class="mb-6 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#D4A843]"
                    >
                        <span class="h-[1px] w-6 bg-[#D4A843]"></span>
                        Platform Manajemen Studi
                    </div>

                    <h1
                        v-reveal="90"
                        class="font-serif text-4xl font-semibold leading-[1.12] tracking-tight text-white sm:text-5xl lg:text-[54px]"
                    >
                        Kelola perkuliahan dengan presisi dan ketenangan.
                    </h1>

                    <p
                        v-reveal="180"
                        class="mt-6 max-w-lg text-base leading-relaxed text-slate-300"
                    >
                        StudySync menyatukan jadwal, tugas, catatan, dan project dalam satu ruang kerja yang terstruktur, sehingga setiap deadline selalu terpantau.
                    </p>

                    <div v-reveal="270" class="mt-8 flex flex-wrap items-center gap-4">
                        <Link
                            href="/register"
                            class="group relative inline-flex items-center justify-center overflow-hidden rounded-md bg-[#D4A843] px-6 py-3 text-sm font-semibold text-[#0F1F42] transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-xl hover:shadow-[#D4A843]/25 active:translate-y-0 active:scale-95"
                        >
                            <span>Mulai sekarang</span>
                        </Link>
                        <a
                            href="#alur-kerja"
                            class="inline-flex items-center justify-center rounded-md border border-white/25 bg-white/5 px-6 py-3 text-sm font-medium text-white transition-all duration-300 hover:-translate-y-0.5 hover:border-white/50 hover:bg-white/10 active:translate-y-0 active:scale-95"
                        >
                            Lihat alur kerja
                        </a>
                    </div>

                    <div v-reveal="340" class="mt-8 flex flex-wrap items-center gap-6 text-xs text-slate-300">
                        <div class="flex items-center gap-2">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full border border-[#D4A843] text-[10px] text-[#D4A843]">✓</span>
                            Gratis untuk mahasiswa
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full border border-[#D4A843] text-[10px] text-[#D4A843]">✓</span>
                            Tanpa kartu kredit
                        </div>
                    </div>
                </div>

                <!-- Right Mockup Preview -->
                <div v-reveal="160" class="relative lg:col-span-7">
                    <div class="rounded-xl border border-white/15 bg-white p-2 shadow-2xl shadow-black/40 transition-transform duration-500 hover:-translate-y-1">
                        <div v-if="isLoading" class="h-[360px] w-full rounded-lg p-5 sm:h-[420px]">
                            <div class="mb-6 flex items-center justify-between">
                                <div class="skeleton-shimmer h-6 w-44 rounded"></div>
                                <div class="skeleton-shimmer h-8 w-24 rounded-md"></div>
                            </div>
                            <div class="grid grid-cols-7 gap-2">
                                <div v-for="n in 28" :key="n" class="skeleton-shimmer h-14 rounded-md"></div>
                            </div>
                        </div>

                        <div v-else class="overflow-hidden rounded-lg border border-slate-100 bg-white text-slate-800">
                            <div class="flex">
                                <div class="hidden w-36 border-r border-slate-100 bg-slate-50/80 p-3 sm:block">
                                    <div class="mb-5 flex items-center gap-1.5 text-[11px] font-bold text-[#0F1F42]">
                                        <span class="flex h-5 w-5 items-center justify-center rounded bg-[#0F1F42] text-[10px] text-[#D4A843]">S</span>
                                        StudySync
                                    </div>
                                    <div class="space-y-1 text-[11px]">
                                        <div class="rounded bg-[#0F1F42] px-2.5 py-1.5 font-medium text-white">Dashboard</div>
                                        <div class="rounded px-2.5 py-1.5 text-slate-500">Notes</div>
                                        <div class="rounded px-2.5 py-1.5 text-slate-500">All Tasks</div>
                                        <div class="rounded px-2.5 py-1.5 text-slate-500">Project</div>
                                    </div>
                                </div>
                                <div class="flex-1 p-4 sm:p-5">
                                    <div class="mb-4 flex items-center justify-between">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Hai, Sahara Aulina</h3>
                                            <p class="text-[11px] text-slate-400">Sabtu, 21 November 2026</p>
                                        </div>
                                        <span class="rounded border border-slate-200 px-2 py-0.5 text-[10px] font-medium text-slate-600">Hari ini</span>
                                    </div>
                                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-800">
                                        <span>November 2026</span>
                                    </div>
                                    <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-medium text-slate-400">
                                        <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div>
                                    </div>
                                    <div class="mt-2 grid grid-cols-7 gap-1 text-[10px]">
                                        <div
                                            v-for="day in 28"
                                            :key="day"
                                            :class="[
                                                'min-h-[42px] rounded border p-1 transition-colors',
                                                day === 21 ? 'border-[#0F1F42] bg-[#0F1F42]/5 font-bold text-[#0F1F42]' : 'border-slate-100 text-slate-500'
                                            ]"
                                        >
                                            <div>{{ day }}</div>
                                            <div v-if="day === 20" class="mt-1 truncate rounded bg-blue-100 px-1 py-0.5 text-[8px] text-blue-700">Kerkom Cloud</div>
                                            <div v-if="day === 21" class="mt-1 truncate rounded bg-emerald-100 px-1 py-0.5 text-[8px] text-emerald-700">Absen</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="absolute -bottom-5 -left-4 hidden rounded-lg border border-slate-200/80 bg-white px-4 py-3 text-slate-800 shadow-xl transition-transform duration-300 hover:-translate-y-1 sm:block">
                        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">Deadline terdekat</p>
                        <p class="mt-0.5 text-sm font-bold text-[#0F1F42]">Analisis Data Penjualan</p>
                        <p class="text-[11px] text-slate-500">Selasa, 1 Desember 2026</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- FLOATING HIGHLIGHT BAR (Staggered) -->
        <section class="relative z-10 mx-auto -mt-12 max-w-6xl px-6">
            <div class="grid divide-y divide-slate-200/80 rounded-xl border border-slate-200/80 bg-white shadow-lg shadow-slate-900/5 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                <div v-reveal="0" class="group flex items-center gap-3.5 p-5 transition-colors duration-200 hover:bg-[#FBF8F1]/60">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        📅
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-[#0F1F42]">Kalender terpadu</p>
                        <p class="text-xs text-slate-500">Bulan dan pekan</p>
                    </div>
                </div>
                <div v-reveal="90" class="group flex items-center gap-3.5 p-5 transition-colors duration-200 hover:bg-[#FBF8F1]/60">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        🔄
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-[#0F1F42]">Sinkronisasi project</p>
                        <p class="text-xs text-slate-500">Task, event, notes</p>
                    </div>
                </div>
                <div v-reveal="180" class="group flex items-center gap-3.5 p-5 transition-colors duration-200 hover:bg-[#FBF8F1]/60">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        📄
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-[#0F1F42]">Notes terstruktur</p>
                        <p class="text-xs text-slate-500">Folder bertingkat</p>
                    </div>
                </div>
                <div v-reveal="270" class="group flex items-center gap-3.5 p-5 transition-colors duration-200 hover:bg-[#FBF8F1]/60">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        🔔
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-[#0F1F42]">Penanda waktu</p>
                        <p class="text-xs text-slate-500">Agenda harian</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- FITUR SECTION -->
        <section id="fitur" class="mx-auto max-w-6xl px-6 py-24">
            <div v-reveal="0" class="mb-16">
                <div class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#B88B28]">
                    <span class="h-[1px] w-6 bg-[#B88B28]"></span>
                    Fitur
                </div>
                <h2 class="font-serif text-3xl font-semibold text-[#0F1F42] sm:text-4xl">
                    Dirancang untuk alur kerja akademik
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Setiap modul saling terhubung agar kamu bekerja tanpa berpindah-pindah aplikasi.
                </p>
            </div>

            <!-- Feature 01 -->
            <div class="grid items-center gap-12 lg:grid-cols-12">
                <div v-reveal="0" class="lg:col-span-5">
                    <span class="text-sm font-semibold text-[#D4A843]">01</span>
                    <h3 class="mt-2 font-serif text-2xl font-semibold text-[#0F1F42] sm:text-3xl">
                        Kalender dan task terpadu
                    </h3>
                    <p class="mt-4 text-sm leading-relaxed text-slate-600">
                        Pantau jadwal, centang task yang selesai, dan kelompokkan per tanggal tanpa kehilangan konteks.
                    </p>
                    <ul class="mt-6 space-y-3 text-sm text-slate-600">
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#D4A843]/70 text-[10px] text-[#B88B28]">✓</span>
                            Tampilan bulan dan pekan
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#D4A843]/70 text-[10px] text-[#B88B28]">✓</span>
                            Task dengan centang dan sync ke project
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#D4A843]/70 text-[10px] text-[#B88B28]">✓</span>
                            Penanda jam untuk agenda hari ini
                        </li>
                    </ul>
                </div>

                <div v-reveal="140" class="lg:col-span-7">
                    <div class="group rounded-xl border border-slate-200/80 bg-white p-5 shadow-md shadow-slate-900/5 transition-all duration-300 hover:-translate-y-1.5 hover:border-[#D4A843]/50 hover:shadow-xl">
                        <div v-if="isLoading" class="space-y-3 py-4">
                            <div class="skeleton-shimmer h-5 w-1/3 rounded"></div>
                            <div class="skeleton-shimmer h-12 w-full rounded-lg"></div>
                            <div class="skeleton-shimmer h-12 w-full rounded-lg"></div>
                            <div class="skeleton-shimmer h-12 w-4/5 rounded-lg"></div>
                        </div>
                        <div v-else class="space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <span class="text-sm font-bold text-[#0F1F42]">All Tasks</span>
                                <span class="rounded bg-[#0F1F42] px-2.5 py-1 text-[11px] font-medium text-white">+ Tambah</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center gap-3">
                                    <span class="h-4 w-4 rounded-full border border-slate-300"></span>
                                    <div>
                                        <p class="text-xs font-semibold text-slate-800">Absen Kuliah</p>
                                        <p class="text-[10px] text-slate-400">Sab, 21 Nov 2026 · 16:30</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-medium text-indigo-600">Pemrograman Mobile</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 p-3">
                                <div class="flex items-center gap-3">
                                    <span class="h-4 w-4 rounded-full border border-slate-300"></span>
                                    <div>
                                        <p class="text-xs font-semibold text-slate-800">Revisi proposal proyek</p>
                                        <p class="text-[10px] text-slate-400">Min, 22 Nov 2026 · 20:00</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-700">Cloud Computing</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Feature 02 -->
            <div class="mt-24 grid items-center gap-12 lg:grid-cols-12">
                <div v-reveal="0" class="order-2 lg:order-1 lg:col-span-7">
                    <div class="group rounded-xl border border-slate-200/80 bg-white p-5 shadow-md shadow-slate-900/5 transition-all duration-300 hover:-translate-y-1.5 hover:border-[#D4A843]/50 hover:shadow-xl">
                        <div v-if="isLoading" class="space-y-4 py-4">
                            <div class="skeleton-shimmer h-6 w-1/2 rounded"></div>
                            <div class="skeleton-shimmer h-3 w-full rounded-full"></div>
                            <div class="grid grid-cols-2 gap-3 pt-2">
                                <div class="skeleton-shimmer h-24 rounded-lg"></div>
                                <div class="skeleton-shimmer h-24 rounded-lg"></div>
                            </div>
                        </div>
                        <div v-else>
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-bold text-[#0F1F42]">Analisis Data Penjualan</p>
                                    <p class="text-[11px] text-slate-400">Deadline: Sel, 1 Des 2026</p>
                                </div>
                                <span class="rounded bg-[#D4A843]/15 px-2.5 py-1 text-xs font-semibold text-[#B88B28]">65% Selesai</span>
                            </div>
                            <div class="mb-4 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full w-[65%] rounded-full bg-[#D4A843] transition-all duration-700"></div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-3">
                                    <p class="mb-2 text-[11px] font-semibold text-slate-700">Catatan</p>
                                    <p class="text-[11px] leading-relaxed text-slate-500">
                                        Analisis data penjualan toko online kuartal 4 untuk tugas Data Mining. Dataset tersimpan di folder kelompok.
                                    </p>
                                </div>
                                <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-3">
                                    <p class="mb-2 text-[11px] font-semibold text-slate-700">Tasks Project</p>
                                    <ul class="space-y-1.5 text-[11px] text-slate-600">
                                        <li class="flex items-center gap-2"><span class="text-[#B88B28]">✓</span> Bersihkan & rapikan data</li>
                                        <li class="flex items-center gap-2"><span class="text-[#B88B28]">✓</span> Buat visualisasi grafik</li>
                                        <li class="flex items-center gap-2"><span class="text-slate-300">○</span> Finalisasi laporan akhir</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-reveal="140" class="order-1 lg:order-2 lg:col-span-5">
                    <span class="text-sm font-semibold text-[#D4A843]">02</span>
                    <h3 class="mt-2 font-serif text-2xl font-semibold text-[#0F1F42] sm:text-3xl">
                        Project dengan progres terukur
                    </h3>
                    <p class="mt-4 text-sm leading-relaxed text-slate-600">
                        Satukan task, event, dan notes dalam satu halaman project lengkap dengan deadline dan persentase penyelesaian.
                    </p>
                    <ul class="mt-6 space-y-3 text-sm text-slate-600">
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#D4A843]/70 text-[10px] text-[#B88B28]">✓</span>
                            Progres dihitung otomatis dari task
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#D4A843]/70 text-[10px] text-[#B88B28]">✓</span>
                            Sync atau hapus dari project dengan mudah
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border border-[#D4A843]/70 text-[10px] text-[#B88B28]">✓</span>
                            Catatan project di satu tempat
                        </li>
                    </ul>
                </div>
            </div>

            <!-- 3 Mini Feature Cards (Staggered) -->
            <div class="mt-20 grid gap-6 md:grid-cols-3">
                <div v-reveal="0" class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-[#D4A843]/60 hover:shadow-lg hover:shadow-[#0F1F42]/5">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        📄
                    </div>
                    <h4 class="text-base font-semibold text-[#0F1F42]">Notes dan file</h4>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                        Tulis notes atau unggah PDF, PPT, DOCX, dan gambar. Rapikan di folder bertingkat.
                    </p>
                </div>

                <div v-reveal="120" class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-[#D4A843]/60 hover:shadow-lg hover:shadow-[#0F1F42]/5">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        🔄
                    </div>
                    <h4 class="text-base font-semibold text-[#0F1F42]">Sinkronisasi</h4>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                        Hubungkan task, event, dan notes ke project hanya dengan satu pilihan.
                    </p>
                </div>

                <div v-reveal="240" class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-[#D4A843]/60 hover:shadow-lg hover:shadow-[#0F1F42]/5">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-110">
                        🔔
                    </div>
                    <h4 class="text-base font-semibold text-[#0F1F42]">Penanda waktu</h4>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                        Garis penanda jam dan deadline membantu kamu tidak melewatkan agenda.
                    </p>
                </div>
            </div>
        </section>

        <!-- ALUR KERJA SECTION (Staggered) -->
        <section id="alur-kerja" class="bg-[#0F1F42] py-24 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <div v-reveal="0" class="mb-14">
                    <div class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#D4A843]">
                        <span class="h-[1px] w-6 bg-[#D4A843]"></span>
                        Alur Kerja
                    </div>
                    <h2 class="font-serif text-3xl font-semibold sm:text-4xl">
                        Tiga langkah menuju studi yang terkendali
                    </h2>
                </div>

                <div class="grid gap-10 md:grid-cols-3">
                    <div v-reveal="0" class="group relative">
                        <div class="mb-5 flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[#D4A843]/70 font-serif text-sm font-semibold text-[#D4A843] transition-colors duration-300 group-hover:bg-[#D4A843] group-hover:text-[#0F1F42]">
                                01
                            </span>
                            <div class="hidden h-[1px] flex-1 bg-white/15 md:block"></div>
                        </div>
                        <h3 class="text-lg font-semibold text-white">Catat</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-300">
                            Masukkan jadwal, task, dan notes kuliah ke dalam satu ruang kerja.
                        </p>
                    </div>

                    <div v-reveal="130" class="group relative">
                        <div class="mb-5 flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[#D4A843]/70 font-serif text-sm font-semibold text-[#D4A843] transition-colors duration-300 group-hover:bg-[#D4A843] group-hover:text-[#0F1F42]">
                                02
                            </span>
                            <div class="hidden h-[1px] flex-1 bg-white/15 md:block"></div>
                        </div>
                        <h3 class="text-lg font-semibold text-white">Kelompokkan</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-300">
                            Hubungkan semuanya ke project untuk melihat gambaran utuh.
                        </p>
                    </div>

                    <div v-reveal="260" class="group relative">
                        <div class="mb-5 flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[#D4A843]/70 font-serif text-sm font-semibold text-[#D4A843] transition-colors duration-300 group-hover:bg-[#D4A843] group-hover:text-[#0F1F42]">
                                03
                            </span>
                        </div>
                        <h3 class="text-lg font-semibold text-white">Selesaikan</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-300">
                            Centang task dan pantau progres hingga deadline terpenuhi.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ SECTION -->
        <section id="pertanyaan" class="mx-auto max-w-6xl px-6 py-24">
            <div class="grid gap-12 lg:grid-cols-12">
                <div v-reveal="0" class="lg:col-span-5">
                    <div class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#B88B28]">
                        <span class="h-[1px] w-6 bg-[#B88B28]"></span>
                        Pertanyaan Umum
                    </div>
                    <h2 class="font-serif text-3xl font-semibold text-[#0F1F42] sm:text-4xl">
                        Hal yang sering ditanyakan
                    </h2>
                </div>

                <div class="divide-y divide-slate-200 border-t border-slate-200 lg:col-span-7">
                    <div
                        v-for="(faq, index) in faqs"
                        :key="index"
                        v-reveal="index * 80"
                        class="py-5"
                    >
                        <button
                            type="button"
                            @click="toggleFaq(index)"
                            class="flex w-full items-center justify-between text-left transition-colors duration-200 hover:text-[#B88B28]"
                        >
                            <span class="text-sm font-semibold text-[#0F1F42] sm:text-base">{{ faq.question }}</span>
                            <span class="ml-4 text-xl font-light text-[#D4A843]">
                                {{ openFaqIndex === index ? '−' : '+' }}
                            </span>
                        </button>
                        <p
                            v-show="openFaqIndex === index"
                            class="mt-3 pr-8 text-sm leading-relaxed text-slate-500"
                        >
                            {{ faq.answer }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA BANNER -->
        <section class="relative overflow-hidden bg-[#0F1F42] py-20 text-center text-white">
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.06]"
                style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"
            ></div>
            <div v-reveal="0" class="relative mx-auto max-w-2xl px-6">
                <h2 class="font-serif text-3xl font-semibold sm:text-4xl">
                    Mulai mengatur studimu hari ini.
                </h2>
                <p class="mt-3 text-sm text-slate-300">
                    Bergabung gratis dan rasakan perkuliahan yang lebih terstruktur.
                </p>
                <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                    <Link
                        href="/register"
                        class="rounded-md bg-[#D4A843] px-6 py-3 text-sm font-semibold text-[#0F1F42] transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-xl hover:shadow-[#D4A843]/25 active:translate-y-0 active:scale-95"
                    >
                        Mulai sekarang
                    </Link>
                    <a
                        href="#kontak"
                        class="rounded-md border border-white/25 bg-white/5 px-6 py-3 text-sm font-medium text-white transition-all duration-300 hover:-translate-y-0.5 hover:border-white/50 hover:bg-white/10 active:translate-y-0 active:scale-95"
                    >
                        Hubungi kami
                    </a>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer id="kontak" class="bg-[#081226] py-14 text-slate-400">
            <div class="mx-auto grid max-w-6xl gap-10 px-6 md:grid-cols-12">
                <div class="md:col-span-5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-7 w-7 items-center justify-center rounded border border-[#D4A843]/70 bg-[#142548] text-xs font-bold text-[#D4A843]">
                            S
                        </div>
                        <span class="text-sm font-semibold text-white">StudySync</span>
                    </div>
                    <p class="mt-4 max-w-xs text-xs leading-relaxed text-slate-400">
                        Ruang kerja terstruktur untuk jadwal, tugas, catatan, dan project mahasiswa.
                    </p>
                </div>

                <div class="md:col-span-2">
                    <h4 class="mb-3 text-xs font-semibold text-white">Produk</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#fitur" class="transition-colors hover:text-white">Fitur</a></li>
                        <li><a href="#alur-kerja" class="transition-colors hover:text-white">Alur kerja</a></li>
                        <li><a href="#" class="transition-colors hover:text-white">Pembaruan</a></li>
                    </ul>
                </div>

                <div class="md:col-span-2">
                    <h4 class="mb-3 text-xs font-semibold text-white">Perusahaan</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#" class="transition-colors hover:text-white">Tentang</a></li>
                        <li><a href="#kontak" class="transition-colors hover:text-white">Kontak</a></li>
                        <li><a href="#" class="transition-colors hover:text-white">Karier</a></li>
                    </ul>
                </div>

                <div class="md:col-span-3">
                    <h4 class="mb-3 text-xs font-semibold text-white">Bantuan</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#pertanyaan" class="transition-colors hover:text-white">Pusat bantuan</a></li>
                        <li><a href="#" class="transition-colors hover:text-white">Privasi</a></li>
                        <li><a href="#" class="transition-colors hover:text-white">Syarat layanan</a></li>
                    </ul>
                </div>
            </div>

            <div class="mx-auto mt-12 max-w-6xl border-t border-white/10 px-6 pt-6 text-xs text-slate-500">
                2026 StudySync. Hak cipta dilindungi.
            </div>
        </footer>
    </div>
</template>