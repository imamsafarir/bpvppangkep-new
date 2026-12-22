<script setup>
import { ref, computed } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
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
    GraduationCap,
    Calendar,
    LayoutGrid,
    List,
    Search,
    ArrowRight,
    FileText,
    FileCheck2,
    Users,
    UserCheck,
    FolderOpen,
    Plus,
    ClipboardCheck,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kelasList: { type: Array, default: () => [] },
    plenoKelasAvailable: { type: Array, default: () => [] },
    pegawaiOptions: { type: Array, default: () => [] },
});

const viewMode = ref("grid");
const search = ref("");
const statusFilter = ref("");
const batchFilter = ref("");

const batchOptions = computed(() => {
    const set = new Set();
    props.kelasList.forEach((k) => {
        if (k.batch) set.add(k.batch);
    });
    return Array.from(set).sort();
});

const filteredKelas = computed(() => {
    const q = search.value.trim().toLowerCase();
    const st = statusFilter.value;
    const bt = batchFilter.value;

    return props.kelasList.filter((k) => {
        if (st && k.status !== st) return false;
        if (bt && k.batch !== bt) return false;
        if (!q) return true;
        return (
            (k.program_pelatihan || "").toLowerCase().includes(q) ||
            (k.nama_kelas || "").toLowerCase().includes(q) ||
            (k.kejuruan || "").toLowerCase().includes(q) ||
            (k.batch || "").toLowerCase().includes(q) ||
            (k.instruktur || "").toLowerCase().includes(q) ||
            (k.kegiatan?.nama_kegiatan || "").toLowerCase().includes(q)
        );
    });
});

const formatRentang = (mulai, selesai) => {
    if (!mulai) return "Belum dijadwalkan";
    if (!selesai || selesai === mulai) return mulai;
    return `${mulai} s/d ${selesai}`;
};

const statusBadgeClass = (st) => {
    if (st === "berjalan") return "bg-blue-100 text-blue-800 border-blue-200";
    if (st === "selesai") return "bg-emerald-100 text-emerald-800 border-emerald-200";
    return "bg-amber-100 text-amber-800 border-amber-200";
};

const statusLabel = (st) => {
    if (st === "berjalan") return "Berjalan";
    if (st === "selesai") return "Selesai";
    return "Persiapan";
};

