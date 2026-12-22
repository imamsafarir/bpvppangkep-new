<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import {
    GraduationCap,
    CreditCard,
    Phone,
    CheckCircle2,
    AlertCircle,
    ArrowRight,
    ShieldCheck,
} from "lucide-vue-next";

const props = defineProps({
    kelasInfo: { type: Object, default: null },
});

const page = usePage();

const form = useForm({
    nik: "",
    hp_suffix: "",
    kelas_id: props.kelasInfo?.id || null,
});

const onNikInput = (e) => {
    form.nik = e.target.value.replace(/\D+/g, "").slice(0, 20);
};

const onSuffixInput = (e) => {
    form.hp_suffix = e.target.value.replace(/\D+/g, "").slice(0, 3);
};

const submit = () => {
    form.post("/pemberdayaan/daftar-ulang/masuk");
};
</script>

<template>
    <Head title="Portal Daftar Ulang Peserta - Bidang Pemberdayaan" />

    <div class="min-h-screen bg-gradient-to-b from-slate-950 via-slate-900 to-slate-950 flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/95 p-7 shadow-2xl text-white">
            <div class="flex flex-col items-center text-center">
                <div class="h-14 w-14 rounded-2xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400 mb-3">
                    <GraduationCap class="h-7 w-7" />
                </div>
                <h1 class="text-xl font-extrabold tracking-tight">
                    Daftar Ulang Peserta Pelatihan
                </h1>
                <p class="mt-1 text-xs text-slate-400">
                    Bidang Pemberdayaan &middot; BPVP Pangkep
                </p>

                <div
                    v-if="kelasInfo"
                    class="mt-3 w-full rounded-xl border border-blue-500/30 bg-blue-500/10 px-3.5 py-2 text-xs text-blue-200"
                >
                    <div class="font-bold text-blue-300">{{ kelasInfo.program_pelatihan }}</div>
                    <div class="text-[11px] text-blue-200/80">
                        {{ kelasInfo.nama_kelas }}
                        <span v-if="kelasInfo.batch"> &middot; {{ kelasInfo.batch }}</span>
                    </div>
                </div>
            </div>

            <!-- Flash Messages -->
            <div
                v-if="page.props.flash?.success"
                class="mt-4 flex items-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-500/15 px-3.5 py-2.5 text-xs text-emerald-300"
            >
                <CheckCircle2 class="h-4 w-4 shrink-0" />
                <span>{{ page.props.flash.success }}</span>
            </div>
            <div
                v-if="page.props.flash?.error"
                class="mt-4 flex items-center gap-2 rounded-xl border border-rose-500/30 bg-rose-500/15 px-3.5 py-2.5 text-xs text-rose-300"
            >
                <AlertCircle class="h-4 w-4 shrink-0" />
                <span>{{ page.props.flash.error }}</span>
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-4">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">
                        NIK Peserta (Sesuai KTP / Pendaftaran)
                    </label>
                    <div class="relative">
                        <CreditCard class="h-4 w-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            :value="form.nik"
                            @input="onNikInput"
                            type="text"
                            inputmode="numeric"
                            required
                            autocomplete="off"
                            placeholder="Masukkan 16 digit NIK Anda"
                            class="w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2.5 pl-10 pr-3 text-sm font-mono text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                    <p v-if="form.errors.nik" class="mt-1 text-xs text-rose-400">
                        {{ form.errors.nik }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">
                        3 Angka Terakhir Nomor HP Terdaftar
                    </label>
                    <div class="relative">
                        <Phone class="h-4 w-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            :value="form.hp_suffix"
                            @input="onSuffixInput"
                            type="text"
                            inputmode="numeric"
                            maxlength="3"
                            required
                            autocomplete="off"
                            placeholder="Contoh: 789"
                            class="w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2.5 pl-10 pr-3 text-center text-lg font-extrabold tracking-[0.35em] font-mono text-white placeholder-slate-500 placeholder:text-xs placeholder:tracking-normal placeholder:font-normal focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">
                        Contoh: jika nomor HP Anda saat mendaftar adalah <code>0812-3456-<strong>789</strong></code>, ketik <code>789</code>.
                    </p>
                    <p v-if="form.errors.hp_suffix" class="mt-1 text-xs text-rose-400">
                        {{ form.errors.hp_suffix }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || form.hp_suffix.length !== 3 || !form.nik"
                    class="w-full mt-2 inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/25 hover:bg-blue-500 disabled:opacity-50 transition-colors"
                >
                    <span>{{ form.processing ? "Memeriksa Data..." : "Masuk & Lengkapi Daftar Ulang" }}</span>
                    <ArrowRight class="h-4 w-4" />
                </button>
            </form>

            <div class="mt-6 border-t border-slate-800 pt-4 flex items-start gap-2 text-[11px] text-slate-400">
                <ShieldCheck class="h-4 w-4 text-emerald-400 shrink-0 mt-0.5" />
                <span>
                    Siapkan foto <strong>KTP</strong>, <strong>Kartu Keluarga (KK)</strong>, <strong>Ijazah Terakhir</strong> (opsional), serta <strong>Buku Rekening</strong> (terlihat jelas Bank, Nama, &amp; Nomor Rekening).
                </span>
            </div>
        </div>
    </div>
</template>
