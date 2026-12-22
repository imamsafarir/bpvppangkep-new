<script setup>
import { ref, computed } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/Components/ui/dialog";
import {
    Upload,
    Download,
    Trash2,
    Image as ImageIcon,
    FileText,
    Film,
    File,
    Eye,
    Sparkles,
    X,
} from "lucide-vue-next";

const props = defineProps({
    kegiatanId: { type: Number, required: true },
    tahap: { type: String, required: true }, // 'seleksi' | 'pleno'
    canManage: { type: Boolean, default: false },
    items: { type: Array, default: () => [] },
});

const fileInputRef = ref(null);
const filterKategori = ref("semua");
const previewItem = ref(null);

const uploadForm = useForm({
    tahap: props.tahap,
    judul: "",
    keterangan: "",
    files: [],
});

const selectedFiles = ref([]);

const onFilesSelected = (e) => {
    const files = Array.from(e.target.files || []);
    selectedFiles.value = files;
    uploadForm.files = files;
};

const clearSelectedFiles = () => {
    selectedFiles.value = [];
    uploadForm.files = [];
    if (fileInputRef.value) {
        fileInputRef.value.value = "";
    }
};

const submitUpload = () => {
    if (!uploadForm.files.length) return;
    uploadForm.tahap = props.tahap;
    uploadForm.post(`/admin/pemberdayaan/kegiatan/${props.kegiatanId}/dokumentasi`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset("judul", "keterangan", "files");
            clearSelectedFiles();
        },
    });
};

const deleteItem = (item) => {
    if (!confirm(`Hapus dokumentasi "${item.judul}"?`)) return;
    router.delete(`/admin/pemberdayaan/dokumentasi/${item.id}`, {
        preserveScroll: true,
    });
};

const filteredItems = computed(() => {
    if (filterKategori.value === "semua") return props.items;
    return props.items.filter((i) => i.kategori === filterKategori.value);
});

const storageStats = computed(() => {
    const orig = props.items.reduce((sum, i) => sum + Number(i.original_size || 0), 0);
    const comp = props.items.reduce((sum, i) => sum + Number(i.compressed_size || 0), 0);
    const savedPct = orig > 0 ? Math.max(0, Math.round((1 - comp / orig) * 100)) : 0;
    return { orig, comp, savedPct };
});

const formatBytes = (bytes) => {
    const b = Number(bytes || 0);
    if (b < 1024) return `${b} B`;
    if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
    return `${(b / (1024 * 1024)).toFixed(2)} MB`;
};

const savedPercent = (item) => {
    const o = Number(item.original_size || 0);
    const c = Number(item.compressed_size || 0);
    if (o <= 0 || c >= o) return 0;
    return Math.round((1 - c / o) * 100);
};

const methodLabel = (method) => {
    const map = {
        webp: "WebP Ringan",
        jpeg: "JPEG Ringan",
        office_recompress: "Office Zip",
        gzip: "Gzip Ringan",
        none: "Asli",
    };
    return map[method] || method;
};

const canInlinePreview = (item) => {
    if (item.kategori === "foto") return true;
    if ((item.mime_type || "").includes("pdf")) return true;
    if (item.kategori === "video") return true;
    return false;
};

