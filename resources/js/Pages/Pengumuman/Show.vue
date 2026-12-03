
<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    pengumuman: {
        type: Object,
        required: true,
    },
});

const tanggalFormat = computed(() => {
    if (!props.pengumuman.tanggal) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(props.pengumuman.tanggal));
});

const lampiranUrl = computed(() => {
    return props.pengumuman.lampiran
        ? `/storage/${props.pengumuman.lampiran}`
        : null;
});

const namaLampiran = computed(() => {
    return props.pengumuman.lampiran_nama
        || props.pengumuman.lampiran?.split('/').pop()
        || 'Lampiran';
});

const ekstensiLampiran = computed(() => {
    return namaLampiran.value.split('.').pop()?.toUpperCase() || 'FILE';
});
</script>

<template>
    <Head :title="pengumuman.judul" />

    <DashboardLayout>
        <div class="mx-auto max-w-5xl space-y-6">

            <!-- HEADER -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2 text-xs text-slate-400">
                        <Link
                            href="/dashboard"
                            class="transition hover:text-green-700"
                        >
                            Dashboard
                        </Link>

                        <span>/</span>

                        <Link
                            href="/pengumuman"
                            class="transition hover:text-green-700"
                        >
                            Pengumuman
                        </Link>

                        <span>/</span>

                        <span class="text-slate-600">Detail</span>
                    </div>

                    <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
                        Detail Pengumuman
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Informasi lengkap pengumuman kampus.
                    </p>
                </div>

                <Link
                    href="/pengumuman"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    Kembali
                </Link>
            </div>

            <!-- CONTENT -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <!-- CARD HEADER -->
                <div class="border-b border-slate-100 bg-gradient-to-r from-green-50 to-white px-5 py-6 sm:px-8 sm:py-8">
                    <div class="mb-4 flex items-center gap-2">
                        <span class="rounded-full bg-green-100 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-green-700">
                            Pengumuman Resmi
                        </span>

                        <span
                            v-if="pengumuman.status === 1"
                            class="rounded-full bg-green-100 px-3 py-1 text-[10px] font-semibold text-green-700"
                        >
                            Diterbitkan
                        </span>

                        <span
                            v-else
                            class="rounded-full bg-yellow-100 px-3 py-1 text-[10px] font-semibold text-yellow-700"
                        >
                            Draft
                        </span>
                    </div>

                    <h2 class="text-xl font-bold leading-relaxed text-slate-800 sm:text-2xl">
                        {{ pengumuman.judul }}
                    </h2>

                    <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-3 text-xs text-slate-500">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-green-700" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.7">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path d="M16 3v4M8 3v4M3 10h18" />
                            </svg>
                            {{ tanggalFormat }}
                        </div>

                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-green-700" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.7">
                                <circle cx="12" cy="8" r="4" />
                                <path d="M5 21a7 7 0 0 1 14 0" />
                            </svg>
                            {{ pengumuman.oleh || 'Administrator' }}
                        </div>
                    </div>
                </div>

                <!-- BODY -->
                <div class="px-5 py-7 sm:px-8 sm:py-9">
                    <div class="mb-5 flex items-center gap-2">
                        <span class="h-5 w-1 rounded-full bg-green-700"></span>
                        <h3 class="text-sm font-bold text-slate-800">
                            Isi Pengumuman
                        </h3>
                    </div>

                    <div class="whitespace-pre-line break-words text-sm leading-8 text-slate-600">
                        {{ pengumuman.pengumuman }}
                    </div>

                    <!-- ATTACHMENT -->
                    <div
                        v-if="lampiranUrl"
                        class="mt-8 border-t border-slate-100 pt-6"
                    >
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                            <svg class="h-5 w-5 text-green-700" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.7">
                                <path d="m21.4 11.6-8.5 8.5a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5" />
                            </svg>
                            Lampiran
                        </h3>

                        <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-green-100 text-xs font-bold text-green-700">
                                    {{ ekstensiLampiran }}
                                </div>

                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-700">
                                        {{ namaLampiran }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        File lampiran pengumuman
                                    </p>
                                </div>
                            </div>

                            <a
                                :href="lampiranUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#166534] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#14532D]"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M12 3v12m-5-5 5 5 5-5M5 17v4h14v-4" />
                                </svg>
                                Buka / Unduh
                            </a>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                    <p class="text-[11px] text-slate-400">
                        Sistem Informasi Kepegawaian - SISEKAR
                    </p>

                    <Link
                        href="/pengumuman"
                        class="text-xs font-semibold text-green-700 transition hover:text-green-900"
                    >
                        Kembali ke daftar pengumuman
                    </Link>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
