<script setup>
import { ref, computed } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import { Badge } from "@/Components/ui/badge";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from "@/Components/ui/dialog";
import {
    MapPin,
    Megaphone,
    CheckCircle2,
    AlertTriangle,
    Tv,
    UserX,
    RotateCcw,
    ClipboardCheck,
    Settings2,
    Search,
    Users,
    Filter,
    Calendar,
    LogOut,
    ArrowRight,
    ClipboardList,
} from "lucide-vue-next";

const props = defineProps({
    kegiatanList: { type: Array, default: () => [] },
    activeKegiatan: { type: Object, default: null },
    activeMeja: { type: Object, default: null },
    pesertaDiMeja: { type: Array, default: () => [] },
    antrianMenunggu: { type: Array, default: () => [] },
    riwayatSelesai: { type: Array, default: () => [] },
    pertanyaan: { type: Array, default: () => [] },
    totalMaxScore: { type: Number, default: 0 },
    lokasiSuggestions: { type: Array, default: () => [] },
    mejaTerpakai: { type: Array, default: () => [] },
    kejuruanOptions: { type: Array, default: () => [] },
    liveTvUrl: { type: String, required: true },
});

const formatRentangTanggal = (mulai, selesai) => {
    if (!mulai) return "-";
    if (!selesai || selesai === mulai) return mulai;
    return `${mulai} s/d ${selesai}`;
};

// --- MASUK KEGIATAN (AUTO NOMOR MEJA TERENDAH) ---
const selectedKegiatanToEnter = ref(null);
const masukForm = useForm({
    lokasi: "",
});

const openMasukDialog = (kegiatan) => {
    selectedKegiatanToEnter.value = kegiatan;
    masukForm.lokasi = props.lokasiSuggestions[0] || "";
};

const submitMasukKegiatan = () => {
    if (!selectedKegiatanToEnter.value) return;
    masukForm.post(`/admin/pemberdayaan/tim-seleksi/masuk/${selectedKegiatanToEnter.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedKegiatanToEnter.value = null;
            masukForm.reset();
        },
    });
};

// --- KELUAR MEJA (BEBSKAN NOMOR MEJA UNTUK TERENDAH) ---
const keluarMeja = () => {
    const msg =
        props.pesertaDiMeja.length > 0
            ? `Masih ada ${props.pesertaDiMeja.length} peserta di meja Anda yang akan dikembalikan ke antrian menunggu. Yakin keluar dari ${props.activeMeja?.nama_meja}? Nomor meja akan dibebaskan kembali.`
            : `Yakin keluar dari ${props.activeMeja?.nama_meja}? Nomor meja akan dibebaskan agar bisa dipakai kembali oleh petugas lain.`;
    if (!confirm(msg)) return;
    router.post("/admin/pemberdayaan/tim-seleksi/keluar");
};

// --- UBAH LOKASI MEJA ---
const showLokasiDialog = ref(false);
const lokasiForm = useForm({
    lokasi: props.activeMeja?.lokasi || "",
});

const openLokasiDialog = () => {
    lokasiForm.lokasi = props.activeMeja?.lokasi || "";
    showLokasiDialog.value = true;
};

const submitLokasi = () => {
    if (!props.activeMeja) return;
    lokasiForm.put(`/admin/pemberdayaan/tim-seleksi/meja/${props.activeMeja.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showLokasiDialog.value = false;
        },
    });
};

// --- PANGGIL 1 ATAU LEBIH PESERTA ---
const queueSearch = ref("");
const selectedKejuruan = ref("");
const filteredAntrian = computed(() => {
    const q = queueSearch.value.trim().toLowerCase();
    const kej = selectedKejuruan.value;

    return props.antrianMenunggu.filter((p) => {
        if (kej && (p.kejuruan || "") !== kej) return false;
        if (!q) return true;

        return (
            (p.nama || "").toLowerCase().includes(q) ||
            (p.nomor_antrian || "").toLowerCase().includes(q) ||
            (p.nik || "").toLowerCase().includes(q) ||
            (p.kode_transaksi || "").toLowerCase().includes(q) ||
            (p.no_hp || "").toLowerCase().includes(q) ||
            (p.email || "").toLowerCase().includes(q) ||
            (p.program_pelatihan || "").toLowerCase().includes(q) ||
            (p.kejuruan || "").toLowerCase().includes(q) ||
            (p.alamat || "").toLowerCase().includes(q)
        );
    });
});

