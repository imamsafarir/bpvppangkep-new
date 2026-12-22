<script setup>
import { ref, watch } from "vue";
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
import UjianCbtPanel from "../../Components/UjianCbtPanel.vue";
import DokumentasiPanel from "../../Components/DokumentasiPanel.vue";
import {
    ClipboardList,
    HelpCircle,
    Upload,
    Download,
    Plus,
    Trash2,
    Pencil,
    Tv,
    UserCheck,
    Search,
    CheckCircle2,
    AlertTriangle,
    ArrowLeft,
    Calendar,
    FileText,
    FileCheck2,
    RefreshCw,
    Camera,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kegiatan: { type: Object, required: true },
    peserta: { type: Object, required: true },
    stats: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: "", status: "" }) },
    pertanyaan: { type: Array, default: () => [] },
    totalMaxScore: { type: Number, default: 0 },
    soalUjian: { type: Array, default: () => [] },
    totalBobotUjian: { type: Number, default: 0 },
    sesiUjianList: { type: Array, default: () => [] },
    dokumentasiList: { type: Array, default: () => [] },
    portalUjianUrl: { type: String, required: true },
    liveTvUrl: { type: String, required: true },
    timSeleksiDashboardUrl: { type: String, required: true },
    skPlaceholders: { type: Object, default: () => ({}) },
});

const activeTab = ref("peserta");
const search = ref(props.filters.search || "");
const statusFilter = ref(props.filters.status || "");

let searchTimer = null;
const applyFilter = () => {
    router.get(
        `/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}`,
        { search: search.value, status: statusFilter.value },
        { preserveState: true, replace: true }
    );
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilter, 350);
});

// --- PESERTA MODAL ---
const showPesertaDialog = ref(false);
const editingPeserta = ref(null);
const pesertaForm = useForm({
    kode_transaksi: "",
    nik: "",
    nama: "",
    no_hp: "",
    email: "",
    gender: "L",
    alamat: "",
    program_pelatihan: "",
    kejuruan: "",
    metode_pelatihan: "",
});

const openCreatePeserta = () => {
    editingPeserta.value = null;
    pesertaForm.reset();
    showPesertaDialog.value = true;
};

const openEditPeserta = (item) => {
    editingPeserta.value = item;
    pesertaForm.kode_transaksi = item.kode_transaksi || "";
    pesertaForm.nik = item.nik || "";
    pesertaForm.nama = item.nama || "";
    pesertaForm.no_hp = item.no_hp || "";
    pesertaForm.email = item.email || "";
    pesertaForm.gender = item.gender || "L";
    pesertaForm.alamat = item.alamat || "";
    pesertaForm.program_pelatihan = item.program_pelatihan || "";
    pesertaForm.kejuruan = item.kejuruan || "";
    pesertaForm.metode_pelatihan = item.metode_pelatihan || "";
    showPesertaDialog.value = true;
};

const submitPeserta = () => {
    if (editingPeserta.value) {
        pesertaForm.put(`/admin/pemberdayaan/seleksi/peserta/${editingPeserta.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showPesertaDialog.value = false;
            },
        });
    } else {
        pesertaForm.post(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/peserta`, {
            preserveScroll: true,
            onSuccess: () => {
                showPesertaDialog.value = false;
                pesertaForm.reset();
            },
        });
    }
};

const deletePeserta = (item) => {
    if (!confirm(`Hapus peserta "${item.nama}"?`)) return;
    router.delete(`/admin/pemberdayaan/seleksi/peserta/${item.id}`, { preserveScroll: true });
};

// --- DOKUMEN SK (TEMPLATE .DOCX, DRAFT SRIKANDI, SK FINAL) ---
const regeneratingSk = ref(false);
const regenerateSkDraft = () => {
    regeneratingSk.value = true;
    router.post(
        `/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/sk/regenerate`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                regeneratingSk.value = false;
            },
        }
    );
};

const showUploadSkFinalDialog = ref(false);
const skFinalForm = useForm({
    nomor_sk: "",
    sk_final: null,
});

const openUploadSkFinal = () => {
    skFinalForm.reset();
    skFinalForm.nomor_sk = props.kegiatan.nomor_sk || "";
    skFinalForm.sk_final = null;
    showUploadSkFinalDialog.value = true;
};

