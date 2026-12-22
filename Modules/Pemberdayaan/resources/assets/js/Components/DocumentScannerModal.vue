<script setup>
import { ref, watch, nextTick } from "vue";
import { Button } from "@/Components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from "@/Components/ui/dialog";
import {
    RotateCcw,
    RotateCw,
    ScanLine,
    Sparkles,
    Check,
    RefreshCw,
    SlidersHorizontal,
} from "lucide-vue-next";

const props = defineProps({
    open: { type: Boolean, default: false },
    file: { type: Object, default: null }, // File | null
    imageUrl: { type: String, default: null },
    title: { type: String, default: "Pelurus Foto & Scan Dokumen" },
    outputFilename: { type: String, default: "scan-dokumen.webp" },
});

const emit = defineEmits(["update:open", "save"]);

const stageWrapRef = ref(null);
const previewCanvasRef = ref(null);

// Working source canvas (rotated / scaled max 1500px)
let workCanvas = null;
let workCtx = null;

const sourceDataUrl = ref("");
const imgWidth = ref(0);
const imgHeight = ref(0);

// 4 corner points in normalized coordinates [0..1]: TL, TR, BR, BL
const corners = ref([
    { x: 0.04, y: 0.04 },
    { x: 0.96, y: 0.04 },
    { x: 0.96, y: 0.96 },
    { x: 0.04, y: 0.96 },
]);

const activeCornerIdx = ref(null);
const fineTiltDeg = ref(0); // -15 .. +15 degrees
const filterMode = ref("vivid"); // normal | vivid | bw_scan
const stepMode = ref("edit"); // edit | preview
const isProcessing = ref(false);

const resetCornersFull = () => {
    corners.value = [
        { x: 0.02, y: 0.02 },
        { x: 0.98, y: 0.02 },
        { x: 0.98, y: 0.98 },
        { x: 0.02, y: 0.98 },
    ];
};

const insetCornersCard = () => {
    corners.value = [
        { x: 0.1, y: 0.15 },
        { x: 0.9, y: 0.15 },
        { x: 0.9, y: 0.85 },
        { x: 0.1, y: 0.85 },
    ];
};

const loadSource = async () => {
    sourceDataUrl.value = "";
    stepMode.value = "edit";
    fineTiltDeg.value = 0;
    filterMode.value = "vivid";

    let url = "";
    let revokeNeeded = false;

    if (props.file instanceof File) {
        url = URL.createObjectURL(props.file);
        revokeNeeded = true;
    } else if (props.imageUrl) {
        url = props.imageUrl;
    } else {
        return;
    }

    const img = new Image();
    img.crossOrigin = "anonymous";
    img.onload = () => {
        const maxDim = 1500;
        let w = img.naturalWidth || img.width;
        let h = img.naturalHeight || img.height;
        if (w > maxDim || h > maxDim) {
            const r = Math.min(maxDim / w, maxDim / h);
            w = Math.max(1, Math.round(w * r));
            h = Math.max(1, Math.round(h * r));
        }

        workCanvas = document.createElement("canvas");
        workCanvas.width = w;
        workCanvas.height = h;
        workCtx = workCanvas.getContext("2d", { willReadFrequently: true });
        workCtx.drawImage(img, 0, 0, w, h);

        imgWidth.value = w;
        imgHeight.value = h;
        sourceDataUrl.value = workCanvas.toDataURL("image/jpeg", 0.9);
        resetCornersFull();

        if (revokeNeeded) URL.revokeObjectURL(url);
    };
    img.onerror = () => {
        if (revokeNeeded) URL.revokeObjectURL(url);
    };
    img.src = url;
};

watch(
    () => [props.open, props.file, props.imageUrl],
    ([isOpen]) => {
        if (isOpen) {
            loadSource();
        }
    },
    { immediate: true }
);

const rotate90 = (dir) => {
    if (!workCanvas) return;
    const oldW = workCanvas.width;
    const oldH = workCanvas.height;

    const next = document.createElement("canvas");
    next.width = oldH;
    next.height = oldW;
    const nCtx = next.getContext("2d", { willReadFrequently: true });

    nCtx.save();
    if (dir > 0) {
        nCtx.translate(oldH, 0);
        nCtx.rotate(Math.PI / 2);
    } else {
        nCtx.translate(0, oldW);
        nCtx.rotate(-Math.PI / 2);
    }
    nCtx.drawImage(workCanvas, 0, 0);
    nCtx.restore();

    workCanvas = next;
    workCtx = nCtx;
    imgWidth.value = next.width;
    imgHeight.value = next.height;
    sourceDataUrl.value = workCanvas.toDataURL("image/jpeg", 0.9);
    resetCornersFull();
    if (stepMode.value === "preview") {
        renderPerspectivePreview();
    }
};

