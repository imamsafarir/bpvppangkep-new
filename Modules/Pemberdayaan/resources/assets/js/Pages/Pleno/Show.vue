<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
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
import DokumentasiPanel from "../../Components/DokumentasiPanel.vue";
import {
    Scale,
    Plus,
    Pencil,
    Trash2,
    ArrowRightLeft,
    Users,
    Layers,
    History,
    Search,
    CheckCircle2,
    PanelLeftClose,
    PanelLeftOpen,
    PanelRightClose,
    PanelRightOpen,
    GripVertical,
    Eye,
    MessageSquareText,
    FileText,
    FileCheck2,
    Upload,
    Download,
    RefreshCw,
    Camera,
    ArrowLeft,
    ArrowRight,
    GraduationCap,
    User,
    MapPin,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kegiatanList: { type: Array, default: () => [] },
    activeKegiatan: { type: Object, default: null },
    kelasList: { type: Array, default: () => [] },
    pesertaList: { type: Array, default: () => [] },
    recentLogs: { type: Array, default: () => [] },
    dokumentasiList: { type: Array, default: () => [] },
    plenoPlaceholders: { type: Object, default: () => ({}) },
});

// --- RESIZABLE SPLIT PANE & HIDE/SHOW CONTROLS ---
const splitContainerRef = ref(null);
const leftWidthPercent = ref(42);
const showLeftPane = ref(true);
const showRightPane = ref(true);
const isDragging = ref(false);

const startDragging = (e) => {
    e.preventDefault();
    isDragging.value = true;
    document.body.style.cursor = "col-resize";
    document.body.style.userSelect = "none";
};

const onMouseMove = (e) => {
    if (!isDragging.value || !splitContainerRef.value) return;
    const rect = splitContainerRef.value.getBoundingClientRect();
    if (rect.width <= 0) return;
    const rawPct = ((e.clientX - rect.left) / rect.width) * 100;
    leftWidthPercent.value = Math.min(78, Math.max(22, Math.round(rawPct * 10) / 10));
};

const stopDragging = () => {
    if (!isDragging.value) return;
    isDragging.value = false;
    document.body.style.cursor = "";
    document.body.style.userSelect = "";
};

const toggleLeftPane = () => {
    if (showLeftPane.value && !showRightPane.value) {
        showRightPane.value = true;
    }
    showLeftPane.value = !showLeftPane.value;
};

const toggleRightPane = () => {
    if (showRightPane.value && !showLeftPane.value) {
        showLeftPane.value = true;
    }
    showRightPane.value = !showRightPane.value;
};

onMounted(() => {
    window.addEventListener("mousemove", onMouseMove);
    window.addEventListener("mouseup", stopDragging);
});

onUnmounted(() => {
    window.removeEventListener("mousemove", onMouseMove);
    window.removeEventListener("mouseup", stopDragging);
});

// --- FILTERS & SEARCH ---
const search = ref("");
const filterPenempatan = ref("");
const filterPilihan = ref("");
const showLogsDialog = ref(false);

const changeKegiatan = (e) => {
    router.get(`/admin/pemberdayaan/pleno/kegiatan/${e.target.value}`);
};

const allPilihanOptions = computed(() => {
    const set = new Set();
    props.pesertaList.forEach((p) => {
        (p.pilihan_pelatihan || []).forEach((pil) => {
            if (pil.program_pelatihan) set.add(pil.program_pelatihan);
        });
    });
    return Array.from(set).sort();
});

const stats = computed(() => {
    let utama = 0;
    let cadangan = 0;
    let tidakLulus = 0;
    let belum = 0;

    props.pesertaList.forEach((p) => {
        const kat = p.penempatan?.kategori;
        if (kat === "utama") utama++;
        else if (kat === "cadangan") cadangan++;
        else if (kat === "tidak_lulus") tidakLulus++;
        else belum++;
    });

    return {
        total: props.pesertaList.length,
        utama,
        cadangan,
        tidakLulus,
        belum,
    };
});

const filteredPeserta = computed(() => {
    const q = search.value.trim().toLowerCase();
    const fp = filterPenempatan.value;
    const fpil = filterPilihan.value;

    return props.pesertaList.filter((p) => {
        const kat = p.penempatan?.kategori || "belum";
        if (fp && kat !== fp) return false;

        if (fpil) {
            const hasChoice = (p.pilihan_pelatihan || []).some(
                (c) => c.program_pelatihan === fpil
            );
            if (!hasChoice) return false;
        }

        if (!q) return true;
        const choicesText = (p.pilihan_pelatihan || [])
            .map((c) => `${c.program_pelatihan || ""} ${c.kejuruan || ""}`)
            .join(" ")
            .toLowerCase();

        return (
            (p.nama || "").toLowerCase().includes(q) ||
            (p.nik || "").toLowerCase().includes(q) ||
            (p.nomor_antrian || "").toLowerCase().includes(q) ||
            (p.pewawancara || "").toLowerCase().includes(q) ||
            (p.catatan_seleksi || "").toLowerCase().includes(q) ||
            choicesText.includes(q)
        );
    });
});

// --- DETAIL LENGKAP PESERTA MODAL ---
const detailPeserta = ref(null);
const openDetailPeserta = (peserta) => {
    detailPeserta.value = peserta;
};
const openDetailFromCard = (penempatanItem) => {
    const found = props.pesertaList.find((p) => p.id === penempatanItem.peserta_id);
    if (found) detailPeserta.value = found;
};

// --- MODAL BUAT / EDIT KELAS RENCANA ---
const showKelasDialog = ref(false);
const editingKelas = ref(null);
const kelasForm = useForm({
    kegiatan_id: props.activeKegiatan?.id || null,
    nama_kelas: "",
    kejuruan: "",
    kuota_utama: 16,
    keterangan: "",
});

const openCreateKelas = () => {
    editingKelas.value = null;
    kelasForm.reset();
    kelasForm.kegiatan_id = props.activeKegiatan?.id || null;
    kelasForm.kuota_utama = 16;
    showKelasDialog.value = true;
};

const openEditKelas = (k) => {
    editingKelas.value = k;
    kelasForm.kegiatan_id = k.kegiatan_id;
    kelasForm.nama_kelas = k.nama_kelas;
    kelasForm.kejuruan = k.kejuruan || "";
    kelasForm.kuota_utama = k.kuota_utama || 16;
    kelasForm.keterangan = k.keterangan || "";
    showKelasDialog.value = true;
};

