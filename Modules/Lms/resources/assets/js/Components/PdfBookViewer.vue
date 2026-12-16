<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from "vue";
import * as pdfjsLib from "pdfjs-dist";
import {
    ChevronLeft,
    ChevronRight,
    Maximize2,
    Minimize2,
    ZoomIn,
    ZoomOut,
    CheckCircle2,
    AlertCircle,
    Loader2,
    Download,
    BookOpen,
    ExternalLink,
    RefreshCw,
} from "lucide-vue-next";

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
    "pdfjs-dist/build/pdf.worker.min.mjs",
    import.meta.url,
).toString();

const props = defineProps({
    pdfUrl: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        default: "Dokumen Materi",
    },
    alreadyCompleted: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["page-change", "completed"]);

const viewerContainerRef = ref(null);
const canvasStageRef = ref(null);
const canvasRef = ref(null);

const isLoading = ref(true);
const isRendering = ref(false);
const errorMessage = ref("");
const currentPage = ref(1);
const totalPages = ref(0);
const zoomLevel = ref(1.0);
const isFullscreen = ref(false);
const highestPageVisited = ref(1);
const hasCompleted = ref(props.alreadyCompleted);

let pdfDocInstance = null;
let currentRenderTask = null;
let resizeObserver = null;
let resizeTimer = null;
let lastStageWidth = 0;
let touchStartX = 0;
let touchStartY = 0;

const readingProgress = computed(() => {
    if (totalPages.value <= 0) return 0;
    return Math.min(
        100,
        Math.max(
            0,
            Math.round((highestPageVisited.value / totalPages.value) * 100),
        ),
    );
});

const markCompletedIfDone = () => {
    if (
        totalPages.value > 0 &&
        (currentPage.value >= totalPages.value ||
            highestPageVisited.value >= totalPages.value) &&
        !hasCompleted.value
    ) {
        hasCompleted.value = true;
        emit("completed");
    }
};

const renderCurrentPage = async () => {
    if (!pdfDocInstance || !canvasRef.value) return;

    if (currentRenderTask) {
        try {
            currentRenderTask.cancel();
        } catch (_) {}
        currentRenderTask = null;
    }

    isRendering.value = true;
    errorMessage.value = "";

    try {
        const page = await pdfDocInstance.getPage(currentPage.value);
        const canvas = canvasRef.value;
        if (!canvas) return;

        const context = canvas.getContext("2d");
        const stageWidth =
            canvasStageRef.value?.clientWidth ||
            viewerContainerRef.value?.clientWidth ||
            window.innerWidth - 32;

        if (stageWidth <= 0) return;
        lastStageWidth = stageWidth;

        const availableWidth = Math.max(220, stageWidth - 16);
        const unscaledViewport = page.getViewport({ scale: 1.0 });

        let fitScale = availableWidth / unscaledViewport.width;
        if (isFullscreen.value && typeof window !== "undefined") {
            const availableHeight = window.innerHeight - 160;
            fitScale = Math.min(
                fitScale,
                availableHeight / unscaledViewport.height,
            );
        }

        const effectiveScale = Math.max(0.25, fitScale * zoomLevel.value);
        let pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

        // Keep canvas within mobile browser memory limits (4096px)
        const maxDim = 4096;
        const targetW = unscaledViewport.width * effectiveScale * pixelRatio;
        const targetH = unscaledViewport.height * effectiveScale * pixelRatio;
        if (targetW > maxDim || targetH > maxDim) {
            const ratio = Math.min(maxDim / targetW, maxDim / targetH);
            pixelRatio = Math.max(1, pixelRatio * ratio);
        }

        const viewport = page.getViewport({
            scale: effectiveScale * pixelRatio,
        });

        canvas.width = Math.floor(viewport.width);
        canvas.height = Math.floor(viewport.height);

        const cssWidth = Math.floor(viewport.width / pixelRatio);
        const cssHeight = Math.floor(viewport.height / pixelRatio);
        canvas.style.width = `${cssWidth}px`;
        canvas.style.height = `${cssHeight}px`;

        context.clearRect(0, 0, canvas.width, canvas.height);

        currentRenderTask = page.render({
            canvasContext: context,
            viewport,
        });

        await currentRenderTask.promise;
    } catch (err) {
        if (err?.name !== "RenderingCancelledException") {
            console.error("Kesalahan saat merender halaman PDF:", err);
            errorMessage.value =
                "Gagal merender halaman PDF. Silakan muat ulang atau buka di tab baru.";
        }
    } finally {
        isRendering.value = false;
        currentRenderTask = null;
    }
};