// Dragging 4 corners (Mouse + Touch)
const getNormalizedPos = (clientX, clientY) => {
    if (!stageWrapRef.value) return null;
    const rect = stageWrapRef.value.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) return null;
    const x = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
    const y = Math.min(1, Math.max(0, (clientY - rect.top) / rect.height));
    return { x, y };
};

const startCornerDrag = (idx, e) => {
    e.preventDefault();
    activeCornerIdx.value = idx;
    window.addEventListener("mousemove", onPointerMove);
    window.addEventListener("mouseup", stopCornerDrag);
    window.addEventListener("touchmove", onTouchMove, { passive: false });
    window.addEventListener("touchend", stopCornerDrag);
};

const onPointerMove = (e) => {
    if (activeCornerIdx.value === null) return;
    const pos = getNormalizedPos(e.clientX, e.clientY);
    if (pos) {
        corners.value[activeCornerIdx.value] = pos;
    }
};

const onTouchMove = (e) => {
    if (activeCornerIdx.value === null || !e.touches.length) return;
    e.preventDefault();
    const t = e.touches[0];
    const pos = getNormalizedPos(t.clientX, t.clientY);
    if (pos) {
        corners.value[activeCornerIdx.value] = pos;
    }
};

const stopCornerDrag = () => {
    activeCornerIdx.value = null;
    window.removeEventListener("mousemove", onPointerMove);
    window.removeEventListener("mouseup", stopCornerDrag);
    window.removeEventListener("touchmove", onTouchMove);
    window.removeEventListener("touchend", stopCornerDrag);
};

/**
 * Solve 8x8 linear system A * x = b via Gaussian elimination with partial pivoting.
 */
const solve8x8 = (A, b) => {
    const n = 8;
    const M = A.map((row, i) => [...row, b[i]]);

    for (let col = 0; col < n; col++) {
        let maxRow = col;
        let maxVal = Math.abs(M[col][col]);
        for (let row = col + 1; row < n; row++) {
            const val = Math.abs(M[row][col]);
            if (val > maxVal) {
                maxVal = val;
                maxRow = row;
            }
        }
        if (maxVal < 1e-12) return null;
        if (maxRow !== col) {
            const tmp = M[col];
            M[col] = M[maxRow];
            M[maxRow] = tmp;
        }

        const pivot = M[col][col];
        for (let row = col + 1; row < n; row++) {
            const factor = M[row][col] / pivot;
            for (let k = col; k <= n; k++) {
                M[row][k] -= factor * M[col][k];
            }
        }
    }

    const x = new Array(n).fill(0);
    for (let i = n - 1; i >= 0; i--) {
        let sum = M[i][n];
        for (let j = i + 1; j < n; j++) {
            sum -= M[i][j] * x[j];
        }
        x[i] = sum / M[i][i];
    }
    return x;
};

/**
 * Compute projective warp + fine tilt + document enhancement onto previewCanvasRef.
 */
