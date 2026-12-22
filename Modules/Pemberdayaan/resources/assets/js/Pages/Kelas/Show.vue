<script setup>
import { ref, computed } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DocumentScannerModal from "../../Components/DocumentScannerModal.vue";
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
    ArrowLeft,
    Calendar,
    UserCheck,
    Users,
    Pencil,
    Trash2,
    RefreshCw,
    ArrowRightLeft,
    UserPlus,
    FileText,
    FileCheck2,
    Upload,
    Download,
    ClipboardCheck,
    FolderOpen,
    History,
    CheckCircle2,
    Eye,
    Sparkles,
    Search,
    CreditCard,
    Briefcase,
    ScanLine,
    ChevronDown,
    Copy,
    Check,
    ShieldCheck,
    AlertCircle,
    Clock,
    ExternalLink,
    Link2,
    Crown,
    Camera,
    Award,
    Film,
    ClipboardList,
    FileSpreadsheet,
    HardDrive,
    Wand2,
    LayoutGrid,
    List,
    FolderCheck,
    FileArchive,
    Settings2,
    X,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kelas: { type: Object, required: true },
    pesertaKelas: { type: Array, default: () => [] },
    candidatePool: { type: Array, default: () => [] },
    driveRequiredDocs: { type: Array, default: () => [] },
    driveTemplateStates: { type: Object, default: () => ({}) },
    driveFiles: { type: Array, default: () => [] },
    dokumenInstruktur: { type: Array, default: () => [] },
    dokumentasiPelatihan: { type: Array, default: () => [] },
    laporanPelatihan: { type: Array, default: () => [] },
    logs: { type: Array, default: () => [] },
    pegawaiOptions: { type: Array, default: () => [] },
    kelasPlaceholders: { type: Object, default: () => ({}) },
    skPlaceholders: { type: Object, default: () => ({}) },
    daftarHadirPlaceholders: { type: Object, default: () => ({}) },
    portalDaftarUlangUrl: { type: String, default: "/pemberdayaan/daftar-ulang" },
    portalKetuaKelasUrl: { type: String, default: "/pemberdayaan/ketua-kelas" },
    portalSertifikatUrl: { type: String, default: "/pemberdayaan/sertifikat" },
});

const pesertaFilter = ref("semua");
const docFilter = ref(""); // '' | 'belum_lengkap' | 'sementara' | 'kosong' | 'lengkap'
const pesertaSearch = ref("");

/**
 * Evaluasi kelengkapan dokumen daftar ulang peserta:
 * - 'lengkap' (Hijau): KTP + KK + Buku Rekening + Info Rekening Bank (Bank, No Rek, Atas Nama) lengkap
 * - 'sementara' (Orange): Baru sebagian dokumen / biodata daftar ulang terisi
 * - 'kosong' (Merah): Belum upload berkas apa pun & belum isi rekening
 */
const getDocCompleteness = (kp) => {
    const hasKtp = Boolean(kp.foto_ktp_url);
    const hasKk = Boolean(kp.foto_kk_url);
    const hasBukuRek = Boolean(kp.foto_buku_rekening_url);
    const hasRekInfo = Boolean(kp.nama_bank && kp.nomor_rekening && kp.nama_pemilik_rekening);

    const mandatoryScore = [hasKtp, hasKk, hasBukuRek, hasRekInfo].filter(Boolean).length;
    if (mandatoryScore === 4) {
        return "lengkap";
    }

    const hasAnyPartial =
        mandatoryScore > 0 ||
        Boolean(kp.foto_ijazah_url) ||
        Boolean(kp.tempat_lahir) ||
        Boolean(kp.tanggal_lahir) ||
        Boolean(kp.pendidikan_terakhir);

    return hasAnyPartial ? "sementara" : "kosong";
};

const docLeftBorderClass = (kp) => {
    const st = getDocCompleteness(kp);
    if (st === "lengkap") return "border-l-4 border-l-emerald-500";
    if (st === "sementara") return "border-l-4 border-l-amber-500";
    return "border-l-4 border-l-rose-500";
};

const docStripColorClass = (kp) => {
    const st = getDocCompleteness(kp);
    if (st === "lengkap") return "bg-emerald-500";
    if (st === "sementara") return "bg-amber-500";
    return "bg-rose-500";
};

const docCompletenessTitle = (kp) => {
    const st = getDocCompleteness(kp);
    if (st === "lengkap") return "Dokumen & Rekening Lengkap (Hijau)";
    if (st === "sementara") return "Dokumen Sementara / Sebagian Terisi (Orange)";
    return "Belum Ada Dokumen & Rekening Sama Sekali (Merah)";
};

const pesertaStats = computed(() => {
    const aktif = props.pesertaKelas.filter((p) => p.status === "aktif").length;
    const cadangan = props.pesertaKelas.filter((p) => p.status === "cadangan").length;
    const keluar = props.pesertaKelas.filter((p) => p.status === "diganti" || p.status === "mengundurkan_diri").length;
    const verified = props.pesertaKelas.filter((p) => p.status === "aktif" && p.status_daftar_ulang === "terverifikasi").length;
    const bekerja = props.pesertaKelas.filter((p) => ["bekerja", "wirausaha", "magang"].includes(p.status_kebekerjaan)).length;
    const lengkap = props.pesertaKelas.filter((p) => p.status === "aktif" && getDocCompleteness(p) === "lengkap").length;
    const sementara = props.pesertaKelas.filter((p) => p.status === "aktif" && getDocCompleteness(p) === "sementara").length;
    const kosong = props.pesertaKelas.filter((p) => p.status === "aktif" && getDocCompleteness(p) === "kosong").length;
    const belumLengkap = sementara + kosong;
    return { aktif, cadangan, keluar, verified, bekerja, lengkap, sementara, kosong, belumLengkap, total: props.pesertaKelas.length };
});

const filteredPeserta = computed(() => {
    const q = pesertaSearch.value.trim().toLowerCase();

    return props.pesertaKelas.filter((kp) => {
        if (pesertaFilter.value === "aktif" && kp.status !== "aktif") return false;
        if (pesertaFilter.value === "cadangan" && kp.status !== "cadangan") return false;
        if (pesertaFilter.value === "keluar" && !["diganti", "mengundurkan_diri"].includes(kp.status)) return false;
        if (pesertaFilter.value === "terverifikasi" && kp.status_daftar_ulang !== "terverifikasi") return false;
        if (pesertaFilter.value === "bekerja" && !["bekerja", "wirausaha", "magang"].includes(kp.status_kebekerjaan)) return false;

        if (docFilter.value) {
            const comp = getDocCompleteness(kp);
            if (docFilter.value === "belum_lengkap" && comp === "lengkap") return false;
            if (docFilter.value === "sementara" && comp !== "sementara") return false;
            if (docFilter.value === "kosong" && comp !== "kosong") return false;
            if (docFilter.value === "lengkap" && comp !== "lengkap") return false;
        }

        if (!q) return true;
        const p = kp.peserta || {};
        return (
            (p.nama || "").toLowerCase().includes(q) ||
            (p.nik || "").toLowerCase().includes(q) ||
            (p.no_hp || "").toLowerCase().includes(q) ||
            (p.alamat || "").toLowerCase().includes(q) ||
            (kp.nama_bank || "").toLowerCase().includes(q) ||
            (kp.nomor_rekening || "").toLowerCase().includes(q) ||
            (kp.tempat_bekerja || "").toLowerCase().includes(q) ||
            (kp.jabatan_kerja || "").toLowerCase().includes(q) ||
            (kp.sertifikat_penyelenggara_nomor || "").toLowerCase().includes(q) ||
            (kp.sertifikat_lsp_nomor || "").toLowerCase().includes(q)
        );
    });
});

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

const formatBytes = (bytes) => {
    const b = Number(bytes || 0);
    if (b < 1024) return `${b} B`;
    if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
    return `${(b / (1024 * 1024)).toFixed(2)} MB`;
};

const sumberLabel = (sumber) => {
    const map = {
        pleno_utama: "Pleno (Utama)",
        pleno_cadangan: "Cadangan Kelas",
        cadangan_kelas_lain: "Cadangan Kelas Lain",
        pool_seleksi: "Pool Seleksi/Pleno",
        sinkron_pleno: "Sinkron Pleno",
    };
    return map[sumber] || sumber;
};

const statusPesertaBadge = (st) => {
    if (st === "aktif") return "bg-emerald-100 text-emerald-800 border-emerald-200";
    if (st === "cadangan") return "bg-amber-100 text-amber-800 border-amber-200";
    return "bg-rose-100 text-rose-800 border-rose-200";
};

const statusPesertaLabel = (st) => {
    const map = {
        aktif: "Aktif (Utama)",
        cadangan: "Cadangan",
        diganti: "Diganti",
        mengundurkan_diri: "Mengundurkan Diri",
    };
    return map[st] || st;
};

const daftarUlangBadge = (st) => {
    if (st === "terverifikasi") return "bg-emerald-50 text-emerald-700 border-emerald-200";
    if (st === "menunggu_verifikasi") return "bg-blue-50 text-blue-700 border-blue-200";
    if (st === "perlu_perbaikan") return "bg-rose-50 text-rose-700 border-rose-200";
    return "bg-zinc-100 text-zinc-600 border-zinc-200";
};

const daftarUlangLabel = (st) => {
    const map = {
        belum: "Belum Daftar Ulang",
        menunggu_verifikasi: "Menunggu Verifikasi",
        terverifikasi: "Terverifikasi",
        perlu_perbaikan: "Perlu Perbaikan",
    };
    return map[st] || "Belum Daftar Ulang";
};

const kebekerjaanBadge = (st) => {
    if (st === "bekerja") return "bg-emerald-100 text-emerald-800 border-emerald-200";
    if (st === "wirausaha") return "bg-purple-100 text-purple-800 border-purple-200";
    if (st === "magang") return "bg-blue-100 text-blue-800 border-blue-200";
    if (st === "lanjut_studi") return "bg-cyan-100 text-cyan-800 border-cyan-200";
    return "bg-zinc-100 text-zinc-600 border-zinc-200";
};

const kebekerjaanLabel = (st) => {
    const map = {
        belum_bekerja: "Belum Bekerja",
        bekerja: "Bekerja",
        wirausaha: "Wirausaha",
        magang: "Magang / OJT",
        lanjut_studi: "Lanjut Studi",
    };
    return map[st] || "Belum Bekerja";
};

// --- DROPDOWN VARIABEL TEMPLATE (.DOCX) + COPY ---
const showSkVarsDropdown = ref(false);
const showDhVarsDropdown = ref(false);
const showExportDropdown = ref(false);
const copiedKey = ref("");
const copiedPortalLink = ref(false);

const copyPortalDaftarUlangLink = async () => {
    try {
        await navigator.clipboard.writeText(props.portalDaftarUlangUrl);
        copiedPortalLink.value = true;
        setTimeout(() => {
            copiedPortalLink.value = false;
        }, 1800);
    } catch {
        // ignore
    }
};

const extractCopyableToken = (rawKey) => {
    // Jika key berbentuk "${PESERTA_1} s/d ${PESERTA_20}", salin "${PESERTA_1}"
    const match = String(rawKey).match(/\$\{[A-Z0-9_]+\}/);
    return match ? match[0] : rawKey;
};

const copyPlaceholder = async (rawKey) => {
    const token = extractCopyableToken(rawKey);
    try {
        await navigator.clipboard.writeText(token);
        copiedKey.value = rawKey;
        setTimeout(() => {
            if (copiedKey.value === rawKey) copiedKey.value = "";
        }, 1500);
    } catch {
        // ignore clipboard error
    }
};

// --- LIGHTBOX PREVIEW BERKAS SCAN / DOKUMEN ---
const previewModalData = ref(null); // { title, url, isImage }
const openFilePreview = (title, url) => {
    if (!url) return;
    const lower = url.toLowerCase();
    const isImage = !lower.endsWith(".pdf");
    previewModalData.value = { title, url, isImage };
};

// --- DETAIL LENGKAP PESERTA (TERMASUK SIAPKERJA RAW) ---
const detailTarget = ref(null);

// --- DIALOG VERIFIKASI DAFTAR ULANG + REKENING + PELURUS SCAN ---
const daftarUlangTarget = ref(null);
const autoOpenScanner = ref(true);
const daftarUlangForm = useForm({
    nama: "",
    nik: "",
    no_hp: "",
    email: "",
    gender: "L",
    alamat: "",
    tempat_lahir: "",
    tanggal_lahir: "",
    pendidikan_terakhir: "",
    ukuran_baju: "",
    nama_bank: "",
    nomor_rekening: "",
    nama_pemilik_rekening: "",
    status_daftar_ulang: "terverifikasi",
    catatan_verifikasi: "",
    foto_ktp: null,
    foto_kk: null,
    foto_ijazah: null,
    foto_buku_rekening: null,
});

// Local preview URLs for newly scanned/selected files before submit
const scanPreviews = ref({
    foto_ktp: null,
    foto_kk: null,
    foto_ijazah: null,
    foto_buku_rekening: null,
});

const docCardDefs = [
    {
        key: "foto_ktp",
        urlKey: "foto_ktp_url",
        label: "Foto / Scan KTP",
        hint: "Wajib jelas NIK & Nama sesuai KTP",
        required: true,
    },
    {
        key: "foto_kk",
        urlKey: "foto_kk_url",
        label: "Foto / Scan Kartu Keluarga (KK)",
        hint: "Terlihat nomor KK & anggota keluarga",
        required: true,
    },
    {
        key: "foto_ijazah",
        urlKey: "foto_ijazah_url",
        label: "Foto / Scan Ijazah Terakhir (Opsional)",
        hint: "Opsional — ijazah pendidikan terakhir",
        required: false,
    },
    {
        key: "foto_buku_rekening",
        urlKey: "foto_buku_rekening_url",
        label: "Foto / Scan Buku Rekening",
        hint: "Wajib terlihat Nama Bank, Nama Pemilik, & Nomor Rekening",
        required: true,
    },
];

const openDaftarUlangDialog = (kp) => {
    daftarUlangTarget.value = kp;
    const p = kp.peserta || {};
    daftarUlangForm.reset();
    daftarUlangForm.clearErrors();
    daftarUlangForm.nama = p.nama || "";
    daftarUlangForm.nik = p.nik || "";
    daftarUlangForm.no_hp = p.no_hp || "";
    daftarUlangForm.email = p.email || "";
    daftarUlangForm.gender = p.gender || "L";
    daftarUlangForm.alamat = p.alamat || "";
    daftarUlangForm.tempat_lahir = kp.tempat_lahir || "";
    daftarUlangForm.tanggal_lahir = kp.tanggal_lahir || "";
    daftarUlangForm.pendidikan_terakhir = kp.pendidikan_terakhir || "";
    daftarUlangForm.ukuran_baju = kp.ukuran_baju || "";
    daftarUlangForm.nama_bank = kp.nama_bank || "";
    daftarUlangForm.nomor_rekening = kp.nomor_rekening || "";
    daftarUlangForm.nama_pemilik_rekening = kp.nama_pemilik_rekening || p.nama || "";
    daftarUlangForm.status_daftar_ulang = kp.status_daftar_ulang && kp.status_daftar_ulang !== "belum" ? kp.status_daftar_ulang : "terverifikasi";
    daftarUlangForm.catatan_verifikasi = kp.catatan_verifikasi || "";
    daftarUlangForm.foto_ktp = null;
    daftarUlangForm.foto_kk = null;
    daftarUlangForm.foto_ijazah = null;
    daftarUlangForm.foto_buku_rekening = null;

    scanPreviews.value = {
        foto_ktp: kp.foto_ktp_url || null,
        foto_kk: kp.foto_kk_url || null,
        foto_ijazah: kp.foto_ijazah_url || null,
        foto_buku_rekening: kp.foto_buku_rekening_url || null,
    };
};

// Document Scanner Modal state
const scannerState = ref({
    open: false,
    fieldKey: "",
    title: "",
    file: null,
    imageUrl: null,
});

const onDocFileChosen = (docDef, event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    const isImg = file.type.startsWith("image/");
    daftarUlangForm[docDef.key] = file;

    if (isImg) {
        const tempUrl = URL.createObjectURL(file);
        scanPreviews.value[docDef.key] = tempUrl;

        if (autoOpenScanner.value) {
            scannerState.value = {
                open: true,
                fieldKey: docDef.key,
                title: `Pelurus Foto — ${docDef.label}`,
                file,
                imageUrl: null,
            };
        }
    } else {
        scanPreviews.value[docDef.key] = "PDF";
    }
};

const openScannerForField = (docDef) => {
    const existingFile = daftarUlangForm[docDef.key];
    const existingUrl = scanPreviews.value[docDef.key];
    if (!existingFile && (!existingUrl || existingUrl === "PDF")) return;

    scannerState.value = {
        open: true,
        fieldKey: docDef.key,
        title: `Pelurus Foto — ${docDef.label}`,
        file: existingFile instanceof File ? existingFile : null,
        imageUrl: existingFile instanceof File ? null : existingUrl,
    };
};

const onScannerSaved = ({ file, previewUrl }) => {
    const key = scannerState.value.fieldKey;
    if (!key) return;
    daftarUlangForm[key] = file;
    scanPreviews.value[key] = previewUrl;
};

const submitDaftarUlang = () => {
    if (!daftarUlangTarget.value) return;
    daftarUlangForm.post(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/peserta/${daftarUlangTarget.value.id}/daftar-ulang`,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                daftarUlangTarget.value = null;
            },
        }
    );
};

// --- DIALOG UPDATE KEBEKERJAAN PESERTA ---
const kebekerjaanTarget = ref(null);
const kebekerjaanForm = useForm({
    status_kebekerjaan: "belum_bekerja",
    tempat_bekerja: "",
    jabatan_kerja: "",
    bidang_usaha: "",
    tanggal_mulai_kerja: "",
    pendapatan_bulanan: "",
    catatan_kebekerjaan: "",
});

const openKebekerjaanDialog = (kp) => {
    kebekerjaanTarget.value = kp;
    kebekerjaanForm.reset();
    kebekerjaanForm.status_kebekerjaan = kp.status_kebekerjaan || "belum_bekerja";
    kebekerjaanForm.tempat_bekerja = kp.tempat_bekerja || "";
    kebekerjaanForm.jabatan_kerja = kp.jabatan_kerja || "";
    kebekerjaanForm.bidang_usaha = kp.bidang_usaha || "";
    kebekerjaanForm.tanggal_mulai_kerja = kp.tanggal_mulai_kerja || "";
    kebekerjaanForm.pendapatan_bulanan = kp.pendapatan_bulanan || "";
    kebekerjaanForm.catatan_kebekerjaan = kp.catatan_kebekerjaan || "";
};

const submitKebekerjaan = () => {
    if (!kebekerjaanTarget.value) return;
    kebekerjaanForm.put(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/peserta/${kebekerjaanTarget.value.id}/kebekerjaan`,
        {
            preserveScroll: true,
            onSuccess: () => {
                kebekerjaanTarget.value = null;
            },
        }
    );
};

// --- EDIT DETAIL KELAS ---
const showEditDialog = ref(false);
const editForm = useForm({
    nama_kelas: "",
    program_pelatihan: "",
    kejuruan: "",
    batch: "",
    tanggal_mulai: "",
    tanggal_selesai: "",
    instruktur: "",
    status: "persiapan",
    kuota_utama: 16,
    keterangan: "",
});

const openEditKelas = () => {
    editForm.nama_kelas = props.kelas.nama_kelas || "";
    editForm.program_pelatihan = props.kelas.program_pelatihan || "";
    editForm.kejuruan = props.kelas.kejuruan || "";
    editForm.batch = props.kelas.batch || "";
    editForm.tanggal_mulai = props.kelas.tanggal_mulai || "";
    editForm.tanggal_selesai = props.kelas.tanggal_selesai || "";
    editForm.instruktur = props.kelas.instruktur || "";
    editForm.status = props.kelas.status || "persiapan";
    editForm.kuota_utama = props.kelas.kuota_utama || 16;
    editForm.keterangan = props.kelas.keterangan || "";
    showEditDialog.value = true;
};

const submitEditKelas = () => {
    editForm.put(`/admin/pemberdayaan/kelas/${props.kelas.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditDialog.value = false;
        },
    });
};

const deleteKelas = () => {
    if (!confirm(`Hapus kelas "${props.kelas.program_pelatihan}" beserta seluruh dokumen & lognya?`)) return;
    router.delete(`/admin/pemberdayaan/kelas/${props.kelas.id}`);
};

const syncingPleno = ref(false);
const syncFromPleno = () => {
    syncingPleno.value = true;
    router.post(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/sync-pleno`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                syncingPleno.value = false;
            },
        }
    );
};