const submitSkFinal = () => {
    skFinalForm.post(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/sk/upload-final`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showUploadSkFinalDialog.value = false;
            skFinalForm.reset();
        },
    });
};

const showUploadTemplateDialog = ref(false);
const templateForm = useForm({
    nama_kegiatan: "",
    tanggal_seleksi: "",
    tanggal_selesai: "",
    status: "aktif",
    keterangan: "",
    nomor_sk: "",
    sk_template: null,
});

const openUploadTemplate = () => {
    templateForm.nama_kegiatan = props.kegiatan.nama_kegiatan || "";
    templateForm.tanggal_seleksi = props.kegiatan.tanggal_seleksi || "";
    templateForm.tanggal_selesai = props.kegiatan.tanggal_selesai || props.kegiatan.tanggal_seleksi || "";
    templateForm.status = props.kegiatan.status || "aktif";
    templateForm.keterangan = props.kegiatan.keterangan || "";
    templateForm.nomor_sk = props.kegiatan.nomor_sk || "";
    templateForm.sk_template = null;
    showUploadTemplateDialog.value = true;
};

const submitTemplate = () => {
    templateForm
        .transform((data) => ({ ...data, _method: "put" }))
        .post(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                showUploadTemplateDialog.value = false;
                templateForm.sk_template = null;
            },
        });
};

const formatDateTimeId = (val) => {
    if (!val) return "";
    try {
        return new Date(val).toLocaleString("id-ID", {
            day: "2-digit",
            month: "short",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    } catch {
        return val;
    }
};

// --- IMPORT SIAPKERJA MODAL ---
const showImportDialog = ref(false);
const importForm = useForm({ file: null });
const handleFileChange = (e) => {
    importForm.file = e.target.files[0] || null;
};
const submitImport = () => {
    importForm.post(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/peserta/import`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showImportDialog.value = false;
            importForm.reset();
        },
    });
};

// --- PERTANYAAN KEGIATAN ---
const editingPertanyaan = ref(null);
const pertanyaanForm = useForm({
    pertanyaan: "",
    max_score: 20,
    urutan: 1,
    is_active: true,
});

const startEditPertanyaan = (q) => {
    editingPertanyaan.value = q;
    pertanyaanForm.pertanyaan = q.pertanyaan;
    pertanyaanForm.max_score = q.max_score;
    pertanyaanForm.urutan = q.urutan;
    pertanyaanForm.is_active = Boolean(q.is_active);
};

const cancelEditPertanyaan = () => {
    editingPertanyaan.value = null;
    pertanyaanForm.reset();
};

