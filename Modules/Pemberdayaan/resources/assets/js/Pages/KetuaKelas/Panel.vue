<script setup>
import { ref, computed } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/Components/ui/dialog";
import {
    Crown,
    Camera,
    Upload,
    Trash2,
    LogOut,
    Calendar,
    CheckCircle2,
    AlertCircle,
    Sparkles,
    FileText,
    Film,
    Eye,
} from "lucide-vue-next";

const props = defineProps({
    kelas: { type: Object, required: true },
    ketua: { type: Object, required: true },
    dokumentasiList: { type: Array, default: () => [] },
});

const page = usePage();
const fileInputRef = ref(null);
const selectedFiles = ref([]);
const previewItem = ref(null);

const todayStr = new Date().toISOString().slice(0, 10);

const form = useForm({
    tanggal_dokumentasi: todayStr,
    hari_ke: "",
    judul: "",
    keterangan: "",
    files: [],
});

const onFilesChange = (e) => {
    const files = Array.from(e.target.files || []);
    selectedFiles.value = files;
    form.files = files;
};

const submitUpload = () => {
    if (!form.files.length) return;
    form.post("/pemberdayaan/ketua-kelas/upload", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset("judul", "keterangan", "files");
            selectedFiles.value = [];
            if (fileInputRef.value) fileInputRef.value.value = "";
        },
    });
};

const deleteItem = (item) => {
    if (!confirm(`Hapus file "${item.judul}"?`)) return;
    router.delete(`/pemberdayaan/ketua-kelas/dokumen/${item.id}`, { preserveScroll: true });
};

const logout = () => {
    router.post("/pemberdayaan/ketua-kelas/keluar");
};

const formatBytes = (bytes) => {
    const b = Number(bytes || 0);
    if (b < 1024) return `${b} B`;
    if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
    return `${(b / (1024 * 1024)).toFixed(2)} MB`;
};

const groupedByDate = computed(() => {
    const groups = {};
    props.dokumentasiList.forEach((d) => {
        const key = d.tanggal_label || "Tanpa Tanggal";
        if (!groups[key]) groups[key] = [];
        groups[key].push(d);
    });
    return Object.entries(groups).sort((a, b) => b[0].localeCompare(a[0]));
});
</script>

