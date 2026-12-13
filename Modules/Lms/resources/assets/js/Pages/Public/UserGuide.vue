<script setup>
import { ref } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import {
    GraduationCap,
    BookOpen,
    LogIn,
    LayoutDashboard,
    Video,
    CheckCircle2,
    FileCheck2,
    Award,
    ExternalLink,
    Copy,
    Check,
    Printer,
    HelpCircle,
    ArrowLeft,
    Clock,
    ShieldCheck,
    Sparkles,
    ZoomIn,
    X,
} from "lucide-vue-next";

const props = defineProps({
    appUrl: {
        type: String,
        default: "",
    },
    isLoggedIn: {
        type: Boolean,
        default: false,
    },
});

const copiedKey = ref("");
const previewImage = ref(null);

const fullUrl = (path) => {
    const base =
        props.appUrl ||
        (typeof window !== "undefined" ? window.location.origin : "");
    return `${base}${path}`;
};

const copyLink = async (key, url) => {
    try {
        await navigator.clipboard.writeText(url);
        copiedKey.value = key;
        setTimeout(() => {
            if (copiedKey.value === key) {
                copiedKey.value = "";
            }
        }, 2000);
    } catch {
        // Fallback ignored
    }
};

const printGuide = () => {
    window.print();
};

const quickLinks = [
    {
        key: "login",
        label: "Portal Masuk Peserta (Login LMS)",
        path: "/lms/login",
        desc: "Halaman utama untuk masuk menggunakan email terdaftar & konfirmasi profil.",
        badge: "Wajib Dikunjungi",
    },
    {
        key: "dashboard",
        label: "Dashboard Kelas Peserta",
        path: "/lms/dashboard",
        desc: "Daftar pelatihan yang diikuti, status kehadiran, progres belajar, dan akses sertifikat.",
        badge: "Setelah Login",
    },
    {
        key: "guide",
        label: "Halaman Panduan Pengguna Ini",
        path: "/lms/panduan",
        desc: "Tautan panduan lengkap yang dapat dibagikan kepada seluruh peserta pelatihan.",
        badge: "Panduan",
    },
];

