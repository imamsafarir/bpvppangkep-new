<script setup>
import { ref, computed } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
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
    Calendar,
    Users,
    HelpCircle,
    Plus,
    Trash2,
    Pencil,
    Tv,
    UserCheck,
    CheckCircle2,
    AlertTriangle,
    ArrowRight,
    ClipboardList,
    LayoutGrid,
    List,
    Search,
    ArrowUpDown,
    FileText,
    FileCheck2,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kegiatanList: { type: Array, default: () => [] },
    masterPertanyaan: { type: Array, default: () => [] },
    masterTotalMaxScore: { type: Number, default: 0 },
    masterSoalUjian: { type: Array, default: () => [] },
    masterSoalTotalBobot: { type: Number, default: 0 },
    timSeleksi: { type: Array, default: () => [] },
    pegawaiOptions: { type: Array, default: () => [] },
    liveTvUrl: { type: String, required: true },
    timSeleksiDashboardUrl: { type: String, required: true },
    skPlaceholders: { type: Object, default: () => ({}) },
});

const activeTab = ref("kegiatan");
const masterSubTab = ref("wawancara"); // wawancara | cbt

// --- KEGIATAN VIEW MODE, FILTER & SORT ---
const kegiatanViewMode = ref("grid"); // grid | table
const kegiatanSearch = ref("");
const kegiatanStatusFilter = ref("");
const kegiatanSortBy = ref("tanggal_desc"); // tanggal_desc | tanggal_asc | nama_asc | nama_desc | peserta_desc | peserta_asc

const filteredKegiatanList = computed(() => {
    const q = kegiatanSearch.value.trim().toLowerCase();
    const st = kegiatanStatusFilter.value;

    const list = props.kegiatanList.filter((k) => {
        if (st && k.status !== st) return false;
        if (!q) return true;
        return (
            (k.nama_kegiatan || "").toLowerCase().includes(q) ||
            (k.tanggal_seleksi || "").toLowerCase().includes(q) ||
            (k.keterangan || "").toLowerCase().includes(q)
        );
    });

    return [...list].sort((a, b) => {
        switch (kegiatanSortBy.value) {
            case "tanggal_asc":
                return String(a.tanggal_seleksi || "").localeCompare(String(b.tanggal_seleksi || ""));
            case "nama_asc":
                return String(a.nama_kegiatan || "").localeCompare(String(b.nama_kegiatan || ""));
            case "nama_desc":
                return String(b.nama_kegiatan || "").localeCompare(String(a.nama_kegiatan || ""));
            case "peserta_desc":
                return (b.peserta_count || 0) - (a.peserta_count || 0);
            case "peserta_asc":
                return (a.peserta_count || 0) - (b.peserta_count || 0);
            case "tanggal_desc":
            default:
                return String(b.tanggal_seleksi || "").localeCompare(String(a.tanggal_seleksi || ""));
        }
    });
});

const toggleColumnSort = (col) => {
    if (col === "nama") {
        kegiatanSortBy.value = kegiatanSortBy.value === "nama_asc" ? "nama_desc" : "nama_asc";
    } else if (col === "tanggal") {
        kegiatanSortBy.value = kegiatanSortBy.value === "tanggal_desc" ? "tanggal_asc" : "tanggal_desc";
    } else if (col === "peserta") {
        kegiatanSortBy.value = kegiatanSortBy.value === "peserta_desc" ? "peserta_asc" : "peserta_desc";
    }
};

const resetKegiatanFilters = () => {
    kegiatanSearch.value = "";
    kegiatanStatusFilter.value = "";
    kegiatanSortBy.value = "tanggal_desc";
};

// --- KEGIATAN SELEKSI MODAL ---
const showKegiatanDialog = ref(false);
const editingKegiatan = ref(null);
const kegiatanForm = useForm({
    nama_kegiatan: "",
    tanggal_seleksi: new Date().toISOString().slice(0, 10),
    tanggal_selesai: new Date().toISOString().slice(0, 10),
    status: "aktif",
    keterangan: "",
    nomor_sk: "",
    sk_template: null,
});

const openCreateKegiatan = () => {
    editingKegiatan.value = null;
    kegiatanForm.reset();
    const today = new Date().toISOString().slice(0, 10);
    kegiatanForm.tanggal_seleksi = today;
    kegiatanForm.tanggal_selesai = today;
    kegiatanForm.status = "aktif";
    kegiatanForm.nomor_sk = "";
    kegiatanForm.sk_template = null;
    showKegiatanDialog.value = true;
};

const openEditKegiatan = (item) => {
    editingKegiatan.value = item;
    kegiatanForm.nama_kegiatan = item.nama_kegiatan;
    kegiatanForm.tanggal_seleksi = item.tanggal_seleksi;
    kegiatanForm.tanggal_selesai = item.tanggal_selesai || item.tanggal_seleksi;
    kegiatanForm.status = item.status || "aktif";
    kegiatanForm.keterangan = item.keterangan || "";
    kegiatanForm.nomor_sk = item.nomor_sk || "";
    kegiatanForm.sk_template = null;
    showKegiatanDialog.value = true;
};