const initDocument = async () => {
    if (!props.pdfUrl) {
        errorMessage.value = "URL file PDF tidak valid atau belum diunggah.";
        isLoading.value = false;
        return;
    }

    if (pdfDocInstance) {
        try {
            pdfDocInstance.destroy();
        } catch (_) {}
        pdfDocInstance = null;
    }

    isLoading.value = true;
    errorMessage.value = "";
    totalPages.value = 0;
    currentPage.value = 1;

    try {
        const loadingTask = pdfjsLib.getDocument({
            url: props.pdfUrl,
            cMapUrl: "https://unpkg.com/pdfjs-dist@4.10.38/cmaps/",
            cMapPacked: true,
        });

        pdfDocInstance = await loadingTask.promise;
        totalPages.value = pdfDocInstance.numPages;
        highestPageVisited.value = props.alreadyCompleted
            ? totalPages.value
            : 1;
        hasCompleted.value = props.alreadyCompleted;

        markCompletedIfDone();

        isLoading.value = false;
        await nextTick();
        await renderCurrentPage();
    } catch (err) {
        console.error("Gagal memuat dokumen PDF:", err);
        errorMessage.value =
            "Gagal memuat dokumen PDF (" +
            (err?.message || "File tidak dapat diakses") +
            ").";
    } finally {
        isLoading.value = false;
    }
};

const goToPage = (pageNum) => {
    const target = Math.min(totalPages.value, Math.max(1, pageNum));
    if (target === currentPage.value) return;

    currentPage.value = target;
    if (currentPage.value > highestPageVisited.value) {
        highestPageVisited.value = currentPage.value;
    }

    markCompletedIfDone();

    emit("page-change", {
        currentPage: currentPage.value,
        totalPages: totalPages.value,
        isCompleted: hasCompleted.value,
    });

    nextTick(() => {
        renderCurrentPage();
    });
};

const nextPage = () => {
    if (currentPage.value < totalPages.value) {
        goToPage(currentPage.value + 1);
    }
};

const prevPage = () => {
    if (currentPage.value > 1) {
        goToPage(currentPage.value - 1);
    }
};

const zoomIn = () => {
    if (zoomLevel.value < 2.2) {
        zoomLevel.value = parseFloat((zoomLevel.value + 0.2).toFixed(2));
        renderCurrentPage();
    }
};

const zoomOut = () => {
    if (zoomLevel.value > 0.6) {
        zoomLevel.value = parseFloat((zoomLevel.value - 0.2).toFixed(2));
        renderCurrentPage();
    }
};

const resetZoom = () => {
    zoomLevel.value = 1.0;
    renderCurrentPage();
};

const toggleFullscreen = () => {
    isFullscreen.value = !isFullscreen.value;
    zoomLevel.value = 1.0;
    nextTick(() => {
        renderCurrentPage();
    });
};

const handleKeyDown = (e) => {
    if (document.activeElement?.tagName?.match(/INPUT|TEXTAREA/)) return;
    if (e.key === "ArrowRight" || e.key === "PageDown") {
        if (currentPage.value < totalPages.value) {
            e.preventDefault();
            nextPage();
        }
    } else if (e.key === "ArrowLeft" || e.key === "PageUp") {
        if (currentPage.value > 1) {
            e.preventDefault();
            prevPage();
        }
    } else if (e.key === "Escape" && isFullscreen.value) {
        isFullscreen.value = false;
        nextTick(() => renderCurrentPage());
    }
};

const handleResize = () => {
    const newWidth =
        canvasStageRef.value?.clientWidth ||
        viewerContainerRef.value?.clientWidth ||
        0;
    if (newWidth <= 0) return;
    if (Math.abs(newWidth - lastStageWidth) <= 4 && !isFullscreen.value) return;

    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        if (pdfDocInstance) {
            renderCurrentPage();
        }
    }, 150);
};

const onTouchStart = (e) => {
    if (e.touches.length !== 1) return;
    touchStartX = e.touches[0].clientX;
    touchStartY = e.touches[0].clientY;
};

const onTouchEnd = (e) => {
    if (e.changedTouches.length !== 1 || zoomLevel.value > 1.05) return;
    const dx = e.changedTouches[0].clientX - touchStartX;
    const dy = e.changedTouches[0].clientY - touchStartY;
    if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.4) {
        if (dx < 0) nextPage();
        else prevPage();
    }
};