<template>
    <Head :title="`Dokumentasi Harian - ${kelas.program_pelatihan}`" />

    <div class="min-h-screen bg-zinc-50 pb-14">
        <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white/95 backdrop-blur-xs">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
                        <Crown class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-extrabold text-zinc-900">
                            Panel Ketua Kelas — {{ ketua.nama }}
                        </h1>
                        <p class="truncate text-[11px] text-zinc-500">
                            {{ kelas.program_pelatihan }} {{ kelas.batch ? `(${kelas.batch})` : "" }}
                        </p>
                    </div>
                </div>

                <Button type="button" variant="outline" size="sm" @click="logout" class="h-8 text-xs border-zinc-200 text-zinc-700">
                    <LogOut class="w-3.5 h-3.5 mr-1.5" />
                    Keluar
                </Button>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 pt-5 space-y-5">
            <!-- Flash -->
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

            <!-- Upload Card -->
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs space-y-4">
                <div class="flex items-center justify-between gap-2 border-b border-zinc-100 pb-3">
                    <div class="flex items-center gap-2">
                        <Camera class="w-5 h-5 text-amber-600" />
                        <div>
                            <h2 class="text-sm font-bold text-zinc-900">Upload Dokumentasi Pelatihan Hari Ini</h2>
                            <p class="text-[11px] text-zinc-500">
                                Pilih foto/video/dokumen kegiatan kelas (bisa banyak sekaligus). <span class="text-emerald-700 font-semibold">Otomatis terkompres ringan!</span>
                            </p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="submitUpload" class="grid grid-cols-1 gap-3.5 sm:grid-cols-12">
                    <div class="sm:col-span-4">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Kegiatan *</label>
                        <Input v-model="form.tanggal_dokumentasi" type="date" required class="h-10 text-sm" />
                    </div>
                    <div class="sm:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Hari Ke- (Opsional)</label>
                        <Input v-model.number="form.hari_ke" type="number" min="1" max="365" placeholder="Mis: 1" class="h-10 text-sm" />
                    </div>
                    <div class="sm:col-span-5">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Judul / Materi Hari Ini</label>
                        <Input v-model="form.judul" placeholder="Contoh: Praktik Pembuatan Konten" class="h-10 text-sm" />
                    </div>
                    <div class="sm:col-span-12">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan Singkat (Opsional)</label>
                        <Input v-model="form.keterangan" placeholder="Catatan kegiatan pelatihan hari ini..." class="h-10 text-sm" />
                    </div>
                    <div class="sm:col-span-12">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Pilih Foto / Video / Dokumen (Maks 20 file sekaligus) *</label>
                        <input
                            ref="fileInputRef"
                            type="file"
                            multiple
                            required
                            accept="image/*,video/*,.pdf,.doc,.docx"
                            @change="onFilesChange"
                            class="w-full rounded-xl border border-zinc-200 bg-zinc-50 p-2.5 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-amber-900"
                        />
                    </div>

                    <div v-if="selectedFiles.length" class="sm:col-span-12 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5">
                        <span class="text-xs font-semibold text-amber-900">
                            {{ selectedFiles.length }} file siap diupload &amp; dikompres ringan
                        </span>
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs"
                        >
                            <Upload class="w-3.5 h-3.5 mr-1.5" />
                            {{ form.processing ? "Mengkompres & Menyimpan..." : "Upload Dokumentasi Sekarang" }}
                        </Button>
                    </div>
                </form>
            </section>

            <!-- Daftar Dokumentasi Terkumpul per Hari -->
            <section class="space-y-4">
                <h3 class="text-sm font-bold text-zinc-900 flex items-center gap-2">
                    <Calendar class="w-4 h-4 text-blue-600" />
                    Riwayat Kumpulan Dokumentasi Pelatihan ({{ dokumentasiList.length }} File)
                </h3>

                <div v-if="!groupedByDate.length" class="rounded-2xl border border-dashed border-zinc-300 bg-white p-10 text-center text-xs text-zinc-500">
                    Belum ada dokumentasi harian yang diupload untuk kelas ini.
                </div>

                <div v-for="[tgl, items] in groupedByDate" :key="tgl" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                        <span class="text-xs font-extrabold text-zinc-900">
                            Tanggal: {{ tgl }}
                            <span v-if="items[0]?.hari_ke" class="ml-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                Hari ke-{{ items[0].hari_ke }}
                            </span>
                        </span>
                        <span class="text-[11px] text-zinc-500">{{ items.length }} file</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                        <div
                            v-for="item in items"
                            :key="item.id"
                            class="overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 flex flex-col justify-between"
                        >
                            <div
                                class="relative h-32 bg-zinc-900/10 flex items-center justify-center overflow-hidden cursor-pointer"
                                @click="previewItem = item"
                            >
                                <img
                                    v-if="item.kategori === 'foto'"
                                    :src="item.preview_url"
                                    :alt="item.judul"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                                <Film v-else-if="item.kategori === 'video'" class="w-8 h-8 text-purple-600" />
                                <FileText v-else class="w-8 h-8 text-blue-600" />
                            </div>
                            <div class="p-2.5 space-y-1">
                                <div class="truncate text-xs font-bold text-zinc-900" :title="item.judul">{{ item.judul }}</div>
                                <div class="flex items-center justify-between text-[10px] text-zinc-500">
                                    <span>{{ formatBytes(item.compressed_size) }}</span>
                                    <span v-if="item.original_size > item.compressed_size" class="text-emerald-700 font-bold inline-flex items-center gap-0.5">
                                        <Sparkles class="w-2.5 h-2.5" />
                                        -{{ Math.round((1 - item.compressed_size / item.original_size) * 100) }}%
                                    </span>
                                </div>
                                <div class="flex items-center justify-between pt-1 border-t border-zinc-200/70">
                                    <button type="button" @click="previewItem = item" class="text-[11px] font-semibold text-blue-600 inline-flex items-center gap-1">
                                        <Eye class="w-3 h-3" /> Lihat
                                    </button>
                                    <button
                                        v-if="item.can_delete"
                                        type="button"
                                        @click="deleteItem(item)"
                                        class="text-rose-600 hover:bg-rose-50 rounded p-1"
                                        title="Hapus"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Preview Dialog -->
        <Dialog :open="Boolean(previewItem)" @update:open="(val) => { if (!val) previewItem = null; }">
            <DialogContent v-if="previewItem" class="sm:max-w-[780px] max-h-[90vh] flex flex-col p-5">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold text-zinc-900">{{ previewItem.judul }}</DialogTitle>
                </DialogHeader>
                <div class="mt-2 flex-1 min-h-0 overflow-auto flex items-center justify-center bg-zinc-900 rounded-xl p-2">
                    <img v-if="previewItem.kategori === 'foto'" :src="previewItem.preview_url" class="max-h-[72vh] max-w-full object-contain rounded" />
                    <video v-else-if="previewItem.kategori === 'video'" :src="previewItem.preview_url" controls class="max-h-[72vh] max-w-full rounded" />
                    <iframe v-else :src="previewItem.preview_url" class="h-[72vh] w-full rounded bg-white border-0" />
                </div>
                <p v-if="previewItem.keterangan" class="mt-2 text-xs text-zinc-600">{{ previewItem.keterangan }}</p>
            </DialogContent>
        </Dialog>
    </div>
</template>