const renderPerspectivePreview = async () => {
    if (!workCanvas || !workCtx) return;
    isProcessing.value = true;
    stepMode.value = "preview";
    await nextTick();

    const srcW = workCanvas.width;
    const srcH = workCanvas.height;

    // Apply fine tilt first onto a temp canvas if fineTiltDeg !== 0
    let activeSrcCanvas = workCanvas;
    if (Math.abs(fineTiltDeg.value) > 0.05) {
        const rad = (fineTiltDeg.value * Math.PI) / 180;
        const tilted = document.createElement("canvas");
        tilted.width = srcW;
        tilted.height = srcH;
        const tCtx = tilted.getContext("2d", { willReadFrequently: true });
        tCtx.fillStyle = "#ffffff";
        tCtx.fillRect(0, 0, srcW, srcH);
        tCtx.translate(srcW / 2, srcH / 2);
        tCtx.rotate(rad);
        tCtx.drawImage(workCanvas, -srcW / 2, -srcH / 2);
        activeSrcCanvas = tilted;
    }

    const activeCtx = activeSrcCanvas.getContext("2d", { willReadFrequently: true });
    const srcData = activeCtx.getImageData(0, 0, srcW, srcH).data;

    const pts = corners.value.map((c) => ({
        x: c.x * (srcW - 1),
        y: c.y * (srcH - 1),
    }));

    const topW = Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
    const botW = Math.hypot(pts[2].x - pts[3].x, pts[2].y - pts[3].y);
    const leftH = Math.hypot(pts[3].x - pts[0].x, pts[3].y - pts[0].y);
    const rightH = Math.hypot(pts[2].x - pts[1].x, pts[2].y - pts[1].y);

    let outW = Math.max(80, Math.round(Math.max(topW, botW)));
    let outH = Math.max(80, Math.round(Math.max(leftH, rightH)));

    const maxOut = 1400;
    if (outW > maxOut || outH > maxOut) {
        const ratio = Math.min(maxOut / outW, maxOut / outH);
        outW = Math.max(80, Math.round(outW * ratio));
        outH = Math.max(80, Math.round(outH * ratio));
    }

    const dstPts = [
        { u: 0, v: 0 },
        { u: outW - 1, v: 0 },
        { u: outW - 1, v: outH - 1 },
        { u: 0, v: outH - 1 },
    ];

    const A = [];
    const b = [];
    for (let i = 0; i < 4; i++) {
        const { u, v } = dstPts[i];
        const { x, y } = pts[i];
        A.push([u, v, 1, 0, 0, 0, -u * x, -v * x]);
        b.push(x);
        A.push([0, 0, 0, u, v, 1, -u * y, -v * y]);
        b.push(y);
    }

    const h = solve8x8(A, b);
    const canvas = previewCanvasRef.value;
    if (!canvas) {
        isProcessing.value = false;
        return;
    }

    canvas.width = outW;
    canvas.height = outH;
    const pCtx = canvas.getContext("2d");

    if (!h) {
        pCtx.drawImage(activeSrcCanvas, 0, 0, outW, outH);
        isProcessing.value = false;
        return;
    }

    const outImg = pCtx.createImageData(outW, outH);
    const dst = outImg.data;
    const mode = filterMode.value;

    const [h0, h1, h2, h3, h4, h5, h6, h7] = h;

    for (let v = 0; v < outH; v++) {
        const h1v = h1 * v + h2;
        const h4v = h4 * v + h5;
        const h7v = h7 * v + 1;
        const rowOffset = v * outW * 4;

        for (let u = 0; u < outW; u++) {
            const denom = h6 * u + h7v;
            const sx = (h0 * u + h1v) / denom;
            const sy = (h3 * u + h4v) / denom;

            const idx = rowOffset + u * 4;

            if (sx < 0 || sy < 0 || sx >= srcW - 1 || sy >= srcH - 1) {
                dst[idx] = 255;
                dst[idx + 1] = 255;
                dst[idx + 2] = 255;
                dst[idx + 3] = 255;
                continue;
            }

            const x0 = sx | 0;
            const y0 = sy | 0;
            const dx = sx - x0;
            const dy = sy - y0;
            const w00 = (1 - dx) * (1 - dy);
            const w10 = dx * (1 - dy);
            const w01 = (1 - dx) * dy;
            const w11 = dx * dy;

            const i00 = (y0 * srcW + x0) * 4;
            const i10 = i00 + 4;
            const i01 = i00 + srcW * 4;
            const i11 = i01 + 4;

            let r = srcData[i00] * w00 + srcData[i10] * w10 + srcData[i01] * w01 + srcData[i11] * w11;
            let g = srcData[i00 + 1] * w00 + srcData[i10 + 1] * w10 + srcData[i01 + 1] * w01 + srcData[i11 + 1] * w11;
            let bl = srcData[i00 + 2] * w00 + srcData[i10 + 2] * w10 + srcData[i01 + 2] * w01 + srcData[i11 + 2] * w11;

            if (mode === "vivid") {
                // Mild S-curve contrast + brightness lift for crisp ID/passbook text
                r = Math.min(255, Math.max(0, (r - 122) * 1.18 + 130));
                g = Math.min(255, Math.max(0, (g - 122) * 1.18 + 130));
                bl = Math.min(255, Math.max(0, (bl - 122) * 1.18 + 130));
            } else if (mode === "bw_scan") {
                const lum = 0.299 * r + 0.587 * g + 0.114 * bl;
                const clean = Math.min(255, Math.max(0, (lum - 128) * 1.45 + 142));
                r = clean;
                g = clean;
                bl = clean;
            }

            dst[idx] = r;
            dst[idx + 1] = g;
            dst[idx + 2] = bl;
            dst[idx + 3] = 255;
        }
    }

    pCtx.putImageData(outImg, 0, 0);
    isProcessing.value = false;
};

watch(filterMode, () => {
    if (stepMode.value === "preview") {
        renderPerspectivePreview();
    }
});

