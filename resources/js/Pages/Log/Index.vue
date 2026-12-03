
<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    logs: Object,
    summary: Object,
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref(props.filters?.search ?? '');
const event = ref(props.filters?.event ?? '');
const tanggalMulai = ref(props.filters?.tanggal_mulai ?? '');
const tanggalAkhir = ref(props.filters?.tanggal_akhir ?? '');

const loading = ref(false);
let searchTimer = null;

const formatNumber = (value) =>
    new Intl.NumberFormat('id-ID').format(value ?? 0);

const formatDate = (value) => {
    if (!value) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const formatModel = (value) => {
    if (!value) return '-';

    return value.split('\\').pop();
};

const eventLabel = (value) => {
    const labels = {
        created: 'Data Ditambahkan',
        updated: 'Data Diperbarui',
        deleted: 'Data Dihapus',
    };

    return labels[value] ?? value;
};

const eventClass = (value) => {
    const classes = {
        created: 'bg-green-50 text-green-700 ring-green-200',
        updated: 'bg-amber-50 text-amber-700 ring-amber-200',
        deleted: 'bg-red-50 text-red-700 ring-red-200',
    };

    return classes[value] ?? 'bg-slate-50 text-slate-600 ring-slate-200';
};

const applyFilter = () => {
    loading.value = true;

    router.get('/log', {
        search: search.value || undefined,
        event: event.value || undefined,
        tanggal_mulai: tanggalMulai.value || undefined,
        tanggal_akhir: tanggalAkhir.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => loading.value = false,
    });
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilter, 400);
});

const resetFilter = () => {
    search.value = '';
    event.value = '';
    tanggalMulai.value = '';
    tanggalAkhir.value = '';
    applyFilter();
};

const showDetail = ref(null);

const toggleDetail = (id) => {
    showDetail.value = showDetail.value === id ? null : id;
};