// --- DIALOG BUAT KELAS DARI PLENO ---
const showFromPlenoDialog = ref(false);
const createForm = useForm({
    pleno_kelas_id: "",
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

const onSelectPlenoKelas = () => {
    const found = props.plenoKelasAvailable.find((p) => String(p.id) === String(createForm.pleno_kelas_id));
    if (!found) return;
    createForm.nama_kelas = found.nama_kelas || "";
    createForm.program_pelatihan = found.nama_kelas || "";
    createForm.kejuruan = found.kejuruan || "";
    createForm.kuota_utama = found.kuota_utama || 16;
};

const openCreateFromPleno = () => {
    createForm.reset();
    createForm.batch = "Batch 1";
    createForm.kuota_utama = 16;
    if (props.plenoKelasAvailable.length === 1) {
        createForm.pleno_kelas_id = props.plenoKelasAvailable[0].id;
        onSelectPlenoKelas();
    }
    showFromPlenoDialog.value = true;
};

const submitCreateFromPleno = () => {
    createForm.post("/admin/pemberdayaan/kelas/from-pleno", {
        onSuccess: () => {
            showFromPlenoDialog.value = false;
        },
    });
};
</script>

<template>
    <Head title="Kelas Pelatihan - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="w-full max-w-none space-y-5">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-11 w-11 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shadow-2xs shrink-0">
                        <GraduationCap class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                            Kelas Pelatihan — Bidang Pemberdayaan
                        </h2>
                        <p class="text-xs text-zinc-500 mt-0.5">
                            Pusat kegiatan kelas pelatihan: daftar peserta &amp; pergantian terdata, SK Penyelenggara (SRIKANDI), Daftar Hadir, dan Dokumen Instruktur.
                        </p>
                    </div>
                </div>

                <Button
                    v-if="canManage && plenoKelasAvailable.length"
                    size="sm"
                    @click="openCreateFromPleno"
                    class="h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                >
                    <Plus class="w-4 h-4 mr-1.5" />
                    Buat Kelas dari Pleno ({{ plenoKelasAvailable.length }})
                </Button>
            </div>

            <!-- Toolbar -->
            <div class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white p-3.5 shadow-2xs lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <div class="relative flex-1 min-w-[200px] max-w-sm">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                        <Input
                            v-model="search"
                            placeholder="Cari program pelatihan, kejuruan, batch, instruktur..."
                            class="h-9 pl-9 text-xs"
                        />
                    </div>
                    <select
                        v-model="statusFilter"
                        class="h-9 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700"
                    >
                        <option value="">Semua Status</option>
                        <option value="persiapan">Persiapan</option>
                        <option value="berjalan">Berjalan</option>
                        <option value="selesai">Selesai</option>
                    </select>
                    <select
                        v-if="batchOptions.length"
                        v-model="batchFilter"
                        class="h-9 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700"
                    >
                        <option value="">Semua Batch</option>
                        <option v-for="b in batchOptions" :key="b" :value="b">{{ b }}</option>
                    </select>
                </div>

                <div class="inline-flex self-start lg:self-auto rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                    <button
                        type="button"
                        @click="viewMode = 'grid'"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors',
                            viewMode === 'grid' ? 'bg-white text-blue-600 shadow-2xs' : 'text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <LayoutGrid class="w-3.5 h-3.5" />
                        Grid
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'table'"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors',
                            viewMode === 'table' ? 'bg-white text-blue-600 shadow-2xs' : 'text-zinc-500 hover:text-zinc-700',
                        ]"
                    >
                        <List class="w-3.5 h-3.5" />
                        Tabel
                    </button>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="!filteredKelas.length"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center shadow-2xs"
            >
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <GraduationCap class="h-6 w-6" />
                </div>
                <h3 class="text-sm font-bold text-zinc-900">
                    {{ kelasList.length ? "Tidak Ada Kelas yang Cocok" : "Belum Ada Kelas Pelatihan" }}
                </h3>
                <p class="mt-1 max-w-md text-xs text-zinc-500">
                    <template v-if="plenoKelasAvailable.length">
                        Ada <strong>{{ plenoKelasAvailable.length }} Kelas Rencana</strong> dari Rapat Pleno yang siap difinalisasi menjadi Kelas Pelatihan.
                    </template>
                    <template v-else>
                        Selesaikan penetapan peserta di menu <strong>Pleno</strong>, lalu klik <strong>Buat Kelas</strong> pada kartu Kelas Rencana.
                    </template>
                </p>
                <Button
                    v-if="canManage && plenoKelasAvailable.length"
                    size="sm"
                    @click="openCreateFromPleno"
                    class="mt-4 h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                >
                    <Plus class="w-4 h-4 mr-1.5" />
                    Buat Kelas dari Pleno
                </Button>
            </div>

            <!-- MODE GRID -->
            <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="k in filteredKelas"
                    :key="k.id"
                    class="flex flex-col justify-between rounded-2xl border border-zinc-200/90 bg-white p-5 shadow-2xs hover:border-blue-300 transition-colors"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                :class="['inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase', statusBadgeClass(k.status)]"
                            >
                                {{ statusLabel(k.status) }}
                            </span>
                            <Badge v-if="k.batch" variant="outline" class="text-[10px]">{{ k.batch }}</Badge>
                            <span
                                v-if="k.has_sk_selesai || k.sk_final_path"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-700"
                            >
                                <FileCheck2 class="h-3 w-3" />
                                SK Fix
                            </span>
                            <span
                                v-else-if="k.sk_draft_path"
                                class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                            >
                                <FileText class="h-3 w-3" />
                                Draft SK
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-700"
                            >
                                SK Belum
                            </span>
                        </div>

                        <h3 class="mt-2.5 text-base font-bold text-zinc-900">
                            {{ k.program_pelatihan }}
                        </h3>
                        <p class="text-xs font-medium text-zinc-600">
                            {{ k.nama_kelas }}
                            <span v-if="k.kejuruan" class="text-zinc-400">&middot; {{ k.kejuruan }}</span>
                        </p>

                        <div class="mt-2.5 space-y-1 text-xs text-zinc-500">
                            <div class="flex items-center gap-1.5">
                                <Calendar class="h-3.5 w-3.5 text-zinc-400 shrink-0" />
                                <span>{{ formatRentang(k.tanggal_mulai, k.tanggal_selesai) }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <UserCheck class="h-3.5 w-3.5 text-zinc-400 shrink-0" />
                                <span class="truncate">Instruktur: <strong class="text-zinc-700">{{ k.instruktur || "Belum ditentukan" }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3 border-t border-zinc-100 pt-3">
                        <div class="grid grid-cols-3 gap-2 text-[11px] text-zinc-600">
                            <div class="flex items-center gap-1">
                                <Users class="h-3.5 w-3.5 text-emerald-600" />
                                <span><strong>{{ k.aktif_count || 0 }}</strong>/{{ k.kuota_utama }} Aktif</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <ClipboardCheck class="h-3.5 w-3.5" :class="(k.has_dh_selesai || k.daftar_hadir_final_path) ? 'text-emerald-600' : k.daftar_hadir_generated_path ? 'text-indigo-600' : 'text-zinc-400'" />
                                <span>{{ (k.has_dh_selesai || k.daftar_hadir_final_path) ? "DH Fix" : k.daftar_hadir_generated_path ? "DH Draft" : "DH Belum" }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <FolderOpen class="h-3.5 w-3.5" :class="k.drive_selesai_count === k.drive_total_wajib ? 'text-emerald-600' : 'text-blue-500'" />
                                <span>Drive <strong>{{ k.drive_selesai_count || 0 }}/{{ k.drive_total_wajib || 13 }}</strong></span>
                            </div>
                        </div>

                        <Link :href="`/admin/pemberdayaan/kelas/${k.id}`" class="block">
                            <Button size="sm" class="w-full h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                Buka Centre Kelas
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
                            <th class="px-4 py-3">Program Pelatihan &amp; Kejuruan</th>
                            <th class="px-4 py-3">Batch &amp; Jadwal</th>
                            <th class="px-4 py-3">Instruktur</th>
                            <th class="px-4 py-3">Peserta</th>
                            <th class="px-4 py-3">Kelengkapan Dokumen</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr v-for="k in filteredKelas" :key="k.id" class="hover:bg-zinc-50/70">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-zinc-900">{{ k.program_pelatihan }}</div>
                                <div class="text-xs text-zinc-500">{{ k.nama_kelas }} &middot; {{ k.kejuruan || "Umum" }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs">
                                <div class="font-semibold text-zinc-800">{{ k.batch || "-" }}</div>
                                <div class="text-zinc-500">{{ formatRentang(k.tanggal_mulai, k.tanggal_selesai) }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-zinc-700">
                                {{ k.instruktur || "-" }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs">
                                <strong class="text-emerald-700">{{ k.aktif_count || 0 }}/{{ k.kuota_utama }}</strong> Aktif
                                <span class="text-zinc-400">|</span>
                                <span class="text-amber-700">{{ k.cadangan_count || 0 }} Cad</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-[11px]">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 font-semibold border',
                                            (k.has_sk_selesai || k.sk_final_path)
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : k.sk_draft_path
                                                  ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                  : 'bg-amber-50 text-amber-700 border-amber-200',
                                        ]"
                                    >
                                        {{ (k.has_sk_selesai || k.sk_final_path) ? "SK Fix" : k.sk_draft_path ? "Draft SK" : "SK Belum" }}
                                    </span>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 font-semibold border',
                                            k.drive_selesai_count === (k.drive_total_wajib || 13)
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : (k.drive_selesai_count || 0) > 0
                                                  ? 'bg-amber-50 text-amber-800 border-amber-200'
                                                  : 'bg-rose-50 text-rose-700 border-rose-200',
                                        ]"
                                    >
                                        Drive {{ k.drive_selesai_count || 0 }}/{{ k.drive_total_wajib || 13 }}
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <Link :href="`/admin/pemberdayaan/kelas/${k.id}`">
                                    <Button size="sm" class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                        Buka
                                        <ArrowRight class="w-3.5 h-3.5 ml-1" />
                                    </Button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DIALOG BUAT KELAS DARI PLENO -->
        <Dialog :open="showFromPlenoDialog" @update:open="showFromPlenoDialog = $event">
            <DialogContent class="sm:max-w-[560px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Buat Kelas Pelatihan dari Rapat Pleno
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitCreateFromPleno" class="mt-2 space-y-3.5">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Pilih Kelas Rencana Hasil Pleno *</label>
                        <select
                            v-model="createForm.pleno_kelas_id"
                            @change="onSelectPlenoKelas"
                            required
                            class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm"
                        >
                            <option value="">-- Pilih Kelas Rencana --</option>
                            <option v-for="pk in plenoKelasAvailable" :key="pk.id" :value="pk.id">
                                {{ pk.nama_kelas }} — {{ pk.kegiatan?.nama_kegiatan }} ({{ pk.utama_count }} Utama, {{ pk.cadangan_count }} Cad)
                            </option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Program Pelatihan *</label>
                            <Input v-model="createForm.program_pelatihan" required class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kelas *</label>
                            <Input v-model="createForm.nama_kelas" required class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kejuruan</label>
                            <Input v-model="createForm.kejuruan" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Batch</label>
                            <Input v-model="createForm.batch" placeholder="Contoh: Batch 1" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kuota Utama</label>
                            <Input v-model.number="createForm.kuota_utama" type="number" min="1" max="200" required class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Mulai</label>
                            <Input v-model="createForm.tanggal_mulai" type="date" class="text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Selesai</label>
                            <Input v-model="createForm.tanggal_selesai" type="date" :min="createForm.tanggal_mulai" class="text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Instruktur</label>
                            <Input v-model="createForm.instruktur" placeholder="Nama instruktur (pisahkan koma jika > 1)" class="text-sm" />
                        </div>
                    </div>
                    <DialogFooter class="pt-2">
                        <Button type="button" variant="outline" @click="showFromPlenoDialog = false">Batal</Button>
                        <Button type="submit" :disabled="createForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Buat &amp; Buka Kelas
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>