const confirmAndSave = async () => {
    if (stepMode.value !== "preview") {
        await renderPerspectivePreview();
    }
    const canvas = previewCanvasRef.value;
    if (!canvas) return;

    canvas.toBlob(
        (blob) => {
            if (!blob) return;
            const cleanName = props.outputFilename.endsWith(".webp")
                ? props.outputFilename
                : `${props.outputFilename.replace(/\.[^.]+$/, "")}.webp`;
            const scannedFile = new File([blob], cleanName, {
                type: "image/webp",
                lastModified: Date.now(),
            });
            const previewUrl = canvas.toDataURL("image/webp", 0.85);
            emit("save", { file: scannedFile, previewUrl });
            emit("update:open", false);
        },
        "image/webp",
        0.84
    );
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-[820px] max-h-[92vh] flex flex-col p-5">
            <DialogHeader>
                <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                    <ScanLine class="w-4 h-4 text-blue-600" />
                    {{ title }}
                </DialogTitle>
            </DialogHeader>

            <!-- Top Controls -->
            <div class="mt-1 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2">
                <div class="inline-flex rounded-lg border border-zinc-200 bg-white p-0.5 text-xs">
                    <button
                        type="button"
                        @click="stepMode = 'edit'"
                        :class="[
                            'rounded-md px-2.5 py-1 font-semibold transition-colors',
                            stepMode === 'edit' ? 'bg-blue-600 text-white' : 'text-zinc-600 hover:bg-zinc-100',
                        ]"
                    >
                        1. Luruskan Sudut &amp; Rotasi
                    </button>
                    <button
                        type="button"
                        @click="renderPerspectivePreview"
                        :class="[
                            'rounded-md px-2.5 py-1 font-semibold transition-colors',
                            stepMode === 'preview' ? 'bg-blue-600 text-white' : 'text-zinc-600 hover:bg-zinc-100',
                        ]"
                    >
                        2. Hasil Scan Lurus
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <Button type="button" variant="outline" size="sm" @click="rotate90(-1)" class="h-7 px-2 text-xs">
                        <RotateCcw class="w-3.5 h-3.5 mr-1" /> -90&deg;
                    </Button>
                    <Button type="button" variant="outline" size="sm" @click="rotate90(1)" class="h-7 px-2 text-xs">
                        <RotateCw class="w-3.5 h-3.5 mr-1" /> +90&deg;
                    </Button>
                    <Button v-if="stepMode === 'edit'" type="button" variant="outline" size="sm" @click="insetCornersCard" class="h-7 px-2 text-xs">
                        Bingkai Kartu/Buku
                    </Button>
                    <Button v-if="stepMode === 'edit'" type="button" variant="outline" size="sm" @click="resetCornersFull" class="h-7 px-2 text-xs">
                        <RefreshCw class="w-3 h-3 mr-1" /> Penuh
                    </Button>
                </div>
            </div>

            <!-- STEP 1: INTERACTIVE 4-CORNER & TILT STRAIGHTENER -->
            <div v-show="stepMode === 'edit'" class="flex-1 min-h-0 flex flex-col gap-2.5 overflow-hidden">
                <p class="text-[11px] text-zinc-500">
                    Geser <strong>4 titik sudut biru</strong> tepat ke ujung KTP / KK / Ijazah / Buku Rekening agar foto yang miring otomatis diluruskan seperti hasil mesin scanner.
                </p>

                <div class="flex-1 min-h-0 overflow-auto flex items-center justify-center rounded-xl bg-zinc-900/95 p-4 select-none">
                    <div
                        v-if="sourceDataUrl"
                        ref="stageWrapRef"
                        class="relative inline-block max-w-full"
                    >
                        <img
                            :src="sourceDataUrl"
                            alt="Dokumen Sumber"
                            :style="{ transform: `rotate(${fineTiltDeg}deg)` }"
                            class="block max-h-[52vh] max-w-full w-auto h-auto rounded pointer-events-none transition-transform duration-75"
                        />

                        <!-- Alignment & Perspective Polygon SVG Overlay -->
                        <svg
                            class="absolute inset-0 h-full w-full overflow-visible pointer-events-none"
                            viewBox="0 0 100 100"
                            preserveAspectRatio="none"
                        >
                            <!-- Polygon fill + border -->
                            <polygon
                                :points="corners.map((c) => `${c.x * 100},${c.y * 100}`).join(' ')"
                                fill="rgba(37, 99, 235, 0.16)"
                                stroke="#3b82f6"
                                stroke-width="0.7"
                            />
                            <!-- Helper crosslines inside quad -->
                            <line
                                :x1="((corners[0].x + corners[3].x) / 2) * 100"
                                :y1="((corners[0].y + corners[3].y) / 2) * 100"
                                :x2="((corners[1].x + corners[2].x) / 2) * 100"
                                :y2="((corners[1].y + corners[2].y) / 2) * 100"
                                stroke="rgba(255,255,255,0.45)"
                                stroke-dasharray="1.5,1.5"
                                stroke-width="0.35"
                            />
                            <line
                                :x1="((corners[0].x + corners[1].x) / 2) * 100"
                                :y1="((corners[0].y + corners[1].y) / 2) * 100"
                                :x2="((corners[3].x + corners[2].x) / 2) * 100"
                                :y2="((corners[3].y + corners[2].y) / 2) * 100"
                                stroke="rgba(255,255,255,0.45)"
                                stroke-dasharray="1.5,1.5"
                                stroke-width="0.35"
                            />
                        </svg>

                        <!-- 4 Draggable Handles -->
                        <button
                            v-for="(c, idx) in corners"
                            :key="idx"
                            type="button"
                            @mousedown="startCornerDrag(idx, $event)"
                            @touchstart="startCornerDrag(idx, $event)"
                            :style="{ left: `${c.x * 100}%`, top: `${c.y * 100}%` }"
                            class="absolute -translate-x-1/2 -translate-y-1/2 h-6 w-6 rounded-full border-2 border-white bg-blue-600 shadow-lg cursor-grab active:cursor-grabbing active:scale-125 transition-transform flex items-center justify-center text-[9px] font-bold text-white"
                            :title="`Sudut ${idx + 1}`"
                        >
                            {{ idx + 1 }}
                        </button>
                    </div>
                </div>

                <!-- Fine Tilt Slider -->
                <div class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white px-3.5 py-2">
                    <SlidersHorizontal class="w-3.5 h-3.5 text-zinc-500 shrink-0" />
                    <span class="text-xs font-semibold text-zinc-700 whitespace-nowrap">Pelurus Kemiringan Halus:</span>
                    <input
                        v-model.number="fineTiltDeg"
                        type="range"
                        min="-15"
                        max="15"
                        step="0.5"
                        class="flex-1 accent-blue-600"
                    />
                    <span class="w-12 text-right font-mono text-xs font-bold text-blue-700">{{ fineTiltDeg }}&deg;</span>
                    <button
                        v-if="fineTiltDeg !== 0"
                        type="button"
                        @click="fineTiltDeg = 0"
                        class="text-[11px] text-zinc-500 hover:text-zinc-800 underline"
                    >
                        0&deg;
                    </button>
                </div>
            </div>

            <!-- STEP 2: STRAIGHTENED PREVIEW & FILTER -->
            <div v-show="stepMode === 'preview'" class="flex-1 min-h-0 flex flex-col gap-2.5 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-zinc-700 flex items-center gap-1.5">
                        <Sparkles class="w-3.5 h-3.5 text-emerald-600" />
                        Mode Tampilan Scan:
                    </span>
                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 text-xs">
                        <button
                            v-for="f in [
                                { key: 'vivid', label: 'Cerah & Tajam (Rekomendasi)' },
                                { key: 'normal', label: 'Warna Asli' },
                                { key: 'bw_scan', label: 'Scan Dokumen Hitam-Putih' },
                            ]"
                            :key="f.key"
                            type="button"
                            @click="filterMode = f.key"
                            :class="[
                                'rounded-md px-2.5 py-1 font-semibold transition-colors',
                                filterMode === f.key ? 'bg-white text-blue-600 shadow-2xs' : 'text-zinc-600 hover:text-zinc-900',
                            ]"
                        >
                            {{ f.label }}
                        </button>
                    </div>
                </div>

                <div class="flex-1 min-h-0 overflow-auto flex items-center justify-center rounded-xl bg-zinc-900/95 p-4">
                    <canvas
                        ref="previewCanvasRef"
                        class="max-h-[54vh] max-w-full w-auto h-auto rounded shadow-lg bg-white"
                    />
                </div>
            </div>

            <DialogFooter class="mt-2 flex flex-wrap items-center justify-between gap-2">
                <Button type="button" variant="outline" @click="emit('update:open', false)">
                    Batal
                </Button>
                <div class="flex items-center gap-2">
                    <Button
                        v-if="stepMode === 'edit'"
                        type="button"
                        variant="outline"
                        @click="renderPerspectivePreview"
                        class="border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold"
                    >
                        <Sparkles class="w-4 h-4 mr-1.5" />
                        Lihat Hasil Lurus
                    </Button>
                    <Button
                        type="button"
                        :disabled="isProcessing || !sourceDataUrl"
                        @click="confirmAndSave"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                    >
                        <Check class="w-4 h-4 mr-1.5" />
                        Gunakan Hasil Scan Ini
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