const formatDateId = (val) => {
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
</script>

<template>
    <div class="space-y-4">
        <!-- Upload Form (Admin) -->
        <div v-if="canManage" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-2xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-zinc-900 flex items-center gap-1.5">
                        <Upload class="w-4 h-4 text-blue-600" />
                        Upload Dokumentasi {{ tahap === "pleno" ? "Rapat Pleno" : "Kegiatan Seleksi" }}
                    </h3>
                    <p class="text-[11px] text-zinc-500 mt-0.5">
                        Mendukung semua jenis file (Foto, PDF, Word/Excel/PPT, Video, dll. — maks 50 MB/file, hingga 20 file sekaligus).
                        <span class="font-semibold text-emerald-700">Otomatis dikompres ringan saat disimpan.</span>
                    </p>
                </div>
                <div
                    v-if="items.length"
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-[11px] font-semibold text-emerald-700"
                >
                    <Sparkles class="w-3.5 h-3.5" />
                    {{ formatBytes(storageStats.orig) }} &rarr; {{ formatBytes(storageStats.comp) }}
                    <span v-if="storageStats.savedPct > 0">(Hemat {{ storageStats.savedPct }}%)</span>
                </div>
            </div>

            <form @submit.prevent="submitUpload" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4">
                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Judul / Label (Opsional)</label>
                    <Input
                        v-model="uploadForm.judul"
                        placeholder="Kosongkan untuk pakai nama file"
                        class="h-9 text-xs"
                    />
                </div>
                <div class="md:col-span-4">
                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan (Opsional)</label>
                    <Input
                        v-model="uploadForm.keterangan"
                        placeholder="Contoh: Dokumentasi hari ke-1 / Daftar hadir"
                        class="h-9 text-xs"
                    />
                </div>
                <div class="md:col-span-4">
                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Pilih File (Bisa Banyak) *</label>
                    <input
                        ref="fileInputRef"
                        type="file"
                        multiple
                        required
                        @change="onFilesSelected"
                        class="w-full h-9 rounded-md border border-zinc-200 bg-white px-2 py-1.5 text-xs file:mr-2 file:rounded file:border-0 file:bg-blue-50 file:px-2 file:py-0.5 file:text-xs file:font-semibold file:text-blue-700"
                    />
                </div>

                <div v-if="selectedFiles.length" class="md:col-span-12 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-blue-50/70 border border-blue-200 px-3 py-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-blue-900">
                        <strong>{{ selectedFiles.length }} file dipilih:</strong>
                        <span
                            v-for="(f, i) in selectedFiles.slice(0, 5)"
                            :key="i"
                            class="rounded bg-white border border-blue-200 px-2 py-0.5 text-[11px]"
                        >
                            {{ f.name }} ({{ formatBytes(f.size) }})
                        </span>
                        <span v-if="selectedFiles.length > 5" class="text-[11px] font-semibold">
                            +{{ selectedFiles.length - 5 }} lainnya
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="clearSelectedFiles"
                            class="text-xs text-zinc-500 hover:text-zinc-800 inline-flex items-center gap-1"
                        >
                            <X class="w-3.5 h-3.5" /> Batal
                        </button>
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="uploadForm.processing"
                            class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                        >
                            <Upload class="w-3.5 h-3.5 mr-1.5" />
                            {{ uploadForm.processing ? "Mengkompres & Menyimpan..." : "Upload & Kompres Sekarang" }}
                        </Button>
                    </div>
                </div>

                <div v-if="uploadForm.errors.files || uploadForm.errors['files.0']" class="md:col-span-12 text-xs text-rose-600">
                    {{ uploadForm.errors.files || uploadForm.errors["files.0"] }}
                </div>
            </form>
        </div>

        <!-- Filter Kategori -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                <button
                    v-for="tab in [
                        { key: 'semua', label: `Semua (${items.length})` },
                        { key: 'foto', label: 'Foto' },
                        { key: 'dokumen', label: 'Dokumen' },
                        { key: 'video', label: 'Video' },
                        { key: 'lainnya', label: 'Lainnya' },
                    ]"
                    :key="tab.key"
                    type="button"
                    @click="filterKategori = tab.key"
                    :class="[
                        'rounded-md px-2.5 py-1 text-xs font-semibold transition-colors',
                        filterKategori === tab.key
                            ? 'bg-white text-blue-600 shadow-2xs'
                            : 'text-zinc-500 hover:text-zinc-800',
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>
            <div v-if="!canManage && items.length" class="text-xs text-zinc-500">
                Total tersimpan: <strong>{{ formatBytes(storageStats.comp) }}</strong>
                <span v-if="storageStats.savedPct > 0" class="text-emerald-700 font-semibold">
                    (Hemat {{ storageStats.savedPct }}%)
                </span>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-if="!filteredItems.length"
            class="rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-12 text-center text-xs text-zinc-500"
        >
            Belum ada file dokumentasi {{ filterKategori !== "semua" ? `kategori ${filterKategori}` : "" }} tersimpan.
        </div>

        <!-- Grid Dokumentasi -->
        <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <div
                v-for="item in filteredItems"
                :key="item.id"
                class="flex flex-col justify-between overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xs hover:border-blue-300 transition-colors"
            >
                <!-- Thumbnail / Icon -->
                <div
                    @click="canInlinePreview(item) ? (previewItem = item) : null"
                    :class="[
                        'relative h-36 flex items-center justify-center bg-zinc-100 overflow-hidden',
                        canInlinePreview(item) ? 'cursor-pointer group' : '',
                    ]"
                >
                    <img
                        v-if="item.kategori === 'foto'"
                        :src="item.preview_url"
                        :alt="item.judul"
                        loading="lazy"
                        class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105"
                    />
                    <div v-else class="flex flex-col items-center gap-1.5 text-zinc-500">
                        <FileText v-if="item.kategori === 'dokumen'" class="h-10 w-10 text-blue-500" />
                        <Film v-else-if="item.kategori === 'video'" class="h-10 w-10 text-purple-500" />
                        <File v-else class="h-10 w-10 text-zinc-400" />
                        <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">
                            {{ item.kategori }}
                        </span>
                    </div>

                    <span
                        class="absolute top-2 right-2 rounded-full bg-black/65 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-xs"
                    >
                        {{ methodLabel(item.compression_method) }}
                    </span>
                </div>

                <!-- Info & Actions -->
                <div class="p-3 flex-1 flex flex-col justify-between gap-2">
                    <div>
                        <h4 class="truncate text-xs font-bold text-zinc-900" :title="item.judul">
                            {{ item.judul }}
                        </h4>
                        <p v-if="item.keterangan" class="mt-0.5 line-clamp-2 text-[11px] text-zinc-500">
                            {{ item.keterangan }}
                        </p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1 text-[10px] text-zinc-500">
                            <span>{{ formatBytes(item.compressed_size) }}</span>
                            <span
                                v-if="savedPercent(item) > 0"
                                class="rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.2 font-semibold text-emerald-700"
                            >
                                -{{ savedPercent(item) }}% dari {{ formatBytes(item.original_size) }}
                            </span>
                        </div>
                        <div class="mt-1 text-[10px] text-zinc-400 truncate">
                            {{ item.uploader?.name ? `${item.uploader.name} · ` : "" }}{{ formatDateId(item.created_at) }}
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-1.5 border-t border-zinc-100 pt-2">
                        <div class="flex items-center gap-1">
                            <button
                                v-if="canInlinePreview(item)"
                                type="button"
                                @click="previewItem = item"
                                class="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-2 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-50"
                            >
                                <Eye class="w-3 h-3" />
                                Lihat
                            </button>
                            <a
                                :href="item.download_url"
                                class="inline-flex items-center gap-1 rounded-md border border-blue-200 bg-blue-50/60 px-2 py-1 text-[11px] font-semibold text-blue-700 hover:bg-blue-100"
                            >
                                <Download class="w-3 h-3" />
                                Unduh
                            </a>
                        </div>
                        <button
                            v-if="canManage"
                            type="button"
                            @click="deleteItem(item)"
                            class="rounded-md p-1 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                            title="Hapus dokumentasi"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dialog Preview Foto / PDF / Video -->
        <Dialog :open="Boolean(previewItem)" @update:open="(val) => { if (!val) previewItem = null; }">
            <DialogContent v-if="previewItem" class="sm:max-w-[820px] max-h-[90vh] flex flex-col p-5">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold text-zinc-900 flex items-center justify-between gap-2 pr-6">
                        <span class="truncate">{{ previewItem.judul }}</span>
                        <a
                            :href="previewItem.download_url"
                            class="shrink-0 inline-flex items-center gap-1 rounded-md bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                        >
                            <Download class="w-3.5 h-3.5" />
                            Unduh
                        </a>
                    </DialogTitle>
                </DialogHeader>
                <div class="mt-2 flex-1 min-h-0 overflow-auto flex items-center justify-center bg-zinc-950/5 rounded-xl p-2">
                    <img
                        v-if="previewItem.kategori === 'foto'"
                        :src="previewItem.preview_url"
                        :alt="previewItem.judul"
                        class="max-h-[70vh] max-w-full rounded-lg object-contain"
                    />
                    <video
                        v-else-if="previewItem.kategori === 'video'"
                        :src="previewItem.preview_url"
                        controls
                        class="max-h-[70vh] max-w-full rounded-lg"
                    />
                    <iframe
                        v-else
                        :src="previewItem.preview_url"
                        class="h-[70vh] w-full rounded-lg border-0 bg-white"
                    />
                </div>
                <p v-if="previewItem.keterangan" class="mt-2 text-xs text-zinc-600">
                    {{ previewItem.keterangan }}
                </p>
            </DialogContent>
        </Dialog>
    </div>
</template>