const steps = [
    {
        number: "01",
        title: "Akses Portal & Login Menggunakan Email Terdaftar",
        icon: LogIn,
        color: "indigo",
        linkPath: "/lms/login",
        linkLabel: "Buka Halaman Login LMS",
        images: [
            {
                src: "/images/lms-guide/01-login.png",
                caption: "Contoh tampilan halaman Login LMS dengan email terdaftar (tes@tes.com).",
            },
            {
                src: "/images/lms-guide/02-konfirmasi-profil.png",
                caption: "Tampilan verifikasi profil peserta & centang pernyataan komitmen sebelum masuk Dashboard.",
            },
        ],
        points: [
            "Buka tautan Portal LMS melalui browser HP atau laptop Anda.",
            "Masukkan alamat Email yang Anda gunakan saat mendaftar pelatihan, lalu klik Cek Email.",
            "Sistem akan menampilkan pratinjau data profil Anda (Nama, NIK, Nomor HP, Instansi, dan daftar kelas). Untuk membuka sensor data sensitif, klik ikon mata lalu masukkan NIK Anda.",
            "Pastikan data sudah benar, centang pernyataan komitmen pelatihan, lalu klik Konfirmasi & Masuk ke Dashboard.",
        ],
    },
    {
        number: "02",
        title: "Pilih Kelas Pelatihan di Dashboard Peserta",
        icon: LayoutDashboard,
        color: "blue",
        linkPath: "/lms/dashboard",
        linkLabel: "Buka Dashboard Peserta",
        images: [
            {
                src: "/images/lms-guide/03-dashboard.png",
                caption: "Tampilan Dashboard Peserta yang menampilkan daftar kelas pelatihan dan tombol Masuk Ruang Kelas.",
            },
        ],
        points: [
            "Setelah berhasil masuk, Anda akan melihat ringkasan kelas pelatihan yang diikuti.",
            "Periksa tanggal pelaksanaan, status kehadiran, dan persentase progres belajar Anda.",
            "Klik tombol Masuk Ruang Kelas pada kartu pelatihan untuk mulai mengikuti sesi.",
        ],
    },
    {
        number: "03",
        title: "Ikuti Sesi Online & Lakukan Presensi (Jalur 1)",
        icon: Video,
        color: "rose",
        images: [
            {
                src: "/images/lms-guide/04-ruang-kelas-presensi.png",
                caption: "Tampilan Ruang Kelas Tab 1 (Status Pembelajaran, Online Meeting & Presensi).",
            },
        ],
        points: [
            "Di dalam Ruang Kelas, pilih Tab 1 (Status Pembelajaran & Absensi) untuk melihat jadwal dan tautan Zoom / Online Meeting.",
            "Saat Instruktur/Admin membuka jendela presensi, tombol merah KLIK ABSEN ONLINE SEKARANG akan muncul beserta hitung mundur waktu.",
            "Jika peserta sedang membludak, tombol akan masuk mode Antrian Presensi (Standby). Jangan tutup atau refresh halaman—sistem akan memproses presensi Anda secara otomatis sampai berhasil.",
            "Jika berhalangan hadir saat Live Zoom, setelah sesi selesai Anda tetap dapat memilih Opsi Belajar Mandiri (Susulan) untuk mencatat kehadiran dan membuka Tab Materi.",
        ],
    },
    {
        number: "04",
        title: "Pelajari Materi & Kerjakan Evaluasi / Kuis (Jalur 2)",
        icon: BookOpen,
        color: "emerald",
        images: [
            {
                src: "/images/lms-guide/05-ruang-kelas-materi.png",
                caption: "Tampilan Ruang Kelas Tab 2 (Materi & Evaluasi Pembelajaran).",
            },
        ],
        points: [
            "Setelah presensi tercatat, Tab 2 (Materi & Evaluasi) akan terbuka.",
            "Pelajari seluruh unit dan elemen kompetensi yang tersedia (dokumen PDF, video pembelajaran, atau bahan bacaan).",
            "Klik tombol Tandai Selesai pada setiap materi yang sudah Anda pelajari hingga progres mencapai 100%.",
            "Jika pada unit kompetensi terdapat Kuis / Evaluasi, kerjakan soal yang tersedia hingga lulus.",
        ],
    },
    {
        number: "05",
        title: "Surat Pernyataan & Unduh Sertifikat Kelulusan",
        icon: Award,
        color: "amber",
        points: [
            "Jika kelas mensyaratkan Surat Pernyataan Peserta, lengkapi dan kirimkan formulir surat pernyataan langsung di dalam Ruang Kelas.",
            "Setelah progres belajar mencapai 100%, klik tombol Selesaikan Kelas & Terbitkan Sertifikat.",
            "Sertifikat resmi berformat PDF beserta QR Code verifikasi akan langsung tersedia untuk diunduh melalui Ruang Kelas maupun Dashboard.",
            "Keaslian sertifikat dapat dicek kapan saja dengan memindai QR Code pada sertifikat (tautan /lms/verify/{kode}).",
        ],
    },
];

const faqs = [
    {
        q: "Email saya tidak ditemukan saat login, apa yang harus dilakukan?",
        a: "Pastikan tidak ada spasi tambahan atau salah ketik pada email Anda. Jika tetap tidak ditemukan, hubungi Admin/Panitia Pelatihan BPVP Pangkep untuk memastikan email Anda sudah diimpor ke daftar peserta kelas.",
    },
    {
        q: "Mengapa muncul pesan 'Dalam Antrian Presensi' saat klik tombol absen?",
        a: "Itu adalah fitur pengaman antrian otomatis saat ratusan peserta melakukan presensi bersamaan. Anda cukup tetap standby di halaman tersebut selama beberapa detik tanpa me-refresh browser sampai presensi tercatat berhasil.",
    },
    {
        q: "Mengapa Tab 2 (Materi & Evaluasi) masih terkunci?",
        a: "Untuk pelatihan 1 hari, peserta wajib menyelesaikan presensi terlebih dahulu di Tab 1 (baik melalui Live Online Meeting maupun Belajar Mandiri setelah sesi berakhir) agar Tab 2 otomatis terbuka.",
    },
];
</script>