const formatRentangTanggal = (mulai, selesai) => {
    if (!mulai) return "-";
    if (!selesai || selesai === mulai) return mulai;
    return `${mulai} s/d ${selesai}`;
};

const submitKegiatan = () => {
    if (editingKegiatan.value) {
        kegiatanForm
            .transform((data) => ({ ...data, _method: "put" }))
            .post(`/admin/pemberdayaan/seleksi/kegiatan/${editingKegiatan.value.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    showKegiatanDialog.value = false;
                    kegiatanForm.sk_template = null;
                },
            });
    } else {
        kegiatanForm
            .transform((data) => data)
            .post("/admin/pemberdayaan/seleksi/kegiatan", {
                forceFormData: true,
                onSuccess: () => {
                    showKegiatanDialog.value = false;
                    kegiatanForm.sk_template = null;
                },
            });
    }
};

const deleteKegiatan = (item) => {
    if (!confirm(`Hapus kegiatan "${item.nama_kegiatan}" beserta seluruh peserta & pertanyaannya?`)) return;
    router.delete(`/admin/pemberdayaan/seleksi/kegiatan/${item.id}`, { preserveScroll: true });
};

// --- MASTER PERTANYAAN ---
const editingMaster = ref(null);
const masterForm = useForm({
    pertanyaan: "",
    max_score: 20,
    urutan: 1,
    is_active: true,
});

const startEditMaster = (q) => {
    editingMaster.value = q;
    masterForm.pertanyaan = q.pertanyaan;
    masterForm.max_score = q.max_score;
    masterForm.urutan = q.urutan;
    masterForm.is_active = Boolean(q.is_active);
};

const cancelEditMaster = () => {
    editingMaster.value = null;
    masterForm.reset();
};

const submitMaster = () => {
    if (editingMaster.value) {
        masterForm.put(`/admin/pemberdayaan/seleksi/master-pertanyaan/${editingMaster.value.id}`, {
            preserveScroll: true,
            onSuccess: () => cancelEditMaster(),
        });
    } else {
        masterForm.post("/admin/pemberdayaan/seleksi/master-pertanyaan", {
            preserveScroll: true,
            onSuccess: () => masterForm.reset(),
        });
    }
};

const deleteMaster = (q) => {
    if (!confirm("Hapus pertanyaan ini dari Master Pertanyaan?")) return;
    router.delete(`/admin/pemberdayaan/seleksi/master-pertanyaan/${q.id}`, { preserveScroll: true });
};

// --- MASTER SOAL CBT (PILIHAN GANDA & ESSAY) ---
const showMasterSoalDialog = ref(false);
const editingMasterSoal = ref(null);
const masterSoalForm = useForm({
    tipe: "pg",
    pertanyaan: "",
    gambar_pertanyaan: null,
    opsi_a: "",
    gambar_a: null,
    opsi_b: "",
    gambar_b: null,
    opsi_c: "",
    gambar_c: null,
    opsi_d: "",
    gambar_d: null,
    kunci_jawaban: "A",
    bobot: 10,
});

const openCreateMasterSoal = () => {
    editingMasterSoal.value = null;
    masterSoalForm.reset();
    masterSoalForm.tipe = "pg";
    masterSoalForm.kunci_jawaban = "A";
    masterSoalForm.bobot = 10;
    showMasterSoalDialog.value = true;
};

const openEditMasterSoal = (s) => {
    editingMasterSoal.value = s;
    masterSoalForm.tipe = s.tipe;
    masterSoalForm.pertanyaan = s.pertanyaan || "";
    masterSoalForm.gambar_pertanyaan = null;
    masterSoalForm.opsi_a = s.opsi_a || "";
    masterSoalForm.gambar_a = null;
    masterSoalForm.opsi_b = s.opsi_b || "";
    masterSoalForm.gambar_b = null;
    masterSoalForm.opsi_c = s.opsi_c || "";
    masterSoalForm.gambar_c = null;
    masterSoalForm.opsi_d = s.opsi_d || "";
    masterSoalForm.gambar_d = null;
    masterSoalForm.kunci_jawaban = s.kunci_jawaban || "A";
    masterSoalForm.bobot = s.bobot || 10;
    showMasterSoalDialog.value = true;
};

const submitMasterSoal = () => {
    const url = editingMasterSoal.value
        ? `/admin/pemberdayaan/seleksi/master-soal/${editingMasterSoal.value.id}`
        : "/admin/pemberdayaan/seleksi/master-soal";

    masterSoalForm.post(url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showMasterSoalDialog.value = false;
            masterSoalForm.reset();
        },
    });
};

const deleteMasterSoal = (s) => {
    if (!confirm("Hapus soal ini dari Master Soal CBT?")) return;
    router.delete(`/admin/pemberdayaan/seleksi/master-soal/${s.id}`, { preserveScroll: true });
};

// --- TIM SELEKSI ---
const timForm = useForm({ user_id: "" });
const submitTim = () => {
    timForm.post("/admin/pemberdayaan/seleksi/tim", {
        preserveScroll: true,
        onSuccess: () => timForm.reset(),
    });
};
const removeTim = (item) => {
    if (!confirm(`Hapus ${item.user?.name} dari Tim Seleksi?`)) return;
    router.delete(`/admin/pemberdayaan/seleksi/tim/${item.id}`, { preserveScroll: true });
};

const statusBadgeVariant = (st) => {
    if (st === "aktif") return "success";
    if (st === "selesai") return "secondary";
    return "outline";
};
</script>

<template>
    <Head title="Seleksi - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="w-full max-w-none space-y-6">
            <!-- Native Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shadow-2xs">
                        <ClipboardList class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                            Seleksi Bidang Pemberdayaan
                        </h2>
                        <p class="text-xs text-zinc-500">
                            Buat kegiatan seleksi, atur Master Pertanyaan (otomatis disalin ke kegiatan baru), dan kelola Tim Seleksi.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="timSeleksiDashboardUrl">
                        <Button variant="outline" size="sm" class="h-9 text-xs border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold">
                            <UserCheck class="w-3.5 h-3.5 mr-1.5" />
                            Dashboard Tim Seleksi
                        </Button>
                    </Link>
                    <a :href="liveTvUrl" target="_blank">
                        <Button size="sm" class="h-9 text-xs bg-zinc-900 hover:bg-zinc-800 text-white font-semibold">
                            <Tv class="w-3.5 h-3.5 mr-1.5" />
                            Live TV Antrian
                        </Button>
                    </a>
                </div>
            </div>

            <!-- Tabs -->
            <div class="border-b border-zinc-200">
                <nav class="-mb-px flex gap-6">
                    <button
                        @click="activeTab = 'kegiatan'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'kegiatan'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <Calendar class="h-4 w-4" />
                        Kegiatan Seleksi ({{ kegiatanList.length }})
                    </button>
                    <button
                        @click="activeTab = 'master'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'master'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <HelpCircle class="h-4 w-4" />
                        Master Pertanyaan
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                masterTotalMaxScore === 100
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700',
                            ]"
                        >
                            {{ masterTotalMaxScore }}/100
                        </span>
                    </button>
                    <button
                        @click="activeTab = 'tim'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'tim'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <Users class="h-4 w-4" />
                        Tim Seleksi ({{ timSeleksi.length }})
                    </button>
                </nav>
            </div>

            <!-- TAB 1: DAFTAR KEGIATAN SELEKSI -->
            <div v-if="activeTab === 'kegiatan'" class="space-y-4">
                <!-- Toolbar: Search, Filter Status, Sort, View Toggle, & Create Button -->
                <div class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white p-3.5 shadow-2xs lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <div class="relative w-full sm:w-64">
                            <Search class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2" />
                            <Input
                                v-model="kegiatanSearch"
                                type="text"
                                placeholder="Cari nama kegiatan / tanggal..."
                                class="h-9 pl-8 text-xs border-zinc-200"
                            />
                        </div>

                        <select
                            v-model="kegiatanStatusFilter"
                            class="h-9 rounded-md border border-zinc-200 bg-white px-3 text-xs text-zinc-700 focus:border-blue-500 focus:outline-none"
                        >
                            <option value="">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="draft">Draft</option>
                            <option value="selesai">Selesai</option>
                        </select>

                        <select
                            v-model="kegiatanSortBy"
                            class="h-9 rounded-md border border-zinc-200 bg-white px-3 text-xs text-zinc-700 focus:border-blue-500 focus:outline-none"
                        >
                            <option value="tanggal_desc">Urut: Tanggal Terbaru</option>
                            <option value="tanggal_asc">Urut: Tanggal Terlama</option>
                            <option value="nama_asc">Urut: Nama (A - Z)</option>
                            <option value="nama_desc">Urut: Nama (Z - A)</option>
                            <option value="peserta_desc">Urut: Peserta Terbanyak</option>
                            <option value="peserta_asc">Urut: Peserta Tersedikit</option>
                        </select>

                        <Button
                            v-if="kegiatanSearch || kegiatanStatusFilter || kegiatanSortBy !== 'tanggal_desc'"
                            variant="outline"
                            size="sm"
                            @click="resetKegiatanFilters"
                            class="h-9 text-xs border-zinc-200 text-zinc-600"
                        >
                            Reset
                        </Button>
                    </div>

                    <div class="flex items-center justify-between gap-2 lg:justify-end">
                        <!-- Mode Grid / Tabel Switcher -->
                        <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                            <button
                                type="button"
                                @click="kegiatanViewMode = 'grid'"
                                :class="[
                                    'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors',
                                    kegiatanViewMode === 'grid'
                                        ? 'bg-white text-blue-600 shadow-2xs'
                                        : 'text-zinc-500 hover:text-zinc-700',
                                ]"
                                title="Tampilan Grid"
                            >
                                <LayoutGrid class="w-3.5 h-3.5" />
                                Grid
                            </button>
                            <button
                                type="button"
                                @click="kegiatanViewMode = 'table'"
                                :class="[
                                    'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors',
                                    kegiatanViewMode === 'table'
                                        ? 'bg-white text-blue-600 shadow-2xs'
                                        : 'text-zinc-500 hover:text-zinc-700',
                                ]"
                                title="Tampilan Tabel"
                            >
                                <List class="w-3.5 h-3.5" />
                                Tabel
                            </button>
                        </div>

                        <Button
                            v-if="canManage"
                            size="sm"
                            @click="openCreateKegiatan"
                            class="h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                        >
                            <Plus class="w-4 h-4 mr-1.5" />
                            Buat Kegiatan
                        </Button>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-if="!filteredKegiatanList.length"
                    class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center shadow-2xs"
                >
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                        <Calendar class="h-6 w-6" />
                    </div>
                    <h3 class="text-sm font-bold text-zinc-900">
                        {{ kegiatanList.length ? "Tidak Ada Kegiatan yang Cocok" : "Belum Ada Kegiatan Seleksi" }}
                    </h3>
                    <p class="mt-1 max-w-md text-xs text-zinc-500">
                        <template v-if="kegiatanList.length">
                            Coba ubah kata kunci pencarian atau filter status.
                        </template>
                        <template v-else>
                            Buat kegiatan seleksi pertama Anda. Pertanyaan dari <strong>Master Pertanyaan</strong> akan otomatis disalin ke dalam kegiatan baru.
                        </template>
                    </p>
                    <Button
                        v-if="canManage && !kegiatanList.length"
                        size="sm"
                        @click="openCreateKegiatan"
                        class="mt-4 h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                    >
                        <Plus class="w-4 h-4 mr-1.5" />
                        Buat Kegiatan Seleksi
                    </Button>
                </div>

                <!-- MODE GRID -->
                <div v-else-if="kegiatanViewMode === 'grid'" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div
                        v-for="k in filteredKegiatanList"
                        :key="k.id"
                        class="flex flex-col justify-between rounded-2xl border border-zinc-200/90 bg-white p-5 shadow-2xs hover:border-blue-300 transition-colors"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <Badge :variant="statusBadgeVariant(k.status)" class="text-[11px] uppercase">
                                        {{ k.status }}
                                    </Badge>
                                    <span
                                        v-if="k.sk_final_path"
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 border border-emerald-200"
                                    >
                                        <FileCheck2 class="h-3 w-3" />
                                        SK Final
                                    </span>
                                    <span
                                        v-else-if="k.sk_draft_path"
                                        class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200"
                                    >
                                        <FileText class="h-3 w-3" />
                                        Draft SK SRIKANDI
                                    </span>
                                </div>
                                <div v-if="canManage" class="flex items-center gap-1">
                                    <button
                                        @click="openEditKegiatan(k)"
                                        class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-blue-600"
                                        title="Edit Kegiatan"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        @click="deleteKegiatan(k)"
                                        class="rounded-lg p-1.5 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                        title="Hapus Kegiatan"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            <h3 class="mt-2.5 text-base font-bold text-zinc-900">
                                {{ k.nama_kegiatan }}
                            </h3>
                            <p class="mt-1 flex items-center gap-1.5 text-xs text-zinc-500">
                                <Calendar class="h-3.5 w-3.5 text-zinc-400" />
                                Jadwal: <strong class="text-zinc-700">{{ formatRentangTanggal(k.tanggal_seleksi, k.tanggal_selesai) }}</strong>
                            </p>
                            <p v-if="k.keterangan" class="mt-2 text-xs text-zinc-500 line-clamp-2">
                                {{ k.keterangan }}
                            </p>
                        </div>

                        <div class="mt-4 space-y-3 border-t border-zinc-100 pt-3">
                            <div class="flex items-center justify-between text-xs text-zinc-600">
                                <span>Peserta: <strong class="text-zinc-900">{{ k.peserta_count }}</strong></span>
                                <span>
                                    Pertanyaan: <strong class="text-zinc-900">{{ k.pertanyaan_count }}</strong>
                                    (Bobot:
                                    <strong :class="Number(k.total_bobot) === 100 ? 'text-emerald-600' : 'text-amber-600'">
                                        {{ Number(k.total_bobot || 0) }}/100
                                    </strong>)
                                </span>
                            </div>
                            <Link :href="`/admin/pemberdayaan/seleksi/kegiatan/${k.id}`" class="block">
                                <Button size="sm" class="w-full h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                    Kelola Kegiatan
                                    <ArrowRight class="w-3.5 h-3.5 ml-1.5" />
                                </Button>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- MODE TABEL -->
                <div v-else class="overflow-x-auto rounded-2xl border border-zinc-200/90 bg-white shadow-2xs">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm">
                        <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                            <tr>
                                <th class="px-4 py-3">
                                    <button @click="toggleColumnSort('nama')" class="inline-flex items-center gap-1 hover:text-zinc-900">
                                        Nama Kegiatan
                                        <ArrowUpDown class="w-3.5 h-3.5 text-zinc-400" />
                                    </button>
                                </th>
                                <th class="px-4 py-3">
                                    <button @click="toggleColumnSort('tanggal')" class="inline-flex items-center gap-1 hover:text-zinc-900">
                                        Tanggal Seleksi
                                        <ArrowUpDown class="w-3.5 h-3.5 text-zinc-400" />
                                    </button>
                                </th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">
                                    <button @click="toggleColumnSort('peserta')" class="inline-flex items-center gap-1 hover:text-zinc-900">
                                        Peserta
                                        <ArrowUpDown class="w-3.5 h-3.5 text-zinc-400" />
                                    </button>
                                </th>
                                <th class="px-4 py-3">Pertanyaan & Bobot</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            <tr v-for="k in filteredKegiatanList" :key="k.id" class="hover:bg-zinc-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-zinc-900">{{ k.nama_kegiatan }}</div>
                                    <div v-if="k.keterangan" class="text-xs text-zinc-500 line-clamp-1">{{ k.keterangan }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs font-medium text-zinc-700">
                                    {{ formatRentangTanggal(k.tanggal_seleksi, k.tanggal_selesai) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <Badge :variant="statusBadgeVariant(k.status)" class="text-[11px] uppercase">
                                            {{ k.status }}
                                        </Badge>
                                        <span
                                            v-if="k.sk_final_path"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 border border-emerald-200"
                                        >
                                            <FileCheck2 class="h-3 w-3" />
                                            SK Final
                                        </span>
                                        <span
                                            v-else-if="k.sk_draft_path"
                                            class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200"
                                        >
                                            <FileText class="h-3 w-3" />
                                            Draft SK
                                        </span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-zinc-900">
                                    {{ k.peserta_count }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-zinc-600">
                                    {{ k.pertanyaan_count }} soal &middot;
                                    <strong :class="Number(k.total_bobot) === 100 ? 'text-emerald-600' : 'text-amber-600'">
                                        {{ Number(k.total_bobot || 0) }}/100
                                    </strong>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Link :href="`/admin/pemberdayaan/seleksi/kegiatan/${k.id}`">
                                            <Button size="sm" class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                                Kelola
                                                <ArrowRight class="w-3.5 h-3.5 ml-1" />
                                            </Button>
                                        </Link>
                                        <button
                                            v-if="canManage"
                                            @click="openEditKegiatan(k)"
                                            class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-blue-600"
                                            title="Edit Kegiatan"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="canManage"
                                            @click="deleteKegiatan(k)"
                                            class="rounded-lg p-1.5 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                            title="Hapus Kegiatan"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: MASTER PERTANYAAN (WAWANCARA & PILIHAN GANDA / ESSAY) -->
            <div v-if="activeTab === 'master'" class="space-y-4">
                <!-- Sub-tab Switcher -->
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        @click="masterSubTab = 'wawancara'"
                        :class="[
                            'inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-xs font-bold transition-colors',
                            masterSubTab === 'wawancara'
                                ? 'border-blue-600 bg-blue-600 text-white shadow-2xs'
                                : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50',
                        ]"
                    >
                        Master Wawancara
                        <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px]">
                            {{ masterTotalMaxScore }}/100
                        </span>
                    </button>
                    <button
                        @click="masterSubTab = 'cbt'"
                        :class="[
                            'inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-xs font-bold transition-colors',
                            masterSubTab === 'cbt'
                                ? 'border-blue-600 bg-blue-600 text-white shadow-2xs'
                                : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50',
                        ]"
                    >
                        Master Pilihan Ganda & Essay (CBT)
                        <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px]">
                            {{ masterSoalTotalBobot }}/100
                        </span>
                    </button>
                </div>

                <!-- SUB-TAB 1: MASTER WAWANCARA -->
                <div v-if="masterSubTab === 'wawancara'" class="space-y-4">
                    <div
                        :class="[
                            'flex items-center justify-between rounded-xl border p-4',
                            masterTotalMaxScore === 100
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                : 'border-amber-200 bg-amber-50 text-amber-800',
                        ]"
                    >
                        <div class="flex items-center gap-3">
                            <CheckCircle2 v-if="masterTotalMaxScore === 100" class="h-5 w-5 text-emerald-600" />
                            <AlertTriangle v-else class="h-5 w-5 text-amber-600" />
                            <div>
                                <div class="text-sm font-semibold">
                                    Total Bobot Master Wawancara Aktif: {{ masterTotalMaxScore }} / 100
                                </div>
                                <div class="text-xs opacity-90">
                                    Otomatis disalin ke tab <strong>Bank Pertanyaan Kegiatan</strong> setiap kali Anda membuat Kegiatan Seleksi baru.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="canManage" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs">
                        <h3 class="text-sm font-bold text-zinc-900">
                            {{ editingMaster ? "Edit Master Pertanyaan Wawancara" : "Tambah Master Pertanyaan Wawancara" }}
                        </h3>
                        <form @submit.prevent="submitMaster" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div class="md:col-span-7">
                                <label class="mb-1 block text-xs font-medium text-zinc-600">Pertanyaan</label>
                                <Input
                                    v-model="masterForm.pertanyaan"
                                    type="text"
                                    required
                                    placeholder="Contoh: Motivasi mengikuti pelatihan dan rencana setelah lulus"
                                    class="text-sm"
                                />
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-zinc-600">Bobot Maks (1-100)</label>
                                <Input
                                    v-model.number="masterForm.max_score"
                                    type="number"
                                    min="1"
                                    max="100"
                                    required
                                    class="text-sm"
                                />
                            </div>
                            <div class="md:col-span-3 flex items-end gap-2">
                                <Button
                                    type="submit"
                                    :disabled="masterForm.processing"
                                    class="flex-1 h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                                >
                                    {{ editingMaster ? "Simpan" : "Tambah" }}
                                </Button>
                                <Button
                                    v-if="editingMaster"
                                    type="button"
                                    variant="outline"
                                    @click="cancelEditMaster"
                                    class="h-9 text-xs"
                                >
                                    Batal
                                </Button>
                            </div>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-zinc-200 bg-white shadow-2xs overflow-hidden">
                        <table class="min-w-full divide-y divide-zinc-200 text-sm">
                            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                                <tr>
                                    <th class="px-4 py-3 w-16">No</th>
                                    <th class="px-4 py-3">Pertanyaan Wawancara Master</th>
                                    <th class="px-4 py-3 w-32">Bobot Maks</th>
                                    <th v-if="canManage" class="px-4 py-3 w-28 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                <tr v-if="!masterPertanyaan.length">
                                    <td colspan="4" class="px-4 py-8 text-center text-xs text-zinc-500">
                                        Belum ada Master Pertanyaan Wawancara.
                                    </td>
                                </tr>
                                <tr v-for="(q, idx) in masterPertanyaan" :key="q.id">
                                    <td class="px-4 py-3 font-medium text-zinc-500">{{ idx + 1 }}</td>
                                    <td class="px-4 py-3 text-zinc-900">{{ q.pertanyaan }}</td>
                                    <td class="px-4 py-3 font-semibold text-blue-700">{{ q.max_score }} poin</td>
                                    <td v-if="canManage" class="px-4 py-3 text-right">
                                        <button
                                            @click="startEditMaster(q)"
                                            class="mr-2 rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-blue-600"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button
                                            @click="deleteMaster(q)"
                                            class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SUB-TAB 2: MASTER PILIHAN GANDA & ESSAY (CBT) -->
                <div v-if="masterSubTab === 'cbt'" class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div
                            :class="[
                                'flex items-center gap-3 rounded-xl border px-4 py-3 text-xs',
                                masterSoalTotalBobot === 100
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                    : 'border-amber-200 bg-amber-50 text-amber-800',
                            ]"
                        >
                            <CheckCircle2 v-if="masterSoalTotalBobot === 100" class="h-5 w-5 text-emerald-600 shrink-0" />
                            <AlertTriangle v-else class="h-5 w-5 text-amber-600 shrink-0" />
                            <div>
                                <div class="font-semibold">
                                    Total Bobot Master Soal CBT (PG & Essay): {{ masterSoalTotalBobot }} / 100
                                </div>
                                <div class="opacity-90">
                                    Otomatis disalin ke tab <strong>Ujian CBT</strong> setiap kali Anda membuat Kegiatan Seleksi baru.
                                </div>
                            </div>
                        </div>

                        <Button
                            v-if="canManage"
                            size="sm"
                            @click="openCreateMasterSoal"
                            class="h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold shrink-0"
                        >
                            <Plus class="w-4 h-4 mr-1.5" />
                            Tambah Master Soal PG / Essay
                        </Button>
                    </div>

                    <div class="rounded-2xl border border-zinc-200 bg-white shadow-2xs overflow-hidden">
                        <table class="min-w-full divide-y divide-zinc-200 text-sm">
                            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                                <tr>
                                    <th class="px-4 py-3 w-12">No</th>
                                    <th class="px-4 py-3 w-32">Tipe</th>
                                    <th class="px-4 py-3">Pertanyaan & Gambar</th>
                                    <th class="px-4 py-3 w-20">Kunci</th>
                                    <th class="px-4 py-3 w-24">Bobot</th>
                                    <th v-if="canManage" class="px-4 py-3 w-28 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                <tr v-if="!masterSoalUjian.length">
                                    <td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">
                                        Belum ada Master Soal Pilihan Ganda / Essay.
                                    </td>
                                </tr>
                                <tr v-for="(s, idx) in masterSoalUjian" :key="s.id">
                                    <td class="px-4 py-3 font-medium text-zinc-500">{{ idx + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <Badge :variant="s.tipe === 'pg' ? 'info' : 'secondary'" class="text-[11px] uppercase">
                                            {{ s.tipe === "pg" ? "Pilihan Ganda" : "Essay" }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-zinc-900 font-medium line-clamp-2">{{ s.pertanyaan }}</div>
                                        <img
                                            v-if="s.gambar_pertanyaan_url"
                                            :src="s.gambar_pertanyaan_url"
                                            class="mt-1.5 h-14 rounded border border-zinc-200 object-contain"
                                        />
                                    </td>
                                    <td class="px-4 py-3 font-mono font-bold text-emerald-700">
                                        {{ s.tipe === "pg" ? s.kunci_jawaban : "-" }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-blue-700">{{ s.bobot }}</td>
                                    <td v-if="canManage" class="px-4 py-3 text-right">
                                        <button
                                            @click="openEditMasterSoal(s)"
                                            class="mr-2 rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-blue-600"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button
                                            @click="deleteMasterSoal(s)"
                                            class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 3: TIM SELEKSI -->
            <div v-if="activeTab === 'tim'" class="space-y-4">
                <div v-if="canManage" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-bold text-zinc-900">Tambah Pegawai ke Tim Seleksi</h3>
                    <p class="mt-0.5 text-xs text-zinc-500">
                        Pegawai yang ditambahkan otomatis mendapatkan role <code>tim_seleksi_pemberdayaan</code> untuk membuka Dashboard Tim Seleksi.
                    </p>
                    <form @submit.prevent="submitTim" class="mt-3 flex flex-col gap-3 sm:flex-row">
                        <select
                            v-model="timForm.user_id"
                            required
                            class="flex-1 rounded-lg border border-zinc-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        >
                            <option value="">-- Pilih Pegawai --</option>
                            <option v-for="u in pegawaiOptions" :key="u.id" :value="u.id">
                                {{ u.name }} ({{ u.email }})
                            </option>
                        </select>
                        <Button
                            type="submit"
                            :disabled="timForm.processing"
                            class="h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                        >
                            <Plus class="w-4 h-4 mr-1.5" />
                            Tambahkan
                        </Button>
                    </form>
                </div>

                <div class="rounded-2xl border border-zinc-200 bg-white shadow-2xs overflow-hidden">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm">
                        <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                            <tr>
                                <th class="px-4 py-3">Nama Pegawai</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Status</th>
                                <th v-if="canManage" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            <tr v-if="!timSeleksi.length">
                                <td colspan="4" class="px-4 py-8 text-center text-xs text-zinc-500">
                                    Belum ada pegawai yang ditugaskan sebagai Tim Seleksi.
                                </td>
                            </tr>
                            <tr v-for="t in timSeleksi" :key="t.id">
                                <td class="px-4 py-3 font-medium text-zinc-900">{{ t.user?.name }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ t.user?.email }}</td>
                                <td class="px-4 py-3">
                                    <Badge variant="success" class="text-[11px]">Aktif</Badge>
                                </td>
                                <td v-if="canManage" class="px-4 py-3 text-right">
                                    <button
                                        @click="removeTim(t)"
                                        class="rounded p-1.5 text-rose-600 hover:bg-rose-50"
                                        title="Hapus dari Tim Seleksi"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- DIALOG BUAT / EDIT KEGIATAN SELEKSI -->
        <Dialog :open="showKegiatanDialog" @update:open="showKegiatanDialog = $event">
            <DialogContent class="sm:max-w-[560px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        {{ editingKegiatan ? "Edit Kegiatan Seleksi" : "Buat Kegiatan Seleksi Baru" }}
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitKegiatan" class="mt-2 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kegiatan Seleksi *</label>
                        <Input
                            v-model="kegiatanForm.nama_kegiatan"
                            required
                            placeholder="Contoh: Seleksi Pelatihan PBK Gelombang 1 Tahun 2026"
                            class="text-sm"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Mulai Seleksi *</label>
                            <Input
                                v-model="kegiatanForm.tanggal_seleksi"
                                type="date"
                                required
                                class="text-sm"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Selesai Seleksi *</label>
                            <Input
                                v-model="kegiatanForm.tanggal_selesai"
                                type="date"
                                :min="kegiatanForm.tanggal_seleksi"
                                required
                                class="text-sm"
                            />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Status</label>
                            <select
                                v-model="kegiatanForm.status"
                                class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm focus:border-blue-500 focus:outline-none"
                            >
                                <option value="aktif">Aktif</option>
                                <option value="draft">Draft</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor SK (Opsional)</label>
                            <Input
                                v-model="kegiatanForm.nomor_sk"
                                placeholder="Contoh: 188.4/012/BPVP/2026"
                                class="text-sm"
                            />
                        </div>
                    </div>

                    <!-- Upload Template SK (.docx) -->
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-bold text-zinc-800">
                                Template SK (.docx) — Otomatis Jadi Draft SRIKANDI
                            </label>
                            <span
                                v-if="editingKegiatan?.sk_template_path"
                                class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2 py-0.5"
                            >
                                Template sudah terpasang
                            </span>
                        </div>
                        <input
                            type="file"
                            accept=".docx"
                            @change="(e) => (kegiatanForm.sk_template = e.target.files[0] || null)"
                            class="w-full rounded-lg border border-zinc-200 bg-white p-1.5 text-xs"
                        />
                        <p v-if="kegiatanForm.errors.sk_template" class="text-[11px] text-rose-600">
                            {{ kegiatanForm.errors.sk_template }}
                        </p>
                        <div class="text-[11px] text-zinc-600 leading-relaxed">
                            <span class="font-semibold text-zinc-700">Variabel otomatis yang bisa dipasang di Word (.docx):</span>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <code
                                    v-for="(desc, key) in skPlaceholders"
                                    :key="key"
                                    :title="desc"
                                    class="rounded bg-white border border-zinc-200 px-1.5 py-0.5 text-[10px] font-mono text-blue-700"
                                >
                                    {{ key }}
                                </code>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan (Opsional)</label>
                        <textarea
                            v-model="kegiatanForm.keterangan"
                            rows="2"
                            placeholder="Catatan singkat kegiatan..."
                            class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        />
                    </div>

                    <p v-if="!editingKegiatan" class="rounded-lg bg-blue-50 px-3 py-2 text-[11px] text-blue-700">
                        Info: <strong>{{ masterPertanyaan.length }} pertanyaan wawancara</strong> dan <strong>{{ masterSoalUjian.length }} soal CBT (PG/Essay)</strong> dari Master akan otomatis disalin ke kegiatan baru ini.
                    </p>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showKegiatanDialog = false">
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :disabled="kegiatanForm.processing"
                            class="bg-blue-600 hover:bg-blue-700 text-white"
                        >
                            {{ editingKegiatan ? "Simpan Perubahan" : "Buat & Masuk Kegiatan" }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG TAMBAH / EDIT MASTER SOAL CBT (PG & ESSAY) -->
        <Dialog :open="showMasterSoalDialog" @update:open="showMasterSoalDialog = $event">
            <DialogContent class="sm:max-w-[680px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        {{ editingMasterSoal ? "Edit Master Soal CBT" : "Tambah Master Soal CBT (PG / Essay)" }}
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitMasterSoal" class="flex-1 min-h-0 flex flex-col gap-3 mt-2">
                    <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Tipe Soal *</label>
                                <select v-model="masterSoalForm.tipe" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                    <option value="pg">Pilihan Ganda (A/B/C/D)</option>
                                    <option value="essay">Essay</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Bobot Skor *</label>
                                <Input v-model.number="masterSoalForm.bobot" type="number" min="1" max="100" required class="h-9 text-sm" />
                            </div>
                            <div v-if="masterSoalForm.tipe === 'pg'">
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Kunci Jawaban *</label>
                                <select v-model="masterSoalForm.kunci_jawaban" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm font-bold">
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Pertanyaan *</label>
                            <textarea v-model="masterSoalForm.pertanyaan" rows="3" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Gambar Pertanyaan (Opsional)</label>
                            <input type="file" accept="image/*" @change="(e) => (masterSoalForm.gambar_pertanyaan = e.target.files[0] || null)" class="w-full rounded-lg border border-zinc-200 p-1.5 text-xs" />
                        </div>

                        <div v-if="masterSoalForm.tipe === 'pg'" class="space-y-3 border-t border-zinc-100 pt-3">
                            <div v-for="opt in ['a', 'b', 'c', 'd']" :key="opt" class="rounded-xl border border-zinc-200 p-3 space-y-2 bg-zinc-50/40">
                                <label class="block text-xs font-bold uppercase text-zinc-700">Opsi {{ opt.toUpperCase() }}</label>
                                <Input v-model="masterSoalForm[`opsi_${opt}`]" :placeholder="`Teks pilihan ${opt.toUpperCase()} (opsional jika pakai gambar)`" class="h-8 text-sm bg-white" />
                                <input type="file" accept="image/*" @change="(e) => (masterSoalForm[`gambar_${opt}`] = e.target.files[0] || null)" class="w-full rounded border border-zinc-200 bg-white p-1 text-xs" />
                            </div>
                        </div>
                    </div>

                    <DialogFooter class="shrink-0 pt-2 border-t border-zinc-100">
                        <Button type="button" variant="outline" @click="showMasterSoalDialog = false">Batal</Button>
                        <Button type="submit" :disabled="masterSoalForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Simpan Master Soal
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>