// --- GANTI PESERTA ---
const replaceTarget = ref(null);
const candidateSearch = ref("");
const replaceForm = useForm({
    old_kelas_peserta_id: null,
    new_peserta_id: "",
    old_status: "mengundurkan_diri",
    sumber: "pleno_cadangan",
    alasan: "",
});

const filteredCandidates = computed(() => {
    const q = candidateSearch.value.trim().toLowerCase();
    if (!q) return props.candidatePool;
    return props.candidatePool.filter(
        (c) =>
            (c.nama || "").toLowerCase().includes(q) ||
            (c.nik || "").toLowerCase().includes(q) ||
            (c.sumber_label || "").toLowerCase().includes(q) ||
            (c.program_pelatihan || "").toLowerCase().includes(q)
    );
});

const openReplaceDialog = (kp) => {
    replaceTarget.value = kp;
    candidateSearch.value = "";
    replaceForm.reset();
    replaceForm.old_kelas_peserta_id = kp.id;
    replaceForm.old_status = "mengundurkan_diri";
    replaceForm.new_peserta_id = "";
    replaceForm.alasan = "";
};

const selectReplacementCandidate = (cand) => {
    replaceForm.new_peserta_id = cand.id;
    replaceForm.sumber = cand.sumber_kode;
};

const submitReplace = () => {
    replaceForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/peserta/replace`, {
        preserveScroll: true,
        onSuccess: () => {
            replaceTarget.value = null;
        },
    });
};

// --- TAMBAH PESERTA ---
const showAddPesertaDialog = ref(false);
const addSearch = ref("");
const addForm = useForm({
    peserta_id: "",
    status: "aktif",
    sumber: "pool_seleksi",
    alasan: "",
});

const filteredAddCandidates = computed(() => {
    const q = addSearch.value.trim().toLowerCase();
    if (!q) return props.candidatePool;
    return props.candidatePool.filter(
        (c) =>
            (c.nama || "").toLowerCase().includes(q) ||
            (c.nik || "").toLowerCase().includes(q) ||
            (c.sumber_label || "").toLowerCase().includes(q)
    );
});

const submitAddPeserta = () => {
    const cand = props.candidatePool.find((c) => String(c.id) === String(addForm.peserta_id));
    if (cand) addForm.sumber = cand.sumber_kode;
    addForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/peserta/add`, {
        preserveScroll: true,
        onSuccess: () => {
            showAddPesertaDialog.value = false;
            addForm.reset();
        },
    });
};

const promoteCadangan = (kp) => {
    if (!confirm(`Naikkan "${kp.peserta?.nama}" dari Cadangan menjadi Peserta Aktif?`)) return;
    router.put(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/peserta/${kp.id}/status`,
        { status: "aktif", alasan: "Dinaikkan dari Cadangan menjadi Peserta Aktif" },
        { preserveScroll: true }
    );
};

// --- 2. DRIVE BERKAS ADMINISTRASI, PENYELENGGARA & INSTRUKTUR + GENERATOR 13 FILE ---
const showGeneratorPanel = ref(false);
const showGeneratorVarsDropdown = ref(false);
const generatorSkNomor = ref(props.kelas.sk_nomor || "");
const templateTargetSlot = ref(null);
const customTemplateInputRef = ref(null);
const customTemplateForm = useForm({
    template_file: null,
});

const driveViewMode = ref("grid"); // 'grid' | 'list'
const driveTab = ref("semua"); // 'semua' | 'belum' | 'selesai' | 'penyelenggara' | 'kehadiran_jadwal' | 'tanda_terima' | 'instruktur_penilaian' | 'pendukung'
const driveSearch = ref("");
const isDraggingOverDrive = ref(false);
const driveClientError = ref("");
const copiedSlotName = ref("");

const driveDropInputRef = ref(null);
const slotDirectInputRef = ref(null);
const pendingTargetSlot = ref(null);
const selectedDriveFiles = ref([]);

const driveUploadForm = useForm({
    mode: "wajib",
    target_slot_kode: "",
    judul: "",
    keterangan: "",
    sk_nomor: props.kelas.sk_nomor || "",
    files: [],
});

const pendukungInputRef = ref(null);
const selectedPendukungFiles = ref([]);
const pendukungForm = useForm({
    mode: "pendukung",
    judul: "",
    keterangan: "",
    files: [],
});

const normalizeDriveFileName = (text) => {
    return String(text || "")
        .toLowerCase()
        .replace(/\.[^/.]+$/, "")
        .replace(/[^a-z0-9]+/gi, " ")
        .replace(/\s+/g, " ")
        .trim();
};

const escapeRegex = (str) => str.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");

const doesFileMatchSlotClient = (fileName, slotNama) => {
    const normFile = normalizeDriveFileName(fileName);
    const normReq = normalizeDriveFileName(slotNama);
    if (!normFile || !normReq) return false;
    const regex = new RegExp(`\\b${escapeRegex(normReq)}\\b`, "i");
    return regex.test(normFile);
};

const matchDriveSlotClient = (fileName) => {
    const sorted = [...props.driveRequiredDocs].sort((a, b) => (b.nama || "").length - (a.nama || "").length);
    for (const doc of sorted) {
        if (doesFileMatchSlotClient(fileName, doc.nama)) {
            return doc;
        }
    }
    return null;
};

const driveSlotsWithFiles = computed(() => {
    return props.driveRequiredDocs.map((doc) => {
        const files = props.driveFiles.filter((f) => f.slot_kode === doc.kode);
        const templateInfo = props.driveTemplateStates?.[doc.kode] || { has_custom: false, source: null };
        return {
            ...doc,
            files,
            isCompleted: files.length > 0,
            hasCustomTemplate: Boolean(templateInfo.has_custom),
            templateSource: templateInfo.source,
        };
    });
});

const driveSupportingFiles = computed(() => {
    return props.driveFiles.filter((f) => !f.slot_kode);
});

const driveStats = computed(() => {
    const total = driveSlotsWithFiles.value.length || 13;
    const selesai = driveSlotsWithFiles.value.filter((s) => s.isCompleted).length;
    const belum = Math.max(0, total - selesai);
    const pct = total > 0 ? Math.round((selesai / total) * 100) : 0;
    return { total, selesai, belum, pct, pendukung: driveSupportingFiles.value.length };
});

const filteredDriveSlots = computed(() => {
    const q = driveSearch.value.trim().toLowerCase();
    return driveSlotsWithFiles.value.filter((slot) => {
        if (driveTab.value === "belum" && slot.isCompleted) return false;
        if (driveTab.value === "selesai" && !slot.isCompleted) return false;
        if (
            ["penyelenggara", "kehadiran_jadwal", "tanda_terima", "instruktur_penilaian"].includes(driveTab.value) &&
            slot.kategori_drive !== driveTab.value
        ) {
            return false;
        }
        if (!q) return true;
        const inFiles = slot.files.some(
            (f) => (f.original_name || "").toLowerCase().includes(q) || (f.judul || "").toLowerCase().includes(q)
        );
        return (
            (slot.nama || "").toLowerCase().includes(q) ||
            (slot.kategori_label || "").toLowerCase().includes(q) ||
            (slot.deskripsi || "").toLowerCase().includes(q) ||
            inFiles
        );
    });
});

const filteredSupportingFiles = computed(() => {
    const q = driveSearch.value.trim().toLowerCase();
    if (!q) return driveSupportingFiles.value;
    return driveSupportingFiles.value.filter(
        (f) =>
            (f.judul || "").toLowerCase().includes(q) ||
            (f.original_name || "").toLowerCase().includes(q) ||
            (f.keterangan || "").toLowerCase().includes(q)
    );
});

const copyRequiredSlotName = async (nama) => {
    try {
        await navigator.clipboard.writeText(nama);
        copiedSlotName.value = nama;
        setTimeout(() => {
            if (copiedSlotName.value === nama) copiedSlotName.value = "";
        }, 1600);
    } catch {
        // ignore
    }
};

const buildGeneratorDownloadUrl = (slotKode, mode = "auto") => {
    const params = new URLSearchParams();
    if (mode === "standar") params.set("mode", "standar");
    if (slotKode === "sk_penyelenggara" && generatorSkNomor.value.trim()) {
        params.set("sk_nomor", generatorSkNomor.value.trim());
    }
    const qs = params.toString();
    return `/admin/pemberdayaan/kelas/${props.kelas.id}/generator/${slotKode}${qs ? `?${qs}` : ""}`;
};

const openCustomTemplateDialog = (slot) => {
    templateTargetSlot.value = slot;
    customTemplateForm.reset();
    customTemplateForm.clearErrors();
};

const submitCustomTemplate = () => {
    if (!templateTargetSlot.value || !customTemplateForm.template_file) return;
    customTemplateForm.post(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/generator/${templateTargetSlot.value.kode}/template`,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                templateTargetSlot.value = null;
                customTemplateForm.reset();
            },
        }
    );
};

const resetCustomTemplate = (slot) => {
    if (!confirm(`Kembalikan template "${slot.nama}" ke Format Standar Otomatis?`)) return;
    router.delete(`/admin/pemberdayaan/kelas/${props.kelas.id}/generator/${slot.kode}/template`, {
        preserveScroll: true,
    });
};

const stageDriveFiles = (fileList) => {
    driveClientError.value = "";
    const rawFiles = Array.from(fileList || []);
    if (!rawFiles.length) return;

    selectedDriveFiles.value = rawFiles.map((file) => {
        const matched = matchDriveSlotClient(file.name);
        return {
            file,
            name: file.name,
            size: file.size,
            matchedSlot: matched,
        };
    });
};

const onDriveBulkInput = (e) => {
    stageDriveFiles(e.target.files);
};

const onDriveDrop = (e) => {
    isDraggingOverDrive.value = false;
    if (!props.canManage) return;
    if (driveTab.value === "pendukung") {
        const files = Array.from(e.dataTransfer?.files || []);
        if (files.length) {
            selectedPendukungFiles.value = files;
            pendukungForm.files = files;
        }
        return;
    }
    stageDriveFiles(e.dataTransfer?.files);
};

const clearStagedDriveFiles = () => {
    selectedDriveFiles.value = [];
    driveClientError.value = "";
    if (driveDropInputRef.value) driveDropInputRef.value.value = "";
};

const submitStagedDriveFiles = () => {
    driveClientError.value = "";
    const validItems = selectedDriveFiles.value.filter((item) => Boolean(item.matchedSlot));
    const invalidItems = selectedDriveFiles.value.filter((item) => !item.matchedSlot);

    if (!validItems.length) {
        driveClientError.value =
            "Nama file belum ada yang sesuai dengan 13 nama dokumen wajib! Klik tombol 'Salin Nama' pada folder dokumen untuk menyamakan nama file sebelum diupload.";
        return;
    }

    if (invalidItems.length) {
        const badNames = invalidItems.map((i) => `"${i.name}"`).join(", ");
        if (
            !confirm(
                `${invalidItems.length} file (${badNames}) tidak sesuai nama dokumen wajib dan akan dilewati. Lanjutkan upload ${validItems.length} file yang namanya sudah sesuai?`
            )
        ) {
            return;
        }
    }

    driveUploadForm.mode = "wajib";
    driveUploadForm.target_slot_kode = "";
    driveUploadForm.sk_nomor = generatorSkNomor.value || "";
    driveUploadForm.files = validItems.map((i) => i.file);

    driveUploadForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/drive/upload`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearStagedDriveFiles();
            driveUploadForm.reset("keterangan", "files");
        },
    });
};

const triggerDirectSlotUpload = (slot) => {
    driveClientError.value = "";
    pendingTargetSlot.value = slot;
    if (slotDirectInputRef.value) {
        slotDirectInputRef.value.value = "";
        slotDirectInputRef.value.click();
    }
};

const onDirectSlotFileChosen = (e) => {
    const slot = pendingTargetSlot.value;
    const files = Array.from(e.target.files || []);
    if (!slot || !files.length) return;

    const mismatched = files.find((f) => !doesFileMatchSlotClient(f.name, slot.nama));
    if (mismatched) {
        driveClientError.value = `File "${mismatched.name}" tidak dapat menandai selesai "${slot.nama}" karena namanya tidak sesuai! Ubah nama file agar memuat "${slot.nama}" (contoh: "${slot.nama}.pdf") lalu upload kembali.`;
        if (slotDirectInputRef.value) slotDirectInputRef.value.value = "";
        return;
    }

    driveClientError.value = "";
    driveUploadForm.mode = "wajib";
    driveUploadForm.target_slot_kode = slot.kode;
    driveUploadForm.sk_nomor = generatorSkNomor.value || "";
    driveUploadForm.files = files;

    driveUploadForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/drive/upload`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            pendingTargetSlot.value = null;
            driveUploadForm.reset("target_slot_kode", "files");
            if (slotDirectInputRef.value) slotDirectInputRef.value.value = "";
        },
    });
};

const onPendukungFilesChange = (e) => {
    const files = Array.from(e.target.files || []);
    selectedPendukungFiles.value = files;
    pendukungForm.files = files;
};

const submitPendukungFiles = () => {
    if (!pendukungForm.files.length) return;
    pendukungForm.mode = "pendukung";
    pendukungForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/drive/upload`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            pendukungForm.reset("judul", "keterangan", "files");
            selectedPendukungFiles.value = [];
            if (pendukungInputRef.value) pendukungInputRef.value.value = "";
        },
    });
};

const deleteDokumen = (dok) => {
    if (dok.is_legacy) return;
    if (!confirm(`Hapus berkas "${dok.original_name || dok.judul}" dari Drive?`)) return;
    router.delete(`/admin/pemberdayaan/kelas/dokumen/${dok.id}`, { preserveScroll: true });
};

const canPreviewDriveFile = (file) => {
    if (!file?.preview_url) return false;
    return file.kategori === "foto" || (file.mime_type || "").toLowerCase().includes("pdf");
};

// --- SERTIFIKAT PENYELENGGARA & SERTIFIKAT LSP ---
const copiedSertifikatLink = ref(false);
const showSertifikatBulkMenu = ref(false);
const copyPortalSertifikatLink = async () => {
    try {
        await navigator.clipboard.writeText(props.portalSertifikatUrl);
        copiedSertifikatLink.value = true;
        setTimeout(() => {
            copiedSertifikatLink.value = false;
        }, 1800);
    } catch {
        // ignore
    }
};

const bulkMarkSertifikatReady = (jenis, ready = true) => {
    showSertifikatBulkMenu.value = false;
    router.post(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/sertifikat/bulk-ready`,
        { jenis, ready },
        { preserveScroll: true }
    );
};

const sertifikatTarget = ref(null);
const sertifikatForm = useForm({
    sertifikat_penyelenggara_nomor: "",
    sertifikat_penyelenggara_ready: false,
    sertifikat_penyelenggara_diambil: false,
    sertifikat_penyelenggara_penerima: "",
    sertifikat_penyelenggara_file: null,
    sertifikat_penyelenggara_bukti: null,

    sertifikat_lsp_nomor: "",
    sertifikat_lsp_ready: false,
    sertifikat_lsp_diambil: false,
    sertifikat_lsp_penerima: "",
    sertifikat_lsp_file: null,
    sertifikat_lsp_bukti: null,

    sertifikat_catatan: "",
});

const openSertifikatDialog = (kp) => {
    sertifikatTarget.value = kp;
    sertifikatForm.reset();
    sertifikatForm.clearErrors();
    sertifikatForm.sertifikat_penyelenggara_nomor = kp.sertifikat_penyelenggara_nomor || "";
    sertifikatForm.sertifikat_penyelenggara_ready = Boolean(kp.sertifikat_penyelenggara_ready || kp.sertifikat_penyelenggara_diambil_at);
    sertifikatForm.sertifikat_penyelenggara_diambil = Boolean(kp.sertifikat_penyelenggara_diambil_at);
    sertifikatForm.sertifikat_penyelenggara_penerima = kp.sertifikat_penyelenggara_penerima || kp.peserta?.nama || "";
    sertifikatForm.sertifikat_penyelenggara_file = null;
    sertifikatForm.sertifikat_penyelenggara_bukti = null;

    sertifikatForm.sertifikat_lsp_nomor = kp.sertifikat_lsp_nomor || "";
    sertifikatForm.sertifikat_lsp_ready = Boolean(kp.sertifikat_lsp_ready || kp.sertifikat_lsp_diambil_at);
    sertifikatForm.sertifikat_lsp_diambil = Boolean(kp.sertifikat_lsp_diambil_at);
    sertifikatForm.sertifikat_lsp_penerima = kp.sertifikat_lsp_penerima || kp.peserta?.nama || "";
    sertifikatForm.sertifikat_lsp_file = null;
    sertifikatForm.sertifikat_lsp_bukti = null;

    sertifikatForm.sertifikat_catatan = kp.sertifikat_catatan || "";
};

const submitSertifikat = () => {
    if (!sertifikatTarget.value) return;
    sertifikatForm.post(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/peserta/${sertifikatTarget.value.id}/sertifikat`,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                sertifikatTarget.value = null;
            },
        }
    );
};

// --- KETUA KELAS & DOKUMENTASI PELATIHAN HARIAN ---
const copiedKetuaLink = ref(false);
const copyPortalKetuaLink = async () => {
    try {
        await navigator.clipboard.writeText(props.portalKetuaKelasUrl);
        copiedKetuaLink.value = true;
        setTimeout(() => {
            copiedKetuaLink.value = false;
        }, 1800);
    } catch {
        // ignore
    }
};

const aktifPesertaOptions = computed(() =>
    props.pesertaKelas.filter((kp) => kp.status === "aktif" && kp.peserta)
);

const updateKetuaKelas = (pesertaId) => {
    router.put(
        `/admin/pemberdayaan/kelas/${props.kelas.id}/ketua-kelas`,
        { ketua_kelas_peserta_id: pesertaId || null },
        { preserveScroll: true }
    );
};

const dokPelatihanInputRef = ref(null);
const selectedDokPelatihanFiles = ref([]);
const dokPelatihanDateFilter = ref("");
const dokPelatihanKatFilter = ref("semua");
const dokPelatihanForm = useForm({
    jenis: "dokumentasi",
    tanggal_dokumentasi: new Date().toISOString().slice(0, 10),
    hari_ke: "",
    judul: "",
    keterangan: "",
    files: [],
});

const onDokPelatihanFilesChange = (e) => {
    const files = Array.from(e.target.files || []);
    selectedDokPelatihanFiles.value = files;
    dokPelatihanForm.files = files;
};

const submitDokPelatihan = () => {
    if (!dokPelatihanForm.files.length) return;
    dokPelatihanForm.jenis = "dokumentasi";
    dokPelatihanForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/dokumen`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            dokPelatihanForm.reset("judul", "keterangan", "files");
            selectedDokPelatihanFiles.value = [];
            if (dokPelatihanInputRef.value) dokPelatihanInputRef.value.value = "";
        },
    });
};

const dokPelatihanDates = computed(() => {
    const set = new Set();
    props.dokumentasiPelatihan.forEach((d) => {
        if (d.tanggal_label) set.add(d.tanggal_label);
    });
    return Array.from(set).sort((a, b) => b.localeCompare(a));
});

const filteredDokPelatihan = computed(() => {
    return props.dokumentasiPelatihan.filter((d) => {
        if (dokPelatihanDateFilter.value && d.tanggal_label !== dokPelatihanDateFilter.value) return false;
        if (dokPelatihanKatFilter.value !== "semua" && d.kategori !== dokPelatihanKatFilter.value) return false;
        return true;
    });
});

const dokPelatihanSavings = computed(() => {
    const orig = props.dokumentasiPelatihan.reduce((s, i) => s + Number(i.original_size || 0), 0);
    const comp = props.dokumentasiPelatihan.reduce((s, i) => s + Number(i.compressed_size || 0), 0);
    const pct = orig > 0 ? Math.max(0, Math.round((1 - comp / orig) * 100)) : 0;
    return { orig, comp, pct };
});

// --- 6. LAPORAN PELATIHAN FINAL (PDF FIX) ---
const laporanInputRef = ref(null);
const selectedLaporanFiles = ref([]);
const laporanForm = useForm({
    jenis: "laporan_pelatihan",
    judul: "",
    keterangan: "",
    files: [],
});

const onLaporanFilesChange = (e) => {
    const files = Array.from(e.target.files || []);
    selectedLaporanFiles.value = files;
    laporanForm.files = files;
};

