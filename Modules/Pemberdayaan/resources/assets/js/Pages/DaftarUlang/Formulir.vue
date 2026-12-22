<script setup>
import { ref, computed } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import DocumentScannerModal from "../../Components/DocumentScannerModal.vue";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/Components/ui/dialog";
import {
    GraduationCap,
    CheckCircle2,
    AlertCircle,
    Clock,
    ShieldCheck,
    CreditCard,
    ScanLine,
    LogOut,
    Calendar,
    User,
    Eye,
    Sparkles,
} from "lucide-vue-next";

const props = defineProps({
    kelas: { type: Object, required: true },
    pesertaData: { type: Object, required: true },
    siblingClasses: { type: Array, default: () => [] },
});

const page = usePage();
const isLocked = computed(() => props.pesertaData.status_daftar_ulang === "terverifikasi");
const autoOpenScanner = ref(true);

const form = useForm({
    nama: props.pesertaData.nama || "",
    tempat_lahir: props.pesertaData.tempat_lahir || "",
    tanggal_lahir: props.pesertaData.tanggal_lahir || "",
    gender: props.pesertaData.gender || "L",
    pendidikan_terakhir: props.pesertaData.pendidikan_terakhir || "",
    ukuran_baju: props.pesertaData.ukuran_baju || "",
    no_hp: props.pesertaData.no_hp || "",
    email: props.pesertaData.email || "",
    alamat: props.pesertaData.alamat || "",
    nama_bank: props.pesertaData.nama_bank || "",
    nomor_rekening: props.pesertaData.nomor_rekening || "",
    nama_pemilik_rekening: props.pesertaData.nama_pemilik_rekening || props.pesertaData.nama || "",
    foto_ktp: null,
    foto_kk: null,
    foto_ijazah: null,
    foto_buku_rekening: null,
});

const scanPreviews = ref({
    foto_ktp: props.pesertaData.foto_ktp_url || null,
    foto_kk: props.pesertaData.foto_kk_url || null,
    foto_ijazah: props.pesertaData.foto_ijazah_url || null,
    foto_buku_rekening: props.pesertaData.foto_buku_rekening_url || null,
});

const docDefs = [
    {
        key: "foto_ktp",
        label: "1. Foto / Scan KTP",
        hint: "Wajib jelas terbaca NIK & Nama sesuai KTP asli.",
        required: true,
    },
    {
        key: "foto_kk",
        label: "2. Foto / Scan Kartu Keluarga (KK)",
        hint: "Wajib jelas terbaca Nomor KK & tabel anggota keluarga.",
        required: true,
    },
    {
        key: "foto_ijazah",
        label: "3. Foto / Scan Ijazah Terakhir (Opsional)",
        hint: "Opsional — unggah jika sudah memiliki ijazah pendidikan terakhir.",
        required: false,
    },
    {
        key: "foto_buku_rekening",
        label: "4. Foto / Scan Buku Rekening",
        hint: "Wajib terlihat jelas Nama Bank, Nama Pemilik, & Nomor Rekening.",
        required: true,
    },
];

// Pelurus Foto / Document Scanner state
const scannerState = ref({
    open: false,
    fieldKey: "",
    title: "",
    file: null,
    imageUrl: null,
});

const onDocChosen = (docDef, event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    form[docDef.key] = file;
    if (file.type.startsWith("image/")) {
        scanPreviews.value[docDef.key] = URL.createObjectURL(file);
        if (autoOpenScanner.value) {
            scannerState.value = {
                open: true,
                fieldKey: docDef.key,
                title: `Pelurus Foto — ${docDef.label}`,
                file,
                imageUrl: null,
            };
        }
    } else {
        scanPreviews.value[docDef.key] = "PDF";
    }
};

const openScanner = (docDef) => {
    const existingFile = form[docDef.key];
    const existingUrl = scanPreviews.value[docDef.key];
    if (!existingFile && (!existingUrl || existingUrl === "PDF")) return;

    scannerState.value = {
        open: true,
        fieldKey: docDef.key,
        title: `Pelurus Foto — ${docDef.label}`,
        file: existingFile instanceof File ? existingFile : null,
        imageUrl: existingFile instanceof File ? null : existingUrl,
    };
};

const onScannerSaved = ({ file, previewUrl }) => {
    const key = scannerState.value.fieldKey;
    if (!key) return;
    form[key] = file;
    scanPreviews.value[key] = previewUrl;
};