const resetQueueFilters = () => {
    queueSearch.value = "";
    selectedKejuruan.value = "";
};

const selectedIds = ref([]);
const callForm = useForm({
    meja_id: props.activeMeja?.id || null,
    peserta_ids: [],
});

const callSelected = () => {
    if (!props.activeMeja || !selectedIds.value.length) return;
    callForm.meja_id = props.activeMeja.id;
    callForm.peserta_ids = selectedIds.value;
    callForm.post("/admin/pemberdayaan/tim-seleksi/panggil", {
        preserveScroll: true,
        onSuccess: () => {
            selectedIds.value = [];
        },
    });
};

// --- PENILAIAN PESERTA ---
const scoringPeserta = ref(null);
const scoreInputs = ref({});
const catatanSeleksi = ref("");

const openScoring = (peserta) => {
    scoringPeserta.value = peserta;
    catatanSeleksi.value = peserta.catatan_seleksi || "";
    const map = {};
    props.pertanyaan.forEach((q) => {
        const existing = peserta.nilai?.find((n) => n.pertanyaan_id === q.id);
        map[q.id] = {
            pertanyaan_id: q.id,
            skor: existing ? Number(existing.skor) : 0,
            catatan: existing?.catatan || "",
        };
    });
    scoreInputs.value = map;
};

const liveTotalScore = computed(() => {
    return Object.values(scoreInputs.value).reduce((sum, item) => sum + (Number(item.skor) || 0), 0);
});

const submitNilai = () => {
    if (!scoringPeserta.value) return;
    router.post(
        `/admin/pemberdayaan/tim-seleksi/peserta/${scoringPeserta.value.id}/nilai`,
        {
            scores: Object.values(scoreInputs.value),
            catatan_seleksi: catatanSeleksi.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                scoringPeserta.value = null;
            },
        }
    );
};

