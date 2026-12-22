<script setup>
import { ref, computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import { Badge } from "@/Components/ui/badge";
import {
    Scale,
    Calendar,
    LayoutGrid,
    List,
    Search,
    ArrowUpDown,
    ArrowRight,
    FileText,
    FileCheck2,
    Camera,
    Layers,
    Users,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kegiatanList: { type: Array, default: () => [] },
});

const viewMode = ref("grid"); // grid | table
const search = ref("");
const statusFilter = ref("");
const sortBy = ref("tanggal_desc"); // tanggal_desc | tanggal_asc | nama_asc | nama_desc | peserta_desc | kelas_desc

const filteredKegiatanList = computed(() => {
    const q = search.value.trim().toLowerCase();
    const st = statusFilter.value;

    const list = props.kegiatanList.filter((k) => {
        if (st && k.status !== st) return false;
        if (!q) return true;
        return (
            (k.nama_kegiatan || "").toLowerCase().includes(q) ||
            (k.tanggal_seleksi || "").toLowerCase().includes(q) ||
            (k.keterangan || "").toLowerCase().includes(q) ||
            (k.pleno_nomor_surat || "").toLowerCase().includes(q)
        );
    });

    return [...list].sort((a, b) => {
        switch (sortBy.value) {
            case "tanggal_asc":
                return String(a.tanggal_seleksi || "").localeCompare(String(b.tanggal_seleksi || ""));
            case "nama_asc":
                return String(a.nama_kegiatan || "").localeCompare(String(b.nama_kegiatan || ""));
            case "nama_desc":
                return String(b.nama_kegiatan || "").localeCompare(String(a.nama_kegiatan || ""));
            case "peserta_desc":
                return (b.peserta_selesai_count || 0) - (a.peserta_selesai_count || 0);
            case "peserta_asc":
                return (a.peserta_selesai_count || 0) - (b.peserta_selesai_count || 0);
            case "kelas_desc":
                return (b.kelas_count || 0) - (a.kelas_count || 0);
            case "tanggal_desc":
            default:
                return String(b.tanggal_seleksi || "").localeCompare(String(a.tanggal_seleksi || ""));
        }
    });
});

const toggleColumnSort = (col) => {
    if (col === "nama") {
        sortBy.value = sortBy.value === "nama_asc" ? "nama_desc" : "nama_asc";
    } else if (col === "tanggal") {
        sortBy.value = sortBy.value === "tanggal_desc" ? "tanggal_asc" : "tanggal_desc";
    } else if (col === "peserta") {
        sortBy.value = sortBy.value === "peserta_desc" ? "peserta_asc" : "peserta_desc";
    }
};

const resetFilters = () => {
    search.value = "";
    statusFilter.value = "";
    sortBy.value = "tanggal_desc";
};

const formatRentangTanggal = (mulai, selesai) => {
    if (!mulai) return "-";
    if (!selesai || selesai === mulai) return mulai;
    return `${mulai} s/d ${selesai}`;
};

const statusBadgeVariant = (st) => {
    if (st === "aktif") return "success";
    if (st === "selesai") return "secondary";
    return "outline";
};
</script>