watch(
    () => props.pdfUrl,
    () => {
        initDocument();
    },
);

watch(
    () => props.alreadyCompleted,
    (newVal) => {
        if (newVal) {
            hasCompleted.value = true;
            if (totalPages.value > 0) {
                highestPageVisited.value = totalPages.value;
            }
        }
    },
);

onMounted(() => {
    initDocument();
    window.addEventListener("keydown", handleKeyDown);
    window.addEventListener("resize", handleResize);

    if (typeof ResizeObserver !== "undefined" && viewerContainerRef.value) {
        resizeObserver = new ResizeObserver(handleResize);
        resizeObserver.observe(viewerContainerRef.value);
    }
});

onUnmounted(() => {
    clearTimeout(resizeTimer);
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }
    if (currentRenderTask) {
        try {
            currentRenderTask.cancel();
        } catch (_) {}
    }
    if (pdfDocInstance) {
        try {
            pdfDocInstance.destroy();
        } catch (_) {}
        pdfDocInstance = null;
    }
    window.removeEventListener("keydown", handleKeyDown);
    window.removeEventListener("resize", handleResize);
});
</script>

<template>
    <div
        ref="viewerContainerRef"
        class="w-full flex flex-col rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-lg select-none"
        :class="
            isFullscreen
                ? 'fixed inset-0 z-50 rounded-none border-none h-[100dvh]'
                : 'relative'
        "
    >
        <!-- Top Reading Progress Bar -->
        <div class="w-full bg-slate-100 dark:bg-slate-800 h-1.5 overflow-hidden">
            <div
                class="h-full transition-all duration-300 ease-out"
                :class="
                    hasCompleted
                        ? 'bg-emerald-500'
                        : 'bg-gradient-to-r from-amber-500 to-indigo-500'
                "
                :style="{ width: `${readingProgress}%` }"
            ></div>
        </div>

        <!-- Header Controls -->
        <header
            class="px-3 sm:px-4 py-2.5 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 z-10"
        >
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <span
                    class="p-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 shrink-0 ring-1 ring-amber-200/80 dark:ring-amber-800/50"
                >
                    <BookOpen class="w-4 h-4" />
                </span>
                <div class="min-w-0">
                    <h3
                        class="text-xs sm:text-sm font-bold truncate text-slate-900 dark:text-white"
                    >
                        {{ title }}
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        <span v-if="totalPages > 0">
                            Halaman {{ currentPage }} dari {{ totalPages }}
                        </span>
                        <span v-else>Memuat dokumen...</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <!-- Zoom Controls -->
                <div
                    class="flex items-center bg-slate-100 dark:bg-slate-800 rounded-lg p-0.5 border border-slate-200 dark:border-slate-700"
                >
                    <button
                        type="button"
                        @click="zoomOut"
                        :disabled="zoomLevel <= 0.6 || isLoading"
                        class="p-1.5 text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 rounded disabled:opacity-40 transition cursor-pointer"
                        title="Perkecil"
                    >
                        <ZoomOut class="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        @click="resetZoom"
                        :disabled="isLoading"
                        class="px-1.5 py-1 text-[11px] font-mono font-semibold text-slate-700 dark:text-slate-200 cursor-pointer"
                        title="Reset Zoom"
                    >
                        {{ Math.round(zoomLevel * 100) }}%
                    </button>
                    <button
                        type="button"
                        @click="zoomIn"
                        :disabled="zoomLevel >= 2.2 || isLoading"
                        class="p-1.5 text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 rounded disabled:opacity-40 transition cursor-pointer"
                        title="Perbesar"
                    >
                        <ZoomIn class="w-3.5 h-3.5" />
                    </button>
                </div>

                <!-- Open in New Tab -->
                <a
                    :href="pdfUrl"
                    target="_blank"
                    class="p-1.5 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 transition"
                    title="Buka PDF di Tab Baru"
                >
                    <ExternalLink class="w-4 h-4" />
                </a>

                <!-- Fullscreen Toggle -->
                <button
                    type="button"
                    @click="toggleFullscreen"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white transition cursor-pointer"
                    :title="isFullscreen ? 'Keluar Layar Penuh' : 'Layar Penuh'"
                >
                    <Minimize2 v-if="isFullscreen" class="w-4 h-4" />
                    <Maximize2 v-else class="w-4 h-4" />
                    <span class="hidden sm:inline">
                        {{ isFullscreen ? "Tutup" : "Layar Penuh" }}
                    </span>
                </button>
            </div>
        </header>

        <!-- Main PDF Canvas Stage -->
        <main
            ref="canvasStageRef"
            class="flex-1 bg-slate-100 dark:bg-slate-950/70 flex flex-col items-center justify-center p-2 sm:p-4 overflow-auto relative min-h-[280px] sm:min-h-[440px]"
            @touchstart.passive="onTouchStart"
            @touchend.passive="onTouchEnd"
        >
            <!-- Loading State -->
            <div
                v-if="isLoading"
                class="py-16 px-6 flex flex-col items-center justify-center gap-3 text-slate-500 dark:text-slate-400 text-center"
            >
                <Loader2 class="w-8 h-8 text-indigo-500 animate-spin" />
                <p class="text-xs font-medium">Memuat dokumen PDF...</p>
            </div>

            <!-- Error State -->
            <div
                v-else-if="errorMessage"
                class="p-5 max-w-md w-full text-center space-y-3 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-2xl text-rose-800 dark:text-rose-200"
            >
                <AlertCircle class="w-8 h-8 mx-auto text-rose-500" />
                <h4 class="text-sm font-bold">Gagal Menampilkan Dokumen</h4>
                <p class="text-xs opacity-85 leading-relaxed">
                    {{ errorMessage }}
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <button
                        type="button"
                        @click="initDocument"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold transition cursor-pointer"
                    >
                        <RefreshCw class="w-3.5 h-3.5" />
                        <span>Muat Ulang</span>
                    </button>
                    <a
                        :href="pdfUrl"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition"
                    >
                        <ExternalLink class="w-3.5 h-3.5" />
                        <span>Buka di Tab Baru</span>
                    </a>
                    <a
                        :href="pdfUrl"
                        download
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold transition"
                    >
                        <Download class="w-3.5 h-3.5" />
                        <span>Unduh PDF</span>
                    </a>
                </div>
            </div>

            <!-- Canvas Wrapper -->
            <div
                v-show="!isLoading && !errorMessage"
                class="relative bg-white rounded-xl shadow-md ring-1 ring-black/10 overflow-hidden my-auto"
            >
                <canvas ref="canvasRef" class="block max-w-full"></canvas>

                <!-- Subtle Rendering Indicator -->
                <div
                    v-if="isRendering"
                    class="absolute inset-0 bg-white/40 flex items-center justify-center pointer-events-none"
                >
                    <Loader2 class="w-6 h-6 text-indigo-600 animate-spin" />
                </div>
            </div>
        </main>

        <!-- Bottom Navigation Footer -->
        <footer
            class="px-3 sm:px-4 py-2.5 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-2.5 z-10"
        >
            <!-- Completion Status -->
            <div class="flex items-center text-xs">
                <div
                    v-if="hasCompleted"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-bold text-[11px]"
                >
                    <CheckCircle2 class="w-3.5 h-3.5 shrink-0" />
                    <span>Tuntas Membaca Seluruh Halaman (100%)</span>
                </div>
                <div
                    v-else
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] font-medium"
                >
                    <span>
                        Baca hingga halaman terakhir ({{ totalPages || 1 }})
                        untuk menyelesaikan materi.
                    </span>
                </div>
            </div>

            <!-- Prev / Page Counter / Next -->
            <div
                class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-between sm:justify-end"
            >
                <button
                    type="button"
                    @click="prevPage"
                    :disabled="currentPage <= 1 || isLoading"
                    class="inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-bold transition cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700"
                >
                    <ChevronLeft class="w-4 h-4" />
                    <span>Sebelumnya</span>
                </button>

                <div
                    class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-1.5 rounded-xl text-xs font-bold font-mono"
                >
                    <span class="text-indigo-600 dark:text-indigo-400">{{
                        currentPage
                    }}</span>
                    <span class="text-slate-400">/</span>
                    <span class="text-slate-600 dark:text-slate-300">{{
                        totalPages || 1
                    }}</span>
                </div>

                <button
                    type="button"
                    @click="nextPage"
                    :disabled="currentPage >= totalPages || isLoading"
                    class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed bg-indigo-600 hover:bg-indigo-500 text-white shadow-sm"
                >
                    <span>Berikutnya</span>
                    <ChevronRight class="w-4 h-4" />
                </button>
            </div>
        </footer>
    </div>
</template>