const submitKelas = () => {
    if (editingKelas.value) {
        kelasForm.put(`/admin/pemberdayaan/pleno/kelas/${editingKelas.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showKelasDialog.value = false),
        });
    } else {
        kelasForm.post("/admin/pemberdayaan/pleno/kelas", {
            preserveScroll: true,
            onSuccess: () => {
                showKelasDialog.value = false;
                kelasForm.reset();
            },
        });
    }
};

const deleteKelas = (k) => {
    if (!confirm(`Hapus kelas rencana "${k.nama_kelas}"?`)) return;
    router.delete(`/admin/pemberdayaan/pleno/kelas/${k.id}`, { preserveScroll: true });
};

// --- MODAL ATUR / PINDAHKAN PESERTA ---
const selectedPeserta = ref(null);
const assignForm = useForm({
    kegiatan_id: props.activeKegiatan?.id || null,
    peserta_id: null,
    kelas_id: "",
    kategori: "utama",
    catatan: "",
});

const openAssignDialog = (peserta) => {
    detailPeserta.value = null;
    selectedPeserta.value = peserta;
    assignForm.kegiatan_id = props.activeKegiatan?.id || null;
    assignForm.peserta_id = peserta.id;
    assignForm.kelas_id = peserta.penempatan?.kelas_id || (props.kelasList[0]?.id ?? "");
    assignForm.kategori = peserta.penempatan?.kategori || "utama";
    assignForm.catatan = peserta.penempatan?.catatan || "";
};

const openAssignFromCard = (penempatanItem) => {
    const found = props.pesertaList.find((p) => p.id === penempatanItem.peserta_id);
    if (found) openAssignDialog(found);
};

const submitAssign = () => {
    assignForm.post("/admin/pemberdayaan/pleno/assign", {
        preserveScroll: true,
        onSuccess: () => {
            selectedPeserta.value = null;
        },
    });
};

const placementBadgeClass = (kat) => {
    if (kat === "utama") return "bg-emerald-100 text-emerald-800 border-emerald-200";
    if (kat === "cadangan") return "bg-amber-100 text-amber-800 border-amber-200";
    if (kat === "tidak_lulus") return "bg-rose-100 text-rose-800 border-rose-200";
    return "bg-zinc-100 text-zinc-600 border-zinc-200";
};

// --- DOKUMEN LAPORAN HASIL PLENO (SRIKANDI) ---
const showLaporanDialog = ref(false);
const showDokumentasiDialog = ref(false);
const regeneratingLaporan = ref(false);

const laporanTemplateForm = useForm({
    pleno_nomor_surat: "",
    pleno_template: null,
});

const laporanFinalForm = useForm({
    pleno_nomor_surat: "",
    pleno_final: null,
});

const openLaporanDialog = () => {
    laporanTemplateForm.reset();
    laporanTemplateForm.pleno_nomor_surat = props.activeKegiatan?.pleno_nomor_surat || "";
    laporanTemplateForm.pleno_template = null;

    laporanFinalForm.reset();
    laporanFinalForm.pleno_nomor_surat = props.activeKegiatan?.pleno_nomor_surat || "";
    laporanFinalForm.pleno_final = null;

    showLaporanDialog.value = true;
};

const submitLaporanTemplate = () => {
    if (!props.activeKegiatan) return;
    laporanTemplateForm.post(
        `/admin/pemberdayaan/pleno/${props.activeKegiatan.id}/laporan/upload-template`,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                laporanTemplateForm.pleno_template = null;
            },
        }
    );
};

const regenerateLaporanDraft = () => {
    if (!props.activeKegiatan) return;
    regeneratingLaporan.value = true;
    router.post(
        `/admin/pemberdayaan/pleno/${props.activeKegiatan.id}/laporan/regenerate`,
        { pleno_nomor_surat: laporanTemplateForm.pleno_nomor_surat },
        {
            preserveScroll: true,
            onFinish: () => {
                regeneratingLaporan.value = false;
            },
        }
    );
};

const submitLaporanFinal = () => {
    if (!props.activeKegiatan) return;
    laporanFinalForm.post(
        `/admin/pemberdayaan/pleno/${props.activeKegiatan.id}/laporan/upload-final`,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                laporanFinalForm.pleno_final = null;
            },
        }
    );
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

// --- FINALISASI KELAS RENCANA -> MENU KELAS ---
const finalisasiTarget = ref(null);
const finalisasiForm = useForm({
    pleno_kelas_id: null,
    nama_kelas: "",
    program_pelatihan: "",
    kejuruan: "",
    batch: "Batch 1",
    tanggal_mulai: "",
    tanggal_selesai: "",
    instruktur: "",
    kuota_utama: 16,
    keterangan: "",
});

const openFinalisasiKelas = (k) => {
    finalisasiTarget.value = k;
    finalisasiForm.reset();
    finalisasiForm.pleno_kelas_id = k.id;
    finalisasiForm.nama_kelas = k.nama_kelas || "";
    finalisasiForm.program_pelatihan = k.nama_kelas || "";
    finalisasiForm.kejuruan = k.kejuruan || "";
    finalisasiForm.batch = "Batch 1";
    finalisasiForm.tanggal_mulai = "";
    finalisasiForm.tanggal_selesai = "";
    finalisasiForm.instruktur = "";
    finalisasiForm.kuota_utama = k.kuota_utama || 16;
    finalisasiForm.keterangan = k.keterangan || "";
};

const submitFinalisasiKelas = () => {
    finalisasiForm.post("/admin/pemberdayaan/kelas/from-pleno", {
        onSuccess: () => {
            finalisasiTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Rapat Pleno - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="w-full max-w-none lg:h-full flex flex-col gap-3">
            <!-- Compact Native Header & Controls -->
            <div class="shrink-0 flex flex-col gap-2.5 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex items-center gap-2.5">
                    <Link href="/admin/pemberdayaan/pleno">
                        <Button variant="outline" size="sm" class="h-9 px-2.5 border-zinc-200 text-zinc-600" title="Kembali ke Daftar Kegiatan Pleno">
                            <ArrowLeft class="w-4 h-4" />
                        </Button>
                    </Link>
                    <div class="h-9 w-9 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shadow-2xs shrink-0">
                        <Scale class="w-4.5 h-4.5" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-zinc-900 leading-tight">
                            {{ activeKegiatan?.nama_kegiatan || "Rapat Pleno Penetapan Peserta" }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px] font-semibold">
                            <span class="text-zinc-500">Selesai: <strong class="text-zinc-900">{{ stats.total }}</strong></span>
                            <span class="text-emerald-700">Utama: <strong>{{ stats.utama }}</strong></span>
                            <span class="text-amber-700">Cadangan: <strong>{{ stats.cadangan }}</strong></span>
                            <span class="text-rose-700">Tdk Lulus: <strong>{{ stats.tidakLulus }}</strong></span>
                            <span class="text-blue-700">Belum: <strong>{{ stats.belum }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-if="kegiatanList.length"
                        :value="activeKegiatan?.id"
                        @change="changeKegiatan"
                        class="h-8 rounded-lg border border-zinc-200 bg-white px-2.5 text-xs font-semibold text-zinc-800 focus:border-blue-500 focus:outline-none"
                    >
                        <option v-for="k in kegiatanList" :key="k.id" :value="k.id">
                            {{ k.nama_kegiatan }} ({{ k.tanggal_seleksi }})
                        </option>
                    </select>

                    <!-- Hide / Show Pane Toggles -->
                    <div class="hidden lg:inline-flex items-center rounded-lg border border-zinc-200 bg-white p-0.5 shadow-2xs">
                        <button
                            type="button"
                            @click="toggleLeftPane"
                            :class="[
                                'inline-flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-semibold transition-colors',
                                showLeftPane ? 'bg-blue-50 text-blue-700' : 'text-zinc-400 hover:text-zinc-700',
                            ]"
                            :title="showLeftPane ? 'Sembunyikan Kelas Rencana (Kiri)' : 'Tampilkan Kelas Rencana (Kiri)'"
                        >
                            <PanelLeftClose v-if="showLeftPane" class="w-3.5 h-3.5" />
                            <PanelLeftOpen v-else class="w-3.5 h-3.5" />
                            Kiri
                        </button>
                        <button
                            type="button"
                            @click="toggleRightPane"
                            :class="[
                                'inline-flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-semibold transition-colors',
                                showRightPane ? 'bg-blue-50 text-blue-700' : 'text-zinc-400 hover:text-zinc-700',
                            ]"
                            :title="showRightPane ? 'Sembunyikan Peserta Pleno (Kanan)' : 'Tampilkan Peserta Pleno (Kanan)'"
                        >
                            <PanelRightClose v-if="showRightPane" class="w-3.5 h-3.5" />
                            <PanelRightOpen v-else class="w-3.5 h-3.5" />
                            Kanan
                        </button>
                    </div>

                    <Button
                        v-if="activeKegiatan"
                        variant="outline"
                        size="sm"
                        @click="openLaporanDialog"
                        :class="[
                            'h-8 text-xs font-semibold gap-1.5',
                            activeKegiatan.pleno_final_path
                                ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                                : activeKegiatan.pleno_draft_path
                                  ? 'border-blue-300 bg-blue-50 text-blue-800 hover:bg-blue-100'
                                  : 'border-amber-200 bg-amber-50/60 text-zinc-800 hover:bg-amber-50',
                        ]"
                    >
                        <FileCheck2 v-if="activeKegiatan.pleno_final_path" class="w-3.5 h-3.5 text-emerald-600" />
                        <FileText v-else class="w-3.5 h-3.5 text-blue-600" />
                        <span>Laporan Pleno</span>
                        <span
                            :class="[
                                'rounded-full px-1.5 py-0.2 text-[10px] font-bold',
                                activeKegiatan.pleno_final_path
                                    ? 'bg-emerald-200/80 text-emerald-800'
                                    : activeKegiatan.pleno_draft_path
                                      ? 'bg-blue-200/80 text-blue-800'
                                      : 'bg-amber-200/80 text-amber-800',
                            ]"
                        >
                            {{
                                activeKegiatan.pleno_final_path
                                    ? "Final"
                                    : activeKegiatan.pleno_draft_path
                                      ? "Draft"
                                      : "Belum"
                            }}
                        </span>
                    </Button>

                    <Button
                        v-if="activeKegiatan"
                        variant="outline"
                        size="sm"
                        @click="showDokumentasiDialog = true"
                        class="h-8 text-xs border-zinc-200 text-zinc-700 font-semibold"
                    >
                        <Camera class="w-3.5 h-3.5 mr-1.5 text-emerald-600" />
                        Dokumentasi ({{ dokumentasiList.length }})
                    </Button>

                    <Button
                        variant="outline"
                        size="sm"
                        @click="showLogsDialog = true"
                        class="h-8 text-xs border-zinc-200 text-zinc-700 font-semibold"
                    >
                        <History class="w-3.5 h-3.5 mr-1.5 text-indigo-600" />
                        Riwayat ({{ recentLogs.length }})
                    </Button>

                    <Button
                        v-if="canManage && activeKegiatan"
                        size="sm"
                        @click="openCreateKelas"
                        class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                    >
                        <Plus class="w-3.5 h-3.5 mr-1" />
                        Kelas Rencana
                    </Button>
                </div>
            </div>

            <!-- Empty if no kegiatan -->
            <div
                v-if="!activeKegiatan"
                class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center text-sm text-zinc-500"
            >
                Belum ada kegiatan seleksi. Buat kegiatan di menu <strong>Seleksi</strong> terlebih dahulu.
            </div>

            <!-- FULL-WIDTH RESIZABLE SPLIT-PANE WORKSPACE -->
            <div
                v-else
                ref="splitContainerRef"
                class="flex-1 min-h-0 flex flex-col lg:flex-row gap-3 lg:gap-0 overflow-hidden"
            >
                <!-- PANEL KIRI: KELAS RENCANA -->
                <section
                    v-if="showLeftPane"
                    :style="showRightPane ? { flexBasis: `${leftWidthPercent}%` } : { flexBasis: '100%' }"
                    class="flex flex-col min-h-0 min-w-0 shrink-0 lg:grow-0 rounded-2xl border border-zinc-200/90 bg-white shadow-2xs overflow-hidden"
                    :class="!showRightPane ? 'lg:flex-1' : ''"
                >
                    <div class="shrink-0 flex items-center justify-between border-b border-zinc-100 bg-zinc-50/60 px-4 py-3">
                        <div class="flex items-center gap-2">
                            <Layers class="w-4 h-4 text-blue-600" />
                            <h3 class="text-sm font-bold text-zinc-900">
                                Kelas Rencana ({{ kelasList.length }})
                            </h3>
                        </div>
                        <span class="text-[11px] text-zinc-500">16 Utama + Cadangan Bebas</span>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto p-3 space-y-3 max-h-[55vh] lg:max-h-none">
                        <div
                            v-if="!kelasList.length"
                            class="rounded-xl border border-dashed border-zinc-300 p-8 text-center"
                        >
                            <p class="text-xs font-semibold text-zinc-700">Belum Ada Kelas Rencana</p>
                            <p class="mt-1 text-[11px] text-zinc-500">
                                Klik tombol <strong>+ Kelas Rencana</strong> di atas untuk membuat kelas (default 16 utama + cadangan bebas).
                            </p>
                        </div>

                        <div
                            v-for="k in kelasList"
                            :key="k.id"
                            class="rounded-xl border border-zinc-200 bg-white shadow-2xs overflow-hidden"
                        >
                            <div class="flex items-start justify-between gap-2 border-b border-zinc-100 bg-zinc-50/40 px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <h4 class="truncate text-sm font-bold text-zinc-900">{{ k.nama_kelas }}</h4>
                                    <p class="truncate text-[11px] text-zinc-500">{{ k.kejuruan || "Umum" }}</p>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <Link
                                        v-if="k.kelas_pelatihan"
                                        :href="`/admin/pemberdayaan/kelas/${k.kelas_pelatihan.id}`"
                                        class="inline-flex items-center gap-1 rounded-md bg-emerald-50 border border-emerald-200 px-2 py-1 text-[10px] font-bold text-emerald-700 hover:bg-emerald-100"
                                        title="Kelas sudah masuk menu Kelas — klik untuk membuka"
                                    >
                                        <GraduationCap class="h-3 w-3" />
                                        Buka Kelas
                                        <ArrowRight class="h-2.5 w-2.5" />
                                    </Link>
                                    <button
                                        v-else-if="canManage"
                                        type="button"
                                        @click="openFinalisasiKelas(k)"
                                        class="inline-flex items-center gap-1 rounded-md bg-blue-600 px-2 py-1 text-[10px] font-bold text-white hover:bg-blue-700"
                                        title="Finalisasi kelas rencana ini ke menu Kelas Pelatihan"
                                    >
                                        <GraduationCap class="h-3 w-3" />
                                        Buat Kelas
                                    </button>
                                    <template v-if="canManage">
                                        <button @click="openEditKelas(k)" class="rounded p-1 text-zinc-400 hover:bg-zinc-100 hover:text-blue-600">
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <button @click="deleteKelas(k)" class="rounded p-1 text-zinc-400 hover:bg-rose-50 hover:text-rose-600">
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Quota Bar -->
                            <div class="border-b border-zinc-100 px-3.5 py-2 space-y-1">
                                <div class="flex items-center justify-between text-[11px] font-semibold">
                                    <span :class="k.utama_count >= k.kuota_utama ? 'text-emerald-700' : 'text-blue-700'">
                                        Utama: {{ k.utama_count }} / {{ k.kuota_utama }}
                                    </span>
                                    <span class="text-amber-700">Cadangan: {{ k.cadangan_count }} (Bebas)</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                    <div
                                        :class="[
                                            'h-full rounded-full transition-all',
                                            k.utama_count >= k.kuota_utama ? 'bg-emerald-500' : 'bg-blue-600',
                                        ]"
                                        :style="{ width: `${Math.min(100, (k.utama_count / k.kuota_utama) * 100)}%` }"
                                    />
                                </div>
                            </div>

                            <!-- Utama & Cadangan Lists -->
                            <div class="grid grid-cols-1 divide-y divide-zinc-100 sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                                <div class="p-2.5">
                                    <div class="mb-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                                        Utama ({{ k.utama_count }}/{{ k.kuota_utama }})
                                    </div>
                                    <div class="max-h-48 space-y-1 overflow-y-auto pr-0.5">
                                        <div v-if="!k.utama_list.length" class="py-3 text-center text-[11px] text-zinc-400">Kosong</div>
                                        <div
                                            v-for="(item, idx) in k.utama_list"
                                            :key="item.id"
                                            class="flex items-center justify-between gap-1.5 rounded-lg border border-emerald-100 bg-emerald-50/40 px-2 py-1 text-xs"
                                        >
                                            <button
                                                type="button"
                                                @click="openDetailFromCard(item)"
                                                class="min-w-0 flex-1 text-left hover:underline"
                                                title="Klik untuk lihat detail lengkap"
                                            >
                                                <div class="truncate font-semibold text-zinc-900">
                                                    {{ idx + 1 }}. {{ item.peserta?.nama }}
                                                </div>
                                                <div v-if="item.last_move_note" class="truncate text-[10px] text-indigo-600">
                                                    {{ item.last_move_note }}
                                                </div>
                                            </button>
                                            <button
                                                v-if="canManage"
                                                @click="openAssignFromCard(item)"
                                                class="shrink-0 rounded border border-zinc-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 hover:bg-blue-50"
                                            >
                                                Pindah
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-2.5">
                                    <div class="mb-1.5 text-[10px] font-bold uppercase tracking-wider text-amber-700">
                                        Cadangan ({{ k.cadangan_count }})
                                    </div>
                                    <div class="max-h-48 space-y-1 overflow-y-auto pr-0.5">
                                        <div v-if="!k.cadangan_list.length" class="py-3 text-center text-[11px] text-zinc-400">Kosong</div>
                                        <div
                                            v-for="(item, idx) in k.cadangan_list"
                                            :key="item.id"
                                            class="flex items-center justify-between gap-1.5 rounded-lg border border-amber-100 bg-amber-50/40 px-2 py-1 text-xs"
                                        >
                                            <button
                                                type="button"
                                                @click="openDetailFromCard(item)"
                                                class="min-w-0 flex-1 text-left hover:underline"
                                                title="Klik untuk lihat detail lengkap"
                                            >
                                                <div class="truncate font-semibold text-zinc-900">
                                                    {{ idx + 1 }}. {{ item.peserta?.nama }}
                                                </div>
                                                <div v-if="item.last_move_note" class="truncate text-[10px] text-indigo-600">
                                                    {{ item.last_move_note }}
                                                </div>
                                            </button>
                                            <button
                                                v-if="canManage"
                                                @click="openAssignFromCard(item)"
                                                class="shrink-0 rounded border border-zinc-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 hover:bg-blue-50"
                                            >
                                                Pindah
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- DRAGGABLE GARIS PEMISAH TENGAH (DESKTOP) -->
                <div
                    v-if="showLeftPane && showRightPane"
                    @mousedown="startDragging"
                    class="hidden lg:flex w-3 shrink-0 cursor-col-resize items-center justify-center group select-none"
                    title="Geser kiri / kanan untuk mengatur lebar jendela"
                >
                    <div
                        :class="[
                            'h-16 w-1 rounded-full transition-colors flex items-center justify-center',
                            isDragging ? 'bg-blue-600' : 'bg-zinc-200 group-hover:bg-blue-400',
                        ]"
                    >
                        <GripVertical class="w-3.5 h-3.5 text-zinc-400 group-hover:text-blue-600" />
                    </div>
                </div>

                <!-- PANEL KANAN: DAFTAR PESERTA PLENO -->
                <section
                    v-if="showRightPane"
                    class="flex-1 min-h-0 min-w-0 flex flex-col rounded-2xl border border-zinc-200/90 bg-white shadow-2xs overflow-hidden"
                >
                    <div class="shrink-0 border-b border-zinc-100 bg-zinc-50/60 p-3 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <Users class="w-4 h-4 text-blue-600" />
                                <h3 class="text-sm font-bold text-zinc-900">
                                    Daftar Peserta Pleno ({{ filteredPeserta.length }} / {{ stats.total }})
                                </h3>
                            </div>
                            <span class="text-[11px] text-zinc-500">Klik nama peserta untuk cek detail lengkap</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="relative flex-1 min-w-[200px]">
                                <Search class="w-3.5 h-3.5 text-zinc-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                                <Input
                                    v-model="search"
                                    placeholder="Cari nama, NIK, pilihan pelatihan, pewawancara, catatan..."
                                    class="h-8 pl-8 text-xs bg-white border-zinc-200"
                                />
                            </div>
                            <select
                                v-model="filterPenempatan"
                                class="h-8 rounded-md border border-zinc-200 bg-white px-2.5 text-xs text-zinc-700"
                            >
                                <option value="">Semua Status</option>
                                <option value="belum">Belum Ditempatkan</option>
                                <option value="utama">Lulus Utama</option>
                                <option value="cadangan">Cadangan</option>
                                <option value="tidak_lulus">Tidak Lulus</option>
                            </select>
                            <select
                                v-model="filterPilihan"
                                class="h-8 rounded-md border border-zinc-200 bg-white px-2.5 text-xs text-zinc-700 max-w-[200px]"
                            >
                                <option value="">Semua Pilihan</option>
                                <option v-for="pil in allPilihanOptions" :key="pil" :value="pil">
                                    {{ pil }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Scrollable Peserta Table -->
                    <div class="flex-1 min-h-0 overflow-auto max-h-[65vh] lg:max-h-none">
                        <table class="min-w-full divide-y divide-zinc-200 text-xs">
                            <thead class="sticky top-0 z-10 bg-zinc-50 text-left text-[11px] font-semibold uppercase text-zinc-600 shadow-2xs">
                                <tr>
                                    <th class="px-3.5 py-2.5">Peserta</th>
                                    <th class="px-3.5 py-2.5">Pilihan Pelatihan</th>
                                    <th class="px-3.5 py-2.5">Hasil Seleksi & Catatan</th>
                                    <th class="px-3.5 py-2.5">Nilai</th>
                                    <th class="px-3.5 py-2.5">Penempatan & Pindah</th>
                                    <th class="px-3.5 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                <tr v-if="!filteredPeserta.length">
                                    <td colspan="6" class="px-4 py-12 text-center text-xs text-zinc-500">
                                        Belum ada peserta yang selesai seleksi pada kegiatan ini.
                                    </td>
                                </tr>
                                <tr v-for="p in filteredPeserta" :key="p.id" class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-3.5 py-2.5 align-top">
                                        <button
                                            type="button"
                                            @click="openDetailPeserta(p)"
                                            class="text-left group"
                                        >
                                            <div class="flex items-center gap-1.5">
                                                <span class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-zinc-700">
                                                    {{ p.nomor_antrian }}
                                                </span>
                                                <span class="font-bold text-zinc-900 group-hover:text-blue-700 group-hover:underline">
                                                    {{ p.nama }}
                                                </span>
                                            </div>
                                            <div class="mt-0.5 text-[11px] text-zinc-500">
                                                NIK: {{ p.nik || "-" }}
                                            </div>
                                        </button>
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top">
                                        <div class="flex flex-col gap-1">
                                            <div
                                                v-for="(pil, idx) in p.pilihan_pelatihan"
                                                :key="idx"
                                                class="rounded-md border border-blue-100 bg-blue-50/60 px-2 py-0.5 text-[11px]"
                                            >
                                                <span class="font-semibold text-blue-900">
                                                    P{{ idx + 1 }}: {{ pil.program_pelatihan }}
                                                </span>
                                            </div>
                                            <span v-if="!p.pilihan_pelatihan.length" class="text-zinc-400">-</span>
                                        </div>
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top space-y-1 max-w-[240px]">
                                        <div v-if="p.skor_wawancara !== null">
                                            Wawancara: <strong class="text-zinc-900">{{ p.skor_wawancara }}</strong>
                                            <span v-if="p.pewawancara" class="text-zinc-500"> ({{ p.pewawancara }})</span>
                                        </div>
                                        <div v-if="p.sesi_ujian">
                                            CBT: <strong class="text-zinc-900">{{ p.sesi_ujian.total_skor_ujian }}</strong>
                                            <span class="text-zinc-500"> (PG {{ p.sesi_ujian.skor_pg }} / Essay {{ p.sesi_ujian.skor_essay }})</span>
                                        </div>
                                        <div
                                            v-if="p.catatan_seleksi"
                                            class="rounded-md border border-amber-100 bg-amber-50/70 px-2 py-1 text-[11px] text-amber-900 line-clamp-2"
                                            :title="p.catatan_seleksi"
                                        >
                                            <MessageSquareText class="inline h-3 w-3 mr-1 text-amber-600" />
                                            {{ p.catatan_seleksi }}
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-3.5 py-2.5 align-top">
                                        <span class="inline-flex rounded-lg bg-blue-50 px-2 py-0.5 text-xs font-extrabold text-blue-700 border border-blue-100">
                                            {{ p.nilai_akhir ?? "-" }}
                                        </span>
                                    </td>

                                    <td class="px-3.5 py-2.5 align-top space-y-1">
                                        <div v-if="p.penempatan">
                                            <span
                                                :class="[
                                                    'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold',
                                                    placementBadgeClass(p.penempatan.kategori),
                                                ]"
                                            >
                                                <template v-if="p.penempatan.kelas">{{ p.penempatan.kelas.nama_kelas }} &middot; </template>
                                                {{ p.penempatan.kategori === "utama" ? "Utama" : p.penempatan.kategori === "cadangan" ? "Cadangan" : "Tdk Lulus" }}
                                            </span>
                                        </div>
                                        <span v-else class="inline-flex rounded-full border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] text-zinc-500">
                                            Belum
                                        </span>

                                        <div
                                            v-if="p.penempatan?.last_move_note"
                                            class="inline-flex items-center gap-1 rounded bg-indigo-50 border border-indigo-100 px-1.5 py-0.5 text-[10px] font-medium text-indigo-700"
                                        >
                                            <ArrowRightLeft class="h-2.5 w-2.5 shrink-0" />
                                            {{ p.penempatan.last_move_note }}
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-3.5 py-2.5 align-top text-right space-x-1">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            @click="openDetailPeserta(p)"
                                            class="h-7 px-2 text-[11px] border-zinc-200 text-zinc-700"
                                            title="Cek Detail Lengkap"
                                        >
                                            <Eye class="w-3.5 h-3.5" />
                                        </Button>
                                        <Button
                                            v-if="canManage"
                                            size="sm"
                                            variant="outline"
                                            @click="openAssignDialog(p)"
                                            class="h-7 px-2 text-[11px] border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold"
                                        >
                                            <ArrowRightLeft class="w-3 h-3 mr-1" />
                                            Atur
                                        </Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <!-- DIALOG DETAIL SEDETAIL-DETAILNYA PESERTA -->
        <Dialog :open="Boolean(detailPeserta)" @update:open="(val) => { if (!val) detailPeserta = null; }">
            <DialogContent class="sm:max-w-[780px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader v-if="detailPeserta">
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <span class="rounded bg-blue-600 px-2 py-0.5 font-mono text-xs font-bold text-white">
                            {{ detailPeserta.nomor_antrian }}
                        </span>
                        <span>{{ detailPeserta.nama }}</span>
                    </DialogTitle>
                    <p class="text-xs text-zinc-500">
                        NIK: {{ detailPeserta.nik || "-" }} &middot; Nilai Akhir:
                        <strong class="text-blue-700">{{ detailPeserta.nilai_akhir ?? "-" }} / 100</strong>
                    </p>
                </DialogHeader>

                <div v-if="detailPeserta" class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-4 mt-2 text-xs">
                    <!-- 1. Biodata & Pilihan Pelatihan -->
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/60 p-4 space-y-2.5">
                        <div class="flex items-center gap-1.5 font-bold text-zinc-800">
                            <User class="w-3.5 h-3.5 text-blue-600" />
                            Profil & Data SIAPKerja Peserta
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 text-zinc-700">
                            <div><span class="text-zinc-500">NIK:</span> <strong>{{ detailPeserta.nik || "-" }}</strong></div>
                            <div><span class="text-zinc-500">No HP:</span> <strong>{{ detailPeserta.no_hp || "-" }}</strong></div>
                            <div><span class="text-zinc-500">Email:</span> <strong>{{ detailPeserta.email || "-" }}</strong></div>
                            <div><span class="text-zinc-500">Jenis Kelamin:</span> <strong>{{ detailPeserta.gender || "-" }}</strong></div>
                            <div><span class="text-zinc-500">Kode Transaksi:</span> <strong>{{ detailPeserta.kode_transaksi || "-" }}</strong></div>
                            <div><span class="text-zinc-500">VIN / Course:</span> <strong>{{ detailPeserta.vin_code || "-" }} / {{ detailPeserta.course_code || "-" }}</strong></div>
                            <div class="sm:col-span-2 flex items-start gap-1">
                                <MapPin class="w-3.5 h-3.5 text-zinc-400 shrink-0 mt-0.5" />
                                <span>{{ detailPeserta.alamat || "-" }}</span>
                            </div>
                        </div>

                        <div class="border-t border-zinc-200/80 pt-2.5">
                            <div class="font-semibold text-zinc-700 mb-1.5">Seluruh Pilihan Pelatihan:</div>
                            <div class="flex flex-wrap gap-1.5">
                                <div
                                    v-for="(pil, idx) in detailPeserta.pilihan_pelatihan"
                                    :key="idx"
                                    class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-blue-900"
                                >
                                    <strong>Pilihan {{ idx + 1 }}:</strong> {{ pil.program_pelatihan }}
                                    <span v-if="pil.kejuruan" class="text-blue-700"> ({{ pil.kejuruan }})</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Detail Hasil Wawancara + Catatan & Rincian Per Pertanyaan -->
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-2">
                            <div class="flex items-center gap-1.5 font-bold text-zinc-900">
                                <MessageSquareText class="w-4 h-4 text-emerald-600" />
                                Detail Hasil Wawancara
                            </div>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">
                                Skor: {{ detailPeserta.skor_wawancara ?? "-" }} / 100
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 text-zinc-600">
                            <div>Pewawancara: <strong class="text-zinc-900">{{ detailPeserta.pewawancara || "-" }}</strong></div>
                            <div>Meja: <strong class="text-zinc-900">{{ detailPeserta.meja ? `${detailPeserta.meja.nama_meja} (${detailPeserta.meja.lokasi})` : "-" }}</strong></div>
                            <div>Selesai: <strong class="text-zinc-900">{{ detailPeserta.selesai_at || "-" }}</strong></div>
                        </div>

                        <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3">
                            <div class="text-[11px] font-bold text-amber-800 mb-0.5">Catatan Umum Pewawancara:</div>
                            <div class="text-amber-950 whitespace-pre-line">
                                {{ detailPeserta.catatan_seleksi || "Tidak ada catatan umum." }}
                            </div>
                        </div>

                        <div v-if="detailPeserta.nilai_wawancara_detail && detailPeserta.nilai_wawancara_detail.length" class="space-y-1.5">
                            <div class="font-semibold text-zinc-700">Rincian Skor & Catatan Per Pertanyaan:</div>
                            <div
                                v-for="(n, idx) in detailPeserta.nilai_wawancara_detail"
                                :key="n.id"
                                class="rounded-lg border border-zinc-100 bg-zinc-50/70 p-2.5"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-medium text-zinc-900">{{ idx + 1 }}. {{ n.pertanyaan?.pertanyaan }}</span>
                                    <span class="shrink-0 font-bold text-blue-700">{{ n.skor }} / {{ n.pertanyaan?.max_score }}</span>
                                </div>
                                <div v-if="n.catatan" class="mt-1 text-[11px] text-zinc-600 italic">
                                    Catatan: {{ n.catatan }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Detail Hasil Ujian CBT (PG & Essay) -->
                    <div v-if="detailPeserta.sesi_ujian" class="rounded-xl border border-blue-200 bg-white p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-2">
                            <div class="flex items-center gap-1.5 font-bold text-zinc-900">
                                <FileText class="w-4 h-4 text-blue-600" />
                                Detail Hasil Ujian CBT (PG & Essay)
                            </div>
                            <span class="rounded-full bg-blue-100 px-2.5 py-0.5 font-bold text-blue-800">
                                Total CBT: {{ detailPeserta.sesi_ujian.total_skor_ujian }} / 100
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-4 text-zinc-600">
                            <span>Skor PG: <strong class="text-zinc-900">{{ detailPeserta.sesi_ujian.skor_pg }}</strong></span>
                            <span>Skor Essay: <strong class="text-zinc-900">{{ detailPeserta.sesi_ujian.skor_essay }}</strong></span>
                            <span>Pelanggaran: <strong class="text-rose-600">{{ detailPeserta.sesi_ujian.violation_count }}x</strong></span>
                        </div>
                        <div v-if="detailPeserta.sesi_ujian.jawaban && detailPeserta.sesi_ujian.jawaban.length" class="space-y-1.5">
                            <div
                                v-for="(j, idx) in detailPeserta.sesi_ujian.jawaban"
                                :key="j.id"
                                class="rounded-lg border border-zinc-100 bg-zinc-50/70 p-2.5 space-y-1"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-medium text-zinc-900">
                                        {{ idx + 1 }}. [{{ j.soal?.tipe === "pg" ? "PG" : "Essay" }}] {{ j.soal?.pertanyaan }}
                                    </span>
                                    <span class="shrink-0 font-bold text-blue-700">{{ j.skor ?? 0 }} / {{ j.soal?.bobot }}</span>
                                </div>
                                <div v-if="j.soal?.tipe === 'pg'" class="text-[11px] text-zinc-600">
                                    Jawaban: <strong>{{ j.jawaban_pg || "-" }}</strong> &middot; Kunci: <strong>{{ j.soal?.kunci_jawaban }}</strong>
                                </div>
                                <div v-else class="rounded bg-white border border-zinc-200 p-2 text-[11px] text-zinc-800 whitespace-pre-line">
                                    {{ j.jawaban_essay || "(Tidak dijawab)" }}
                                </div>
                                <div v-if="j.catatan_penilai" class="text-[11px] text-indigo-700 italic">
                                    Catatan Penilai: {{ j.catatan_penilai }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Riwayat Perpindahan Pleno -->
                    <div v-if="detailPeserta.pleno_logs && detailPeserta.pleno_logs.length" class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-1.5">
                        <div class="font-bold text-indigo-900">Riwayat Perpindahan Rapat Pleno:</div>
                        <div v-for="lg in detailPeserta.pleno_logs" :key="lg.id" class="text-[11px] text-indigo-800">
                            &bull; Pindah dari <strong>{{ lg.from_label }}</strong> &rarr; <strong>{{ lg.to_label }}</strong>
                            <span v-if="lg.user"> (oleh {{ lg.user.name }})</span>
                            <span v-if="lg.catatan"> &mdash; "{{ lg.catatan }}"</span>
                        </div>
                    </div>
                </div>

                <DialogFooter class="shrink-0 border-t border-zinc-100 pt-3 mt-2">
                    <Button type="button" variant="outline" @click="detailPeserta = null">Tutup</Button>
                    <Button
                        v-if="canManage && detailPeserta"
                        type="button"
                        @click="openAssignDialog(detailPeserta)"
                        class="bg-blue-600 hover:bg-blue-700 text-white"
                    >
                        <ArrowRightLeft class="w-4 h-4 mr-1.5" />
                        Atur / Pindahkan Peserta
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- DIALOG RIWAYAT PERPINDAHAN RAPAT PLENO -->
        <Dialog :open="showLogsDialog" @update:open="showLogsDialog = $event">
            <DialogContent class="sm:max-w-[640px] max-h-[85vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Riwayat Perpindahan Rapat Pleno ({{ recentLogs.length }})
                    </DialogTitle>
                </DialogHeader>
                <div class="flex-1 min-h-0 overflow-y-auto divide-y divide-zinc-100 mt-2">
                    <div v-if="!recentLogs.length" class="py-10 text-center text-xs text-zinc-500">
                        Belum ada riwayat penempatan atau perpindahan peserta.
                    </div>
                    <div v-for="log in recentLogs" :key="log.id" class="py-2.5 text-xs space-y-0.5">
                        <div>
                            <span class="font-mono font-bold text-zinc-500 mr-1.5">{{ log.peserta?.nomor_antrian }}</span>
                            <strong class="text-zinc-900">{{ log.peserta?.nama }}</strong>
                        </div>
                        <div class="inline-flex items-center gap-1 rounded bg-indigo-50 px-2 py-0.5 font-semibold text-indigo-700">
                            Pindah dari {{ log.from_label }} &rarr; {{ log.to_label }}
                        </div>
                        <div class="text-[11px] text-zinc-500">
                            Oleh: {{ log.user?.name || "-" }}
                            <span v-if="log.catatan"> &middot; Catatan: "{{ log.catatan }}"</span>
                        </div>
                    </div>
                </div>
                <DialogFooter class="pt-2">
                    <Button type="button" variant="outline" @click="showLogsDialog = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- DIALOG BUAT / EDIT KELAS RENCANA -->
        <Dialog :open="showKelasDialog" @update:open="showKelasDialog = $event">
            <DialogContent class="sm:max-w-[480px] p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        {{ editingKelas ? "Edit Kelas Rencana" : "Buat Kelas Rencana Pleno" }}
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitKelas" class="mt-2 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kelas *</label>
                        <Input v-model="kelasForm.nama_kelas" required placeholder="Contoh: Digital Marketing Kelas A" class="text-sm" />
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kejuruan</label>
                            <Input v-model="kelasForm.kejuruan" placeholder="Contoh: Bisnis & Manajemen" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kuota Utama (Default 16) *</label>
                            <Input v-model.number="kelasForm.kuota_utama" type="number" min="1" max="100" required class="text-sm font-bold" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan (Opsional)</label>
                        <textarea v-model="kelasForm.keterangan" rows="2" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showKelasDialog = false">Batal</Button>
                        <Button type="submit" :disabled="kelasForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Simpan Kelas
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG ATUR / PINDAHKAN PESERTA -->
        <Dialog :open="Boolean(selectedPeserta)" @update:open="(val) => { if (!val) selectedPeserta = null; }">
            <DialogContent class="sm:max-w-[540px] p-6">
                <DialogHeader v-if="selectedPeserta">
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Atur / Pindahkan: {{ selectedPeserta.nama }}
                    </DialogTitle>
                    <p class="text-xs text-zinc-500">
                        Antrian {{ selectedPeserta.nomor_antrian }} &middot; Nilai Akhir:
                        <strong class="text-blue-700">{{ selectedPeserta.nilai_akhir ?? "-" }} / 100</strong>
                    </p>
                </DialogHeader>

                <form v-if="selectedPeserta" @submit.prevent="submitAssign" class="mt-2 space-y-4">
                    <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-3">
                        <div class="text-[11px] font-bold text-blue-800 mb-1">Pilihan Pelatihan Calon Peserta:</div>
                        <div class="space-y-1">
                            <div v-for="(pil, idx) in selectedPeserta.pilihan_pelatihan" :key="idx" class="text-xs text-blue-900">
                                <strong>Pilihan {{ idx + 1 }}:</strong> {{ pil.program_pelatihan }}
                                <span v-if="pil.kejuruan" class="text-blue-700">({{ pil.kejuruan }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Status / Kategori *</label>
                            <select v-model="assignForm.kategori" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm font-semibold">
                                <option value="utama">Lulus Utama (Maks 16/kelas)</option>
                                <option value="cadangan">Cadangan (Bebas)</option>
                                <option value="tidak_lulus">Tidak Lulus</option>
                                <option value="belum">Lepas / Belum Ditempatkan</option>
                            </select>
                        </div>

                        <div v-if="assignForm.kategori === 'utama' || assignForm.kategori === 'cadangan'">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kelas Rencana Tujuan *</label>
                            <select v-model="assignForm.kelas_id" required class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                <option value="">-- Pilih Kelas Rencana --</option>
                                <option v-for="k in kelasList" :key="k.id" :value="k.id">
                                    {{ k.nama_kelas }} (Utama {{ k.utama_count }}/{{ k.kuota_utama }} | Cad {{ k.cadangan_count }})
                                </option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Catatan Rapat Pleno (Opsional)</label>
                        <Input v-model="assignForm.catatan" placeholder="Contoh: Dipindahkan ke Pilihan 2 sesuai hasil rapat pleno" class="text-sm" />
                    </div>

                    <div v-if="selectedPeserta.pleno_logs && selectedPeserta.pleno_logs.length" class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 space-y-1">
                        <div class="text-[11px] font-bold text-zinc-600">Riwayat Perpindahan Peserta Ini:</div>
                        <div v-for="lg in selectedPeserta.pleno_logs" :key="lg.id" class="text-[11px] text-zinc-600">
                            &bull; Pindah dari <strong>{{ lg.from_label }}</strong> &rarr; <strong>{{ lg.to_label }}</strong>
                            <span v-if="lg.user">({{ lg.user.name }})</span>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="selectedPeserta = null">Batal</Button>
                        <Button type="submit" :disabled="assignForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            <CheckCircle2 class="w-4 h-4 mr-1.5" />
                            Simpan Penempatan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG DOKUMEN LAPORAN HASIL PLENO (SRIKANDI) -->
        <Dialog :open="showLaporanDialog" @update:open="showLaporanDialog = $event">
            <DialogContent v-if="activeKegiatan" class="sm:max-w-[660px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <FileText class="w-4 h-4 text-blue-600" />
                        Dokumen Laporan Hasil Pleno (SRIKANDI)
                    </DialogTitle>
                </DialogHeader>

                <div class="mt-2 space-y-4">
                    <!-- Status Ringkas -->
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/80 p-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <div class="text-xs font-bold text-zinc-900">{{ activeKegiatan.nama_kegiatan }}</div>
                            <div class="text-[11px] text-zinc-500">
                                Nomor Surat Pleno:
                                <strong class="text-zinc-800">{{ activeKegiatan.pleno_nomor_surat || "-" }}</strong>
                            </div>
                        </div>
                        <span
                            v-if="activeKegiatan.pleno_final_path"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Laporan Final SRIKANDI Tersimpan
                        </span>
                        <span
                            v-else-if="activeKegiatan.pleno_draft_path"
                            class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700"
                        >
                            Draft Laporan Siap SRIKANDI
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700"
                        >
                            Belum Ada Template Laporan (.docx)
                        </span>
                    </div>

                    <!-- STEP 1: UPLOAD TEMPLATE & GENERATE DRAFT -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wide text-zinc-800">
                                1. Template Draft Laporan Hasil Pleno (.docx)
                            </h4>
                            <span
                                v-if="activeKegiatan.pleno_template_path"
                                class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2 py-0.5"
                            >
                                Template terpasang
                            </span>
                        </div>

                        <form v-if="canManage" @submit.prevent="submitLaporanTemplate" class="space-y-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">
                                    Nomor Surat / Berita Acara Pleno (Opsional)
                                </label>
                                <Input
                                    v-model="laporanTemplateForm.pleno_nomor_surat"
                                    placeholder="Contoh: BA.01/BPVP-PKP/PLENO/2026"
                                    class="text-sm"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">
                                    File Template Laporan Pleno (.docx) *
                                </label>
                                <input
                                    type="file"
                                    accept=".docx"
                                    required
                                    @change="(e) => (laporanTemplateForm.pleno_template = e.target.files[0] || null)"
                                    class="w-full rounded-lg border border-zinc-200 p-2 text-xs"
                                />
                                <p v-if="laporanTemplateForm.errors.pleno_template" class="mt-1 text-xs text-rose-600">
                                    {{ laporanTemplateForm.errors.pleno_template }}
                                </p>
                            </div>

                            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-2.5 text-[11px] text-zinc-600 space-y-1">
                                <div class="font-semibold text-zinc-700">
                                    Placeholder otomatis yang bisa dipakai di Word (.docx):
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <code
                                        v-for="(desc, key) in plenoPlaceholders"
                                        :key="key"
                                        :title="desc"
                                        class="rounded bg-white border border-zinc-200 px-1.5 py-0.5 text-[10px] font-mono text-blue-700"
                                    >
                                        {{ key }}
                                    </code>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <Button
                                    type="submit"
                                    size="sm"
                                    :disabled="laporanTemplateForm.processing || !laporanTemplateForm.pleno_template"
                                    class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                                >
                                    <Upload class="w-3.5 h-3.5 mr-1.5" />
                                    {{
                                        laporanTemplateForm.processing
                                            ? "Memproses Draft..."
                                            : activeKegiatan.pleno_template_path
                                              ? "Ganti Template & Generate Draft"
                                              : "Upload & Generate Draft .docx"
                                    }}
                                </Button>

                                <Button
                                    v-if="activeKegiatan.pleno_template_path"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="regeneratingLaporan"
                                    @click="regenerateLaporanDraft"
                                    class="h-8 text-xs border-zinc-200 text-zinc-700 font-semibold"
                                    title="Generate ulang Draft .docx dengan data kelas & peserta pleno terbaru"
                                >
                                    <RefreshCw :class="['w-3.5 h-3.5 mr-1.5', regeneratingLaporan ? 'animate-spin' : '']" />
                                    Generate Ulang Draft Terbaru
                                </Button>
                            </div>
                        </form>

                        <!-- Download Draft -->
                        <div
                            v-if="activeKegiatan.pleno_draft_path"
                            class="pt-3 border-t border-zinc-100 flex flex-wrap items-center justify-between gap-2"
                        >
                            <div class="text-xs text-zinc-600">
                                Draft Laporan Hasil Pleno (<code>.docx</code>) siap diunduh dan diupload ke <strong>SRIKANDI</strong>.
                            </div>
                            <a :href="`/admin/pemberdayaan/pleno/${activeKegiatan.id}/laporan/draft`">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="h-8 text-xs border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold"
                                >
                                    <Download class="w-3.5 h-3.5 mr-1.5" />
                                    Download Draft SRIKANDI (.docx)
                                </Button>
                            </a>
                        </div>
                    </div>

                    <!-- STEP 2: UPLOAD & SIMPAN FILE HASIL SRIKANDI (FINAL) -->
                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/30 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wide text-emerald-900">
                                2. Arsip File Hasil SRIKANDI (Laporan Pleno Final)
                            </h4>
                            <span
                                v-if="activeKegiatan.pleno_final_uploaded_at"
                                class="text-[11px] text-emerald-700 font-medium"
                            >
                                Disimpan: {{ formatDateTimeId(activeKegiatan.pleno_final_uploaded_at) }}
                            </span>
                        </div>

                        <div
                            v-if="activeKegiatan.pleno_final_path"
                            class="rounded-lg border border-emerald-200 bg-white p-3 flex flex-wrap items-center justify-between gap-2"
                        >
                            <div class="flex items-center gap-2 text-xs text-emerald-800 font-semibold">
                                <FileCheck2 class="w-4 h-4 text-emerald-600" />
                                File Laporan Hasil Pleno Final (SRIKANDI) sudah tersimpan.
                            </div>
                            <a :href="`/admin/pemberdayaan/pleno/${activeKegiatan.id}/laporan/final`">
                                <Button size="sm" class="h-8 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                                    <Download class="w-3.5 h-3.5 mr-1.5" />
                                    Download Laporan Final
                                </Button>
                            </a>
                        </div>

                        <form v-if="canManage" @submit.prevent="submitLaporanFinal" class="space-y-3">
                            <p class="text-xs text-zinc-600">
                                Setelah diproses dan ditandatangani di SRIKANDI, simpan file hasilnya di sini (<code>.pdf</code> atau <code>.docx</code>, maks 15 MB).
                            </p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">
                                        Nomor Surat Final (Opsional)
                                    </label>
                                    <Input
                                        v-model="laporanFinalForm.pleno_nomor_surat"
                                        placeholder="Nomor surat resmi SRIKANDI"
                                        class="text-sm bg-white"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">
                                        File Hasil SRIKANDI (.pdf / .docx) *
                                    </label>
                                    <input
                                        type="file"
                                        accept=".pdf,.docx"
                                        required
                                        @change="(e) => (laporanFinalForm.pleno_final = e.target.files[0] || null)"
                                        class="w-full rounded-lg border border-zinc-200 bg-white p-1.5 text-xs"
                                    />
                                    <p v-if="laporanFinalForm.errors.pleno_final" class="mt-1 text-xs text-rose-600">
                                        {{ laporanFinalForm.errors.pleno_final }}
                                    </p>
                                </div>
                            </div>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="laporanFinalForm.processing || !laporanFinalForm.pleno_final"
                                class="h-8 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                            >
                                <Upload class="w-3.5 h-3.5 mr-1.5" />
                                {{
                                    laporanFinalForm.processing
                                        ? "Menyimpan..."
                                        : activeKegiatan.pleno_final_path
                                          ? "Ganti File Hasil SRIKANDI"
                                          : "Simpan File Hasil SRIKANDI"
                                }}
                            </Button>
                        </form>
                    </div>
                </div>

                <DialogFooter class="mt-3">
                    <Button type="button" variant="outline" @click="showLaporanDialog = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- DIALOG DOKUMENTASI KEGIATAN PLENO -->
        <Dialog :open="showDokumentasiDialog" @update:open="showDokumentasiDialog = $event">
            <DialogContent v-if="activeKegiatan" class="sm:max-w-[960px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <Camera class="w-4 h-4 text-emerald-600" />
                        Dokumentasi Rapat Pleno — {{ activeKegiatan.nama_kegiatan }}
                    </DialogTitle>
                </DialogHeader>
                <div class="mt-2 flex-1 min-h-0 overflow-y-auto pr-1">
                    <DokumentasiPanel
                        :kegiatan-id="activeKegiatan.id"
                        tahap="pleno"
                        :can-manage="canManage"
                        :items="dokumentasiList"
                    />
                </div>
                <DialogFooter class="mt-3 shrink-0">
                    <Button type="button" variant="outline" @click="showDokumentasiDialog = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- DIALOG FINALISASI KELAS RENCANA -> MENU KELAS PELATIHAN -->
        <Dialog :open="Boolean(finalisasiTarget)" @update:open="(val) => { if (!val) finalisasiTarget = null; }">
            <DialogContent v-if="finalisasiTarget" class="sm:max-w-[560px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <GraduationCap class="w-4 h-4 text-blue-600" />
                        Finalisasi ke Menu Kelas Pelatihan
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitFinalisasiKelas" class="mt-2 space-y-3.5">
                    <div class="rounded-xl bg-blue-50/70 border border-blue-200 px-3 py-2 text-xs text-blue-900">
                        <strong>{{ finalisasiTarget.utama_count }} peserta Utama</strong> dan <strong>{{ finalisasiTarget.cadangan_count }} Cadangan</strong> dari kelas rencana ini akan otomatis dibawa masuk ke menu <strong>Kelas</strong>.
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Program Pelatihan *</label>
                            <Input v-model="finalisasiForm.program_pelatihan" required placeholder="Contoh: Digital Marketing & Affiliate" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kelas *</label>
                            <Input v-model="finalisasiForm.nama_kelas" required placeholder="Contoh: Kelas A - Digital Marketing" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kejuruan</label>
                            <Input v-model="finalisasiForm.kejuruan" placeholder="Contoh: TIK / Bisnis Manajemen" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Batch</label>
                            <Input v-model="finalisasiForm.batch" placeholder="Contoh: Batch 1" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kuota Utama</label>
                            <Input v-model.number="finalisasiForm.kuota_utama" type="number" min="1" max="200" required class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Mulai</label>
                            <Input v-model="finalisasiForm.tanggal_mulai" type="date" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Selesai</label>
                            <Input v-model="finalisasiForm.tanggal_selesai" type="date" :min="finalisasiForm.tanggal_mulai" class="text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Instruktur (Bisa lebih dari 1, pisahkan koma)</label>
                            <Input v-model="finalisasiForm.instruktur" placeholder="Contoh: Ahmad S.Kom, Budi Santoso M.T." class="text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan (Opsional)</label>
                            <textarea v-model="finalisasiForm.keterangan" rows="2" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <DialogFooter class="pt-2">
                        <Button type="button" variant="outline" @click="finalisasiTarget = null">Batal</Button>
                        <Button type="submit" :disabled="finalisasiForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            <GraduationCap class="w-4 h-4 mr-1.5" />
                            {{ finalisasiForm.processing ? "Membuat Kelas..." : "Buat & Buka Kelas" }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>