onUnmounted(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Log Sistem" />

    <DashboardLayout>
        <div class="space-y-6">

            <!-- PAGE HEADER -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-400">
                        <span>Pengaturan</span>
                        <span>/</span>
                        <span class="text-green-600">Log Sistem</span>
                    </div>

                    <h1 class="mt-2 text-2xl font-bold text-slate-800">
                        Log Sistem
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Riwayat aktivitas dan perubahan data dalam sistem.
                    </p>
                </div>
            </div>

            <!-- SUMMARY -->
            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 relative overflow-hidden rounded-2xl border border-green-100 bg-white p-5 shadow-sm">
                    <div class="relative z-10 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Total Aktivitas Sistem
                            </p>

                            <h3 class="mt-2 text-3xl font-bold text-slate-800">
                                {{ formatNumber(summary.total) }}
                            </h3>

                            <p class="mt-1 text-xs text-slate-400">
                                Seluruh aktivitas yang tercatat dalam sistem
                            </p>
                        </div>

                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-green-50 text-green-600">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-7 w-7" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.8">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="absolute -right-8 -bottom-10 h-32 w-32 rounded-full bg-green-50 opacity-70"></div>
                </div>
            </div>

            <!-- TABLE CARD -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <!-- FILTER HEADER -->
                <div class="border-b border-slate-100 p-5">
                    <div class="flex flex-col gap-4">
                        <div>
                            <h2 class="font-semibold text-slate-800">
                                Riwayat Aktivitas
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Daftar aktivitas pengguna yang tercatat.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <div class="lg:col-span-2">
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Cari aktivitas, model, atau IP..."
                                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100"
                                />
                            </div>

                            <select
                                v-model="event"
                                @change="applyFilter"
                                class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-green-500">
                                <option value="">Semua Aktivitas</option>
                                <option value="created">Data Ditambahkan</option>
                                <option value="updated">Data Diperbarui</option>
                                <option value="deleted">Data Dihapus</option>
                            </select>

                            <input
                                v-model="tanggalMulai"
                                type="date"
                                @change="applyFilter"
                                class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-green-500"
                            />

                            <div class="flex gap-2">
                                <input
                                    v-model="tanggalAkhir"
                                    type="date"
                                    @change="applyFilter"
                                    class="min-w-0 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-green-500"
                                />

                                <button
                                    @click="resetFilter"
                                    type="button"
                                    title="Reset filter"
                                    class="rounded-xl border border-slate-200 px-3 text-slate-500 transition hover:bg-slate-50">
                                    ↻
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Waktu</th>
                                <th class="px-5 py-4 font-semibold">Pengguna</th>
                                <th class="px-5 py-4 font-semibold">Aktivitas</th>
                                <th class="px-5 py-4 font-semibold">Data</th>
                                <th class="px-5 py-4 font-semibold">IP Address</th>
                                <th class="px-5 py-4 text-center font-semibold">Detail</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="loading">
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                    Memuat data...
                                </td>
                            </tr>

                            <tr v-else-if="!logs.data?.length">
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg xmlns="http://www.w3.org/2000/svg"
                                            class="h-6 w-6" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.7"
                                                d="M9 5h6m-6 4h6m-6 4h6m-8 7h10a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z" />
                                        </svg>
                                    </div>
                                    <p class="mt-3 font-medium text-slate-700">
                                        Belum ada aktivitas
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Data aktivitas akan muncul di sini.
                                    </p>
                                </td>
                            </tr>

                            <template v-else>
                                <template v-for="log in logs.data" :key="log.id">
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                            {{ formatDate(log.created_at) }}
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="font-medium text-slate-800">
                                                {{ log.causer?.name ?? 'Sistem' }}
                                            </div>
                                            
                                        </td>

                                        <td class="px-5 py-4">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                                :class="eventClass(log.event)">
                                                {{ eventLabel(log.event) }}
                                            </span>
                                            <p class="mt-1.5 text-xs text-slate-500">
                                                {{ log.description }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4">
                                            <p class="font-medium text-slate-700">
                                                {{ formatModel(log.subject_type) }}
                                            </p>
                                            
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                            {{ log.ip_address ?? '-' }}
                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            <button
                                                @click="toggleDetail(log.id)"
                                                class="rounded-lg border border-green-100 px-3 py-1.5 text-xs font-semibold text-green-700 transition hover:bg-green-50">
                                                {{ showDetail === log.id ? 'Tutup' : 'Lihat' }}
                                            </button>
                                        </td>
                                    </tr>

                                    <tr v-if="showDetail === log.id" class="bg-slate-50">
                                        <td colspan="6" class="px-5 py-5">
                                            <div class="grid gap-4 md:grid-cols-2">
                                                <div>
                                                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                                                        Detail Perubahan
                                                    </h4>

                                                    <pre class="max-h-72 overflow-auto rounded-xl bg-slate-900 p-4 text-xs leading-relaxed text-green-300">{{ JSON.stringify(log.properties ?? {}, null, 2) }}</pre>
                                                </div>

                                                <div class="space-y-3">
                                                    <div>
                                                        <p class="text-xs font-semibold text-slate-500">URL</p>
                                                        <p class="mt-1 break-all text-sm text-slate-700">
                                                            {{ log.url ?? '-' }}
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <p class="text-xs font-semibold text-slate-500">Browser / User Agent</p>
                                                        <p class="mt-1 break-all text-xs text-slate-600">
                                                            {{ log.user_agent ?? '-' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-700">{{ logs.from ?? 0 }}</span>
                        sampai
                        <span class="font-semibold text-slate-700">{{ logs.to ?? 0 }}</span>
                        dari
                        <span class="font-semibold text-slate-700">{{ formatNumber(logs.total) }}</span>
                        aktivitas
                    </p>

                    <div class="flex flex-wrap items-center gap-1">
                        <template v-for="(link, index) in logs.links" :key="index">
                            <button
                                v-if="link.url"
                                @click="router.visit(link.url, {
                                    preserveScroll: true,
                                    preserveState: true
                                })"
                                v-html="link.label"
                                :disabled="loading"
                                class="min-w-9 rounded-lg border px-3 py-2 text-xs transition"
                                :class="link.active
                                    ? 'border-green-600 bg-green-600 text-white'
                                    : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            />

                            <span
                                v-else
                                v-html="link.label"
                                class="min-w-9 rounded-lg border border-slate-100 px-3 py-2 text-center text-xs text-slate-300"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