<template>
    <div
        class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 flex flex-col"
    >
        <Head title="Panduan Pengguna LMS - BPVP Pangkep" />

        <!-- Top Navigation -->
        <header
            class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 sticky top-0 z-30 shadow-xs print:hidden"
        >
            <div
                class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span
                        class="p-2 bg-indigo-600 text-white rounded-xl shadow-sm shrink-0"
                    >
                        <GraduationCap class="w-5 h-5" />
                    </span>
                    <div class="truncate">
                        <h1
                            class="text-sm sm:text-base font-black text-slate-900 dark:text-white leading-tight truncate"
                        >
                            Panduan Pengguna LMS
                        </h1>
                        <p
                            class="text-[11px] text-slate-500 dark:text-slate-400 truncate"
                        >
                            Tutorial Peserta Pelatihan BPVP Pangkep
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="printGuide"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg transition-colors cursor-pointer"
                    >
                        <Printer class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Cetak / PDF</span>
                    </button>
                    <Link
                        :href="isLoggedIn ? '/lms/dashboard' : '/lms/login'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs transition-colors"
                    >
                        <ArrowLeft v-if="isLoggedIn" class="w-3.5 h-3.5" />
                        <LogIn v-else class="w-3.5 h-3.5" />
                        <span>{{
                            isLoggedIn ? "Kembali ke Dashboard" : "Masuk LMS"
                        }}</span>
                    </Link>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
            <!-- Hero Banner -->
            <section
                class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-blue-600 to-indigo-800 text-white p-6 sm:p-10 shadow-lg"
            >
                <div class="relative z-10 max-w-2xl space-y-3">
                    <span
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-white/15 backdrop-blur-xs"
                    >
                        <Sparkles class="w-3.5 h-3.5" />
                        Panduan Resmi Peserta Pelatihan
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight leading-tight">
                        Cara Menggunakan Portal Belajar &amp; Presensi LMS BPVP Pangkep
                    </h2>
                    <p class="text-sm text-indigo-100 leading-relaxed">
                        Ikuti langkah-langkah berikut untuk masuk ke kelas pelatihan,
                        melakukan presensi online, menyelesaikan materi &amp; evaluasi,
                        hingga mengunduh sertifikat kelulusan resmi Anda.
                    </p>
                </div>
            </section>

            <!-- Quick Links Section -->
            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">
                            Tautan Penting untuk Peserta
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Simpan atau bagikan tautan resmi berikut kepada peserta pelatihan.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div
                        v-for="item in quickLinks"
                        :key="item.key"
                        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between gap-4 shadow-2xs hover:border-indigo-300 dark:hover:border-indigo-700 transition-colors"
                    >
                        <div class="space-y-2">
                            <span
                                class="inline-block text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"
                            >
                                {{ item.badge }}
                            </span>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ item.label }}
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                {{ item.desc }}
                            </p>
                            <div
                                class="mt-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 text-[11px] font-mono text-indigo-600 dark:text-indigo-400 break-all"
                            >
                                {{ fullUrl(item.path) }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1 print:hidden">
                            <a
                                :href="item.path"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors"
                            >
                                <ExternalLink class="w-3.5 h-3.5" />
                                Kunjungi
                            </a>
                            <button
                                type="button"
                                @click="copyLink(item.key, fullUrl(item.path))"
                                class="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
                                title="Salin tautan"
                            >
                                <Check
                                    v-if="copiedKey === item.key"
                                    class="w-3.5 h-3.5 text-emerald-600"
                                />
                                <Copy v-else class="w-3.5 h-3.5" />
                                <span>{{
                                    copiedKey === item.key ? "Tersalin" : "Salin"
                                }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Step-by-step Tutorial -->
            <section class="space-y-4">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">
                        Alur Lengkap Mengikuti Pelatihan
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        5 tahapan utama dari login hingga mendapatkan sertifikat kelulusan.
                    </p>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="step in steps"
                        :key="step.number"
                        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-2xs"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                            <div
                                class="flex items-center gap-3 sm:flex-col sm:items-center shrink-0"
                            >
                                <div
                                    class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-sm border border-indigo-100 dark:border-indigo-900"
                                >
                                    <component :is="step.icon" class="w-5 h-5" />
                                </div>
                                <span
                                    class="text-[11px] font-black uppercase tracking-widest text-slate-400"
                                >
                                    Langkah {{ step.number }}
                                </span>
                            </div>

                            <div class="flex-1 space-y-3">
                                <div
                                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                                >
                                    <h4
                                        class="text-base font-extrabold text-slate-900 dark:text-white"
                                    >
                                        {{ step.title }}
                                    </h4>
                                    <a
                                        v-if="step.linkPath"
                                        :href="step.linkPath"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline shrink-0 print:hidden"
                                    >
                                        <span>{{ step.linkLabel }}</span>
                                        <ExternalLink class="w-3.5 h-3.5" />
                                    </a>
                                </div>

                                <ul class="space-y-2">
                                    <li
                                        v-for="(point, idx) in step.points"
                                        :key="idx"
                                        class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed"
                                    >
                                        <CheckCircle2
                                            class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"
                                        />
                                        <span>{{ point }}</span>
                                    </li>
                                </ul>

                                <!-- Step Screenshots -->
                                <div
                                    v-if="step.images && step.images.length"
                                    class="pt-3 grid gap-4"
                                    :class="
                                        step.images.length > 1
                                            ? 'grid-cols-1 md:grid-cols-2'
                                            : 'grid-cols-1'
                                    "
                                >
                                    <figure
                                        v-for="(img, imgIdx) in step.images"
                                        :key="imgIdx"
                                        class="group rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 shadow-2xs"
                                    >
                                        <button
                                            type="button"
                                            @click="previewImage = img"
                                            class="relative block w-full text-left cursor-zoom-in overflow-hidden"
                                            title="Klik untuk memperbesar gambar"
                                        >
                                            <img
                                                :src="img.src"
                                                :alt="img.caption"
                                                loading="lazy"
                                                class="w-full h-auto object-cover transition-transform duration-300 group-hover:scale-[1.01]"
                                            />
                                            <span
                                                class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-900/75 text-white opacity-90 group-hover:opacity-100 transition-opacity print:hidden"
                                            >
                                                <ZoomIn class="w-3.5 h-3.5" />
                                                Perbesar
                                            </span>
                                        </button>
                                        <figcaption
                                            class="px-3.5 py-2.5 text-[11px] text-slate-500 dark:text-slate-400 border-t border-slate-200/70 dark:border-slate-700/70"
                                        >
                                            {{ img.caption }}
                                        </figcaption>
                                    </figure>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Important Notes & FAQ -->
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Tips -->
                <div
                    class="bg-amber-50/70 dark:bg-amber-950/20 rounded-2xl border border-amber-200/80 dark:border-amber-900/50 p-6 space-y-3"
                >
                    <div class="flex items-center gap-2 text-amber-800 dark:text-amber-300">
                        <Clock class="w-5 h-5" />
                        <h3 class="text-sm font-extrabold">
                            Tips Saat Presensi Ramai
                        </h3>
                    </div>
                    <ul class="space-y-2 text-xs text-amber-900/90 dark:text-amber-200/90 leading-relaxed">
                        <li class="flex items-start gap-2">
                            <ShieldCheck class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" />
                            <span>
                                Login ke Ruang Kelas <strong>5–10 menit sebelum</strong> sesi
                                presensi dibuka agar tidak perlu login ulang di waktu puncak.
                            </span>
                        </li>
                        <li class="flex items-start gap-2">
                            <ShieldCheck class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" />
                            <span>
                                Klik tombol absen <strong>cukup satu kali</strong>. Jika muncul
                                status <em>"Dalam Antrian Presensi"</em>, tunggu sebentar hingga
                                sistem otomatis mencatat kehadiran Anda.
                            </span>
                        </li>
                        <li class="flex items-start gap-2">
                            <FileCheck2 class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" />
                            <span>
                                Gunakan browser modern seperti Google Chrome, Edge, atau Safari
                                versi terbaru agar tampilan materi PDF dan sertifikat optimal.
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- FAQ -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4"
                >
                    <div class="flex items-center gap-2 text-slate-900 dark:text-white">
                        <HelpCircle class="w-5 h-5 text-indigo-600" />
                        <h3 class="text-sm font-extrabold">
                            Pertanyaan yang Sering Diajukan (FAQ)
                        </h3>
                    </div>
                    <div class="space-y-3">
                        <div
                            v-for="(faq, idx) in faqs"
                            :key="idx"
                            class="border-b border-slate-100 dark:border-slate-800 last:border-0 pb-3 last:pb-0"
                        >
                            <p class="text-xs font-bold text-slate-900 dark:text-white">
                                {{ faq.q }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                {{ faq.a }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer
            class="border-t border-slate-200 dark:border-slate-800 py-6 text-center text-xs text-slate-400 print:hidden"
        >
            &copy; {{ new Date().getFullYear() }} BPVP Pangkajene dan Kepulauan &mdash;
            Learning Management System (LMS)
        </footer>

        <!-- Lightbox Modal for Zooming Screenshots -->
        <div
            v-if="previewImage"
            @click.self="previewImage = null"
            class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-4 sm:p-8 print:hidden"
        >
            <div
                class="relative max-w-5xl w-full bg-white dark:bg-slate-900 rounded-2xl overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-700"
            >
                <div
                    class="flex items-center justify-between px-4 py-3 border-b border-slate-200 dark:border-slate-800"
                >
                    <p
                        class="text-xs font-bold text-slate-700 dark:text-slate-200 truncate pr-4"
                    >
                        {{ previewImage.caption }}
                    </p>
                    <button
                        type="button"
                        @click="previewImage = null"
                        class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 cursor-pointer"
                        title="Tutup"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <div class="max-h-[80vh] overflow-auto bg-slate-100 dark:bg-slate-950 p-2">
                    <img
                        :src="previewImage.src"
                        :alt="previewImage.caption"
                        class="w-full h-auto rounded-lg"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