<template>
    <Head title="Rapat Pleno - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="w-full max-w-none space-y-5">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-11 w-11 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shadow-2xs shrink-0">
                        <Scale class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                            Rapat Pleno — Bidang Pemberdayaan
                        </h2>
                        <p class="text-xs text-zinc-500 mt-0.5">
                            Pilih kegiatan seleksi di bawah ini untuk mengatur kelas rencana, penetapan peserta Utama/Cadangan, Laporan Pleno SRIKANDI, &amp; dokumentasi.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Toolbar: Search, Filter Status, Sort, Grid/Table Switcher -->
            <div class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white p-3.5 shadow-2xs lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <div class="relative flex-1 min-w-[200px] max-w-sm">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                        <Input
                            v-model="search"
                            placeholder="Cari nama kegiatan, tanggal, nomor surat..."
                            class="h-9 pl-9 text-xs"
                        />
                    </div>

                    <select
                        v-model="statusFilter"
                        class="h-9 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="draft">Draft</option>
                        <option value="selesai">Selesai</option>
                    </select>

                    <select
                        v-model="sortBy"
                        class="h-9 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="tanggal_desc">Urut: Tanggal Terbaru</option>
                        <option value="tanggal_asc">Urut: Tanggal Terlama</option>
                        <option value="nama_asc">Urut: Nama A–Z</option>
                        <option value="nama_desc">Urut: Nama Z–A</option>
                        <option value="peserta_desc">Urut: Peserta Pleno Terbanyak</option>
                        <option value="kelas_desc">Urut: Kelas Rencana Terbanyak</option>
                    </select>

                    <Button
                        v-if="search || statusFilter || sortBy !== 'tanggal_desc'"
                        variant="outline"
                        size="sm"
                        @click="resetFilters"
                        class="h-9 text-xs border-zinc-200 text-zinc-600"
                    >
                        Reset
                    </Button>
                </div>

                <!-- Mode Grid / Tabel Switcher -->
                <div class="inline-flex self-start lg:self-auto rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                    <button
                        type="button"
                        @click="viewMode = 'grid'"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors',
                            viewMode === 'grid'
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
                        @click="viewMode = 'table'"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors',
                            viewMode === 'table'
                                ? 'bg-white text-blue-600 shadow-2xs'
                                : 'text-zinc-500 hover:text-zinc-700',
                        ]"
                        title="Tampilan Tabel"
                    >
                        <List class="w-3.5 h-3.5" />
                        Tabel
                    </button>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="!filteredKegiatanList.length"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center shadow-2xs"
            >
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <Scale class="h-6 w-6" />
                </div>
                <h3 class="text-sm font-bold text-zinc-900">
                    {{ kegiatanList.length ? "Tidak Ada Kegiatan yang Cocok" : "Belum Ada Kegiatan Seleksi" }}
                </h3>
                <p class="mt-1 max-w-md text-xs text-zinc-500">
                    <template v-if="kegiatanList.length">
                        Coba ubah kata kunci pencarian atau filter status.
                    </template>
                    <template v-else>
                        Buat kegiatan seleksi terlebih dahulu di menu <strong>Seleksi</strong> agar dapat masuk ke tahap Rapat Pleno.
                    </template>
                </p>
            </div>

            <!-- MODE GRID -->
            <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="k in filteredKegiatanList"
                    :key="k.id"
                    class="flex flex-col justify-between rounded-2xl border border-zinc-200/90 bg-white p-5 shadow-2xs hover:border-blue-300 transition-colors"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge :variant="statusBadgeVariant(k.status)" class="text-[11px] uppercase">
                                {{ k.status }}
                            </Badge>
                            <span
                                v-if="k.pleno_final_path"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 border border-emerald-200"
                            >
                                <FileCheck2 class="h-3 w-3" />
                                Laporan Final
                            </span>
                            <span
                                v-else-if="k.pleno_draft_path"
                                class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200"
                            >
                                <FileText class="h-3 w-3" />
                                Draft Laporan
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 border border-amber-200"
                            >
                                <FileText class="h-3 w-3" />
                                Laporan Belum
                            </span>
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
                        <div class="grid grid-cols-2 gap-2 text-xs text-zinc-600">
                            <div class="flex items-center gap-1.5">
                                <Users class="w-3.5 h-3.5 text-zinc-400" />
                                <span>Peserta Pleno: <strong class="text-zinc-900">{{ k.peserta_selesai_count || 0 }}</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Layers class="w-3.5 h-3.5 text-blue-500" />
                                <span>Kelas: <strong class="text-zinc-900">{{ k.kelas_count || 0 }}</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-emerald-700">Utama: <strong>{{ k.utama_count || 0 }}</strong></span>
                                <span class="text-zinc-300">|</span>
                                <span class="text-amber-700">Cad: <strong>{{ k.cadangan_count || 0 }}</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Camera class="w-3.5 h-3.5 text-emerald-500" />
                                <span>Dokumentasi: <strong class="text-zinc-900">{{ k.dokumentasi_pleno_count || 0 }}</strong></span>
                            </div>
                        </div>

                        <Link :href="`/admin/pemberdayaan/pleno/kegiatan/${k.id}`" class="block">
                            <Button size="sm" class="w-full h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                Masuk Rapat Pleno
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
                            <th class="px-4 py-3">Status &amp; Laporan</th>
                            <th class="px-4 py-3">
                                <button @click="toggleColumnSort('peserta')" class="inline-flex items-center gap-1 hover:text-zinc-900">
                                    Peserta Pleno
                                    <ArrowUpDown class="w-3.5 h-3.5 text-zinc-400" />
                                </button>
                            </th>
                            <th class="px-4 py-3">Kelas &amp; Penempatan</th>
                            <th class="px-4 py-3">Dokumentasi</th>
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
                                        v-if="k.pleno_final_path"
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 border border-emerald-200"
                                    >
                                        <FileCheck2 class="h-3 w-3" />
                                        Laporan Final
                                    </span>
                                    <span
                                        v-else-if="k.pleno_draft_path"
                                        class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200"
                                    >
                                        <FileText class="h-3 w-3" />
                                        Draft
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 border border-amber-200"
                                    >
                                        Belum
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-zinc-900">
                                {{ k.peserta_selesai_count || 0 }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-zinc-600">
                                <strong>{{ k.kelas_count || 0 }}</strong> kelas &middot;
                                <span class="text-emerald-700 font-semibold">{{ k.utama_count || 0 }} Utama</span>,
                                <span class="text-amber-700 font-semibold">{{ k.cadangan_count || 0 }} Cad</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-zinc-600">
                                {{ k.dokumentasi_pleno_count || 0 }} file
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <Link :href="`/admin/pemberdayaan/pleno/kegiatan/${k.id}`">
                                    <Button size="sm" class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                        Masuk Pleno
                                        <ArrowRight class="w-3.5 h-3.5 ml-1" />
                                    </Button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </DashboardLayout>
</template>