const submitLaporanPelatihan = () => {
    if (!laporanForm.files.length) return;
    laporanForm.jenis = "laporan_pelatihan";
    laporanForm.post(`/admin/pemberdayaan/kelas/${props.kelas.id}/dokumen`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            laporanForm.reset("judul", "keterangan", "files");
            selectedLaporanFiles.value = [];
            if (laporanInputRef.value) laporanInputRef.value.value = "";
        },
    });
};

// --- ACCORDION / DROPDOWN STATE UNTUK KARTU 2 S/D 5 (TERTUTUP DEFAULT) ---
const openSections = ref({
    driveBerkas: false,
    dokumentasiPelatihan: false,
    laporanPelatihan: false,
    logs: false,
});

const toggleSection = (key) => {
    openSections.value[key] = !openSections.value[key];
};

const anySectionOpen = computed(() => Object.values(openSections.value).some(Boolean));
const toggleAllSections = () => {
    const target = !anySectionOpen.value;
    Object.keys(openSections.value).forEach((k) => {
        openSections.value[k] = target;
    });
};

// Status Pemantauan Garis Kiri (Hijau / Orange / Merah) untuk Kartu 2 s/d 5
const sectionColorBorder = (state) => {
    if (state === "hijau") return "border-l-4 border-l-emerald-500";
    if (state === "orange") return "border-l-4 border-l-amber-500";
    return "border-l-4 border-l-rose-500";
};

const driveCardState = computed(() => {
    if (driveStats.value.total > 0 && driveStats.value.selesai >= driveStats.value.total) {
        return "hijau";
    }
    if (
        driveStats.value.selesai > 0 ||
        driveStats.value.pendukung > 0 ||
        props.kelas.sk_draft_path ||
        props.kelas.daftar_hadir_generated_path
    ) {
        return "orange";
    }
    return "merah";
});

const dokPelatihanCardState = computed(() => {
    if (props.dokumentasiPelatihan.length >= 2) return "hijau";
    if (props.dokumentasiPelatihan.length > 0 || props.kelas.ketua_kelas_peserta_id) return "orange";
    return "merah";
});

const laporanCardState = computed(() => {
    if (props.laporanPelatihan.length >= 1) return "hijau";
    return "merah";
});

const logsCardState = computed(() => (props.logs.length > 0 ? "hijau" : "orange"));

const getSurveySummary = (kp) => {
    const raw = kp.peserta?.siapkerja_raw || {};
    const evalPel = raw["Evaluasi Kepuasan Penyelenggaraan Pelatihan"];
    const kesiapan = raw["Survei Kesiapan Kerja"];
    const hasEval = evalPel && evalPel !== "0" && evalPel !== "-";
    const hasKesiapan = kesiapan && kesiapan !== "0" && kesiapan !== "-";
    return { hasEval, hasKesiapan, evalPel, kesiapan };
};
</script>