const submitPertanyaan = () => {
    if (editingPertanyaan.value) {
        pertanyaanForm.put(`/admin/pemberdayaan/seleksi/pertanyaan/${editingPertanyaan.value.id}`, {
            preserveScroll: true,
            onSuccess: () => cancelEditPertanyaan(),
        });
    } else {
        pertanyaanForm.post(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/pertanyaan`, {
            preserveScroll: true,
            onSuccess: () => pertanyaanForm.reset(),
        });
    }
};

const deletePertanyaan = (q) => {
    if (!confirm("Hapus pertanyaan ini dari kegiatan?")) return;
    router.delete(`/admin/pemberdayaan/seleksi/pertanyaan/${q.id}`, { preserveScroll: true });
};

const statusBadge = (st) => {
    if (st === "selesai") return "bg-emerald-100 text-emerald-700";
    if (st === "dipanggil" || st === "sedang_seleksi") return "bg-blue-100 text-blue-700";
    if (st === "tidak_hadir") return "bg-rose-100 text-rose-700";
    return "bg-amber-100 text-amber-700";
};

const statusLabel = (st) => {
    const map = {
        menunggu: "Menunggu",
        dipanggil: "Dipanggil",
        sedang_seleksi: "Sedang Seleksi",
        selesai: "Selesai",
        tidak_hadir: "Tidak Hadir",
    };
    return map[st] || st;
};

const ujianStatusBadge = (st) => {
    if (st === "selesai") return "bg-emerald-100 text-emerald-700";
    if (st === "berlangsung") return "bg-blue-100 text-blue-700";
    if (st === "paused") return "bg-amber-100 text-amber-700";
    if (st === "locked") return "bg-rose-100 text-rose-700";
    return "bg-zinc-100 text-zinc-500";
};

const ujianStatusLabel = (st) => {
    const map = {
        berlangsung: "Mengerjakan",
        paused: "Dijeda",
        locked: "Terkunci",
        selesai: "Selesai",
    };
    return map[st] || "Belum Ujian";
};

const computeFinalScore = (item) => {
    const scores = [];
    if (props.kegiatan.enable_wawancara && item.total_skor !== null && item.total_skor !== undefined) {
        scores.push(Number(item.total_skor));
    }
    if (props.kegiatan.enable_ujian && item.sesi_ujian && item.sesi_ujian.status === "selesai") {
        scores.push(Number(item.sesi_ujian.total_skor_ujian || 0));
    }
    if (!scores.length) return null;
    const avg = scores.reduce((a, b) => a + b, 0) / scores.length;
    return Number(avg.toFixed(2));
};
</script>

<template>
    <Head :title="`${kegiatan.nama_kegiatan} - Seleksi`" />

    <DashboardLayout>
        <div class="w-full max-w-none space-y-5">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <Link href="/admin/pemberdayaan/seleksi">
                        <Button variant="outline" size="sm" class="h-9 px-2.5 border-zinc-200 text-zinc-600">
                            <ArrowLeft class="w-4 h-4" />
                        </Button>
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                                {{ kegiatan.nama_kegiatan }}
                            </h2>
                            <Badge variant="success" class="text-[11px] uppercase">{{ kegiatan.status }}</Badge>
                        </div>
                        <p class="text-xs text-zinc-500 flex items-center gap-1.5 mt-0.5">
                            <Calendar class="w-3.5 h-3.5 text-zinc-400" />
                            Jadwal Seleksi:
                            <strong>
                                {{
                                    kegiatan.tanggal_selesai && kegiatan.tanggal_selesai !== kegiatan.tanggal_seleksi
                                        ? `${kegiatan.tanggal_seleksi} s/d ${kegiatan.tanggal_selesai}`
                                        : kegiatan.tanggal_seleksi
                                }}
                            </strong>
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

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <div class="rounded-xl border border-zinc-200 bg-white p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-zinc-500">Total Peserta</div>
                    <div class="mt-0.5 text-2xl font-bold text-zinc-900">{{ stats.total }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-amber-700">Menunggu</div>
                    <div class="mt-0.5 text-2xl font-bold text-amber-800">{{ stats.menunggu }}</div>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-blue-700">Dipanggil / Seleksi</div>
                    <div class="mt-0.5 text-2xl font-bold text-blue-800">{{ stats.sedang_seleksi }}</div>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-emerald-700">Selesai</div>
                    <div class="mt-0.5 text-2xl font-bold text-emerald-800">{{ stats.selesai }}</div>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-rose-700">Tidak Hadir</div>
                    <div class="mt-0.5 text-2xl font-bold text-rose-800">{{ stats.tidak_hadir }}</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="border-b border-zinc-200 overflow-x-auto">
                <nav class="-mb-px flex gap-6 whitespace-nowrap">
                    <button
                        @click="activeTab = 'peserta'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'peserta'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <ClipboardList class="h-4 w-4" />
                        Data Peserta ({{ stats.total }})
                    </button>
                    <button
                        @click="activeTab = 'pertanyaan'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'pertanyaan'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <HelpCircle class="h-4 w-4" />
                        Bank Pertanyaan Kegiatan
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                totalMaxScore === 100
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700',
                            ]"
                        >
                            {{ totalMaxScore }}/100
                        </span>
                    </button>
                    <button
                        @click="activeTab = 'ujian'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'ujian'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <FileText class="h-4 w-4" />
                        Ujian CBT (PG/Essay & Token)
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                totalBobotUjian === 100
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700',
                            ]"
                        >
                            {{ totalBobotUjian }}/100
                        </span>
                    </button>
                    <button
                        @click="activeTab = 'dokumentasi'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'dokumentasi'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <Camera class="h-4 w-4" />
                        Dokumentasi
                        <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-semibold text-zinc-700">
                            {{ dokumentasiList.length }}
                        </span>
                    </button>
                    <button
                        @click="activeTab = 'sk'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'sk'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <FileCheck2 v-if="kegiatan.sk_final_path" class="h-4 w-4 text-emerald-600" />
                        <FileText v-else class="h-4 w-4" />
                        Dokumen SK (SRIKANDI)
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                kegiatan.sk_final_path
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : kegiatan.sk_draft_path
                                      ? 'bg-blue-100 text-blue-700'
                                      : 'bg-amber-100 text-amber-700',
                            ]"
                        >
                            {{ kegiatan.sk_final_path ? "Final" : kegiatan.sk_draft_path ? "Draft" : "Belum" }}
                        </span>
                    </button>
                </nav>
            </div>

            <!-- TAB 1: DATA PESERTA -->
            <div v-if="activeTab === 'peserta'" class="space-y-4">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <div class="relative w-full sm:w-72">
                            <Search class="absolute left-3 top-2.5 h-4 w-4 text-zinc-400" />
                            <Input
                                v-model="search"
                                type="text"
                                placeholder="Cari nama, NIK, no antrian, program..."
                                class="h-9 pl-9 text-xs"
                            />
                        </div>
                        <select
                            v-model="statusFilter"
                            @change="applyFilter"
                            class="h-9 rounded-md border border-zinc-200 px-3 text-xs focus:border-blue-500 focus:outline-none"
                        >
                            <option value="">Semua Status</option>
                            <option value="menunggu">Menunggu</option>
                            <option value="dipanggil">Dipanggil</option>
                            <option value="sedang_seleksi">Sedang Seleksi</option>
                            <option value="selesai">Selesai</option>
                            <option value="tidak_hadir">Tidak Hadir</option>
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            :href="`/admin/pemberdayaan/seleksi/kegiatan/${kegiatan.id}/peserta/export${statusFilter ? `?status=${statusFilter}` : ''}`"
                        >
                            <Button variant="outline" size="sm" class="h-9 text-xs border-zinc-200 text-zinc-700 font-semibold">
                                <Download class="w-3.5 h-3.5 mr-1.5 text-emerald-600" />
                                Download SIAPKerja
                            </Button>
                        </a>
                        <Button
                            v-if="canManage"
                            variant="outline"
                            size="sm"
                            @click="showImportDialog = true"
                            class="h-9 text-xs border-emerald-600 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold"
                        >
                            <Upload class="w-3.5 h-3.5 mr-1.5" />
                            Import SIAPKerja
                        </Button>
                        <Button
                            v-if="canManage"
                            size="sm"
                            @click="openCreatePeserta"
                            class="h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                        >
                            <Plus class="w-4 h-4 mr-1.5" />
                            Tambah Peserta
                        </Button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-2xs">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm">
                        <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                            <tr>
                                <th class="px-4 py-3">Antrian</th>
                                <th class="px-4 py-3">Peserta & NIK</th>
                                <th class="px-4 py-3">Kontak</th>
                                <th class="px-4 py-3">Program / Kejuruan</th>
                                <th class="px-4 py-3">Seleksi Wawancara</th>
                                <th class="px-4 py-3">Ujian CBT (PG/Essay)</th>
                                <th class="px-4 py-3">Nilai Akhir</th>
                                <th v-if="canManage" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            <tr v-if="!peserta.data.length">
                                <td colspan="8" class="px-4 py-10 text-center text-xs text-zinc-500">
                                    Belum ada peserta di kegiatan ini. Silakan tambah manual atau import file SIAPKerja.
                                </td>
                            </tr>
                            <tr v-for="item in peserta.data" :key="item.id" class="hover:bg-zinc-50/70">
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-bold text-zinc-900">
                                    {{ item.nomor_antrian }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-zinc-900">{{ item.nama }}</div>
                                    <div class="text-xs text-zinc-500">
                                        NIK: {{ item.nik || "-" }}
                                        <span v-if="item.kode_transaksi"> &middot; {{ item.kode_transaksi }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-zinc-600">
                                    <div>{{ item.no_hp || "-" }}</div>
                                    <div class="text-zinc-400">{{ item.email || "-" }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <template v-if="item.pilihan_pelatihan && item.pilihan_pelatihan.length > 1">
                                        <div class="space-y-1">
                                            <div
                                                v-for="(pil, pIdx) in item.pilihan_pelatihan"
                                                :key="pIdx"
                                                class="rounded-md border border-blue-100 bg-blue-50/60 px-2 py-1"
                                            >
                                                <div class="font-semibold text-blue-900">
                                                    Pilihan {{ pIdx + 1 }}: {{ pil.program_pelatihan }}
                                                </div>
                                                <div v-if="pil.kejuruan" class="text-[11px] text-blue-700/80">
                                                    {{ pil.kejuruan }}
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <div class="font-medium text-zinc-800">{{ item.program_pelatihan || "-" }}</div>
                                        <div class="text-zinc-500">{{ item.kejuruan || "-" }}</div>
                                    </template>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span :class="['inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold', statusBadge(item.status)]">
                                            {{ statusLabel(item.status) }}
                                        </span>
                                        <span v-if="item.total_skor !== null" class="text-xs font-bold text-zinc-900">
                                            {{ item.total_skor }}
                                        </span>
                                    </div>
                                    <div v-if="item.penilai" class="mt-1 text-[11px] font-medium text-zinc-700">
                                        Pewawancara: {{ item.penilai.name }}
                                    </div>
                                    <div v-if="item.meja" class="text-[11px] text-zinc-500">
                                        {{ item.meja.nama_meja }} ({{ item.meja.lokasi }})
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span :class="['inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold', ujianStatusBadge(item.sesi_ujian?.status)]">
                                            {{ ujianStatusLabel(item.sesi_ujian?.status) }}
                                        </span>
                                        <span v-if="item.sesi_ujian" class="text-xs font-bold text-zinc-900">
                                            {{ item.sesi_ujian.total_skor_ujian }}
                                        </span>
                                    </div>
                                    <div v-if="item.sesi_ujian" class="mt-1 text-[11px] text-zinc-500">
                                        PG: {{ item.sesi_ujian.skor_pg }} &middot; Essay: {{ item.sesi_ujian.skor_essay }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span
                                        v-if="computeFinalScore(item) !== null"
                                        class="inline-flex rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-extrabold text-blue-700 border border-blue-100"
                                    >
                                        {{ computeFinalScore(item) }} / 100
                                    </span>
                                    <span v-else class="text-xs text-zinc-400">-</span>
                                </td>
                                <td v-if="canManage" class="whitespace-nowrap px-4 py-3 text-right">
                                    <button
                                        @click="openEditPeserta(item)"
                                        class="mr-2 rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-blue-600"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        @click="deletePeserta(item)"
                                        class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="peserta.links && peserta.links.length > 3" class="flex flex-wrap justify-end gap-1">
                    <Link
                        v-for="(link, idx) in peserta.links"
                        :key="idx"
                        :href="link.url || '#'"
                        v-html="link.label"
                        :class="[
                            'rounded-md border px-3 py-1.5 text-xs font-medium',
                            link.active
                                ? 'border-blue-600 bg-blue-600 text-white'
                                : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50',
                            !link.url ? 'pointer-events-none opacity-50' : '',
                        ]"
                    />
                </div>
            </div>

            <!-- TAB 2: BANK PERTANYAAN KEGIATAN -->
            <div v-if="activeTab === 'pertanyaan'" class="space-y-4">
                <div
                    :class="[
                        'flex items-center justify-between rounded-xl border p-4',
                        totalMaxScore === 100
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                            : 'border-amber-200 bg-amber-50 text-amber-800',
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <CheckCircle2 v-if="totalMaxScore === 100" class="h-5 w-5 text-emerald-600" />
                        <AlertTriangle v-else class="h-5 w-5 text-amber-600" />
                        <div>
                            <div class="text-sm font-semibold">
                                Total Bobot Pertanyaan Kegiatan Ini: {{ totalMaxScore }} / 100
                            </div>
                            <div class="text-xs opacity-90">
                                Perubahan di sini hanya berlaku untuk <strong>{{ kegiatan.nama_kegiatan }}</strong> dan tidak mengubah Master Pertanyaan.
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="canManage" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-bold text-zinc-900">
                        {{ editingPertanyaan ? "Edit Pertanyaan Kegiatan" : "Tambah Pertanyaan Khusus Kegiatan Ini" }}
                    </h3>
                    <form @submit.prevent="submitPertanyaan" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
                        <div class="md:col-span-7">
                            <label class="mb-1 block text-xs font-medium text-zinc-600">Pertanyaan</label>
                            <Input
                                v-model="pertanyaanForm.pertanyaan"
                                type="text"
                                required
                                placeholder="Masukkan pertanyaan wawancara..."
                                class="text-sm"
                            />
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-zinc-600">Bobot Maks (1-100)</label>
                            <Input
                                v-model.number="pertanyaanForm.max_score"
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
                                :disabled="pertanyaanForm.processing"
                                class="flex-1 h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                            >
                                {{ editingPertanyaan ? "Simpan" : "Tambah" }}
                            </Button>
                            <Button
                                v-if="editingPertanyaan"
                                type="button"
                                variant="outline"
                                @click="cancelEditPertanyaan"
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
                                <th class="px-4 py-3">Pertanyaan</th>
                                <th class="px-4 py-3 w-32">Bobot Maks</th>
                                <th v-if="canManage" class="px-4 py-3 w-28 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            <tr v-if="!pertanyaan.length">
                                <td colspan="4" class="px-4 py-8 text-center text-xs text-zinc-500">
                                    Belum ada pertanyaan untuk kegiatan ini.
                                </td>
                            </tr>
                            <tr v-for="(q, idx) in pertanyaan" :key="q.id">
                                <td class="px-4 py-3 font-medium text-zinc-500">{{ idx + 1 }}</td>
                                <td class="px-4 py-3 text-zinc-900">{{ q.pertanyaan }}</td>
                                <td class="px-4 py-3 font-semibold text-blue-700">{{ q.max_score }} poin</td>
                                <td v-if="canManage" class="px-4 py-3 text-right">
                                    <button
                                        @click="startEditPertanyaan(q)"
                                        class="mr-2 rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-blue-600"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        @click="deletePertanyaan(q)"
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

            <!-- TAB 3: UJIAN CBT (PG/ESSAY, TOKEN, & KOREKSI) -->
            <UjianCbtPanel
                v-if="activeTab === 'ujian'"
                :can-manage="canManage"
                :kegiatan="kegiatan"
                :soal-ujian="soalUjian"
                :total-bobot-ujian="totalBobotUjian"
                :sesi-ujian-list="sesiUjianList"
                :portal-ujian-url="portalUjianUrl"
            />

            <!-- TAB 4: DOKUMENTASI KEGIATAN SELEKSI -->
            <DokumentasiPanel
                v-if="activeTab === 'dokumentasi'"
                :kegiatan-id="kegiatan.id"
                tahap="seleksi"
                :can-manage="canManage"
                :items="dokumentasiList"
            />

            <!-- TAB 5: DOKUMEN SK KEGIATAN (SRIKANDI) -->
            <div v-if="activeTab === 'sk'" class="space-y-4">
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div
                            :class="[
                                'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
                                kegiatan.sk_final_path
                                    ? 'bg-emerald-50 text-emerald-600'
                                    : kegiatan.sk_draft_path
                                      ? 'bg-blue-50 text-blue-600'
                                      : 'bg-zinc-100 text-zinc-500',
                            ]"
                        >
                            <FileCheck2 v-if="kegiatan.sk_final_path" class="h-5 w-5" />
                            <FileText v-else class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-zinc-900">Dokumen SK Kegiatan (SRIKANDI)</h3>
                                <span
                                    v-if="kegiatan.sk_final_path"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"
                                >
                                    <CheckCircle2 class="h-3 w-3" />
                                    SK Final (Fix) Tersedia
                                </span>
                                <span
                                    v-else-if="kegiatan.sk_draft_path"
                                    class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700"
                                >
                                    Draft SK Siap SRIKANDI
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700"
                                >
                                    Belum Ada Template SK (.docx)
                                </span>
                            </div>
                            <p class="text-xs text-zinc-500">
                                <span v-if="kegiatan.nomor_sk">
                                    Nomor SK: <strong class="text-zinc-800">{{ kegiatan.nomor_sk }}</strong> &middot;
                                </span>
                                <span v-if="kegiatan.sk_final_path && kegiatan.sk_final_uploaded_at">
                                    SK Final diupload pada {{ formatDateTimeId(kegiatan.sk_final_uploaded_at) }}.
                                </span>
                                <span v-else-if="kegiatan.sk_draft_path">
                                    Draft SK (.docx) sudah digenerate otomatis. Unduh untuk diproses/TTD di SRIKANDI, lalu upload kembali file SK Final-nya di sini.
                                </span>
                                <span v-else>
                                    Upload template SK (.docx) agar sistem otomatis membuat Draft SK siap upload ke SRIKANDI.
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a
                            v-if="kegiatan.sk_draft_path"
                            :href="`/admin/pemberdayaan/seleksi/kegiatan/${kegiatan.id}/sk/draft`"
                        >
                            <Button variant="outline" size="sm" class="h-9 text-xs border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold">
                                <Download class="w-3.5 h-3.5 mr-1.5" />
                                Download Draft SK (.docx)
                            </Button>
                        </a>

                        <Button
                            v-if="canManage && kegiatan.sk_template_path"
                            variant="outline"
                            size="sm"
                            :disabled="regeneratingSk"
                            @click="regenerateSkDraft"
                            class="h-9 text-xs border-zinc-200 text-zinc-700 hover:bg-zinc-50 font-semibold"
                            title="Generate ulang Draft SK dengan data peserta & tim seleksi terbaru"
                        >
                            <RefreshCw :class="['w-3.5 h-3.5 mr-1.5', regeneratingSk ? 'animate-spin' : '']" />
                            Generate Ulang Draft
                        </Button>

                        <Button
                            v-if="canManage"
                            variant="outline"
                            size="sm"
                            @click="openUploadTemplate"
                            class="h-9 text-xs border-zinc-200 text-zinc-700 hover:bg-zinc-50 font-semibold"
                        >
                            <Upload class="w-3.5 h-3.5 mr-1.5" />
                            {{ kegiatan.sk_template_path ? "Ganti Template .docx" : "Upload Template .docx" }}
                        </Button>

                        <a
                            v-if="kegiatan.sk_final_path"
                            :href="`/admin/pemberdayaan/seleksi/kegiatan/${kegiatan.id}/sk/final`"
                        >
                            <Button size="sm" class="h-9 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                                <Download class="w-3.5 h-3.5 mr-1.5" />
                                Download SK Final
                            </Button>
                        </a>

                        <Button
                            v-if="canManage"
                            size="sm"
                            @click="openUploadSkFinal"
                            :class="[
                                'h-9 text-xs font-semibold',
                                kegiatan.sk_final_path
                                    ? 'bg-zinc-800 hover:bg-zinc-900 text-white'
                                    : 'bg-blue-600 hover:bg-blue-700 text-white',
                            ]"
                        >
                            <Upload class="w-3.5 h-3.5 mr-1.5" />
                            {{ kegiatan.sk_final_path ? "Ganti SK Final (Fix)" : "Upload SK Final (Fix)" }}
                        </Button>
                    </div>
                </div>

                <!-- Panduan Placeholder Template SK -->
                <div class="rounded-2xl border border-zinc-200 bg-zinc-50/70 p-4 space-y-2">
                    <div class="text-xs font-bold text-zinc-800">
                        Variabel Otomatis yang Didukung pada Template SK (.docx)
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="(desc, key) in skPlaceholders"
                            :key="key"
                            class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs"
                        >
                            <code class="font-mono font-semibold text-blue-700">{{ key }}</code>
                            <span class="text-[11px] text-zinc-500 text-right">{{ desc }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DIALOG TAMBAH / EDIT PESERTA -->
        <Dialog :open="showPesertaDialog" @update:open="showPesertaDialog = $event">
            <DialogContent class="sm:max-w-[560px] p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        {{ editingPeserta ? "Edit Peserta Seleksi" : "Tambah Peserta Seleksi" }}
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitPeserta" class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Nama Lengkap *</label>
                        <Input v-model="pesertaForm.nama" required class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">NIK</label>
                        <Input v-model="pesertaForm.nik" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Kode Transaksi SIAPKerja</label>
                        <Input v-model="pesertaForm.kode_transaksi" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">No HP</label>
                        <Input v-model="pesertaForm.no_hp" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Email</label>
                        <Input v-model="pesertaForm.email" type="email" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Jenis Kelamin</label>
                        <select v-model="pesertaForm.gender" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Kejuruan</label>
                        <Input v-model="pesertaForm.kejuruan" class="text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Program Pelatihan</label>
                        <Input v-model="pesertaForm.program_pelatihan" class="text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-600">Alamat</label>
                        <textarea v-model="pesertaForm.alamat" rows="2" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                    </div>
                    <DialogFooter class="sm:col-span-2 pt-2">
                        <Button type="button" variant="outline" @click="showPesertaDialog = false">Batal</Button>
                        <Button type="submit" :disabled="pesertaForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Simpan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG IMPORT SIAPKERJA -->
        <Dialog :open="showImportDialog" @update:open="showImportDialog = $event">
            <DialogContent class="sm:max-w-[460px] p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">Import Data SIAPKerja Kemnaker</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitImport" class="mt-2 space-y-4">
                    <p class="text-xs text-zinc-600">
                        Unggah file hasil export transaksi SIAPKerja (<code>.xlsx</code> atau <code>.csv</code>). Seluruh 40 kolom asli akan disimpan utuh dan tanda petik/formula dibersihkan otomatis.
                    </p>
                    <input
                        type="file"
                        accept=".xlsx,.csv,.txt"
                        required
                        @change="handleFileChange"
                        class="w-full rounded-lg border border-zinc-200 p-2 text-sm"
                    />
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showImportDialog = false">Batal</Button>
                        <Button
                            type="submit"
                            :disabled="importForm.processing || !importForm.file"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white"
                        >
                            {{ importForm.processing ? "Mengimpor..." : "Import Sekarang" }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG UPLOAD / GANTI TEMPLATE SK (.DOCX) -->
        <Dialog :open="showUploadTemplateDialog" @update:open="showUploadTemplateDialog = $event">
            <DialogContent class="sm:max-w-[520px] p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        {{ kegiatan.sk_template_path ? "Ganti Template SK (.docx)" : "Upload Template SK (.docx)" }}
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitTemplate" class="mt-2 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor SK (Opsional)</label>
                        <Input
                            v-model="templateForm.nomor_sk"
                            placeholder="Contoh: 188.4/012/BPVP/2026"
                            class="text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">File Template SK (.docx) *</label>
                        <input
                            type="file"
                            accept=".docx"
                            required
                            @change="(e) => (templateForm.sk_template = e.target.files[0] || null)"
                            class="w-full rounded-lg border border-zinc-200 p-2 text-xs"
                        />
                        <p v-if="templateForm.errors.sk_template" class="mt-1 text-xs text-rose-600">
                            {{ templateForm.errors.sk_template }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-[11px] text-zinc-600 space-y-1.5">
                        <div class="font-semibold text-zinc-700">Placeholder otomatis yang didukung di file Word (.docx):</div>
                        <div class="flex flex-wrap gap-1">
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
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showUploadTemplateDialog = false">Batal</Button>
                        <Button
                            type="submit"
                            :disabled="templateForm.processing || !templateForm.sk_template"
                            class="bg-blue-600 hover:bg-blue-700 text-white"
                        >
                            {{ templateForm.processing ? "Memproses Draft..." : "Upload & Generate Draft SK" }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG UPLOAD SK FINAL (FIX) DARI SRIKANDI -->
        <Dialog :open="showUploadSkFinalDialog" @update:open="showUploadSkFinalDialog = $event">
            <DialogContent class="sm:max-w-[480px] p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Upload File SK Final (Fix)
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitSkFinal" class="mt-2 space-y-4">
                    <p class="text-xs text-zinc-600">
                        Unggah file SK final yang sudah disahkan/ditandatangani dari SRIKANDI (format <code>.pdf</code> atau <code>.docx</code>, maks 15 MB).
                    </p>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor SK Final (Opsional)</label>
                        <Input
                            v-model="skFinalForm.nomor_sk"
                            placeholder="Contoh: 188.4/012/BPVP/2026"
                            class="text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">File SK Final (.pdf / .docx) *</label>
                        <input
                            type="file"
                            accept=".pdf,.docx"
                            required
                            @change="(e) => (skFinalForm.sk_final = e.target.files[0] || null)"
                            class="w-full rounded-lg border border-zinc-200 p-2 text-xs"
                        />
                        <p v-if="skFinalForm.errors.sk_final" class="mt-1 text-xs text-rose-600">
                            {{ skFinalForm.errors.sk_final }}
                        </p>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showUploadSkFinalDialog = false">Batal</Button>
                        <Button
                            type="submit"
                            :disabled="skFinalForm.processing || !skFinalForm.sk_final"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white"
                        >
                            {{ skFinalForm.processing ? "Mengupload..." : "Simpan SK Final" }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>