const changeStatus = (peserta, status) => {
    router.patch(
        `/admin/pemberdayaan/tim-seleksi/peserta/${peserta.id}/status`,
        { status },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Dashboard Tim Seleksi - Bidang Pemberdayaan" />

    <DashboardLayout>
        <!-- STATE A: BELUM MASUK KEGIATAN -> PILIH KARTU KEGIATAN SELEKSI -->
        <div v-if="!activeMeja" class="w-full max-w-none space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shadow-2xs">
                        <ClipboardList class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                            Pilih Kegiatan Seleksi
                        </h2>
                        <p class="text-xs text-zinc-500">
                            Pilih kartu kegiatan seleksi yang ingin Anda masuki. Nomor meja diberikan otomatis dari nomor terendah yang kosong.
                        </p>
                    </div>
                </div>
                <a :href="liveTvUrl" target="_blank">
                    <Button size="sm" class="h-9 text-xs bg-zinc-900 hover:bg-zinc-800 text-white font-semibold">
                        <Tv class="w-3.5 h-3.5 mr-1.5" />
                        Live TV Antrian
                    </Button>
                </a>
            </div>

            <div
                v-if="!kegiatanList.length"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center shadow-2xs"
            >
                <Calendar class="h-10 w-10 text-zinc-300 mb-3" />
                <h3 class="text-sm font-bold text-zinc-900">Belum Ada Kegiatan Seleksi Aktif</h3>
                <p class="mt-1 max-w-md text-xs text-zinc-500">
                    Hubungi Admin Bidang Pemberdayaan untuk membuat dan mengaktifkan kegiatan seleksi terlebih dahulu.
                </p>
            </div>

            <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="k in kegiatanList"
                    :key="k.id"
                    class="flex flex-col justify-between rounded-2xl border border-zinc-200/90 bg-white p-5 shadow-2xs hover:border-blue-400 hover:shadow-sm transition-all"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <Badge variant="success" class="text-[11px] uppercase">Aktif</Badge>
                            <span class="rounded-lg bg-blue-50 border border-blue-100 px-2.5 py-0.5 text-xs font-bold text-blue-700">
                                Otomatis: Meja {{ k.next_meja_number }}
                            </span>
                        </div>

                        <h3 class="mt-3 text-base font-bold text-zinc-900">
                            {{ k.nama_kegiatan }}
                        </h3>
                        <p class="mt-1 flex items-center gap-1.5 text-xs text-zinc-500">
                            <Calendar class="h-3.5 w-3.5 text-zinc-400" />
                            {{ formatRentangTanggal(k.tanggal_seleksi, k.tanggal_selesai) }}
                        </p>
                        <p v-if="k.keterangan" class="mt-2 text-xs text-zinc-500 line-clamp-2">
                            {{ k.keterangan }}
                        </p>
                    </div>

                    <div class="mt-4 space-y-3 border-t border-zinc-100 pt-3">
                        <div class="flex items-center justify-between text-xs text-zinc-600">
                            <span>Antrian Menunggu: <strong class="text-amber-700">{{ k.menunggu_count }}</strong></span>
                            <span>Meja Aktif: <strong class="text-zinc-900">{{ k.meja_aktif_count }}</strong></span>
                        </div>
                        <Button
                            size="sm"
                            @click="openMasukDialog(k)"
                            class="w-full h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                        >
                            Masuk & Ambil Meja {{ k.next_meja_number }}
                            <ArrowRight class="w-3.5 h-3.5 ml-1.5" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- STATE B: SUDAH MASUK MEJA -> FULL-WIDTH WORKSPACE WAWANCARA -->
        <div v-else class="w-full max-w-none lg:h-full flex flex-col gap-4">
            <!-- Native Header Section -->
            <div class="shrink-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="h-11 w-11 rounded-2xl bg-blue-600 border border-blue-700 text-white flex flex-col items-center justify-center shadow-2xs shrink-0">
                        <span class="text-[9px] font-semibold uppercase leading-none opacity-80">Meja</span>
                        <span class="text-base font-black leading-tight">{{ activeMeja.nomor_meja }}</span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                                {{ activeMeja.nama_meja }} &mdash; {{ activeKegiatan?.nama_kegiatan }}
                            </h2>
                            <Badge variant="success" class="text-[11px]">Aktif</Badge>
                        </div>
                        <p class="text-xs text-zinc-500 flex items-center gap-1.5 mt-0.5">
                            <MapPin class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                            <span>{{ activeMeja.lokasi }}</span>
                        </p>
                    </div>
                </div>

                <!-- Action Buttons & Inline Stats -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="hidden xl:flex items-center gap-2 mr-1">
                        <span class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                            Menunggu: {{ antrianMenunggu.length }}
                        </span>
                        <span class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">
                            Di Meja: {{ pesertaDiMeja.length }}
                        </span>
                        <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                            Selesai: {{ riwayatSelesai.length }}
                        </span>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="openLokasiDialog"
                        class="h-9 text-xs border-zinc-200 text-zinc-700 hover:bg-zinc-50 shadow-2xs font-semibold"
                    >
                        <Settings2 class="w-3.5 h-3.5 mr-1.5 text-blue-600" />
                        Ubah Lokasi
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="keluarMeja"
                        class="h-9 text-xs border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 shadow-2xs font-semibold"
                    >
                        <LogOut class="w-3.5 h-3.5 mr-1.5" />
                        Keluar Meja
                    </Button>
                    <a :href="liveTvUrl" target="_blank">
                        <Button size="sm" class="h-9 text-xs bg-zinc-900 hover:bg-zinc-800 text-white shadow-xs font-semibold">
                            <Tv class="w-3.5 h-3.5 mr-1.5" />
                            Live TV
                        </Button>
                    </a>
                </div>
            </div>

            <!-- Warning if totalMaxScore != 100 -->
            <div
                v-if="totalMaxScore !== 100"
                class="shrink-0 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800"
            >
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                <div>
                    Total bobot pertanyaan aktif saat ini <strong>{{ totalMaxScore }} / 100</strong>. Minta Admin Pemberdayaan menyetel total bobot tepat <strong>100</strong> sebelum menyimpan nilai.
                </div>
            </div>

            <!-- Full-Width & Full-Height 2-Column Native Workspace -->
            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- KIRI: Antrian Menunggu -->
                <div class="lg:col-span-5 flex flex-col min-h-0 rounded-2xl border border-zinc-200/90 bg-white shadow-2xs overflow-hidden">
                    <div class="shrink-0 border-b border-zinc-100 p-4 space-y-3 bg-zinc-50/40">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <div class="h-7 w-7 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600">
                                    <Users class="w-3.5 h-3.5" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-zinc-900">Antrian Menunggu</h3>
                                    <p class="text-[11px] text-zinc-500">
                                        Menampilkan {{ filteredAntrian.length }} dari {{ antrianMenunggu.length }} peserta
                                    </p>
                                </div>
                            </div>
                            <Button
                                size="sm"
                                @click="callSelected"
                                :disabled="!selectedIds.length || callForm.processing"
                                class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                            >
                                <Megaphone class="w-3.5 h-3.5 mr-1.5" />
                                Panggil ({{ selectedIds.length }})
                            </Button>
                        </div>

                        <div class="space-y-2">
                            <div class="relative">
                                <Search class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <Input
                                    v-model="queueSearch"
                                    type="text"
                                    placeholder="Cari nama, NIK, antrian, HP, email, program, alamat..."
                                    class="h-8 pl-8 text-xs bg-white border-zinc-200"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <Filter class="w-3.5 h-3.5 text-zinc-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        v-model="selectedKejuruan"
                                        class="h-8 w-full rounded-md border border-zinc-200 bg-white pl-8 pr-3 text-xs text-zinc-700 focus:border-blue-500 focus:outline-none"
                                    >
                                        <option value="">Semua Kejuruan</option>
                                        <option v-for="k in kejuruanOptions" :key="k" :value="k">{{ k }}</option>
                                    </select>
                                </div>
                                <Button
                                    v-if="queueSearch || selectedKejuruan"
                                    variant="outline"
                                    size="sm"
                                    @click="resetQueueFilters"
                                    class="h-8 px-2.5 text-xs border-zinc-200 text-zinc-600"
                                >
                                    Reset
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto p-3 space-y-2 max-h-[60vh] lg:max-h-none">
                        <div v-if="!filteredAntrian.length" class="py-12 text-center text-xs text-zinc-400">
                            Tidak ada peserta yang cocok dengan pencarian/filter.
                        </div>
                        <label
                            v-for="p in filteredAntrian"
                            :key="p.id"
                            :class="[
                                'flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-all',
                                selectedIds.includes(p.id)
                                    ? 'border-blue-400 bg-blue-50/60 shadow-2xs'
                                    : 'border-zinc-200/80 bg-white hover:border-zinc-300 hover:bg-zinc-50/60',
                            ]"
                        >
                            <input
                                type="checkbox"
                                :value="p.id"
                                v-model="selectedIds"
                                class="mt-0.5 h-4 w-4 rounded border-zinc-300 text-blue-600"
                            />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate text-sm font-semibold text-zinc-900">{{ p.nama }}</span>
                                    <span class="shrink-0 rounded-md bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-bold text-amber-800">
                                        {{ p.nomor_antrian }}
                                    </span>
                                </div>
                                <div class="mt-0.5 truncate text-xs text-zinc-500">{{ p.program_pelatihan || "-" }}</div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] text-zinc-400">
                                    <span v-if="p.kejuruan" class="rounded bg-zinc-100 px-1.5 py-0.5 font-medium text-zinc-600">
                                        {{ p.kejuruan }}
                                    </span>
                                    <span v-if="p.nik">NIK: {{ p.nik }}</span>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- KANAN: Peserta Sedang di Meja Saya & Riwayat -->
                <div class="lg:col-span-7 flex flex-col min-h-0 gap-4">
                    <div class="flex-[3] flex flex-col min-h-0 rounded-2xl border border-blue-200/90 bg-white shadow-2xs overflow-hidden">
                        <div class="shrink-0 flex items-center justify-between border-b border-zinc-100 px-4 py-3 bg-blue-50/40">
                            <h3 class="text-sm font-bold text-zinc-900">
                                Peserta Sedang di Meja Saya ({{ pesertaDiMeja.length }})
                            </h3>
                            <span class="text-xs font-semibold text-blue-700">
                                {{ activeMeja.nama_meja }} &middot; {{ activeMeja.lokasi }}
                            </span>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto p-4 space-y-3 max-h-[45vh] lg:max-h-none">
                            <div
                                v-if="!pesertaDiMeja.length"
                                class="flex h-full min-h-[140px] items-center justify-center text-center text-xs text-zinc-400"
                            >
                                Belum ada peserta di meja Anda. Centang 1 atau lebih peserta di antrian kiri lalu klik <strong class="mx-1 text-zinc-600">Panggil</strong>.
                            </div>
                            <div
                                v-for="p in pesertaDiMeja"
                                :key="p.id"
                                class="rounded-xl border border-blue-100 bg-blue-50/30 p-3.5"
                            >
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-md bg-blue-600 px-2 py-0.5 font-mono text-xs font-bold text-white">
                                                {{ p.nomor_antrian }}
                                            </span>
                                            <span class="truncate text-sm font-bold text-zinc-900">{{ p.nama }}</span>
                                        </div>
                                        <div class="mt-1 text-xs text-zinc-600">
                                            NIK: {{ p.nik || "-" }} &middot; HP: {{ p.no_hp || "-" }}
                                        </div>
                                        <div class="text-xs text-zinc-500 truncate">
                                            {{ p.program_pelatihan || "-" }} ({{ p.kejuruan || "-" }})
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        <Button
                                            size="sm"
                                            @click="openScoring(p)"
                                            class="h-8 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                                        >
                                            <ClipboardCheck class="w-3.5 h-3.5 mr-1.5" />
                                            Nilai
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            @click="changeStatus(p, 'tidak_hadir')"
                                            class="h-8 text-xs border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100"
                                        >
                                            <UserX class="w-3.5 h-3.5 mr-1" />
                                            Tidak Hadir
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            @click="changeStatus(p, 'menunggu')"
                                            class="h-8 text-xs border-zinc-200 text-zinc-600 hover:bg-zinc-100"
                                        >
                                            <RotateCcw class="w-3.5 h-3.5 mr-1" />
                                            Kembalikan
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex-[2] flex flex-col min-h-0 rounded-2xl border border-zinc-200/90 bg-white shadow-2xs overflow-hidden">
                        <div class="shrink-0 border-b border-zinc-100 px-4 py-3 bg-zinc-50/40">
                            <h3 class="text-sm font-bold text-zinc-900">
                                Riwayat Penilaian Terbaru ({{ riwayatSelesai.length }})
                            </h3>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto px-4 py-2 divide-y divide-zinc-100 max-h-[30vh] lg:max-h-none">
                            <div v-if="!riwayatSelesai.length" class="py-8 text-center text-xs text-zinc-400">
                                Belum ada peserta yang selesai dinilai.
                            </div>
                            <div
                                v-for="r in riwayatSelesai"
                                :key="r.id"
                                class="flex items-center justify-between py-2.5 text-sm"
                            >
                                <div class="min-w-0 pr-3">
                                    <span class="mr-2 font-mono text-xs font-bold text-zinc-500">{{ r.nomor_antrian }}</span>
                                    <span class="font-medium text-zinc-900">{{ r.nama }}</span>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                    <CheckCircle2 class="h-3.5 w-3.5" />
                                    {{ r.total_skor }} / 100
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DIALOG MASUK KEGIATAN (OTOMATIS NOMOR MEJA TERENDAH) -->
        <Dialog :open="Boolean(selectedKegiatanToEnter)" @update:open="(val) => { if (!val) selectedKegiatanToEnter = null; }">
            <DialogContent class="sm:max-w-[500px] p-6">
                <DialogHeader v-if="selectedKegiatanToEnter">
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Masuk: {{ selectedKegiatanToEnter.nama_kegiatan }}
                    </DialogTitle>
                    <p class="text-xs text-zinc-500">
                        Sistem otomatis memberikan nomor meja terendah yang kosong:
                        <strong class="text-blue-700">Meja {{ selectedKegiatanToEnter.next_meja_number }}</strong>
                    </p>
                </DialogHeader>

                <form v-if="selectedKegiatanToEnter" @submit.prevent="submitMasukKegiatan" class="mt-2 space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-zinc-700">Lokasi Meja Anda *</label>
                        <Input
                            v-model="masukForm.lokasi"
                            list="lokasi-suggestions"
                            required
                            placeholder="Contoh: Aula Utama Lt. 1"
                            class="text-sm"
                        />
                        <datalist id="lokasi-suggestions">
                            <option v-for="lok in lokasiSuggestions" :key="lok" :value="lok" />
                        </datalist>
                        <div v-if="lokasiSuggestions.length" class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] text-zinc-500">Saran lokasi tim lain:</span>
                            <button
                                v-for="lok in lokasiSuggestions"
                                :key="lok"
                                type="button"
                                @click="masukForm.lokasi = lok"
                                :class="[
                                    'rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition-colors',
                                    masukForm.lokasi === lok
                                        ? 'border-blue-600 bg-blue-600 text-white'
                                        : 'border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-blue-400',
                                ]"
                            >
                                {{ lok }}
                            </button>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="selectedKegiatanToEnter = null">Batal</Button>
                        <Button type="submit" :disabled="masukForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Masuk & Ambil Meja {{ selectedKegiatanToEnter.next_meja_number }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG UBAH LOKASI MEJA -->
        <Dialog :open="showLokasiDialog" @update:open="showLokasiDialog = $event">
            <DialogContent class="sm:max-w-[460px] p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Ubah Lokasi {{ activeMeja?.nama_meja }}
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitLokasi" class="mt-2 space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-zinc-700">Lokasi Meja *</label>
                        <Input v-model="lokasiForm.lokasi" list="lokasi-suggestions-edit" required class="text-sm" />
                        <datalist id="lokasi-suggestions-edit">
                            <option v-for="lok in lokasiSuggestions" :key="lok" :value="lok" />
                        </datalist>
                        <div v-if="lokasiSuggestions.length" class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] text-zinc-500">Saran lokasi:</span>
                            <button
                                v-for="lok in lokasiSuggestions"
                                :key="lok"
                                type="button"
                                @click="lokasiForm.lokasi = lok"
                                class="rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700 hover:border-blue-400"
                            >
                                {{ lok }}
                            </button>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showLokasiDialog = false">Batal</Button>
                        <Button type="submit" :disabled="lokasiForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Simpan Lokasi
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG PENILAIAN PESERTA -->
        <Dialog :open="Boolean(scoringPeserta)" @update:open="(val) => { if (!val) scoringPeserta = null; }">
            <DialogContent class="sm:max-w-[640px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader v-if="scoringPeserta">
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Penilaian: {{ scoringPeserta.nama }}
                    </DialogTitle>
                    <p class="text-xs text-zinc-500">
                        Antrian {{ scoringPeserta.nomor_antrian }} &middot; Total Skor Saat Ini:
                        <strong class="text-blue-700">{{ liveTotalScore }} / 100</strong>
                    </p>
                </DialogHeader>

                <form v-if="scoringPeserta" @submit.prevent="submitNilai" class="flex-1 min-h-0 flex flex-col gap-4 mt-2">
                    <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-3">
                        <div v-for="(q, idx) in pertanyaan" :key="q.id" class="rounded-xl border border-zinc-200 p-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="text-sm font-medium text-zinc-900">{{ idx + 1 }}. {{ q.pertanyaan }}</div>
                                <span class="shrink-0 rounded bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">
                                    Maks {{ q.max_score }}
                                </span>
                            </div>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-12">
                                <div class="sm:col-span-3">
                                    <Input
                                        v-model.number="scoreInputs[q.id].skor"
                                        type="number"
                                        min="0"
                                        :max="q.max_score"
                                        step="0.5"
                                        required
                                        class="h-8 text-sm font-semibold"
                                    />
                                </div>
                                <div class="sm:col-span-9">
                                    <Input v-model="scoreInputs[q.id].catatan" type="text" placeholder="Catatan singkat (opsional)" class="h-8 text-xs" />
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-600">Catatan Umum Seleksi</label>
                            <textarea
                                v-model="catatanSeleksi"
                                rows="2"
                                placeholder="Kesimpulan / rekomendasi pewawancara..."
                                class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <DialogFooter class="shrink-0 flex items-center justify-between border-t border-zinc-100 pt-3">
                        <div class="text-sm font-bold text-zinc-900 mr-auto">
                            Total Skor: <span class="text-blue-600">{{ liveTotalScore }}</span> / 100
                        </div>
                        <Button type="button" variant="outline" @click="scoringPeserta = null">Batal</Button>
                        <Button type="submit" :disabled="totalMaxScore !== 100" class="bg-emerald-600 hover:bg-emerald-700 text-white">
                            Simpan Nilai & Selesai
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>