<template>
    <Head :title="`${kelas.program_pelatihan} - Kelas Pelatihan`" />

    <DashboardLayout>
        <div class="w-full max-w-none space-y-5">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <Link href="/admin/pemberdayaan/kelas">
                        <Button variant="outline" size="sm" class="h-9 px-2.5 border-zinc-200 text-zinc-600">
                            <ArrowLeft class="w-4 h-4" />
                        </Button>
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold tracking-tight text-zinc-900">
                                {{ kelas.program_pelatihan }}
                            </h2>
                            <Badge v-if="kelas.batch" variant="outline" class="text-[11px] font-bold">{{ kelas.batch }}</Badge>
                            <Badge variant="success" class="text-[11px] uppercase">{{ kelas.status }}</Badge>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500">
                            <span>Kelas: <strong class="text-zinc-800">{{ kelas.nama_kelas }}</strong></span>
                            <span>Kejuruan: <strong class="text-zinc-800">{{ kelas.kejuruan || "Umum" }}</strong></span>
                            <span class="inline-flex items-center gap-1">
                                <Calendar class="w-3.5 h-3.5 text-zinc-400" />
                                <strong class="text-zinc-800">
                                    {{
                                        kelas.tanggal_mulai
                                            ? kelas.tanggal_selesai && kelas.tanggal_selesai !== kelas.tanggal_mulai
                                                ? `${kelas.tanggal_mulai} s/d ${kelas.tanggal_selesai}`
                                                : kelas.tanggal_mulai
                                            : "Belum dijadwalkan"
                                    }}
                                </strong>
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <UserCheck class="w-3.5 h-3.5 text-zinc-400" />
                                Instruktur: <strong class="text-zinc-800">{{ kelas.instruktur || "Belum ditentukan" }}</strong>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="copyPortalDaftarUlangLink"
                        class="h-9 text-xs border-emerald-200 bg-emerald-50/60 text-emerald-800 hover:bg-emerald-100 font-semibold"
                        title="Salin link halaman daftar ulang peserta (login NIK + 3 digit akhir No HP)"
                    >
                        <Check v-if="copiedPortalLink" class="w-3.5 h-3.5 mr-1.5 text-emerald-600" />
                        <Link2 v-else class="w-3.5 h-3.5 mr-1.5 text-emerald-600" />
                        {{ copiedPortalLink ? "Link Tersalin!" : "Salin Link Daftar Ulang" }}
                    </Button>
                    <a :href="portalDaftarUlangUrl" target="_blank">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-9 px-2.5 text-xs border-emerald-200 text-emerald-700 hover:bg-emerald-50"
                            title="Buka halaman Portal Daftar Ulang Peserta di tab baru"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                        </Button>
                    </a>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="copyPortalSertifikatLink"
                        class="h-9 text-xs border-indigo-200 bg-indigo-50/60 text-indigo-800 hover:bg-indigo-100 font-semibold"
                        title="Salin link halaman konfirmasi pengambilan sertifikat oleh peserta"
                    >
                        <Check v-if="copiedSertifikatLink" class="w-3.5 h-3.5 mr-1.5 text-indigo-600" />
                        <Award v-else class="w-3.5 h-3.5 mr-1.5 text-indigo-600" />
                        {{ copiedSertifikatLink ? "Link Sertifikat Tersalin!" : "Link Ambil Sertifikat" }}
                    </Button>
                    <a :href="portalSertifikatUrl" target="_blank">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-9 px-2.5 text-xs border-indigo-200 text-indigo-700 hover:bg-indigo-50"
                            title="Buka halaman Konfirmasi Pengambilan Sertifikat"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                        </Button>
                    </a>
                    <template v-if="canManage">
                        <Button variant="outline" size="sm" @click="openEditKelas" class="h-9 text-xs border-zinc-200 text-zinc-700 font-semibold">
                            <Pencil class="w-3.5 h-3.5 mr-1.5" />
                            Edit Info Kelas
                        </Button>
                        <Button
                            v-if="kelas.pleno_kelas_id"
                            variant="outline"
                            size="sm"
                            :disabled="syncingPleno"
                            @click="syncFromPleno"
                            class="h-9 text-xs border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold"
                            title="Tarik peserta baru jika ada perubahan di Rapat Pleno"
                        >
                            <RefreshCw :class="['w-3.5 h-3.5 mr-1.5', syncingPleno ? 'animate-spin' : '']" />
                            Sinkron Pleno
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="deleteKelas"
                            class="h-9 text-xs border-rose-200 text-rose-600 hover:bg-rose-50"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                        </Button>
                    </template>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-emerald-700">Peserta Aktif</div>
                    <div class="mt-0.5 text-2xl font-bold text-emerald-900">{{ pesertaStats.aktif }} / {{ kelas.kuota_utama }}</div>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-blue-700">Daftar Ulang Verified</div>
                    <div class="mt-0.5 text-2xl font-bold text-blue-900">{{ pesertaStats.verified }} / {{ pesertaStats.aktif }}</div>
                </div>
                <div class="rounded-xl border border-purple-200 bg-purple-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-purple-700">Sudah Bekerja/Usaha</div>
                    <div class="mt-0.5 text-2xl font-bold text-purple-900">{{ pesertaStats.bekerja }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-amber-700">Cadangan</div>
                    <div class="mt-0.5 text-2xl font-bold text-amber-900">{{ pesertaStats.cadangan }}</div>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3.5 shadow-2xs">
                    <div class="text-xs font-medium text-rose-700">Diganti / Mundur</div>
                    <div class="mt-0.5 text-2xl font-bold text-rose-900">{{ pesertaStats.keluar }}</div>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- 1. DAFTAR PESERTA KELAS (BIODATA LENGKAP, DAFTAR ULANG/REKENING, SERTIFIKAT, KEBEKERJAAN) -->
            <!-- ========================================================================= -->
            <section class="rounded-2xl border border-zinc-200 bg-white shadow-2xs overflow-hidden">
                <div class="flex flex-col gap-3 border-b border-zinc-100 bg-zinc-50/60 px-5 py-3.5">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-center gap-2">
                            <Users class="w-4 h-4 text-blue-600" />
                            <div>
                                <h3 class="text-sm font-bold text-zinc-900">1. Daftar Peserta Kelas ({{ pesertaStats.total }})</h3>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-zinc-500">
                                    <span>Indikator garis kiri:</span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                                        <span class="inline-block h-2.5 w-1.5 rounded-sm bg-emerald-500" /> Hijau: Lengkap ({{ pesertaStats.lengkap }})
                                    </span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-amber-700">
                                        <span class="inline-block h-2.5 w-1.5 rounded-sm bg-amber-500" /> Orange: Sementara ({{ pesertaStats.sementara }})
                                    </span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-rose-700">
                                        <span class="inline-block h-2.5 w-1.5 rounded-sm bg-rose-500" /> Merah: Belum Apa-Apa ({{ pesertaStats.kosong }})
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Bulk Sertifikat Ready Menu -->
                            <div v-if="canManage" class="relative">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="showSertifikatBulkMenu = !showSertifikatBulkMenu"
                                    class="h-8 text-xs border-indigo-200 bg-white text-indigo-700 hover:bg-indigo-50 font-semibold"
                                >
                                    <Award class="w-3.5 h-3.5 mr-1.5" />
                                    Sertifikat Siap Diambil
                                    <ChevronDown class="w-3.5 h-3.5 ml-1" />
                                </Button>
                                <div
                                    v-if="showSertifikatBulkMenu"
                                    class="absolute right-0 z-30 mt-1.5 w-64 rounded-xl border border-zinc-200 bg-white p-1.5 shadow-xl space-y-1 text-xs"
                                >
                                    <button
                                        type="button"
                                        @click="bulkMarkSertifikatReady('penyelenggara', true)"
                                        class="w-full rounded-lg px-2.5 py-1.5 text-left font-semibold text-zinc-800 hover:bg-indigo-50"
                                    >
                                        Tandai Semua Sertifikat Penyelenggara Siap
                                    </button>
                                    <button
                                        type="button"
                                        @click="bulkMarkSertifikatReady('lsp', true)"
                                        class="w-full rounded-lg px-2.5 py-1.5 text-left font-semibold text-zinc-800 hover:bg-indigo-50"
                                    >
                                        Tandai Semua Sertifikat LSP Siap
                                    </button>
                                </div>
                            </div>

                            <!-- Dropdown Download Full Nominatif (Format Transaksi SIAPKerja + Tanda ') -->
                            <div class="relative">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="showExportDropdown = !showExportDropdown"
                                    class="h-8 text-xs border-emerald-300 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-100 font-semibold"
                                >
                                    <Download class="w-3.5 h-3.5 mr-1.5 text-emerald-700" />
                                    Download Nominatif (SIAPKerja)
                                    <ChevronDown :class="['w-3.5 h-3.5 ml-1 transition-transform', showExportDropdown ? 'rotate-180' : '']" />
                                </Button>

                                <div
                                    v-if="showExportDropdown"
                                    class="absolute right-0 z-30 mt-1.5 w-80 rounded-xl border border-zinc-200 bg-white p-2 shadow-xl space-y-1"
                                >
                                    <div class="px-2.5 py-1.5 border-b border-zinc-100">
                                        <div class="text-xs font-bold text-zinc-900">Download Full Nominatif (40 Kolom SIAPKerja)</div>
                                        <p class="text-[10px] text-zinc-500 mt-0.5">
                                            Dilengkapi proteksi tanda petik (<code>'</code>) agar NIK, No. HP, Nomor Rekening, &amp; Kode Transaksi tidak rusak di Excel.
                                        </p>
                                    </div>
                                    <a
                                        :href="`/admin/pemberdayaan/kelas/${kelas.id}/peserta/export?scope=aktif&format=xlsx`"
                                        @click="showExportDropdown = false"
                                        class="flex items-start gap-2 rounded-lg px-2.5 py-2 text-left hover:bg-emerald-50 transition-colors"
                                    >
                                        <Download class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <div>
                                            <div class="text-xs font-bold text-zinc-900">Excel (.xlsx) — Peserta Aktif ({{ pesertaStats.aktif }})</div>
                                            <div class="text-[10px] text-zinc-500">Sheet 1: 40 Kolom Transaksi SIAPKerja &middot; Sheet 2: Nominatif Lengkap</div>
                                        </div>
                                    </a>
                                    <a
                                        :href="`/admin/pemberdayaan/kelas/${kelas.id}/peserta/export?scope=aktif_cadangan&format=xlsx`"
                                        @click="showExportDropdown = false"
                                        class="flex items-start gap-2 rounded-lg px-2.5 py-2 text-left hover:bg-blue-50 transition-colors"
                                    >
                                        <Download class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                                        <div>
                                            <div class="text-xs font-bold text-zinc-900">Excel (.xlsx) — Aktif + Cadangan ({{ pesertaStats.aktif + pesertaStats.cadangan }})</div>
                                            <div class="text-[10px] text-zinc-500">Termasuk daftar peserta cadangan kelas</div>
                                        </div>
                                    </a>
                                    <a
                                        :href="`/admin/pemberdayaan/kelas/${kelas.id}/peserta/export?scope=aktif&format=csv`"
                                        @click="showExportDropdown = false"
                                        class="flex items-start gap-2 rounded-lg px-2.5 py-2 text-left hover:bg-zinc-50 transition-colors"
                                    >
                                        <FileText class="w-4 h-4 text-zinc-600 shrink-0 mt-0.5" />
                                        <div>
                                            <div class="text-xs font-bold text-zinc-900">CSV (.csv dengan tanda ') — Peserta Aktif</div>
                                            <div class="text-[10px] text-zinc-500">40 kolom asli transaksi SIAPKerja bertanda petik (')</div>
                                        </div>
                                    </a>
                                </div>
                            </div>

                            <Button
                                v-if="canManage"
                                size="sm"
                                @click="showAddPesertaDialog = true"
                                class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                            >
                                <UserPlus class="w-3.5 h-3.5 mr-1.5" />
                                Tambah Peserta
                            </Button>
                        </div>
                    </div>

                    <!-- Baris Filter Pencarian, Status Peserta, & Filter Kelengkapan Dokumen -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-zinc-200/60">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="relative min-w-[210px]">
                                <Search class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-zinc-400" />
                                <Input
                                    v-model="pesertaSearch"
                                    placeholder="Cari nama, NIK, bank, no sertifikat, tempat kerja..."
                                    class="h-8 pl-8 text-xs bg-white"
                                />
                            </div>

                            <div class="inline-flex flex-wrap rounded-lg border border-zinc-200 bg-white p-0.5 text-xs">
                                <button
                                    v-for="t in [
                                        { key: 'semua', label: 'Semua' },
                                        { key: 'aktif', label: `Aktif (${pesertaStats.aktif})` },
                                        { key: 'terverifikasi', label: `Verified (${pesertaStats.verified})` },
                                        { key: 'bekerja', label: `Bekerja (${pesertaStats.bekerja})` },
                                        { key: 'cadangan', label: `Cadangan (${pesertaStats.cadangan})` },
                                        { key: 'keluar', label: `Diganti (${pesertaStats.keluar})` },
                                    ]"
                                    :key="t.key"
                                    type="button"
                                    @click="pesertaFilter = t.key"
                                    :class="[
                                        'rounded-md px-2 py-1 text-[11px] font-semibold transition-colors',
                                        pesertaFilter === t.key ? 'bg-blue-600 text-white' : 'text-zinc-600 hover:bg-zinc-100',
                                    ]"
                                >
                                    {{ t.label }}
                                </button>
                            </div>
                        </div>

                        <!-- Filter Kelengkapan Dokumen (Belum Lengkap / Sementara / Belum Apa-Apa / Lengkap) -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="docFilter = docFilter === 'belum_lengkap' ? '' : 'belum_lengkap'"
                                :class="[
                                    'inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-bold transition-colors',
                                    docFilter === 'belum_lengkap'
                                        ? 'border-rose-600 bg-rose-600 text-white'
                                        : 'border-rose-200 bg-rose-50/70 text-rose-700 hover:bg-rose-100',
                                ]"
                            >
                                <AlertCircle class="w-3.5 h-3.5" />
                                Belum Lengkap Dokumen ({{ pesertaStats.belumLengkap }})
                            </button>

                            <select
                                v-model="docFilter"
                                class="h-7 rounded-lg border border-zinc-200 bg-white px-2 text-[11px] font-semibold text-zinc-700"
                            >
                                <option value="">Semua Status Dokumen</option>
                                <option value="belum_lengkap">Belum Lengkap (Orange + Merah)</option>
                                <option value="kosong">Merah — Belum Apa-Apa ({{ pesertaStats.kosong }})</option>
                                <option value="sementara">Orange — Sementara ({{ pesertaStats.sementara }})</option>
                                <option value="lengkap">Hijau — Sudah Lengkap ({{ pesertaStats.lengkap }})</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm">
                        <thead class="text-left text-[11px] font-bold uppercase text-zinc-600">
                            <!-- BARIS HEADER GRUP 3 TAHAP PELATIHAN -->
                            <tr class="border-b border-zinc-200 bg-zinc-100/80 text-[10px] tracking-wider">
                                <th rowspan="2" class="border-r border-zinc-200 bg-zinc-50 px-3.5 py-2.5 align-middle">No</th>
                                <th rowspan="2" class="border-r border-zinc-200 bg-zinc-50 px-3.5 py-2.5 align-middle">Biodata Lengkap Peserta</th>
                                <th colspan="2" class="border-r border-blue-200 bg-blue-50/90 px-3.5 py-2 text-center font-extrabold text-blue-800">
                                    Pra Pelatihan (Daftar Ulang &amp; Status Kelas)
                                </th>
                                <th colspan="1" class="border-r border-amber-200 bg-amber-50/90 px-3.5 py-2 text-center font-extrabold text-amber-900">
                                    Sementara Pelatihan
                                </th>
                                <th colspan="2" class="border-r border-emerald-200 bg-emerald-50/90 px-3.5 py-2 text-center font-extrabold text-emerald-900">
                                    Setelah Pelatihan (Sertifikat &amp; Kebekerjaan)
                                </th>
                                <th rowspan="2" class="bg-zinc-50 px-3.5 py-2.5 text-right align-middle">Aksi</th>
                            </tr>
                            <!-- BARIS SUB-HEADER KOLOM -->
                            <tr class="bg-zinc-50">
                                <th class="border-r border-zinc-200/70 bg-blue-50/30 px-3.5 py-2">Verifikasi Daftar Ulang &amp; Rekening</th>
                                <th class="border-r border-blue-200 bg-blue-50/30 px-3.5 py-2">Status Kelas &amp; Jejak</th>
                                <th class="border-r border-amber-200 bg-amber-50/30 px-3.5 py-2">Survey Pelatihan</th>
                                <th class="border-r border-zinc-200/70 bg-emerald-50/30 px-3.5 py-2">Sertifikat (Penyelenggara &amp; LSP)</th>
                                <th class="border-r border-emerald-200 bg-emerald-50/30 px-3.5 py-2">Kebekerjaan &amp; Waktu Update</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 align-top">
                            <tr v-if="!filteredPeserta.length">
                                <td colspan="8" class="px-4 py-10 text-center text-xs text-zinc-500">
                                    Tidak ada peserta yang sesuai dengan filter ini.
                                </td>
                            </tr>
                            <tr
                                v-for="(kp, idx) in filteredPeserta"
                                :key="kp.id"
                                :class="['hover:bg-zinc-50/70', docLeftBorderClass(kp)]"
                                :title="docCompletenessTitle(kp)"
                            >
                                <td class="whitespace-nowrap px-3.5 py-3 text-xs font-bold text-zinc-500">
                                    {{ idx + 1 }}
                                </td>

                                <!-- Kolom Biodata Lengkap + Garis Indikator di Kiri Nama -->
                                <td class="px-3.5 py-3 min-w-[235px]">
                                    <div class="flex items-start gap-2">
                                        <span
                                            :class="['mt-1 h-4 w-1 shrink-0 rounded-full', docStripColorClass(kp)]"
                                            :title="docCompletenessTitle(kp)"
                                        />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="detailTarget = kp"
                                                    class="text-left font-bold text-zinc-900 hover:text-blue-600 hover:underline"
                                                >
                                                    {{ kp.peserta?.nama }}
                                                </button>
                                                <span class="rounded bg-zinc-100 px-1.5 py-0.2 text-[10px] font-bold text-zinc-600">
                                                    {{ kp.peserta?.gender || "-" }}
                                                </span>
                                                <span
                                                    v-if="kelas.ketua_kelas_peserta_id && Number(kelas.ketua_kelas_peserta_id) === Number(kp.peserta_id)"
                                                    class="inline-flex items-center gap-0.5 rounded-full bg-amber-100 border border-amber-300 px-2 py-0.2 text-[10px] font-extrabold text-amber-900"
                                                >
                                                    <Crown class="w-2.5 h-2.5 text-amber-600" />
                                                    Ketua Kelas
                                                </span>
                                            </div>
                                            <div class="mt-0.5 text-[11px] font-mono text-zinc-600">
                                                NIK: <strong>{{ kp.peserta?.nik || "-" }}</strong>
                                            </div>
                                            <div class="mt-0.5 text-[11px] text-zinc-500 space-y-0.5">
                                                <div>
                                                    HP: <strong class="text-zinc-700">{{ kp.peserta?.no_hp || "-" }}</strong>
                                                    <span v-if="kp.peserta?.email"> &middot; {{ kp.peserta.email }}</span>
                                                </div>
                                                <div v-if="kp.tempat_lahir || kp.tanggal_lahir || kp.pendidikan_terakhir">
                                                    <span v-if="kp.tempat_lahir || kp.tanggal_lahir">
                                                        TTL: {{ kp.tempat_lahir || "-" }}{{ kp.tanggal_lahir ? `, ${kp.tanggal_lahir}` : "" }}
                                                    </span>
                                                    <span v-if="kp.pendidikan_terakhir"> &middot; Pend: <strong>{{ kp.pendidikan_terakhir }}</strong></span>
                                                    <span v-if="kp.ukuran_baju"> &middot; Baju: <strong>{{ kp.ukuran_baju }}</strong></span>
                                                </div>
                                                <div v-if="kp.peserta?.alamat" class="line-clamp-1 text-zinc-400" :title="kp.peserta.alamat">
                                                    {{ kp.peserta.alamat }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kolom Daftar Ulang, Berkas Scan & Rekening -->
                                <td class="px-3.5 py-3 min-w-[250px] space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span :class="['inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold', daftarUlangBadge(kp.status_daftar_ulang)]">
                                            <ShieldCheck v-if="kp.status_daftar_ulang === 'terverifikasi'" class="w-3 h-3" />
                                            <AlertCircle v-else-if="kp.status_daftar_ulang === 'perlu_perbaikan'" class="w-3 h-3" />
                                            {{ daftarUlangLabel(kp.status_daftar_ulang) }}
                                        </span>
                                        <span v-if="kp.verified_at" class="text-[10px] text-zinc-400">
                                            {{ formatDateTimeId(kp.verified_at) }}
                                        </span>
                                    </div>

                                    <!-- Info Rekening Bank -->
                                    <div v-if="kp.nomor_rekening || kp.nama_bank" class="rounded-lg border border-zinc-200 bg-zinc-50/80 px-2.5 py-1.5 text-[11px]">
                                        <div class="flex items-center gap-1 font-bold text-zinc-800">
                                            <CreditCard class="w-3 h-3 text-blue-600 shrink-0" />
                                            <span>{{ kp.nama_bank || "Bank" }}:</span>
                                            <span class="font-mono text-blue-700">{{ kp.nomor_rekening || "-" }}</span>
                                        </div>
                                        <div class="text-[10px] text-zinc-500">
                                            a.n. <strong class="text-zinc-700">{{ kp.nama_pemilik_rekening || kp.peserta?.nama }}</strong>
                                        </div>
                                    </div>
                                    <div v-else class="text-[11px] text-amber-600 italic">
                                        Rekening bank belum diisi
                                    </div>

                                    <!-- Chip Berkas Scan (Klik untuk Lihat) -->
                                    <div class="flex flex-wrap items-center gap-1">
                                        <button
                                            v-for="b in [
                                                { label: 'KTP', url: kp.foto_ktp_url, req: true },
                                                { label: 'KK', url: kp.foto_kk_url, req: true },
                                                { label: 'Ijazah', url: kp.foto_ijazah_url, req: false },
                                                { label: 'Buku Rek', url: kp.foto_buku_rekening_url, req: true },
                                            ]"
                                            :key="b.label"
                                            type="button"
                                            :disabled="!b.url"
                                            @click="b.url ? openFilePreview(`${b.label} — ${kp.peserta?.nama}`, b.url) : null"
                                            :class="[
                                                'inline-flex items-center gap-1 rounded border px-1.5 py-0.5 text-[10px] font-semibold transition-colors',
                                                b.url
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 cursor-pointer'
                                                    : b.req
                                                      ? 'border-zinc-200 bg-zinc-50 text-zinc-400 cursor-default'
                                                      : 'border-dashed border-zinc-200 text-zinc-400 cursor-default',
                                            ]"
                                            :title="b.url ? `Klik untuk melihat ${b.label}` : `${b.label} belum diupload`"
                                        >
                                            <Eye v-if="b.url" class="w-2.5 h-2.5" />
                                            {{ b.label }} {{ b.url ? "✓" : b.req ? "×" : "(Ops)" }}
                                        </button>
                                    </div>
                                </td>

                                <!-- [PRA PELATIHAN 2] Kolom Status Kelas & Jejak Pergantian -->
                                <td class="px-3.5 py-3 min-w-[155px] text-xs border-r border-blue-100/70">
                                    <span :class="['inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold', statusPesertaBadge(kp.status)]">
                                        {{ statusPesertaLabel(kp.status) }}
                                    </span>
                                    <div class="mt-1 text-[11px] font-medium text-zinc-600">{{ sumberLabel(kp.sumber) }}</div>
                                    <div v-if="kp.replaces" class="text-[11px] text-emerald-700">
                                        &rarr; Ganti: <strong>{{ kp.replaces.nama }}</strong>
                                    </div>
                                    <div v-if="kp.replaced_by" class="text-[11px] text-rose-700">
                                        &rarr; Diganti: <strong>{{ kp.replaced_by.nama }}</strong>
                                    </div>
                                    <div v-if="kp.alasan_perubahan" class="text-[10px] italic text-zinc-500">
                                        "{{ kp.alasan_perubahan }}"
                                    </div>
                                </td>

                                <!-- [SEMENTARA PELATIHAN] Kolom Survey Pelatihan -->
                                <td class="px-3.5 py-3 min-w-[165px] text-[11px] border-r border-amber-100/80 space-y-1.5">
                                    <template v-if="getSurveySummary(kp).hasEval || getSurveySummary(kp).hasKesiapan">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                            <ClipboardList class="w-3 h-3" />
                                            Sudah Isi Survey
                                        </span>
                                        <div v-if="getSurveySummary(kp).hasEval" class="text-[10px] text-zinc-600">
                                            Evaluasi: <strong>{{ getSurveySummary(kp).evalPel }}</strong>
                                        </div>
                                        <div v-if="getSurveySummary(kp).hasKesiapan" class="text-[10px] text-zinc-600">
                                            Kesiapan: <strong>{{ getSurveySummary(kp).kesiapan }}</strong>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                            <ClipboardList class="w-3 h-3" />
                                            Belum Isi Survey
                                        </span>
                                        <div class="text-[10px] text-zinc-400">
                                            Diisi saat pelatihan berjalan
                                        </div>
                                    </template>
                                </td>

                                <!-- [SETELAH PELATIHAN 1] Kolom Sertifikat Penyelenggara & Sertifikat LSP -->
                                <td class="px-3.5 py-3 min-w-[215px] space-y-2 text-[11px]">
                                    <!-- Sertifikat Penyelenggara -->
                                    <div class="rounded-lg border border-zinc-200 bg-zinc-50/70 p-2 space-y-1">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="font-bold text-zinc-800">Penyelenggara:</span>
                                            <span
                                                :class="[
                                                    'rounded-full px-1.5 py-0.2 text-[10px] font-bold',
                                                    kp.sertifikat_penyelenggara_diambil_at
                                                        ? 'bg-emerald-100 text-emerald-800'
                                                        : kp.sertifikat_penyelenggara_ready
                                                          ? 'bg-blue-100 text-blue-800'
                                                          : 'bg-zinc-200 text-zinc-600',
                                                ]"
                                            >
                                                {{
                                                    kp.sertifikat_penyelenggara_diambil_at
                                                        ? "Sudah Diambil ✓"
                                                        : kp.sertifikat_penyelenggara_ready
                                                          ? "Siap Diambil"
                                                          : "Belum"
                                                }}
                                            </span>
                                        </div>
                                        <div v-if="kp.sertifikat_penyelenggara_nomor" class="font-mono text-[10px] text-zinc-600 truncate">
                                            No: {{ kp.sertifikat_penyelenggara_nomor }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <button
                                                v-if="kp.sertifikat_penyelenggara_bukti_url"
                                                type="button"
                                                @click="openFilePreview(`Bukti Ambil Sertifikat Penyelenggara — ${kp.peserta?.nama}`, kp.sertifikat_penyelenggara_bukti_url)"
                                                class="rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 hover:bg-emerald-100"
                                            >
                                                Lihat Bukti Ambil
                                            </button>
                                            <button
                                                v-if="kp.sertifikat_penyelenggara_file_url"
                                                type="button"
                                                @click="openFilePreview(`Sertifikat Penyelenggara — ${kp.peserta?.nama}`, kp.sertifikat_penyelenggara_file_url)"
                                                class="rounded bg-blue-50 border border-blue-200 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 hover:bg-blue-100"
                                            >
                                                Softfile
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Sertifikat LSP -->
                                    <div class="rounded-lg border border-zinc-200 bg-zinc-50/70 p-2 space-y-1">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="font-bold text-zinc-800">LSP:</span>
                                            <span
                                                :class="[
                                                    'rounded-full px-1.5 py-0.2 text-[10px] font-bold',
                                                    kp.sertifikat_lsp_diambil_at
                                                        ? 'bg-emerald-100 text-emerald-800'
                                                        : kp.sertifikat_lsp_ready
                                                          ? 'bg-purple-100 text-purple-800'
                                                          : 'bg-zinc-200 text-zinc-600',
                                                ]"
                                            >
                                                {{
                                                    kp.sertifikat_lsp_diambil_at
                                                        ? "Sudah Diambil ✓"
                                                        : kp.sertifikat_lsp_ready
                                                          ? "Siap Diambil"
                                                          : "Belum"
                                                }}
                                            </span>
                                        </div>
                                        <div v-if="kp.sertifikat_lsp_nomor" class="font-mono text-[10px] text-zinc-600 truncate">
                                            No: {{ kp.sertifikat_lsp_nomor }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <button
                                                v-if="kp.sertifikat_lsp_bukti_url"
                                                type="button"
                                                @click="openFilePreview(`Bukti Ambil Sertifikat LSP — ${kp.peserta?.nama}`, kp.sertifikat_lsp_bukti_url)"
                                                class="rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 hover:bg-emerald-100"
                                            >
                                                Lihat Bukti Ambil
                                            </button>
                                            <button
                                                v-if="kp.sertifikat_lsp_file_url"
                                                type="button"
                                                @click="openFilePreview(`Sertifikat LSP — ${kp.peserta?.nama}`, kp.sertifikat_lsp_file_url)"
                                                class="rounded bg-purple-50 border border-purple-200 px-1.5 py-0.5 text-[10px] font-bold text-purple-700 hover:bg-purple-100"
                                            >
                                                Softfile
                                            </button>
                                        </div>
                                    </div>
                                </td>

                                <!-- [SETELAH PELATIHAN 2] Kolom Kanan: Kebekerjaan & Kapan Diupdate -->
                                <td class="px-3.5 py-3 min-w-[210px] space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <span :class="['inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold', kebekerjaanBadge(kp.status_kebekerjaan)]">
                                            <Briefcase class="w-2.5 h-2.5" />
                                            {{ kebekerjaanLabel(kp.status_kebekerjaan) }}
                                        </span>
                                    </div>
                                    <div v-if="kp.tempat_bekerja || kp.jabatan_kerja" class="text-xs text-zinc-800">
                                        <div class="font-bold leading-snug">{{ kp.tempat_bekerja || "-" }}</div>
                                        <div v-if="kp.jabatan_kerja" class="text-[11px] text-zinc-600">
                                            Jabatan: <strong>{{ kp.jabatan_kerja }}</strong>
                                        </div>
                                        <div v-if="kp.bidang_usaha || kp.pendapatan_bulanan" class="text-[10px] text-zinc-500">
                                            {{ kp.bidang_usaha || "" }}{{ kp.pendapatan_bulanan ? ` · ${kp.pendapatan_bulanan}` : "" }}
                                        </div>
                                    </div>
                                    <div v-if="kp.kebekerjaan_updated_at" class="flex items-center gap-1 text-[10px] text-zinc-400">
                                        <Clock class="w-2.5 h-2.5 shrink-0" />
                                        <span>Update: {{ formatDateTimeId(kp.kebekerjaan_updated_at) }}</span>
                                    </div>
                                    <div v-else class="text-[10px] text-zinc-400 italic">
                                        Belum pernah diupdate
                                    </div>
                                </td>

                                <!-- Kolom Aksi -->
                                <td class="whitespace-nowrap px-3.5 py-3 text-right">
                                    <div class="flex flex-col items-end gap-1.5">
                                        <div class="inline-flex items-center gap-1">
                                            <Button
                                                v-if="canManage"
                                                variant="outline"
                                                size="sm"
                                                @click="openDaftarUlangDialog(kp)"
                                                class="h-7 px-2 text-[11px] border-blue-200 text-blue-700 hover:bg-blue-50 font-semibold"
                                            >
                                                <ScanLine class="w-3 h-3 mr-1" />
                                                Daftar Ulang
                                            </Button>
                                            <Button
                                                v-if="canManage"
                                                variant="outline"
                                                size="sm"
                                                @click="openSertifikatDialog(kp)"
                                                class="h-7 px-2 text-[11px] border-indigo-200 text-indigo-700 hover:bg-indigo-50 font-semibold"
                                            >
                                                <Award class="w-3 h-3 mr-1" />
                                                Sertifikat
                                            </Button>
                                            <Button
                                                v-if="canManage"
                                                variant="outline"
                                                size="sm"
                                                @click="openKebekerjaanDialog(kp)"
                                                class="h-7 px-2 text-[11px] border-purple-200 text-purple-700 hover:bg-purple-50 font-semibold"
                                            >
                                                <Briefcase class="w-3 h-3 mr-1" />
                                                Kebekerjaan
                                            </Button>
                                        </div>

                                        <div class="inline-flex items-center gap-1">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                @click="detailTarget = kp"
                                                class="h-7 px-2 text-[11px] border-zinc-200 text-zinc-600"
                                            >
                                                <Eye class="w-3 h-3 mr-1" />
                                                Detail
                                            </Button>
                                            <Button
                                                v-if="canManage && kp.status === 'aktif'"
                                                variant="outline"
                                                size="sm"
                                                @click="openReplaceDialog(kp)"
                                                class="h-7 px-2 text-[11px] border-amber-300 text-amber-800 hover:bg-amber-50 font-semibold"
                                            >
                                                <ArrowRightLeft class="w-3 h-3 mr-1" />
                                                Ganti
                                            </Button>
                                            <Button
                                                v-if="canManage && kp.status === 'cadangan'"
                                                variant="outline"
                                                size="sm"
                                                @click="promoteCadangan(kp)"
                                                class="h-7 px-2 text-[11px] border-emerald-300 text-emerald-700 hover:bg-emerald-50 font-semibold"
                                            >
                                                Jadikan Aktif
                                            </Button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Toolbar Pemantauan Kartu Dokumen & Administrasi Kelas (2 s/d 7) -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500">
                    <span class="font-bold text-zinc-800">Pemantauan Dokumen &amp; Kelengkapan Kelas:</span>
                    <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold">
                        <span class="inline-block h-2.5 w-1.5 rounded-sm bg-emerald-500" /> Hijau: Selesai / Fix
                    </span>
                    <span class="inline-flex items-center gap-1 text-amber-700 font-semibold">
                        <span class="inline-block h-2.5 w-1.5 rounded-sm bg-amber-500" /> Orange: Sementara / Draft
                    </span>
                    <span class="inline-flex items-center gap-1 text-rose-700 font-semibold">
                        <span class="inline-block h-2.5 w-1.5 rounded-sm bg-rose-500" /> Merah: Belum Diisi
                    </span>
                </div>
                <button
                    type="button"
                    @click="toggleAllSections"
                    class="text-xs font-bold text-blue-600 hover:underline"
                >
                    {{ anySectionOpen ? "Tutup Semua Kartu" : "Buka Semua Kartu" }}
                </button>
            </div>

            <!-- ========================================================================= -->
            <!-- 2. DRIVE BERKAS ADMINISTRASI, PENYELENGGARA & INSTRUKTUR + GENERATOR FILE -->
            <!-- ========================================================================= -->
            <section :class="['rounded-2xl border border-zinc-200 bg-white shadow-2xs transition-colors', sectionColorBorder(driveCardState)]">
                <button
                    type="button"
                    @click="toggleSection('driveBerkas')"
                    class="w-full flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-left hover:bg-zinc-50/70 transition-colors rounded-2xl"
                >
                    <div class="flex items-center gap-2.5">
                        <FolderCheck v-if="driveCardState === 'hijau'" class="w-5 h-5 text-emerald-600 shrink-0" />
                        <HardDrive v-else class="w-5 h-5 text-blue-600 shrink-0" />
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-zinc-900">
                                    2. Drive Berkas Administrasi, Penyelenggara &amp; Instruktur ({{ driveStats.selesai }}/{{ driveStats.total }} Selesai)
                                </h3>
                                <span
                                    v-if="driveStats.pendukung > 0"
                                    class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 px-2 py-0.5 text-[10px] font-bold text-blue-700"
                                >
                                    +{{ driveStats.pendukung }} Materi Instruktur
                                </span>
                            </div>
                            <p class="text-[11px] text-zinc-500 mt-0.5">
                                Generator otomatis 13 dokumen kelas (.docx) &amp; penyimpanan Drive — masukkan file <strong>sesuai nama dokumen</strong> agar otomatis tertandai selesai.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <span
                            :class="[
                                'rounded-full px-2.5 py-0.5 text-[11px] font-bold border',
                                driveCardState === 'hijau'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : driveCardState === 'orange'
                                      ? 'bg-amber-50 text-amber-800 border-amber-200'
                                      : 'bg-rose-50 text-rose-700 border-rose-200',
                            ]"
                        >
                            {{
                                driveCardState === "hijau"
                                    ? `Lengkap ${driveStats.selesai}/${driveStats.total} Berkas Selesai`
                                    : driveCardState === "orange"
                                      ? `Sementara · ${driveStats.selesai}/${driveStats.total} Selesai`
                                      : `Belum Ada (${driveStats.selesai}/${driveStats.total})`
                            }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-semibold text-zinc-700">
                            {{ openSections.driveBerkas ? "Tutup" : "Kelola" }}
                            <ChevronDown :class="['w-3.5 h-3.5 transition-transform', openSections.driveBerkas ? 'rotate-180' : '']" />
                        </span>
                    </div>
                </button>

                <div
                    v-show="openSections.driveBerkas"
                    class="border-t border-zinc-100 px-5 pb-5 pt-4 space-y-4"
                    @dragover.prevent="isDraggingOverDrive = true"
                    @dragleave.prevent="isDraggingOverDrive = false"
                    @drop.prevent="onDriveDrop"
                >
                    <!-- Hidden direct file input for single-slot upload -->
                    <input
                        ref="slotDirectInputRef"
                        type="file"
                        multiple
                        class="hidden"
                        @change="onDirectSlotFileChosen"
                    />

                    <!-- ================================================================= -->
                    <!-- BAR ATAS DALAM KARTU: TOMBOL GENERATOR FILE (13 DOKUMEN) & UPLOAD -->
                    <!-- ================================================================= -->
                    <div class="flex flex-col gap-3 rounded-xl border border-indigo-200/80 bg-gradient-to-r from-indigo-50/70 via-blue-50/50 to-white p-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    @click="showGeneratorPanel = !showGeneratorPanel"
                                    class="h-9 text-xs bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-2xs"
                                >
                                    <Wand2 class="w-3.5 h-3.5 mr-1.5" />
                                    Generator File ({{ driveStats.total }} Dokumen)
                                    <ChevronDown :class="['w-3.5 h-3.5 ml-1.5 transition-transform', showGeneratorPanel ? 'rotate-180' : '']" />
                                </Button>

                                <a :href="`/admin/pemberdayaan/kelas/${kelas.id}/generator-paket/zip`">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="h-9 text-xs border-indigo-200 bg-white text-indigo-700 hover:bg-indigo-50 font-semibold"
                                        title="Generate & unduh sekaligus seluruh 13 dokumen (.docx) dalam 1 paket .zip"
                                    >
                                        <FileArchive class="w-3.5 h-3.5 mr-1.5" />
                                        Download Paket 13 File (.zip)
                                    </Button>
                                </a>

                                <Button
                                    v-if="canManage && driveTab !== 'pendukung'"
                                    type="button"
                                    size="sm"
                                    @click="driveDropInputRef?.click()"
                                    class="h-9 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                                >
                                    <Upload class="w-3.5 h-3.5 mr-1.5" />
                                    Upload Berkas ke Drive
                                </Button>
                                <input
                                    ref="driveDropInputRef"
                                    type="file"
                                    multiple
                                    class="hidden"
                                    @change="onDriveBulkInput"
                                />
                            </div>
                            <p class="text-[11px] text-zinc-600">
                                Klik <strong>Generator File</strong> untuk membuat draft otomatis <em>SK Penyelenggara, Daftar Hadir, Tanda Terima, Jadwal, Penilaian, Laporan Bahan, &amp; Rekap Kehadiran</em> yang namanya sudah otomatis sesuai standar Drive.
                            </p>
                        </div>

                        <!-- Progress Bar Kelengkapan 13 Berkas Wajib -->
                        <div class="w-full sm:w-56 shrink-0 rounded-lg border border-zinc-200/80 bg-white p-2.5">
                            <div class="flex items-center justify-between text-[11px] font-bold">
                                <span class="text-zinc-700">Progres Berkas Wajib</span>
                                <span :class="driveStats.selesai === driveStats.total ? 'text-emerald-700' : 'text-indigo-700'">
                                    {{ driveStats.selesai }} / {{ driveStats.total }} ({{ driveStats.pct }}%)
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-zinc-100">
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="
                                        driveStats.selesai === driveStats.total
                                            ? 'bg-emerald-500'
                                            : driveStats.selesai > 0
                                              ? 'bg-amber-500'
                                              : 'bg-rose-400'
                                    "
                                    :style="{ width: `${Math.max(4, driveStats.pct)}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- PANEL EXPANDABLE GENERATOR 13 FILE (.DOCX + CUSTOM TEMPLATE)      -->
                    <!-- ================================================================= -->
                    <div
                        v-if="showGeneratorPanel"
                        class="rounded-xl border border-indigo-200 bg-indigo-50/35 p-4 space-y-3.5"
                    >
                        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between border-b border-indigo-100 pb-3">
                            <div>
                                <h4 class="text-xs font-bold text-indigo-950 flex items-center gap-1.5">
                                    <Wand2 class="w-4 h-4 text-indigo-600" />
                                    Generator Dokumen Kelas Otomatis (.docx Siap Cetak / SRIKANDI)
                                </h4>
                                <p class="text-[11px] text-zinc-600">
                                    Terisi otomatis dengan data kelas, jadwal, instruktur, &amp; peserta aktif (NIK, ukuran baju, rekening, nomor sertifikat). Nama file hasil unduhan sudah sesuai standar Drive.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px] font-semibold text-zinc-700 whitespace-nowrap">No. SK:</span>
                                    <Input
                                        v-model="generatorSkNomor"
                                        placeholder="Opsional untuk SK Penyelenggara"
                                        class="h-8 w-48 text-xs bg-white"
                                    />
                                </div>

                                <!-- Variabel Template Custom (.docx) -->
                                <div class="relative">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="showGeneratorVarsDropdown = !showGeneratorVarsDropdown"
                                        class="h-8 text-xs border-indigo-200 bg-white text-indigo-700 hover:bg-indigo-50 font-semibold"
                                    >
                                        Variabel Template (.docx)
                                        <ChevronDown :class="['w-3.5 h-3.5 ml-1 transition-transform', showGeneratorVarsDropdown ? 'rotate-180' : '']" />
                                    </Button>

                                    <div
                                        v-if="showGeneratorVarsDropdown"
                                        class="absolute right-0 z-30 mt-1.5 w-[350px] sm:w-[440px] max-h-80 overflow-y-auto rounded-xl border border-zinc-200 bg-white p-3 shadow-xl space-y-2"
                                    >
                                        <div class="flex items-center justify-between border-b border-zinc-100 pb-1.5">
                                            <span class="text-xs font-bold text-zinc-800">Daftar Variabel Template Custom (.docx)</span>
                                            <button
                                                type="button"
                                                @click="showGeneratorVarsDropdown = false"
                                                class="text-[11px] text-zinc-400 hover:text-zinc-700"
                                            >
                                                Tutup
                                            </button>
                                        </div>
                                        <p class="text-[11px] text-zinc-500">
                                            Gunakan variabel berikut jika Anda mengupload template Word (<code>.docx</code>) kustom sendiri:
                                        </p>
                                        <div class="divide-y divide-zinc-100">
                                            <button
                                                v-for="(desc, key) in { ...skPlaceholders, ...daftarHadirPlaceholders }"
                                                :key="key"
                                                type="button"
                                                @click="copyPlaceholder(key)"
                                                class="w-full py-1.5 px-2 text-left hover:bg-indigo-50/70 rounded flex items-center justify-between gap-2 group"
                                            >
                                                <div class="min-w-0">
                                                    <code class="font-mono text-[11px] font-bold text-indigo-700">{{ key }}</code>
                                                    <div class="text-[10px] text-zinc-500">{{ desc }}</div>
                                                </div>
                                                <span
                                                    class="shrink-0 inline-flex items-center gap-1 text-[10px] font-semibold"
                                                    :class="copiedKey === key ? 'text-emerald-600' : 'text-zinc-400 group-hover:text-indigo-600'"
                                                >
                                                    <Check v-if="copiedKey === key" class="w-3 h-3" />
                                                    <Copy v-else class="w-3 h-3" />
                                                    {{ copiedKey === key ? "Tersalin" : "Salin" }}
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Grid 13 Tombol Generator Dokumen -->
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            <div
                                v-for="slot in driveSlotsWithFiles"
                                :key="`gen-${slot.kode}`"
                                class="flex flex-col justify-between rounded-xl border border-indigo-200/80 bg-white p-3 shadow-2xs hover:border-indigo-400 transition-colors"
                            >
                                <div class="space-y-1">
                                    <div class="flex items-start justify-between gap-1.5">
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 rounded px-1.5 py-0.5">
                                            #{{ String(slot.nomor).padStart(2, "0") }} &middot; {{ slot.orientasi === "landscape" ? "Landscape" : "Portrait" }}
                                        </span>
                                        <span
                                            v-if="slot.hasCustomTemplate"
                                            class="rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700"
                                            title="Menggunakan file template .docx custom yang diupload"
                                        >
                                            Template Custom
                                        </span>
                                        <span
                                            v-else
                                            class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500"
                                        >
                                            Standar Otomatis
                                        </span>
                                    </div>
                                    <div class="text-xs font-bold text-zinc-900 pt-0.5">{{ slot.nama }}</div>
                                    <p class="text-[10px] text-zinc-500 line-clamp-2">{{ slot.deskripsi }}</p>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-1.5 border-t border-zinc-100 pt-2">
                                    <a :href="buildGeneratorDownloadUrl(slot.kode, 'auto')" class="flex-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="w-full h-7 text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white font-semibold"
                                        >
                                            <Download class="w-3 h-3 mr-1" />
                                            Generate (.docx)
                                        </Button>
                                    </a>
                                    <button
                                        v-if="canManage"
                                        type="button"
                                        @click="openCustomTemplateDialog(slot)"
                                        class="h-7 rounded-md border border-zinc-200 bg-zinc-50 px-2 text-[10px] font-semibold text-zinc-600 hover:bg-zinc-100"
                                        title="Upload / atur Template Word (.docx) custom untuk dokumen ini"
                                    >
                                        <Settings2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pesan Error Validasi Nama File Client-Side -->
                    <div
                        v-if="driveClientError"
                        class="flex items-start justify-between gap-3 rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800"
                    >
                        <div class="flex items-start gap-2">
                            <AlertCircle class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                            <span class="font-semibold">{{ driveClientError }}</span>
                        </div>
                        <button type="button" @click="driveClientError = ''" class="text-rose-500 hover:text-rose-800">
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <!-- Preview Staging Antrean File yang Dipilih / Di-drop ke Drive Wajib -->
                    <div
                        v-if="selectedDriveFiles.length"
                        class="rounded-xl border border-blue-200 bg-blue-50/50 p-3.5 space-y-2.5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-blue-950">
                                Pemeriksaan Nama File Sebelum Masuk Drive ({{ selectedDriveFiles.length }} file dipilih):
                            </span>
                            <button
                                type="button"
                                @click="clearStagedDriveFiles"
                                class="text-[11px] font-semibold text-zinc-500 hover:text-zinc-800"
                            >
                                Batalkan Pilihan
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            <div
                                v-for="(item, idx) in selectedDriveFiles"
                                :key="idx"
                                :class="[
                                    'flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-xs bg-white',
                                    item.matchedSlot ? 'border-emerald-200' : 'border-rose-300 bg-rose-50/40',
                                ]"
                            >
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-zinc-800" :title="item.name">{{ item.name }}</div>
                                    <div v-if="item.matchedSlot" class="text-[10px] font-bold text-emerald-700">
                                        &check; Cocok &rarr; Menandai selesai: {{ item.matchedSlot.nama }}
                                    </div>
                                    <div v-else class="text-[10px] font-bold text-rose-700">
                                        &times; Nama file belum sesuai dengan 13 nama dokumen wajib
                                    </div>
                                </div>
                                <span class="text-[10px] text-zinc-400 shrink-0">{{ formatBytes(item.size) }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <Input
                                v-model="driveUploadForm.keterangan"
                                placeholder="Catatan / keterangan upload (opsional)..."
                                class="h-8 max-w-sm text-xs bg-white"
                            />
                            <Button
                                type="button"
                                size="sm"
                                :disabled="driveUploadForm.processing"
                                @click="submitStagedDriveFiles"
                                class="h-8 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-bold"
                            >
                                <Upload class="w-3.5 h-3.5 mr-1.5" />
                                {{ driveUploadForm.processing ? "Mengupload & Mengkompres..." : "Simpan ke Drive & Tandai Selesai" }}
                            </Button>
                        </div>
                    </div>

                    <!-- Dropzone Drag & Drop Ringkas (Saat Mode Berkas Wajib) -->
                    <div
                        v-else-if="canManage && driveTab !== 'pendukung'"
                        @click="driveDropInputRef?.click()"
                        :class="[
                            'cursor-pointer rounded-xl border-2 border-dashed px-4 py-3 text-center transition-colors',
                            isDraggingOverDrive
                                ? 'border-blue-500 bg-blue-50/70'
                                : 'border-zinc-200 bg-zinc-50/50 hover:border-blue-300 hover:bg-blue-50/30',
                        ]"
                    >
                        <p class="text-xs text-zinc-600">
                            <Upload class="inline w-3.5 h-3.5 mr-1 text-blue-600 -mt-0.5" />
                            <strong>Tarik &amp; lepas file ke Drive ini</strong> atau klik untuk memilih banyak file sekaligus.
                            Pastikan nama file memuat nama dokumen wajib (misal: <code>SK Penyelenggara.pdf</code>, <code>Daftar Hadir Peserta.pdf</code>) agar otomatis tertandai <strong class="text-emerald-700">Selesai</strong>.
                        </p>
                    </div>

                    <!-- ================================================================= -->
                    <!-- NAVIGASI FOLDER DRIVE, PENCARIAN, & MODE TAMPILAN (GRID / LIST)   -->
                    <!-- ================================================================= -->
                    <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                v-for="tab in [
                                    { key: 'semua', label: `Semua Wajib (${driveStats.total})` },
                                    { key: 'belum', label: `Belum Selesai (${driveStats.belum})` },
                                    { key: 'selesai', label: `Selesai (${driveStats.selesai})` },
                                    { key: 'penyelenggara', label: 'SK Penyelenggara' },
                                    { key: 'kehadiran_jadwal', label: 'Kehadiran & Jadwal' },
                                    { key: 'tanda_terima', label: 'Tanda Terima' },
                                    { key: 'instruktur_penilaian', label: 'Instruktur & Penilaian' },
                                    { key: 'pendukung', label: `Materi / Pendukung Instruktur (${driveStats.pendukung})` },
                                ]"
                                :key="tab.key"
                                type="button"
                                @click="driveTab = tab.key"
                                :class="[
                                    'rounded-lg border px-2.5 py-1 text-xs font-semibold transition-colors',
                                    driveTab === tab.key
                                        ? 'border-blue-600 bg-blue-600 text-white shadow-2xs'
                                        : tab.key === 'belum' && driveStats.belum > 0
                                          ? 'border-rose-200 bg-rose-50/60 text-rose-700 hover:bg-rose-100/70'
                                          : 'border-zinc-200 bg-zinc-50 text-zinc-700 hover:bg-zinc-100',
                                ]"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="relative flex-1 sm:w-56">
                                <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                                <Input
                                    v-model="driveSearch"
                                    placeholder="Cari berkas di Drive..."
                                    class="h-8 pl-8 text-xs bg-white"
                                />
                            </div>
                            <div v-if="driveTab !== 'pendukung'" class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                                <button
                                    type="button"
                                    @click="driveViewMode = 'grid'"
                                    :class="[
                                        'rounded-md p-1.5 transition-colors',
                                        driveViewMode === 'grid' ? 'bg-white text-blue-600 shadow-2xs' : 'text-zinc-500 hover:text-zinc-700',
                                    ]"
                                    title="Tampilan Grid Drive"
                                >
                                    <LayoutGrid class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="driveViewMode = 'list'"
                                    :class="[
                                        'rounded-md p-1.5 transition-colors',
                                        driveViewMode === 'list' ? 'bg-white text-blue-600 shadow-2xs' : 'text-zinc-500 hover:text-zinc-700',
                                    ]"
                                    title="Tampilan Daftar / List Drive"
                                >
                                    <List class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- ISI DRIVE: FOLDER MATERI / BERKAS PENDUKUNG INSTRUKTUR (BEBAS)    -->
                    <!-- ================================================================= -->
                    <div v-if="driveTab === 'pendukung'" class="space-y-3.5">
                        <form
                            v-if="canManage"
                            @submit.prevent="submitPendukungFiles"
                            class="grid grid-cols-1 gap-3 md:grid-cols-12 rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5"
                        >
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Judul Materi / Dokumen (Opsional)</label>
                                <Input v-model="pendukungForm.judul" placeholder="Contoh: Modul Praktik / Silabus / PPT / CV" class="h-9 text-xs bg-white" />
                            </div>
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan (Opsional)</label>
                                <Input v-model="pendukungForm.keterangan" placeholder="Catatan materi pendukung instruktur..." class="h-9 text-xs bg-white" />
                            </div>
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Pilih File (Bebas Nama &amp; Bisa &gt; 1) *</label>
                                <input
                                    ref="pendukungInputRef"
                                    type="file"
                                    multiple
                                    required
                                    @change="onPendukungFilesChange"
                                    class="w-full h-9 rounded-md border border-zinc-200 bg-white px-2 py-1.5 text-xs"
                                />
                            </div>
                            <div v-if="selectedPendukungFiles.length" class="md:col-span-12 flex items-center justify-between gap-2">
                                <span class="text-xs text-blue-800 font-semibold">
                                    {{ selectedPendukungFiles.length }} file pendukung siap disimpan &amp; dikompres ringan.
                                </span>
                                <Button
                                    type="submit"
                                    size="sm"
                                    :disabled="pendukungForm.processing"
                                    class="h-8 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                                >
                                    <Upload class="w-3.5 h-3.5 mr-1.5" />
                                    {{ pendukungForm.processing ? "Mengupload..." : "Simpan Materi / Pendukung Instruktur" }}
                                </Button>
                            </div>
                        </form>

                        <div v-if="!filteredSupportingFiles.length" class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-xs text-zinc-500">
                            Belum ada berkas materi / pendukung tambahan instruktur di folder ini.
                        </div>
                        <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <div
                                v-for="dok in filteredSupportingFiles"
                                :key="dok.id"
                                class="flex items-start justify-between gap-3 rounded-xl border border-zinc-200 bg-white p-3.5 hover:border-blue-300 transition-colors"
                            >
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="truncate text-xs font-bold text-zinc-900" :title="dok.judul">{{ dok.judul }}</div>
                                    <div class="truncate text-[10px] text-zinc-400" :title="dok.original_name">{{ dok.original_name }}</div>
                                    <p v-if="dok.keterangan" class="text-[11px] text-zinc-500 line-clamp-2">{{ dok.keterangan }}</p>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-zinc-500">
                                        <span>{{ formatBytes(dok.compressed_size) }}</span>
                                        <span
                                            v-if="dok.original_size > dok.compressed_size"
                                            class="inline-flex items-center gap-0.5 rounded bg-emerald-50 border border-emerald-200 px-1.5 text-emerald-700 font-semibold"
                                        >
                                            <Sparkles class="w-2.5 h-2.5" />
                                            Hemat {{ Math.round((1 - dok.compressed_size / dok.original_size) * 100) }}%
                                        </span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        v-if="canPreviewDriveFile(dok)"
                                        type="button"
                                        @click="openFilePreview(dok.judul, dok.preview_url)"
                                        class="rounded-md border border-zinc-200 p-1.5 text-zinc-600 hover:bg-zinc-50"
                                        title="Lihat"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                    </button>
                                    <a
                                        :href="dok.download_url"
                                        class="rounded-md border border-blue-200 bg-blue-50 p-1.5 text-blue-700 hover:bg-blue-100"
                                        title="Unduh"
                                    >
                                        <Download class="w-3.5 h-3.5" />
                                    </a>
                                    <button
                                        v-if="canManage && !dok.is_legacy"
                                        type="button"
                                        @click="deleteDokumen(dok)"
                                        class="rounded-md p-1.5 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                        title="Hapus"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- ISI DRIVE: 13 SLOT BERKAS WAJIB — TAMPILAN GRID DRIVE             -->
                    <!-- ================================================================= -->
                    <div v-else-if="driveViewMode === 'grid'">
                        <div v-if="!filteredDriveSlots.length" class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-xs text-zinc-500">
                            Tidak ada folder berkas wajib yang sesuai filter pencarian.
                        </div>
                        <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <div
                                v-for="slot in filteredDriveSlots"
                                :key="slot.kode"
                                :class="[
                                    'flex flex-col justify-between rounded-xl border p-3.5 transition-all',
                                    slot.isCompleted
                                        ? 'border-emerald-200 border-l-4 border-l-emerald-500 bg-emerald-50/20 shadow-2xs'
                                        : 'border-zinc-200 border-l-4 border-l-rose-400 bg-white hover:border-zinc-300',
                                ]"
                            >
                                <div class="space-y-2.5">
                                    <!-- Header Folder Drive -->
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <div
                                                :class="[
                                                    'mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border',
                                                    slot.isCompleted
                                                        ? 'border-emerald-200 bg-emerald-100/80 text-emerald-700'
                                                        : 'border-zinc-200 bg-zinc-100 text-zinc-500',
                                                ]"
                                            >
                                                <FolderCheck v-if="slot.isCompleted" class="w-4 h-4" />
                                                <FolderOpen v-else class="w-4 h-4" />
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[10px] font-bold text-zinc-400">#{{ String(slot.nomor).padStart(2, "0") }}</span>
                                                    <span class="text-[10px] font-semibold text-zinc-500">{{ slot.kategori_label }}</span>
                                                </div>
                                                <h4 class="text-xs font-bold text-zinc-900 leading-snug">{{ slot.nama }}</h4>
                                            </div>
                                        </div>

                                        <span
                                            :class="[
                                                'shrink-0 inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold',
                                                slot.isCompleted
                                                    ? 'border-emerald-200 bg-emerald-100 text-emerald-800'
                                                    : 'border-rose-200 bg-rose-50 text-rose-700',
                                            ]"
                                        >
                                            <CheckCircle2 v-if="slot.isCompleted" class="w-3 h-3" />
                                            {{ slot.isCompleted ? "Selesai" : "Belum" }}
                                        </span>
                                    </div>

                                    <!-- Petunjuk Nama Wajib + Salin Nama -->
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200/80 bg-zinc-50/80 px-2.5 py-1.5">
                                        <div class="min-w-0 text-[10px] text-zinc-600 truncate">
                                            Wajib nama: <code class="font-bold text-zinc-800">{{ slot.nama }}</code>
                                        </div>
                                        <button
                                            type="button"
                                            @click="copyRequiredSlotName(slot.nama)"
                                            class="shrink-0 inline-flex items-center gap-1 text-[10px] font-bold text-blue-600 hover:text-blue-800"
                                            title="Salin nama wajib dokumen ini untuk menamai file Anda"
                                        >
                                            <Check v-if="copiedSlotName === slot.nama" class="w-3 h-3 text-emerald-600" />
                                            <Copy v-else class="w-3 h-3" />
                                            {{ copiedSlotName === slot.nama ? "Disalin" : "Salin Nama" }}
                                        </button>
                                    </div>

                                    <!-- Daftar File yang Sudah Masuk di Slot Ini -->
                                    <div v-if="slot.files.length" class="space-y-1.5">
                                        <div
                                            v-for="f in slot.files"
                                            :key="f.id"
                                            class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200/80 bg-white px-2.5 py-1.5"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="truncate text-[11px] font-semibold text-zinc-800" :title="f.original_name || f.judul">
                                                    {{ f.original_name || f.judul }}
                                                </div>
                                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-zinc-400">
                                                    <span>{{ formatBytes(f.compressed_size) }}</span>
                                                    <span
                                                        v-if="f.original_size > f.compressed_size"
                                                        class="text-emerald-700 font-bold"
                                                    >
                                                        (-{{ Math.round((1 - f.compressed_size / f.original_size) * 100) }}%)
                                                    </span>
                                                    <span v-if="f.created_at">&middot; {{ formatDateTimeId(f.created_at) }}</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1 shrink-0">
                                                <button
                                                    v-if="canPreviewDriveFile(f)"
                                                    type="button"
                                                    @click="openFilePreview(f.original_name || f.judul, f.preview_url)"
                                                    class="rounded border border-zinc-200 p-1 text-zinc-600 hover:bg-zinc-50"
                                                    title="Lihat File"
                                                >
                                                    <Eye class="w-3.5 h-3.5" />
                                                </button>
                                                <a
                                                    :href="f.download_url"
                                                    class="rounded border border-emerald-200 bg-emerald-50 p-1 text-emerald-700 hover:bg-emerald-100"
                                                    title="Unduh File"
                                                >
                                                    <Download class="w-3.5 h-3.5" />
                                                </a>
                                                <button
                                                    v-if="canManage && !f.is_legacy"
                                                    type="button"
                                                    @click="deleteDokumen(f)"
                                                    class="rounded p-1 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                                    title="Hapus File"
                                                >
                                                    <Trash2 class="w-3.5 h-3.5" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <p v-else class="text-[11px] text-zinc-400 italic">
                                        Belum ada file bernama "{{ slot.nama }}" yang diupload.
                                    </p>
                                </div>

                                <!-- Footer Aksi Kartu Drive: Upload Sesuai Nama & Generate Cepat -->
                                <div class="mt-3 flex items-center justify-between gap-2 border-t border-zinc-100 pt-2.5">
                                    <a :href="buildGeneratorDownloadUrl(slot.kode, 'auto')">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="h-7 px-2.5 text-[11px] border-indigo-200 text-indigo-700 hover:bg-indigo-50 font-semibold"
                                            title="Generate draft Word (.docx) otomatis"
                                        >
                                            <Wand2 class="w-3 h-3 mr-1" />
                                            Generate .docx
                                        </Button>
                                    </a>

                                    <Button
                                        v-if="canManage"
                                        type="button"
                                        size="sm"
                                        :variant="slot.isCompleted ? 'outline' : 'default'"
                                        @click="triggerDirectSlotUpload(slot)"
                                        :class="[
                                            'h-7 px-2.5 text-[11px] font-semibold',
                                            slot.isCompleted
                                                ? 'border-emerald-300 text-emerald-800 hover:bg-emerald-50'
                                                : 'bg-blue-600 hover:bg-blue-700 text-white',
                                        ]"
                                    >
                                        <Upload class="w-3 h-3 mr-1" />
                                        {{ slot.isCompleted ? "Tambah File" : "Upload File" }}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- ISI DRIVE: 13 SLOT BERKAS WAJIB — TAMPILAN LIST / TABEL DRIVE     -->
                    <!-- ================================================================= -->
                    <div v-else class="overflow-x-auto rounded-xl border border-zinc-200">
                        <table class="min-w-full divide-y divide-zinc-200 text-xs">
                            <thead class="bg-zinc-50 text-left font-bold text-zinc-600 uppercase text-[11px]">
                                <tr>
                                    <th class="px-3.5 py-2.5 w-10">No</th>
                                    <th class="px-3.5 py-2.5">Nama Dokumen Wajib Drive</th>
                                    <th class="px-3.5 py-2.5">Kategori</th>
                                    <th class="px-3.5 py-2.5">Berkas Tersimpan</th>
                                    <th class="px-3.5 py-2.5">Status</th>
                                    <th class="px-3.5 py-2.5 text-right">Generator &amp; Upload</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 bg-white">
                                <tr
                                    v-for="slot in filteredDriveSlots"
                                    :key="`row-${slot.kode}`"
                                    class="hover:bg-zinc-50/70"
                                >
                                    <td
                                        :class="[
                                            'px-3.5 py-2.5 font-bold text-zinc-500 border-l-4',
                                            slot.isCompleted ? 'border-l-emerald-500' : 'border-l-rose-400',
                                        ]"
                                    >
                                        {{ String(slot.nomor).padStart(2, "0") }}
                                    </td>
                                    <td class="px-3.5 py-2.5">
                                        <div class="flex items-center gap-2">
                                            <FolderCheck v-if="slot.isCompleted" class="w-4 h-4 text-emerald-600 shrink-0" />
                                            <FolderOpen v-else class="w-4 h-4 text-zinc-400 shrink-0" />
                                            <div>
                                                <div class="font-bold text-zinc-900">{{ slot.nama }}</div>
                                                <button
                                                    type="button"
                                                    @click="copyRequiredSlotName(slot.nama)"
                                                    class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-600 hover:underline"
                                                >
                                                    <Copy class="w-2.5 h-2.5" />
                                                    {{ copiedSlotName === slot.nama ? "Nama tersalin!" : "Salin nama wajib" }}
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-zinc-600">{{ slot.kategori_label }}</td>
                                    <td class="px-3.5 py-2.5">
                                        <div v-if="slot.files.length" class="space-y-1">
                                            <div
                                                v-for="f in slot.files"
                                                :key="f.id"
                                                class="flex items-center gap-2"
                                            >
                                                <span class="font-semibold text-zinc-800 truncate max-w-[240px]" :title="f.original_name">
                                                    {{ f.original_name || f.judul }}
                                                </span>
                                                <span class="text-[10px] text-zinc-400">({{ formatBytes(f.compressed_size) }})</span>
                                                <button
                                                    v-if="canPreviewDriveFile(f)"
                                                    type="button"
                                                    @click="openFilePreview(f.original_name || f.judul, f.preview_url)"
                                                    class="text-zinc-600 hover:text-blue-600"
                                                    title="Lihat"
                                                >
                                                    <Eye class="w-3.5 h-3.5" />
                                                </button>
                                                <a :href="f.download_url" class="text-emerald-700 hover:text-emerald-900" title="Unduh">
                                                    <Download class="w-3.5 h-3.5" />
                                                </a>
                                                <button
                                                    v-if="canManage && !f.is_legacy"
                                                    type="button"
                                                    @click="deleteDokumen(f)"
                                                    class="text-zinc-400 hover:text-rose-600"
                                                    title="Hapus"
                                                >
                                                    <Trash2 class="w-3.5 h-3.5" />
                                                </button>
                                            </div>
                                        </div>
                                        <span v-else class="text-zinc-400 italic">Belum diupload</span>
                                    </td>
                                    <td class="px-3.5 py-2.5">
                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold',
                                                slot.isCompleted
                                                    ? 'border-emerald-200 bg-emerald-100 text-emerald-800'
                                                    : 'border-rose-200 bg-rose-50 text-rose-700',
                                            ]"
                                        >
                                            {{ slot.isCompleted ? "Selesai" : "Belum" }}
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a :href="buildGeneratorDownloadUrl(slot.kode, 'auto')">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    class="h-7 px-2 text-[11px] border-indigo-200 text-indigo-700 hover:bg-indigo-50 font-semibold"
                                                >
                                                    <Wand2 class="w-3 h-3 mr-1" />
                                                    Generate
                                                </Button>
                                            </a>
                                            <Button
                                                v-if="canManage"
                                                type="button"
                                                size="sm"
                                                :variant="slot.isCompleted ? 'outline' : 'default'"
                                                @click="triggerDirectSlotUpload(slot)"
                                                :class="[
                                                    'h-7 px-2 text-[11px] font-semibold',
                                                    slot.isCompleted
                                                        ? 'border-emerald-300 text-emerald-800 hover:bg-emerald-50'
                                                        : 'bg-blue-600 hover:bg-blue-700 text-white',
                                                ]"
                                            >
                                                <Upload class="w-3 h-3 mr-1" />
                                                Upload
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ========================================================================= -->
            <!-- 3. KUMPULAN DOKUMENTASI PELATIHAN (COLLAPSIBLE + HIJAU/ORANGE/MERAH)      -->
            <!-- ========================================================================= -->
            <section :class="['rounded-2xl border border-zinc-200 bg-white shadow-2xs transition-colors', sectionColorBorder(dokPelatihanCardState)]">
                <button
                    type="button"
                    @click="toggleSection('dokumentasiPelatihan')"
                    class="w-full flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-left hover:bg-zinc-50/70 transition-colors rounded-2xl"
                >
                    <div class="flex items-center gap-2.5">
                        <Camera class="w-5 h-5 text-amber-600 shrink-0" />
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-zinc-900">
                                    3. Kumpulan Dokumentasi Pelatihan Harian ({{ dokumentasiPelatihan.length }} File)
                                </h3>
                                <span
                                    v-if="dokumentasiPelatihan.length && dokPelatihanSavings.pct > 0"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700"
                                >
                                    <Sparkles class="w-3 h-3" />
                                    Hemat {{ dokPelatihanSavings.pct }}%
                                </span>
                            </div>
                            <p class="text-[11px] text-zinc-500 mt-0.5">
                                Kumpulan foto/video/dokumen tiap hari (Ketua Kelas: <strong>{{ kelas.ketua_kelas?.nama || "Belum ditunjuk" }}</strong>).
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <span
                            :class="[
                                'rounded-full px-2.5 py-0.5 text-[11px] font-bold border',
                                dokPelatihanCardState === 'hijau'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : dokPelatihanCardState === 'orange'
                                      ? 'bg-amber-50 text-amber-800 border-amber-200'
                                      : 'bg-rose-50 text-rose-700 border-rose-200',
                            ]"
                        >
                            {{
                                dokPelatihanCardState === "hijau"
                                    ? `${dokumentasiPelatihan.length} File Terkumpul`
                                    : dokPelatihanCardState === "orange"
                                      ? `Sementara · ${dokumentasiPelatihan.length} File`
                                      : "Belum Ada Dokumentasi"
                            }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-semibold text-zinc-700">
                            {{ openSections.dokumentasiPelatihan ? "Tutup" : "Kelola" }}
                            <ChevronDown :class="['w-3.5 h-3.5 transition-transform', openSections.dokumentasiPelatihan ? 'rotate-180' : '']" />
                        </span>
                    </div>
                </button>

                <div v-show="openSections.dokumentasiPelatihan" class="border-t border-zinc-100 px-5 pb-5 pt-4 space-y-4">
                    <!-- Pengaturan Ketua Kelas & Link Portal Ketua Kelas -->
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200/80 bg-amber-50/40 p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <Crown class="w-4 h-4 text-amber-600 shrink-0" />
                            <span class="text-xs font-bold text-amber-950">Ketua Kelas Upload Harian:</span>
                            <select
                                v-if="canManage"
                                :value="kelas.ketua_kelas_peserta_id || ''"
                                @change="updateKetuaKelas($event.target.value)"
                                class="h-8 rounded-md border border-amber-300 bg-white px-2.5 text-xs font-semibold text-zinc-800"
                            >
                                <option value="">-- Pilih Ketua Kelas dari Peserta Aktif --</option>
                                <option v-for="kp in aktifPesertaOptions" :key="kp.peserta_id" :value="kp.peserta_id">
                                    {{ kp.peserta?.nama }}
                                </option>
                            </select>
                            <span v-else class="text-xs font-bold text-zinc-900">
                                {{ kelas.ketua_kelas?.nama || "Belum ditunjuk" }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="copyPortalKetuaLink"
                                class="h-8 text-xs border-amber-300 bg-white text-amber-900 hover:bg-amber-100 font-semibold"
                            >
                                <Check v-if="copiedKetuaLink" class="w-3.5 h-3.5 mr-1.5 text-emerald-600" />
                                <Link2 v-else class="w-3.5 h-3.5 mr-1.5 text-amber-700" />
                                {{ copiedKetuaLink ? "Link Ketua Tersalin!" : "Salin Link Upload Ketua Kelas" }}
                            </Button>
                            <a :href="portalKetuaKelasUrl" target="_blank">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="h-8 px-2 text-xs border-amber-300 bg-white text-amber-800 hover:bg-amber-50"
                                    title="Buka halaman Portal Ketua Kelas"
                                >
                                    <ExternalLink class="w-3.5 h-3.5" />
                                </Button>
                            </a>
                        </div>
                    </div>

                <!-- Form Upload Dokumentasi Pelatihan dari Admin -->
                <form
                    v-if="canManage"
                    @submit.prevent="submitDokPelatihan"
                    class="grid grid-cols-1 gap-3 md:grid-cols-12 rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5"
                >
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal *</label>
                        <Input v-model="dokPelatihanForm.tanggal_dokumentasi" type="date" required class="h-9 text-xs bg-white" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Hari Ke-</label>
                        <Input v-model.number="dokPelatihanForm.hari_ke" type="number" min="1" placeholder="Mis: 1" class="h-9 text-xs bg-white" />
                    </div>
                    <div class="md:col-span-4">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Judul / Kegiatan Hari Ini</label>
                        <Input v-model="dokPelatihanForm.judul" placeholder="Contoh: Praktik Kelas Hari 1" class="h-9 text-xs bg-white" />
                    </div>
                    <div class="md:col-span-4">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Pilih Foto/Video/Dokumen *</label>
                        <input
                            ref="dokPelatihanInputRef"
                            type="file"
                            multiple
                            required
                            @change="onDokPelatihanFilesChange"
                            class="w-full h-9 rounded-md border border-zinc-200 bg-white px-2 py-1.5 text-xs"
                        />
                    </div>
                    <div v-if="selectedDokPelatihanFiles.length" class="md:col-span-12 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-amber-800">
                            {{ selectedDokPelatihanFiles.length }} file siap diupload &amp; dikompres ringan.
                        </span>
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="dokPelatihanForm.processing"
                            class="h-8 text-xs bg-amber-600 hover:bg-amber-700 text-white font-semibold"
                        >
                            <Upload class="w-3.5 h-3.5 mr-1.5" />
                            {{ dokPelatihanForm.processing ? "Mengkompres..." : "Upload Dokumentasi Pelatihan" }}
                        </Button>
                    </div>
                </form>

                <!-- Filter Tanggal & Kategori -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 text-xs">
                        <button
                            v-for="tab in [
                                { key: 'semua', label: `Semua (${dokumentasiPelatihan.length})` },
                                { key: 'foto', label: 'Foto' },
                                { key: 'video', label: 'Video' },
                                { key: 'dokumen', label: 'Dokumen' },
                            ]"
                            :key="tab.key"
                            type="button"
                            @click="dokPelatihanKatFilter = tab.key"
                            :class="[
                                'rounded-md px-2.5 py-1 text-xs font-semibold',
                                dokPelatihanKatFilter === tab.key ? 'bg-white text-blue-600 shadow-2xs' : 'text-zinc-600',
                            ]"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <select
                        v-if="dokPelatihanDates.length"
                        v-model="dokPelatihanDateFilter"
                        class="h-8 rounded-lg border border-zinc-200 bg-white px-2.5 text-xs font-semibold text-zinc-700"
                    >
                        <option value="">Semua Tanggal ({{ dokPelatihanDates.length }} hari)</option>
                        <option v-for="dt in dokPelatihanDates" :key="dt" :value="dt">{{ dt }}</option>
                    </select>
                </div>

                <!-- Grid Kumpulan Dokumentasi Pelatihan -->
                <div v-if="!filteredDokPelatihan.length" class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-xs text-zinc-500">
                    Belum ada dokumentasi pelatihan harian yang tersimpan.
                </div>
                <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="dok in filteredDokPelatihan"
                        :key="dok.id"
                        class="overflow-hidden rounded-xl border border-zinc-200 bg-white flex flex-col justify-between shadow-2xs hover:border-amber-300 transition-colors"
                    >
                        <div
                            class="relative h-36 bg-zinc-100 flex items-center justify-center overflow-hidden cursor-pointer"
                            @click="openFilePreview(dok.judul, dok.preview_url)"
                        >
                            <img
                                v-if="dok.kategori === 'foto'"
                                :src="dok.preview_url"
                                :alt="dok.judul"
                                loading="lazy"
                                class="h-full w-full object-cover"
                            />
                            <Film v-else-if="dok.kategori === 'video'" class="w-9 h-9 text-purple-600" />
                            <FileText v-else class="w-9 h-9 text-blue-600" />

                            <span class="absolute top-2 left-2 rounded-full bg-black/70 px-2 py-0.5 text-[10px] font-bold text-white">
                                {{ dok.tanggal_label }}{{ dok.hari_ke ? ` · Hari ${dok.hari_ke}` : "" }}
                            </span>
                        </div>
                        <div class="p-3 space-y-1.5">
                            <div class="truncate text-xs font-bold text-zinc-900" :title="dok.judul">{{ dok.judul }}</div>
                            <div class="flex flex-wrap items-center justify-between gap-1 text-[10px] text-zinc-500">
                                <span>{{ formatBytes(dok.compressed_size) }}</span>
                                <span
                                    v-if="dok.original_size > dok.compressed_size"
                                    class="rounded bg-emerald-50 border border-emerald-200 px-1.5 font-bold text-emerald-700"
                                >
                                    -{{ Math.round((1 - dok.compressed_size / dok.original_size) * 100) }}%
                                </span>
                            </div>
                            <div class="text-[10px] text-zinc-400 truncate">
                                <span v-if="dok.peserta_uploader?.nama" class="text-amber-700 font-semibold">
                                    Ketua: {{ dok.peserta_uploader.nama }}
                                </span>
                                <span v-else-if="dok.uploader?.name">Admin: {{ dok.uploader.name }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-zinc-100 pt-2">
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        @click="openFilePreview(dok.judul, dok.preview_url)"
                                        class="rounded border border-zinc-200 px-2 py-0.5 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-50"
                                    >
                                        Lihat
                                    </button>
                                    <a
                                        :href="dok.download_url"
                                        class="rounded border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 hover:bg-blue-100"
                                    >
                                        Unduh
                                    </a>
                                </div>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    @click="deleteDokumen(dok)"
                                    class="rounded p-1 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </section>

            <!-- ========================================================================= -->
            <!-- 4. UPLOAD SELURUH LAPORAN PELATIHAN (PDF FIX) — COLLAPSIBLE + MONITORING  -->
            <!-- ========================================================================= -->
            <section :class="['rounded-2xl border border-zinc-200 bg-white shadow-2xs transition-colors', sectionColorBorder(laporanCardState)]">
                <button
                    type="button"
                    @click="toggleSection('laporanPelatihan')"
                    class="w-full flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-left hover:bg-zinc-50/70 transition-colors rounded-2xl"
                >
                    <div class="flex items-center gap-2.5">
                        <FileCheck2 v-if="laporanPelatihan.length" class="w-5 h-5 text-emerald-600 shrink-0" />
                        <FileSpreadsheet v-else class="w-5 h-5 text-rose-600 shrink-0" />
                        <div>
                            <h3 class="text-sm font-bold text-zinc-900">
                                4. Laporan Pelatihan Final — Format PDF Fix ({{ laporanPelatihan.length }} File)
                            </h3>
                            <p class="text-[11px] text-zinc-500">
                                Upload seluruh berkas Laporan Pelatihan yang sudah final dalam bentuk PDF (<code>.pdf</code>) — bisa lebih dari 1 file &amp; otomatis terkompres ringan.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <span
                            :class="[
                                'rounded-full px-2.5 py-0.5 text-[11px] font-bold border',
                                laporanCardState === 'hijau'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-rose-50 text-rose-700 border-rose-200',
                            ]"
                        >
                            {{
                                laporanPelatihan.length
                                    ? `${laporanPelatihan.length} Laporan PDF Fix Tersimpan`
                                    : "Belum Upload Laporan PDF Fix"
                            }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-semibold text-zinc-700">
                            {{ openSections.laporanPelatihan ? "Tutup" : "Kelola" }}
                            <ChevronDown :class="['w-3.5 h-3.5 transition-transform', openSections.laporanPelatihan ? 'rotate-180' : '']" />
                        </span>
                    </div>
                </button>

                <div v-show="openSections.laporanPelatihan" class="border-t border-zinc-100 px-5 pb-5 pt-4 space-y-4">
                    <form
                        v-if="canManage"
                        @submit.prevent="submitLaporanPelatihan"
                        class="grid grid-cols-1 gap-3 md:grid-cols-12 rounded-xl border border-emerald-200/80 bg-emerald-50/30 p-3.5"
                    >
                        <div class="md:col-span-4">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Judul Laporan Pelatihan (Opsional)</label>
                            <Input
                                v-model="laporanForm.judul"
                                placeholder="Contoh: Laporan Akhir Penyelenggaraan Pelatihan"
                                class="h-9 text-xs bg-white"
                            />
                        </div>
                        <div class="md:col-span-4">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan (Opsional)</label>
                            <Input
                                v-model="laporanForm.keterangan"
                                placeholder="Contoh: Laporan lengkap + lampiran evaluasi"
                                class="h-9 text-xs bg-white"
                            />
                        </div>
                        <div class="md:col-span-4">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Pilih File PDF Fix (Bisa &gt; 1 File) *</label>
                            <input
                                ref="laporanInputRef"
                                type="file"
                                accept=".pdf,application/pdf"
                                multiple
                                required
                                @change="onLaporanFilesChange"
                                class="w-full h-9 rounded-md border border-zinc-200 bg-white px-2 py-1.5 text-xs"
                            />
                        </div>
                        <div v-if="selectedLaporanFiles.length" class="md:col-span-12 flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-emerald-800">
                                {{ selectedLaporanFiles.length }} file PDF siap diupload &amp; dikompres ringan.
                            </span>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="laporanForm.processing"
                                class="h-8 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                            >
                                <Upload class="w-3.5 h-3.5 mr-1.5" />
                                {{ laporanForm.processing ? "Menyimpan PDF..." : "Simpan Laporan Pelatihan (PDF Fix)" }}
                            </Button>
                        </div>
                    </form>

                    <div v-if="!laporanPelatihan.length" class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-xs text-zinc-500">
                        Belum ada file Laporan Pelatihan (PDF Fix) yang diupload pada kelas ini.
                    </div>
                    <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="lap in laporanPelatihan"
                            :key="lap.id"
                            class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/20 p-3.5 hover:border-emerald-400 transition-colors"
                        >
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <FileCheck2 class="w-4 h-4 text-emerald-600 shrink-0" />
                                    <span class="truncate text-xs font-bold text-zinc-900" :title="lap.judul">{{ lap.judul }}</span>
                                </div>
                                <p v-if="lap.keterangan" class="text-[11px] text-zinc-500 line-clamp-2">{{ lap.keterangan }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-zinc-500">
                                    <span>PDF &middot; {{ formatBytes(lap.compressed_size) }}</span>
                                    <span
                                        v-if="lap.original_size > lap.compressed_size"
                                        class="inline-flex items-center gap-0.5 rounded bg-emerald-50 border border-emerald-200 px-1.5 text-emerald-700 font-semibold"
                                    >
                                        <Sparkles class="w-2.5 h-2.5" />
                                        Hemat {{ Math.round((1 - lap.compressed_size / lap.original_size) * 100) }}%
                                    </span>
                                </div>
                                <div class="text-[10px] text-zinc-400">
                                    {{ lap.uploader?.name ? `${lap.uploader.name} · ` : "" }}{{ formatDateTimeId(lap.created_at) }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    @click="openFilePreview(lap.judul, lap.preview_url)"
                                    class="rounded-md border border-zinc-200 bg-white p-1.5 text-zinc-600 hover:bg-zinc-50"
                                    title="Lihat PDF"
                                >
                                    <Eye class="w-3.5 h-3.5" />
                                </button>
                                <a
                                    :href="lap.download_url"
                                    class="rounded-md border border-emerald-200 bg-emerald-50 p-1.5 text-emerald-700 hover:bg-emerald-100"
                                    title="Unduh PDF"
                                >
                                    <Download class="w-3.5 h-3.5" />
                                </a>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    @click="deleteDokumen(lap)"
                                    class="rounded-md p-1.5 text-zinc-400 hover:bg-rose-50 hover:text-rose-600"
                                    title="Hapus"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ========================================================================= -->
            <!-- 5. LOG AKTIVITAS & RIWAYAT PERGANTIAN (COLLAPSIBLE + GARIS PEMANTAUAN)    -->
            <!-- ========================================================================= -->
            <section :class="['rounded-2xl border border-zinc-200 bg-white shadow-2xs transition-colors', sectionColorBorder(logsCardState)]">
                <button
                    type="button"
                    @click="toggleSection('logs')"
                    class="w-full flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-left hover:bg-zinc-50/70 transition-colors rounded-2xl"
                >
                    <div class="flex items-center gap-2.5">
                        <History class="w-5 h-5 text-indigo-600 shrink-0" />
                        <div>
                            <h3 class="text-sm font-bold text-zinc-900">5. Log Aktivitas &amp; Riwayat Pergantian ({{ logs.length }})</h3>
                            <p class="text-[11px] text-zinc-500">
                                Jejak lengkap perubahan kelas, pergantian peserta, verifikasi daftar ulang, upload dokumen, dan sertifikat.
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-semibold text-zinc-700">
                        {{ openSections.logs ? "Tutup" : "Lihat Log" }}
                        <ChevronDown :class="['w-3.5 h-3.5 transition-transform', openSections.logs ? 'rotate-180' : '']" />
                    </span>
                </button>

                <div v-show="openSections.logs" class="border-t border-zinc-100 px-5 pb-5 pt-3">
                    <div v-if="!logs.length" class="text-xs text-zinc-500">Belum ada log aktivitas.</div>
                    <div v-else class="max-h-72 overflow-y-auto divide-y divide-zinc-100 pr-1">
                        <div v-for="lg in logs" :key="lg.id" class="py-2.5 flex flex-col sm:flex-row sm:items-start justify-between gap-1">
                            <div class="space-y-0.5">
                                <div class="text-xs text-zinc-800 font-medium">{{ lg.deskripsi }}</div>
                                <div v-if="lg.alasan" class="text-[11px] italic text-zinc-500">Catatan/Alasan: "{{ lg.alasan }}"</div>
                            </div>
                            <div class="text-[11px] text-zinc-400 whitespace-nowrap shrink-0">
                                {{ lg.user?.name || "Sistem" }} &middot; {{ formatDateTimeId(lg.created_at) }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ========================================================================= -->
        <!-- DIALOG DAFTAR ULANG, REKENING BANK & SCAN BERKAS (DENGAN PELURUS FOTO)     -->
        <!-- ========================================================================= -->
        <Dialog :open="Boolean(daftarUlangTarget)" @update:open="(val) => { if (!val) daftarUlangTarget = null; }">
            <DialogContent v-if="daftarUlangTarget" class="sm:max-w-[880px] max-h-[92vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center justify-between gap-2 pr-6">
                        <span class="flex items-center gap-2">
                            <ScanLine class="w-4 h-4 text-blue-600" />
                            Verifikasi Daftar Ulang &amp; Kelengkapan Berkas — {{ daftarUlangTarget.peserta?.nama }}
                        </span>
                        <label class="inline-flex items-center gap-1.5 text-xs font-normal text-zinc-600 cursor-pointer">
                            <input v-model="autoOpenScanner" type="checkbox" class="rounded accent-blue-600" />
                            Otomatis buka Pelurus Foto saat pilih gambar
                        </label>
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitDaftarUlang" class="mt-2 flex-1 min-h-0 flex flex-col gap-4">
                    <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-5">
                        <!-- A. Biodata Lengkap Peserta -->
                        <div class="rounded-xl border border-zinc-200 p-4 space-y-3">
                            <div class="text-xs font-bold uppercase tracking-wide text-zinc-700">A. Biodata Lengkap Peserta</div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Lengkap (Sesuai KTP) *</label>
                                    <Input v-model="daftarUlangForm.nama" required class="h-9 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">NIK (16 Digit)</label>
                                    <Input v-model="daftarUlangForm.nik" maxlength="20" class="h-9 text-sm font-mono" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Tempat Lahir</label>
                                    <Input v-model="daftarUlangForm.tempat_lahir" placeholder="Contoh: Pangkep" class="h-9 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Lahir</label>
                                    <Input v-model="daftarUlangForm.tanggal_lahir" type="date" class="h-9 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Jenis Kelamin</label>
                                    <select v-model="daftarUlangForm.gender" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                        <option value="L">Laki-laki (L)</option>
                                        <option value="P">Perempuan (P)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Pendidikan Terakhir</label>
                                    <select v-model="daftarUlangForm.pendidikan_terakhir" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                        <option value="">-- Pilih Pendidikan --</option>
                                        <option value="SD">SD / Sederajat</option>
                                        <option value="SMP">SMP / Sederajat</option>
                                        <option value="SMA/SMK">SMA / SMK / Sederajat</option>
                                        <option value="D1/D2/D3">Diploma (D1/D2/D3)</option>
                                        <option value="D4/S1">Sarjana (D4/S1)</option>
                                        <option value="S2/S3">Pascasarjana (S2/S3)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">No. HP / WhatsApp</label>
                                    <Input v-model="daftarUlangForm.no_hp" class="h-9 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Ukuran Baju / Wearpack</label>
                                    <select v-model="daftarUlangForm.ukuran_baju" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                        <option value="">-- Pilih --</option>
                                        <option value="S">S</option>
                                        <option value="M">M</option>
                                        <option value="L">L</option>
                                        <option value="XL">XL</option>
                                        <option value="XXL">XXL</option>
                                        <option value="XXXL">XXXL</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Email &amp; Alamat Lengkap</label>
                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                        <Input v-model="daftarUlangForm.email" type="email" placeholder="Email peserta" class="h-9 text-sm" />
                                        <Input v-model="daftarUlangForm.alamat" placeholder="Alamat lengkap sesuai KTP/domisili" class="sm:col-span-2 h-9 text-sm" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- B. Data Rekening Bank Peserta -->
                        <div class="rounded-xl border border-blue-200 bg-blue-50/30 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wide text-blue-900 flex items-center gap-1.5">
                                    <CreditCard class="w-4 h-4 text-blue-600" />
                                    B. Data Rekening Bank Peserta
                                </span>
                                <button
                                    type="button"
                                    @click="daftarUlangForm.nama_pemilik_rekening = daftarUlangForm.nama"
                                    class="text-[11px] font-semibold text-blue-700 hover:underline"
                                >
                                    Samakan Nama Pemilik dgn Nama Peserta
                                </button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Bank</label>
                                    <input
                                        v-model="daftarUlangForm.nama_bank"
                                        list="daftar-bank-populer"
                                        placeholder="Contoh: BRI / BNI / Mandiri / Bank Sulselbar"
                                        class="h-9 w-full rounded-md border border-zinc-200 bg-white px-3 text-sm"
                                    />
                                    <datalist id="daftar-bank-populer">
                                        <option value="BRI" />
                                        <option value="BNI" />
                                        <option value="Bank Mandiri" />
                                        <option value="BSI (Bank Syariah Indonesia)" />
                                        <option value="Bank Sulselbar" />
                                        <option value="BCA" />
                                        <option value="BTN" />
                                        <option value="CIMB Niaga" />
                                    </datalist>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor Rekening</label>
                                    <Input v-model="daftarUlangForm.nomor_rekening" placeholder="Masukkan angka nomor rekening" class="h-9 text-sm font-mono bg-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Pemilik Rekening</label>
                                    <Input v-model="daftarUlangForm.nama_pemilik_rekening" placeholder="Nama sesuai buku tabungan" class="h-9 text-sm bg-white" />
                                </div>
                            </div>
                        </div>

                        <!-- C. Foto / Scan Dokumen (KTP, KK, Ijazah, Buku Rekening) + Pelurus Foto -->
                        <div class="rounded-xl border border-zinc-200 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wide text-zinc-800 flex items-center gap-1.5">
                                    <ScanLine class="w-4 h-4 text-emerald-600" />
                                    C. Foto / Scan Dokumen Daftar Ulang (Dilengkapi Pelurus Foto)
                                </span>
                                <span class="text-[11px] text-emerald-700 font-semibold">
                                    Tarik 4 sudut foto untuk meluruskan dokumen miring &amp; memperjelas tulisan
                                </span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div
                                    v-for="docDef in docCardDefs"
                                    :key="docDef.key"
                                    class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-3 flex flex-col justify-between gap-2.5"
                                >
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <label class="text-xs font-bold text-zinc-900">{{ docDef.label }}</label>
                                            <span
                                                :class="[
                                                    'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                                    scanPreviews[docDef.key]
                                                        ? 'bg-emerald-100 text-emerald-800'
                                                        : docDef.required
                                                          ? 'bg-amber-100 text-amber-800'
                                                          : 'bg-zinc-200 text-zinc-600',
                                                ]"
                                            >
                                                {{ scanPreviews[docDef.key] ? "Ada Berkas" : docDef.required ? "Wajib" : "Opsional" }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-zinc-500 mt-0.5">{{ docDef.hint }}</p>
                                    </div>

                                    <!-- Preview Box -->
                                    <div
                                        v-if="scanPreviews[docDef.key]"
                                        class="relative h-36 rounded-lg border border-zinc-200 bg-zinc-900/90 overflow-hidden flex items-center justify-center"
                                    >
                                        <img
                                            v-if="scanPreviews[docDef.key] !== 'PDF'"
                                            :src="scanPreviews[docDef.key]"
                                            :alt="docDef.label"
                                            class="max-h-full max-w-full object-contain cursor-pointer"
                                            @click="openFilePreview(docDef.label, scanPreviews[docDef.key])"
                                        />
                                        <div v-else class="text-xs font-bold text-white">Dokumen PDF Siap Diupload</div>
                                    </div>

                                    <!-- Upload & Pelurus Actions -->
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <input
                                            type="file"
                                            accept="image/*,.pdf"
                                            @change="onDocFileChosen(docDef, $event)"
                                            class="flex-1 min-w-0 rounded border border-zinc-200 bg-white p-1 text-[11px]"
                                        />
                                        <Button
                                            v-if="scanPreviews[docDef.key] && scanPreviews[docDef.key] !== 'PDF'"
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="openScannerForField(docDef)"
                                            class="h-7 px-2.5 text-[11px] border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold shrink-0"
                                        >
                                            <ScanLine class="w-3 h-3 mr-1" />
                                            Luruskan Foto
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- D. Keputusan Verifikasi Daftar Ulang -->
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-emerald-900">Status Verifikasi Daftar Ulang *</label>
                                <select v-model="daftarUlangForm.status_daftar_ulang" class="h-9 w-full rounded-md border border-emerald-300 bg-white px-3 text-sm font-bold">
                                    <option value="terverifikasi">Terverifikasi (Lengkap &amp; Sesuai)</option>
                                    <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                                    <option value="perlu_perbaikan">Perlu Perbaikan Berkas/Rekening</option>
                                    <option value="belum">Belum Daftar Ulang</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-bold text-emerald-900">Catatan Verifikasi (Opsional)</label>
                                <Input
                                    v-model="daftarUlangForm.catatan_verifikasi"
                                    placeholder="Contoh: Semua dokumen lengkap, buku rekening sesuai atas nama peserta"
                                    class="h-9 text-sm bg-white"
                                />
                            </div>
                        </div>
                    </div>

                    <DialogFooter class="shrink-0 border-t border-zinc-100 pt-3">
                        <Button type="button" variant="outline" @click="daftarUlangTarget = null">Batal</Button>
                        <Button
                            type="submit"
                            :disabled="daftarUlangForm.processing"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                        >
                            <CheckCircle2 class="w-4 h-4 mr-1.5" />
                            {{ daftarUlangForm.processing ? "Menyimpan & Mengkompres..." : "Simpan Data Daftar Ulang & Verifikasi" }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- MODAL PELURUS FOTO & SCAN DOKUMEN -->
        <DocumentScannerModal
            v-model:open="scannerState.open"
            :file="scannerState.file"
            :image-url="scannerState.imageUrl"
            :title="scannerState.title"
            :output-filename="`${scannerState.fieldKey || 'scan'}-${daftarUlangTarget?.peserta?.nik || 'peserta'}.webp`"
            @save="onScannerSaved"
        />

        <!-- ========================================================================= -->
        <!-- DIALOG UPDATE DATA KEBEKERJAAN PESERTA                                    -->
        <!-- ========================================================================= -->
        <Dialog :open="Boolean(kebekerjaanTarget)" @update:open="(val) => { if (!val) kebekerjaanTarget = null; }">
            <DialogContent v-if="kebekerjaanTarget" class="sm:max-w-[560px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <Briefcase class="w-4 h-4 text-purple-600" />
                        Update Kebekerjaan — {{ kebekerjaanTarget.peserta?.nama }}
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitKebekerjaan" class="mt-2 space-y-3.5">
                    <div
                        v-if="kebekerjaanTarget.kebekerjaan_updated_at"
                        class="rounded-lg bg-zinc-50 border border-zinc-200 px-3 py-2 text-[11px] text-zinc-600 flex items-center justify-between"
                    >
                        <span>Terakhir diupdate: <strong>{{ formatDateTimeId(kebekerjaanTarget.kebekerjaan_updated_at) }}</strong></span>
                        <span v-if="kebekerjaanTarget.kebekerjaan_updater">Oleh: <strong>{{ kebekerjaanTarget.kebekerjaan_updater.name }}</strong></span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Status Kebekerjaan Saat Ini *</label>
                            <select v-model="kebekerjaanForm.status_kebekerjaan" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm font-semibold">
                                <option value="belum_bekerja">Belum Bekerja / Mencari Kerja</option>
                                <option value="bekerja">Bekerja (Karyawan / Pegawai)</option>
                                <option value="wirausaha">Wirausaha / Usaha Mandiri</option>
                                <option value="magang">Magang / OJT</option>
                                <option value="lanjut_studi">Lanjut Studi</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tempat Bekerja / Nama Perusahaan / Nama Usaha</label>
                            <Input v-model="kebekerjaanForm.tempat_bekerja" placeholder="Contoh: PT Semen Tonasa / Kedai Kopi Mandiri" class="text-sm" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Jabatan / Posisi</label>
                            <Input v-model="kebekerjaanForm.jabatan_kerja" placeholder="Contoh: Teknisi / Admin / Pemilik Usaha" class="text-sm" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Bidang Pekerjaan / Usaha</label>
                            <Input v-model="kebekerjaanForm.bidang_usaha" placeholder="Contoh: Digital Marketing / Manufaktur" class="text-sm" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Mulai Bekerja / Usaha</label>
                            <Input v-model="kebekerjaanForm.tanggal_mulai_kerja" type="date" class="text-sm" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Kisaran Pendapatan Bulanan (Opsional)</label>
                            <Input v-model="kebekerjaanForm.pendapatan_bulanan" placeholder="Contoh: Rp 3.000.000 - Rp 4.500.000" class="text-sm" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Catatan Tambahan Kebekerjaan</label>
                            <textarea v-model="kebekerjaanForm.catatan_kebekerjaan" rows="2" placeholder="Keterangan tambahan penempatan / perkembangan usaha..." class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <DialogFooter class="pt-2">
                        <Button type="button" variant="outline" @click="kebekerjaanTarget = null">Batal</Button>
                        <Button type="submit" :disabled="kebekerjaanForm.processing" class="bg-purple-600 hover:bg-purple-700 text-white font-semibold">
                            Simpan Update Kebekerjaan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- ========================================================================= -->
        <!-- DIALOG DETAIL LENGKAP PESERTA (BIODATA, BERKAS, REKENING, SIAPKERJA RAW)  -->
        <!-- ========================================================================= -->
        <Dialog :open="Boolean(detailTarget)" @update:open="(val) => { if (!val) detailTarget = null; }">
            <DialogContent v-if="detailTarget" class="sm:max-w-[780px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Detail Lengkap Peserta — {{ detailTarget.peserta?.nama }}
                    </DialogTitle>
                </DialogHeader>

                <div class="mt-2 space-y-4 text-xs">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4">
                        <div><span class="text-zinc-500">Nama Lengkap:</span> <strong class="text-zinc-900">{{ detailTarget.peserta?.nama }}</strong></div>
                        <div><span class="text-zinc-500">NIK:</span> <strong class="font-mono text-zinc-900">{{ detailTarget.peserta?.nik || "-" }}</strong></div>
                        <div><span class="text-zinc-500">Kode Transaksi SIAPKerja:</span> <strong class="font-mono">{{ detailTarget.peserta?.kode_transaksi || "-" }}</strong></div>
                        <div><span class="text-zinc-500">No. Antrian &amp; Skor Seleksi:</span> <strong>{{ detailTarget.peserta?.nomor_antrian }} (Skor: {{ detailTarget.peserta?.total_skor ?? "-" }})</strong></div>
                        <div><span class="text-zinc-500">Tempat, Tgl Lahir:</span> <strong>{{ detailTarget.tempat_lahir || "-" }}{{ detailTarget.tanggal_lahir ? `, ${detailTarget.tanggal_lahir}` : "" }}</strong></div>
                        <div><span class="text-zinc-500">Pendidikan &amp; Ukuran Baju:</span> <strong>{{ detailTarget.pendidikan_terakhir || "-" }} / {{ detailTarget.ukuran_baju || "-" }}</strong></div>
                        <div><span class="text-zinc-500">No. HP &amp; Email:</span> <strong>{{ detailTarget.peserta?.no_hp || "-" }} / {{ detailTarget.peserta?.email || "-" }}</strong></div>
                        <div><span class="text-zinc-500">Rekening Bank:</span> <strong>{{ detailTarget.nama_bank || "-" }} — {{ detailTarget.nomor_rekening || "-" }} (a.n. {{ detailTarget.nama_pemilik_rekening || "-" }})</strong></div>
                        <div class="sm:col-span-2"><span class="text-zinc-500">Alamat:</span> <strong>{{ detailTarget.peserta?.alamat || "-" }}</strong></div>
                        <div class="sm:col-span-2">
                            <span class="text-zinc-500">Kebekerjaan:</span>
                            <strong>
                                {{ kebekerjaanLabel(detailTarget.status_kebekerjaan) }}
                                {{ detailTarget.tempat_bekerja ? ` di ${detailTarget.tempat_bekerja}` : "" }}
                                {{ detailTarget.jabatan_kerja ? ` (${detailTarget.jabatan_kerja})` : "" }}
                            </strong>
                            <span v-if="detailTarget.kebekerjaan_updated_at" class="text-zinc-400">
                                &middot; Diupdate {{ formatDateTimeId(detailTarget.kebekerjaan_updated_at) }}
                            </span>
                        </div>
                    </div>

                    <!-- Galeri 4 Berkas Scan -->
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div
                            v-for="b in [
                                { label: 'Foto KTP', url: detailTarget.foto_ktp_url },
                                { label: 'Foto KK', url: detailTarget.foto_kk_url },
                                { label: 'Ijazah Terakhir', url: detailTarget.foto_ijazah_url },
                                { label: 'Buku Rekening', url: detailTarget.foto_buku_rekening_url },
                            ]"
                            :key="b.label"
                            class="rounded-xl border border-zinc-200 p-2 text-center space-y-1.5"
                        >
                            <div class="font-bold text-zinc-700">{{ b.label }}</div>
                            <div v-if="b.url" class="h-24 rounded bg-zinc-100 overflow-hidden flex items-center justify-center cursor-pointer" @click="openFilePreview(b.label, b.url)">
                                <img v-if="!b.url.toLowerCase().endsWith('.pdf')" :src="b.url" class="max-h-full max-w-full object-contain" />
                                <span v-else class="text-blue-600 font-bold underline">Buka PDF</span>
                            </div>
                            <div v-else class="h-24 rounded bg-zinc-50 flex items-center justify-center text-zinc-400 italic">
                                Belum ada
                            </div>
                        </div>
                    </div>

                    <!-- Data Asli Transaksi SIAPKerja (Jika Ada) -->
                    <div v-if="detailTarget.peserta?.siapkerja_raw && Object.keys(detailTarget.peserta.siapkerja_raw).length" class="rounded-xl border border-zinc-200 p-3.5 space-y-2">
                        <div class="font-bold text-zinc-800">Data Lengkap Transaksi SIAPKerja Kemnaker:</div>
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 max-h-56 overflow-y-auto pr-1">
                            <div
                                v-for="(val, colName) in detailTarget.peserta.siapkerja_raw"
                                :key="colName"
                                class="rounded bg-zinc-50 px-2.5 py-1.5 flex flex-col"
                            >
                                <span class="text-[10px] font-semibold text-zinc-400 uppercase">{{ colName }}</span>
                                <span class="text-zinc-800 font-medium break-words">{{ val || "-" }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <DialogFooter class="mt-3">
                    <Button v-if="canManage" type="button" variant="outline" @click="openDaftarUlangDialog(detailTarget); detailTarget = null;" class="border-blue-200 text-blue-700">
                        Edit Daftar Ulang &amp; Berkas
                    </Button>
                    <Button type="button" variant="outline" @click="detailTarget = null">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- DIALOG EDIT DETAIL KELAS -->
        <Dialog :open="showEditDialog" @update:open="showEditDialog = $event">
            <DialogContent class="sm:max-w-[560px] max-h-[90vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">Edit Detail Kelas Pelatihan</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitEditKelas" class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Program Pelatihan *</label>
                        <Input v-model="editForm.program_pelatihan" required class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kelas *</label>
                        <Input v-model="editForm.nama_kelas" required class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Kejuruan</label>
                        <Input v-model="editForm.kejuruan" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Batch</label>
                        <Input v-model="editForm.batch" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Status Kelas</label>
                        <select v-model="editForm.status" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                            <option value="persiapan">Persiapan</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Mulai</label>
                        <Input v-model="editForm.tanggal_mulai" type="date" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Selesai</label>
                        <Input v-model="editForm.tanggal_selesai" type="date" :min="editForm.tanggal_mulai" class="text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Kuota Utama</label>
                        <Input v-model.number="editForm.kuota_utama" type="number" min="1" max="200" required class="text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Instruktur</label>
                        <Input v-model="editForm.instruktur" placeholder="Nama instruktur (pisahkan koma jika > 1)" class="text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan</label>
                        <textarea v-model="editForm.keterangan" rows="2" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                    </div>
                    <DialogFooter class="sm:col-span-2 pt-2">
                        <Button type="button" variant="outline" @click="showEditDialog = false">Batal</Button>
                        <Button type="submit" :disabled="editForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Simpan Perubahan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG GANTI PESERTA -->
        <Dialog :open="Boolean(replaceTarget)" @update:open="(val) => { if (!val) replaceTarget = null; }">
            <DialogContent v-if="replaceTarget" class="sm:max-w-[640px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Ganti Peserta: {{ replaceTarget.peserta?.nama }}
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitReplace" class="mt-2 flex-1 min-h-0 flex flex-col gap-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Status Peserta Lama *</label>
                            <select v-model="replaceForm.old_status" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                <option value="mengundurkan_diri">Mengundurkan Diri</option>
                                <option value="diganti">Diganti</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Alasan Pergantian *</label>
                            <Input v-model="replaceForm.alasan" required placeholder="Contoh: Tidak hadir daftar ulang / mengundurkan diri" class="h-9 text-sm" />
                        </div>
                    </div>

                    <div class="space-y-1.5 flex-1 min-h-0 flex flex-col">
                        <label class="block text-xs font-semibold text-zinc-700">
                            Pilih Peserta Pengganti (Cadangan Kelas Ini, Cadangan Kelas Lain, atau Pool Seleksi/Pleno) *
                        </label>
                        <Input v-model="candidateSearch" placeholder="Cari nama, NIK, atau sumber kandidat..." class="h-8 text-xs" />

                        <div class="flex-1 min-h-0 max-h-60 overflow-y-auto rounded-xl border border-zinc-200 divide-y divide-zinc-100">
                            <div v-if="!filteredCandidates.length" class="p-6 text-center text-xs text-zinc-500">
                                Tidak ada kandidat pengganti tersedia di kegiatan ini.
                            </div>
                            <button
                                v-for="cand in filteredCandidates"
                                :key="cand.id"
                                type="button"
                                @click="selectReplacementCandidate(cand)"
                                :class="[
                                    'w-full px-3 py-2 text-left flex items-center justify-between gap-2 transition-colors',
                                    String(replaceForm.new_peserta_id) === String(cand.id) ? 'bg-blue-50' : 'hover:bg-zinc-50',
                                ]"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-zinc-900 truncate">{{ cand.nama }}</div>
                                    <div class="text-[11px] text-zinc-500">
                                        NIK: {{ cand.nik || "-" }} &middot; Skor: {{ cand.total_skor ?? "-" }}
                                    </div>
                                </div>
                                <span
                                    :class="[
                                        'shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold border',
                                        cand.prioritas === 1
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : cand.prioritas === 2
                                              ? 'bg-amber-50 text-amber-700 border-amber-200'
                                              : 'bg-zinc-100 text-zinc-700 border-zinc-200',
                                    ]"
                                >
                                    {{ cand.sumber_label }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <DialogFooter class="shrink-0 pt-2">
                        <Button type="button" variant="outline" @click="replaceTarget = null">Batal</Button>
                        <Button
                            type="submit"
                            :disabled="replaceForm.processing || !replaceForm.new_peserta_id"
                            class="bg-blue-600 hover:bg-blue-700 text-white"
                        >
                            Simpan Pergantian &amp; Catat Log
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG TAMBAH PESERTA -->
        <Dialog :open="showAddPesertaDialog" @update:open="showAddPesertaDialog = $event">
            <DialogContent class="sm:max-w-[560px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">Tambah Peserta dari Pool Seleksi / Pleno</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitAddPeserta" class="mt-2 flex-1 min-h-0 flex flex-col gap-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Masukkan Sebagai *</label>
                            <select v-model="addForm.status" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                <option value="aktif">Peserta Aktif (Utama)</option>
                                <option value="cadangan">Cadangan</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Catatan / Alasan</label>
                            <Input v-model="addForm.alasan" placeholder="Contoh: Tambahan cadangan susulan" class="h-9 text-sm" />
                        </div>
                    </div>
                    <Input v-model="addSearch" placeholder="Cari nama / NIK peserta..." class="h-8 text-xs" />
                    <div class="flex-1 min-h-0 max-h-60 overflow-y-auto rounded-xl border border-zinc-200 divide-y divide-zinc-100">
                        <button
                            v-for="cand in filteredAddCandidates"
                            :key="cand.id"
                            type="button"
                            @click="addForm.peserta_id = cand.id"
                            :class="[
                                'w-full px-3 py-2 text-left flex items-center justify-between gap-2',
                                String(addForm.peserta_id) === String(cand.id) ? 'bg-blue-50' : 'hover:bg-zinc-50',
                            ]"
                        >
                            <div>
                                <div class="text-xs font-bold text-zinc-900">{{ cand.nama }}</div>
                                <div class="text-[11px] text-zinc-500">NIK: {{ cand.nik || "-" }}</div>
                            </div>
                            <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-semibold text-zinc-700">
                                {{ cand.sumber_label }}
                            </span>
                        </button>
                    </div>
                    <DialogFooter class="shrink-0 pt-2">
                        <Button type="button" variant="outline" @click="showAddPesertaDialog = false">Batal</Button>
                        <Button type="submit" :disabled="addForm.processing || !addForm.peserta_id" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Tambahkan ke Kelas
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG KELOLA SERTIFIKAT PENYELENGGARA & SERTIFIKAT LSP -->
        <Dialog :open="Boolean(sertifikatTarget)" @update:open="(val) => { if (!val) sertifikatTarget = null; }">
            <DialogContent v-if="sertifikatTarget" class="sm:max-w-[720px] max-h-[92vh] overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <Award class="w-4 h-4 text-indigo-600" />
                        Sertifikat Penyelenggara &amp; LSP — {{ sertifikatTarget.peserta?.nama }}
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitSertifikat" class="mt-2 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <!-- Panel 1: Sertifikat Penyelenggara -->
                        <div class="rounded-xl border border-blue-200 bg-blue-50/30 p-4 space-y-3">
                            <div class="text-xs font-extrabold uppercase tracking-wide text-blue-900">
                                1. Sertifikat Penyelenggara (Pelatihan)
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor Sertifikat Penyelenggara</label>
                                <Input v-model="sertifikatForm.sertifikat_penyelenggara_nomor" placeholder="Nomor sertifikat pelatihan" class="h-8 text-xs bg-white font-mono" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Upload Softfile Sertifikat (Opsional)</label>
                                <input
                                    type="file"
                                    accept=".pdf,image/*"
                                    @change="(e) => (sertifikatForm.sertifikat_penyelenggara_file = e.target.files[0] || null)"
                                    class="w-full rounded border border-zinc-200 bg-white p-1 text-[11px]"
                                />
                            </div>
                            <label class="flex items-center gap-2 text-xs font-semibold text-zinc-800 cursor-pointer">
                                <input v-model="sertifikatForm.sertifikat_penyelenggara_ready" type="checkbox" class="rounded accent-blue-600" />
                                Sertifikat sudah siap diambil
                            </label>
                            <label class="flex items-center gap-2 text-xs font-bold text-emerald-800 cursor-pointer">
                                <input v-model="sertifikatForm.sertifikat_penyelenggara_diambil" type="checkbox" class="rounded accent-emerald-600" />
                                Sudah diambil oleh peserta
                            </label>
                            <div v-if="sertifikatForm.sertifikat_penyelenggara_diambil" class="space-y-2 pt-1 border-t border-blue-200/60">
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-zinc-700">Nama Pengambil</label>
                                    <Input v-model="sertifikatForm.sertifikat_penyelenggara_penerima" class="h-8 text-xs bg-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-zinc-700">Foto Bukti Pengambilan</label>
                                    <input
                                        type="file"
                                        accept="image/*,.pdf"
                                        @change="(e) => (sertifikatForm.sertifikat_penyelenggara_bukti = e.target.files[0] || null)"
                                        class="w-full rounded border border-zinc-200 bg-white p-1 text-[11px]"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Panel 2: Sertifikat LSP -->
                        <div class="rounded-xl border border-purple-200 bg-purple-50/30 p-4 space-y-3">
                            <div class="text-xs font-extrabold uppercase tracking-wide text-purple-900">
                                2. Sertifikat LSP (Kompetensi BNSP)
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Nomor Sertifikat LSP</label>
                                <Input v-model="sertifikatForm.sertifikat_lsp_nomor" placeholder="Nomor sertifikat kompetensi LSP" class="h-8 text-xs bg-white font-mono" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Upload Softfile Sertifikat LSP (Opsional)</label>
                                <input
                                    type="file"
                                    accept=".pdf,image/*"
                                    @change="(e) => (sertifikatForm.sertifikat_lsp_file = e.target.files[0] || null)"
                                    class="w-full rounded border border-zinc-200 bg-white p-1 text-[11px]"
                                />
                            </div>
                            <label class="flex items-center gap-2 text-xs font-semibold text-zinc-800 cursor-pointer">
                                <input v-model="sertifikatForm.sertifikat_lsp_ready" type="checkbox" class="rounded accent-purple-600" />
                                Sertifikat LSP sudah siap diambil
                            </label>
                            <label class="flex items-center gap-2 text-xs font-bold text-emerald-800 cursor-pointer">
                                <input v-model="sertifikatForm.sertifikat_lsp_diambil" type="checkbox" class="rounded accent-emerald-600" />
                                Sudah diambil oleh peserta
                            </label>
                            <div v-if="sertifikatForm.sertifikat_lsp_diambil" class="space-y-2 pt-1 border-t border-purple-200/60">
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-zinc-700">Nama Pengambil</label>
                                    <Input v-model="sertifikatForm.sertifikat_lsp_penerima" class="h-8 text-xs bg-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-zinc-700">Foto Bukti Pengambilan LSP</label>
                                    <input
                                        type="file"
                                        accept="image/*,.pdf"
                                        @change="(e) => (sertifikatForm.sertifikat_lsp_bukti = e.target.files[0] || null)"
                                        class="w-full rounded border border-zinc-200 bg-white p-1 text-[11px]"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Catatan Sertifikat (Opsional)</label>
                        <Input v-model="sertifikatForm.sertifikat_catatan" placeholder="Catatan penyerahan sertifikat..." class="h-9 text-xs" />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="sertifikatTarget = null">Batal</Button>
                        <Button type="submit" :disabled="sertifikatForm.processing" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                            Simpan Data Sertifikat
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG PENGATURAN TEMPLATE WORD (.DOCX) CUSTOM GENERATOR -->
        <Dialog :open="Boolean(templateTargetSlot)" @update:open="(val) => { if (!val) templateTargetSlot = null; }">
            <DialogContent v-if="templateTargetSlot" class="sm:max-w-[520px] p-5">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold text-zinc-900 flex items-center gap-2">
                        <Settings2 class="w-4 h-4 text-indigo-600" />
                        Atur Template Word (.docx) — {{ templateTargetSlot.nama }}
                    </DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitCustomTemplate" class="mt-2 space-y-4">
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-3 text-xs text-zinc-600 space-y-1.5">
                        <div>
                            Status saat ini:
                            <strong :class="templateTargetSlot.hasCustomTemplate ? 'text-emerald-700' : 'text-indigo-700'">
                                {{
                                    templateTargetSlot.hasCustomTemplate
                                        ? "Menggunakan Template Custom (.docx)"
                                        : "Menggunakan Format Standar Otomatis BPVP"
                                }}
                            </strong>
                        </div>
                        <p class="text-[11px] text-zinc-500">
                            Anda tetap dapat mengunduh format standar bawaan kapan saja, atau mengupload file <code>.docx</code> kop surat/SRIKANDI Anda sendiri yang berisi variabel placeholder (misal: <code>${PROGRAM_PELATIHAN}</code>, <code>${PESERTA_1}</code>).
                        </p>
                        <div class="pt-1 flex flex-wrap items-center gap-2">
                            <a :href="buildGeneratorDownloadUrl(templateTargetSlot.kode, 'standar')">
                                <Button type="button" variant="outline" size="sm" class="h-7 text-[11px] border-zinc-300 bg-white">
                                    <Download class="w-3 h-3 mr-1" />
                                    Unduh Contoh Format Standar (.docx)
                                </Button>
                            </a>
                            <Button
                                v-if="templateTargetSlot.hasCustomTemplate"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="resetCustomTemplate(templateTargetSlot)"
                                class="h-7 text-[11px] border-rose-200 text-rose-700 hover:bg-rose-50"
                            >
                                Reset ke Format Standar
                            </Button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">Upload File Template Custom (.docx, maks 10 MB) *</label>
                        <input
                            ref="customTemplateInputRef"
                            type="file"
                            accept=".docx"
                            required
                            @change="(e) => (customTemplateForm.template_file = e.target.files?.[0] || null)"
                            class="w-full rounded-lg border border-zinc-200 bg-white p-2 text-xs"
                        />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="templateTargetSlot = null">Tutup</Button>
                        <Button
                            type="submit"
                            :disabled="customTemplateForm.processing || !customTemplateForm.template_file"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold"
                        >
                            Simpan Template (.docx)
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG PREVIEW GAMBAR SCAN / PDF -->
        <Dialog :open="Boolean(previewModalData)" @update:open="(val) => { if (!val) previewModalData = null; }">
            <DialogContent v-if="previewModalData" class="sm:max-w-[840px] max-h-[92vh] flex flex-col p-5">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold text-zinc-900 flex items-center justify-between gap-2 pr-6">
                        <span class="truncate">{{ previewModalData.title }}</span>
                        <a
                            :href="previewModalData.url"
                            target="_blank"
                            download
                            class="shrink-0 inline-flex items-center gap-1 rounded-md bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                        >
                            <Download class="w-3.5 h-3.5" />
                            Buka / Unduh
                        </a>
                    </DialogTitle>
                </DialogHeader>
                <div class="mt-2 flex-1 min-h-0 overflow-auto flex items-center justify-center bg-zinc-950/5 rounded-xl p-2">
                    <img
                        v-if="previewModalData.isImage"
                        :src="previewModalData.url"
                        :alt="previewModalData.title"
                        class="max-h-[72vh] max-w-full rounded-lg object-contain"
                    />
                    <iframe v-else :src="previewModalData.url" class="h-[72vh] w-full rounded-lg border-0 bg-white" />
                </div>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>