const previewModal = ref(null);
const openPreview = (title, url) => {
    if (!url || url === "PDF") return;
    previewModal.value = { title, url, isPdf: url.toLowerCase().endsWith(".pdf") };
};

const switchClass = (e) => {
    router.get("/pemberdayaan/daftar-ulang/formulir", { kp_id: e.target.value });
};

const submitForm = () => {
    form.post("/pemberdayaan/daftar-ulang/simpan", {
        forceFormData: true,
        preserveScroll: true,
    });
};

const logout = () => {
    router.post("/pemberdayaan/daftar-ulang/keluar");
};
</script>

<template>
    <Head :title="`Daftar Ulang - ${kelas.program_pelatihan}`" />

    <div class="min-h-screen bg-zinc-50 pb-14">
        <!-- Top Navbar -->
        <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white/95 backdrop-blur-xs">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white">
                        <GraduationCap class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-extrabold text-zinc-900">
                            Formulir Daftar Ulang Peserta
                        </h1>
                        <p class="truncate text-[11px] text-zinc-500">
                            Bidang Pemberdayaan &middot; BPVP Pangkep
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <select
                        v-if="siblingClasses.length > 1"
                        :value="pesertaData.kp_id"
                        @change="switchClass"
                        class="h-8 rounded-lg border border-zinc-200 bg-white px-2 text-xs font-semibold"
                    >
                        <option v-for="sc in siblingClasses" :key="sc.kp_id" :value="sc.kp_id">
                            {{ sc.program_pelatihan }} {{ sc.batch ? `(${sc.batch})` : "" }}
                        </option>
                    </select>

                    <Button type="button" variant="outline" size="sm" @click="logout" class="h-8 text-xs border-zinc-200 text-zinc-700">
                        <LogOut class="w-3.5 h-3.5 mr-1.5" />
                        Keluar
                    </Button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 pt-5 space-y-5">
            <!-- Info Kelas Card -->
            <div class="rounded-2xl border border-blue-200 bg-gradient-to-r from-blue-600 to-indigo-600 p-5 text-white shadow-md">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider">
                        {{ pesertaData.status_peserta === "cadangan" ? "Peserta Cadangan" : "Peserta Lulus Utama" }}
                    </span>
                    <span v-if="kelas.batch" class="rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold">
                        {{ kelas.batch }}
                    </span>
                </div>
                <h2 class="mt-2 text-lg sm:text-xl font-extrabold">{{ kelas.program_pelatihan }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-blue-100">
                    <span>Kelas: <strong>{{ kelas.nama_kelas }}</strong></span>
                    <span v-if="kelas.kejuruan">Kejuruan: <strong>{{ kelas.kejuruan }}</strong></span>
                    <span v-if="kelas.tanggal_mulai" class="inline-flex items-center gap-1">
                        <Calendar class="w-3.5 h-3.5" />
                        <strong>
                            {{ kelas.tanggal_selesai && kelas.tanggal_selesai !== kelas.tanggal_mulai ? `${kelas.tanggal_mulai} s/d ${kelas.tanggal_selesai}` : kelas.tanggal_mulai }}
                        </strong>
                    </span>
                </div>
            </div>

            <!-- Flash Messages -->
            <div
                v-if="page.props.flash?.success"
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800 shadow-2xs"
            >
                <CheckCircle2 class="h-4 w-4 text-emerald-600 shrink-0 mt-0.5" />
                <span class="font-semibold">{{ page.props.flash.success }}</span>
            </div>
            <div
                v-if="page.props.flash?.error"
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 shadow-2xs"
            >
                <AlertCircle class="h-4 w-4 text-rose-600 shrink-0 mt-0.5" />
                <span class="font-semibold">{{ page.props.flash.error }}</span>
            </div>

            <!-- Status Verifikasi Banner -->
            <div
                v-if="pesertaData.status_daftar_ulang === 'terverifikasi'"
                class="rounded-2xl border border-emerald-300 bg-emerald-50 p-4 flex items-start gap-3"
            >
                <ShieldCheck class="h-6 w-6 text-emerald-600 shrink-0" />
                <div>
                    <h3 class="text-sm font-bold text-emerald-900">Daftar Ulang Anda Telah Terverifikasi!</h3>
                    <p class="mt-0.5 text-xs text-emerald-700">
                        Seluruh biodata, rekening bank, dan berkas Anda sudah diperiksa dan disetujui oleh panitia Bidang Pemberdayaan. Data telah dikunci agar tetap aman.
                    </p>
                </div>
            </div>

            <div
                v-else-if="pesertaData.status_daftar_ulang === 'perlu_perbaikan'"
                class="rounded-2xl border border-rose-300 bg-rose-50 p-4 flex items-start gap-3"
            >
                <AlertCircle class="h-6 w-6 text-rose-600 shrink-0" />
                <div>
                    <h3 class="text-sm font-bold text-rose-900">Berkas / Data Perlu Perbaikan</h3>
                    <p class="mt-0.5 text-xs text-rose-800">
                        Catatan dari Panitia: <strong>"{{ pesertaData.catatan_verifikasi || 'Mohon periksa dan lengkapi kembali data/foto berkas Anda.' }}"</strong>
                    </p>
                </div>
            </div>

            <div
                v-else-if="pesertaData.status_daftar_ulang === 'menunggu_verifikasi'"
                class="rounded-2xl border border-blue-200 bg-blue-50 p-4 flex items-start gap-3"
            >
                <Clock class="h-5 w-5 text-blue-600 shrink-0 mt-0.5" />
                <div>
                    <h3 class="text-sm font-bold text-blue-900">Data Sudah Terkirim — Menunggu Verifikasi Panitia</h3>
                    <p class="mt-0.5 text-xs text-blue-700">
                        Anda masih dapat memperbarui data atau meluruskan ulang foto berkas di bawah ini sebelum dikunci oleh panitia.
                    </p>
                </div>
            </div>

            <!-- FORM DAFTAR ULANG -->
            <form @submit.prevent="submitForm" class="space-y-5">
                <!-- BAGIAN A: BIODATA LENGKAP -->
                <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs space-y-4">
                    <div class="flex items-center gap-2 border-b border-zinc-100 pb-3">
                        <User class="w-4 h-4 text-blue-600" />
                        <h3 class="text-sm font-bold text-zinc-900">A. Biodata Lengkap Peserta</h3>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">NIK (16 Digit)</label>
                            <Input :model-value="pesertaData.nik" disabled class="h-10 bg-zinc-100 font-mono text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Lengkap (Sesuai KTP) *</label>
                            <Input v-model="form.nama" :disabled="isLocked" required class="h-10 text-sm" />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-600">{{ form.errors.nama }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tempat Lahir *</label>
                            <Input v-model="form.tempat_lahir" :disabled="isLocked" required placeholder="Contoh: Pangkep" class="h-10 text-sm" />
                            <p v-if="form.errors.tempat_lahir" class="mt-1 text-xs text-rose-600">{{ form.errors.tempat_lahir }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Lahir *</label>
                            <Input v-model="form.tanggal_lahir" :disabled="isLocked" type="date" required class="h-10 text-sm" />
                            <p v-if="form.errors.tanggal_lahir" class="mt-1 text-xs text-rose-600">{{ form.errors.tanggal_lahir }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Jenis Kelamin *</label>
                            <select v-model="form.gender" :disabled="isLocked" required class="h-10 w-full rounded-md border border-zinc-200 bg-white px-3 text-sm">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Pendidikan Terakhir *</label>
                            <select v-model="form.pendidikan_terakhir" :disabled="isLocked" required class="h-10 w-full rounded-md border border-zinc-200 bg-white px-3 text-sm">
                                <option value="">-- Pilih Pendidikan Terakhir --</option>
                                <option value="SD">SD / Sederajat</option>
                                <option value="SMP">SMP / Sederajat</option>
                                <option value="SMA/SMK">SMA / SMK / Sederajat</option>
                                <option value="D1/D2/D3">Diploma (D1/D2/D3)</option>
                                <option value="D4/S1">Sarjana (D4/S1)</option>
                                <option value="S2/S3">Pascasarjana (S2/S3)</option>
                            </select>
                            <p v-if="form.errors.pendidikan_terakhir" class="mt-1 text-xs text-rose-600">{{ form.errors.pendidikan_terakhir }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor HP / WhatsApp Aktif *</label>
                            <Input v-model="form.no_hp" :disabled="isLocked" required placeholder="08xxxxxxxxxx" class="h-10 text-sm" />
                            <p v-if="form.errors.no_hp" class="mt-1 text-xs text-rose-600">{{ form.errors.no_hp }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Ukuran Baju</label>
                                <select v-model="form.ukuran_baju" :disabled="isLocked" class="h-10 w-full rounded-md border border-zinc-200 bg-white px-2.5 text-sm">
                                    <option value="">-- Pilih --</option>
                                    <option value="S">S</option>
                                    <option value="M">M</option>
                                    <option value="L">L</option>
                                    <option value="XL">XL</option>
                                    <option value="XXL">XXL</option>
                                    <option value="XXXL">XXXL</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Email</label>
                                <Input v-model="form.email" :disabled="isLocked" type="email" placeholder="email@..." class="h-10 text-sm" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Alamat Lengkap (Sesuai KTP / Domisili) *</label>
                            <textarea
                                v-model="form.alamat"
                                :disabled="isLocked"
                                rows="2"
                                required
                                placeholder="Jalan, RT/RW, Desa/Kelurahan, Kecamatan, Kabupaten/Kota..."
                                class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm"
                            />
                            <p v-if="form.errors.alamat" class="mt-1 text-xs text-rose-600">{{ form.errors.alamat }}</p>
                        </div>
                    </div>
                </section>

                <!-- BAGIAN B: REKENING BANK -->
                <section class="rounded-2xl border border-blue-200 bg-white p-5 shadow-2xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-3">
                        <div class="flex items-center gap-2">
                            <CreditCard class="w-4 h-4 text-blue-600" />
                            <h3 class="text-sm font-bold text-zinc-900">B. Data Rekening Bank Peserta</h3>
                        </div>
                        <button
                            v-if="!isLocked"
                            type="button"
                            @click="form.nama_pemilik_rekening = form.nama"
                            class="text-xs font-semibold text-blue-600 hover:underline"
                        >
                            Samakan Nama Pemilik dgn Nama Saya
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Bank *</label>
                            <input
                                v-model="form.nama_bank"
                                :disabled="isLocked"
                                list="bank-options-peserta"
                                required
                                placeholder="Pilih / ketik nama bank"
                                class="h-10 w-full rounded-md border border-zinc-200 bg-white px-3 text-sm"
                            />
                            <datalist id="bank-options-peserta">
                                <option value="BRI" />
                                <option value="BNI" />
                                <option value="Bank Mandiri" />
                                <option value="BSI (Bank Syariah Indonesia)" />
                                <option value="Bank Sulselbar" />
                                <option value="BCA" />
                                <option value="BTN" />
                            </datalist>
                            <p v-if="form.errors.nama_bank" class="mt-1 text-xs text-rose-600">{{ form.errors.nama_bank }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor Rekening *</label>
                            <Input
                                v-model="form.nomor_rekening"
                                :disabled="isLocked"
                                required
                                inputmode="numeric"
                                placeholder="Masukkan nomor rekening"
                                class="h-10 font-mono text-sm"
                            />
                            <p v-if="form.errors.nomor_rekening" class="mt-1 text-xs text-rose-600">{{ form.errors.nomor_rekening }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Pemilik Rekening *</label>
                            <Input
                                v-model="form.nama_pemilik_rekening"
                                :disabled="isLocked"
                                required
                                placeholder="Sesuai yang tertulis di buku tabungan"
                                class="h-10 text-sm"
                            />
                            <p v-if="form.errors.nama_pemilik_rekening" class="mt-1 text-xs text-rose-600">{{ form.errors.nama_pemilik_rekening }}</p>
                        </div>
                    </div>
                </section>

                <!-- BAGIAN C: UPLOAD & PELURUS FOTO BERKAS -->
                <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-3">
                        <div class="flex items-center gap-2">
                            <ScanLine class="w-4 h-4 text-emerald-600" />
                            <div>
                                <h3 class="text-sm font-bold text-zinc-900">C. Foto / Scan Dokumen Daftar Ulang</h3>
                                <p class="text-[11px] text-zinc-500">
                                    Dilengkapi fitur <strong>Pelurus Foto Otomatis</strong> agar foto dari kamera HP terlihat lurus &amp; jelas seperti hasil mesin scan.
                                </p>
                            </div>
                        </div>

                        <label v-if="!isLocked" class="inline-flex items-center gap-1.5 text-xs text-zinc-600 cursor-pointer">
                            <input v-model="autoOpenScanner" type="checkbox" class="rounded accent-blue-600" />
                            Otomatis buka Pelurus Foto
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div
                            v-for="docDef in docDefs"
                            :key="docDef.key"
                            class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5 flex flex-col justify-between gap-3"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-zinc-900">{{ docDef.label }}</span>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                            scanPreviews[docDef.key]
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : docDef.required
                                                  ? 'bg-amber-100 text-amber-800'
                                                  : 'bg-zinc-200 text-zinc-600',
                                        ]"
                                    >
                                        {{ scanPreviews[docDef.key] ? "Sudah Ada" : docDef.required ? "Wajib" : "Opsional" }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-zinc-500">{{ docDef.hint }}</p>
                            </div>

                            <!-- Preview -->
                            <div
                                v-if="scanPreviews[docDef.key]"
                                class="relative h-40 rounded-lg border border-zinc-200 bg-zinc-900 overflow-hidden flex items-center justify-center"
                            >
                                <img
                                    v-if="scanPreviews[docDef.key] !== 'PDF' && !String(scanPreviews[docDef.key]).toLowerCase().endsWith('.pdf')"
                                    :src="scanPreviews[docDef.key]"
                                    :alt="docDef.label"
                                    class="max-h-full max-w-full object-contain cursor-pointer"
                                    @click="openPreview(docDef.label, scanPreviews[docDef.key])"
                                />
                                <div v-else class="text-xs font-bold text-white">File PDF Terlampir</div>

                                <button
                                    v-if="scanPreviews[docDef.key] !== 'PDF'"
                                    type="button"
                                    @click="openPreview(docDef.label, scanPreviews[docDef.key])"
                                    class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-md bg-black/70 px-2 py-1 text-[10px] font-semibold text-white hover:bg-black"
                                >
                                    <Eye class="w-3 h-3" /> Perbesar
                                </button>
                            </div>

                            <!-- Input & Pelurus -->
                            <div v-if="!isLocked" class="space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <input
                                        type="file"
                                        accept="image/*,.pdf"
                                        @change="onDocChosen(docDef, $event)"
                                        class="flex-1 min-w-0 rounded-lg border border-zinc-200 bg-white p-1.5 text-xs"
                                    />
                                    <Button
                                        v-if="scanPreviews[docDef.key] && scanPreviews[docDef.key] !== 'PDF' && !String(scanPreviews[docDef.key]).toLowerCase().endsWith('.pdf')"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openScanner(docDef)"
                                        class="h-8 px-2.5 text-xs border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold shrink-0"
                                    >
                                        <Sparkles class="w-3.5 h-3.5 mr-1" />
                                        Luruskan Foto
                                    </Button>
                                </div>
                                <p v-if="form.errors[docDef.key]" class="text-xs text-rose-600 font-medium">
                                    {{ form.errors[docDef.key] }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SUBMIT BUTTON -->
                <div v-if="!isLocked" class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-600/20 hover:bg-emerald-500 disabled:opacity-50 transition-colors"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        <span>{{ form.processing ? "Mengirim & Mengkompres Berkas..." : "Simpan & Kirim Data Daftar Ulang" }}</span>
                    </button>
                </div>
            </form>
        </main>

        <!-- MODAL PELURUS FOTO -->
        <DocumentScannerModal
            v-model:open="scannerState.open"
            :file="scannerState.file"
            :image-url="scannerState.imageUrl"
            :title="scannerState.title"
            :output-filename="`${scannerState.fieldKey || 'scan'}-${pesertaData.nik || 'peserta'}.webp`"
            @save="onScannerSaved"
        />

        <!-- LIGHTBOX PREVIEW -->
        <Dialog :open="Boolean(previewModal)" @update:open="(val) => { if (!val) previewModal = null; }">
            <DialogContent v-if="previewModal" class="sm:max-w-[780px] max-h-[90vh] flex flex-col p-5">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold text-zinc-900">{{ previewModal.title }}</DialogTitle>
                </DialogHeader>
                <div class="mt-2 flex-1 min-h-0 overflow-auto flex items-center justify-center bg-zinc-900 rounded-xl p-2">
                    <img v-if="!previewModal.isPdf" :src="previewModal.url" class="max-h-[72vh] max-w-full object-contain rounded" />
                    <iframe v-else :src="previewModal.url" class="h-[72vh] w-full rounded bg-white border-0" />
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
