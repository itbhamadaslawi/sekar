<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

import {
    Plus, Search, FileText, Download, Pencil, Trash2,
    X, CalendarDays, Eye, Upload, RefreshCw
} from 'lucide-vue-next';

const props = defineProps({
    dokumen: Object,
    filters: Object,
    tahunList: Array,
    summary: Object,
});

const search = ref(props.filters?.search || '');
const tahun = ref(props.filters?.tahun || '');
const modalOpen = ref(false);
const deleteModalOpen = ref(false);
const detailModalOpen = ref(false);
const selectedDokumen = ref(null);
const editing = ref(false);
const toast = ref({ show: false, message: '', type: 'success' });
const fileInput = ref(null);

let searchTimer = null;
let toastTimer = null;

const form = useForm({
    nama_dokumen: '',
    tahun_dokumen: new Date().getFullYear().toString(),
    dokumen: null,
});

function showToast(message, type = 'success') {
    clearTimeout(toastTimer);
    toast.value = { show: true, message, type };

    toastTimer = setTimeout(() => {
        toast.value.show = false;
    }, 3000);
}

function fetchData() {
    router.get('/kepegawaian/dokumen', {
        search: search.value,
        tahun: tahun.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(fetchData, 400);
});

watch(tahun, fetchData);

function resetFilter() {
    search.value = '';
    tahun.value = '';
}

function openCreate() {
    editing.value = false;
    selectedDokumen.value = null;

    form.reset();
    form.clearErrors();
    form.nama_dokumen = '';
    form.tahun_dokumen = new Date().getFullYear().toString();
    form.dokumen = null;

    modalOpen.value = true;
}

function openEdit(item) {
    editing.value = true;
    selectedDokumen.value = item;

    form.clearErrors();
    form.nama_dokumen = item.nama_dokumen;
    form.tahun_dokumen = item.tahun_dokumen;
    form.dokumen = null;

    modalOpen.value = true;
}

function closeModal() {
    modalOpen.value = false;
    form.clearErrors();
}

function handleFile(event) {
    form.dokumen = event.target.files[0] || null;
}

function submitForm() {
    if (editing.value && selectedDokumen.value) {
        form.transform(data => ({
            ...data,
            _method: 'PUT',
        })).post(`/kepegawaian/dokumen/${selectedDokumen.value.id_dokumen}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                showToast('Dokumen berhasil diperbarui.');
            },
        });
    } else {
        form.post('/kepegawaian/dokumen', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                showToast('Dokumen berhasil ditambahkan.');
            },
        });
    }
}

function openDetail(item) {
    selectedDokumen.value = item;
    detailModalOpen.value = true;
}

function confirmDelete(item) {
    selectedDokumen.value = item;
    deleteModalOpen.value = true;
}

function deleteDokumen() {
    if (!selectedDokumen.value) return;

    router.delete(
        `/kepegawaian/dokumen/${selectedDokumen.value.id_dokumen}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteModalOpen.value = false;
                selectedDokumen.value = null;
                showToast('Dokumen berhasil dihapus.');
            },
        }
    );
}

function downloadUrl(item) {
    return `/kepegawaian/dokumen/${item.id_dokumen}/download`;
}

function formatTanggal(value) {
    if (!value) return '-';

    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function goToPage(url) {
    if (!url) return;

    router.visit(url, {
        preserveScroll: true,
        preserveState: true,
    });
}

onUnmounted(() => {
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
});
</script>

<template>
    <Head title="Dokumen Kepegawaian" />

    <DashboardLayout>
        <div class="space-y-6">

            <!-- Header -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                        Dokumen Kepegawaian
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Pengelolaan arsip dan dokumen kepegawaian.
                    </p>
                </div>

                <button
                    @click="openCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-900"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Dokumen
                </button>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-4">
                        <div class="rounded-lg bg-green-100 p-3 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                            <FileText class="h-6 w-6" />
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total Dokumen</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white">
                                {{ summary?.total ?? 0 }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-4">
                        <div class="rounded-lg bg-yellow-100 p-3 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">
                            <CalendarDays class="h-6 w-6" />
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Dokumen Tahun {{ new Date().getFullYear() }}
                            </p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white">
                                {{ summary?.tahunIni ?? 0 }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">

                <!-- Filter -->
                <div class="flex flex-col gap-3 border-b border-gray-200 p-4 dark:border-gray-700 md:flex-row md:items-center">
                    <div class="relative flex-1">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama dokumen..."
                            class="w-full rounded-lg border border-gray-300 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-green-700 focus:ring-1 focus:ring-green-700 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                    </div>

                    <select
                        v-model="tahun"
                        class="rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none focus:border-green-700 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    >
                        <option value="">Semua Tahun</option>
                        <option v-for="item in tahunList" :key="item" :value="item">
                            {{ item }}
                        </option>
                    </select>

                    <button
                        @click="resetFilter"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        <RefreshCw class="h-4 w-4" />
                        Reset
                    </button>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-5 py-4">No</th>
                                <th class="px-5 py-4">Nama Dokumen</th>
                                <th class="px-5 py-4">Tahun</th>
                                <th class="px-5 py-4">Tanggal Upload</th>
                                <th class="px-5 py-4">File</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr
                                v-for="(item, index) in dokumen.data"
                                :key="item.id_dokumen"
                                class="transition hover:bg-gray-50 dark:hover:bg-gray-700/40"
                            >
                                <td class="whitespace-nowrap px-5 py-4 text-gray-500">
                                    {{ dokumen.from + index }}
                                </td>

                                <td class="min-w-[220px] px-5 py-4">
                                    <div class="font-semibold text-gray-800 dark:text-white">
                                        {{ item.nama_dokumen }}
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300">
                                        {{ item.tahun_dokumen }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-gray-500 dark:text-gray-400">
                                    {{ formatTanggal(item.created_at) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <button
                                        @click="openDetail(item)"
                                        class="inline-flex items-center gap-1.5 text-green-700 hover:text-green-900 dark:text-green-400"
                                    >
                                        <FileText class="h-4 w-4" />
                                        Lihat file
                                    </button>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-center gap-1">
                                        <button
                                            @click="openDetail(item)"
                                            title="Detail"
                                            class="rounded-lg p-2 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>

                                        <button
                                            @click="openEdit(item)"
                                            title="Edit"
                                            class="rounded-lg p-2 text-yellow-600 hover:bg-yellow-50 dark:hover:bg-yellow-900/20"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            @click="confirmDelete(item)"
                                            title="Hapus"
                                            class="rounded-lg p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!dokumen.data?.length">
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <FileText class="mx-auto mb-3 h-10 w-10 text-gray-300" />
                                    <p class="font-medium text-gray-500">
                                        Belum ada dokumen kepegawaian.
                                    </p>
                                    <p class="mt-1 text-xs text-gray-400">
                                        Silakan tambahkan dokumen baru.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan {{ dokumen.from ?? 0 }} - {{ dokumen.to ?? 0 }}
                        dari {{ dokumen.total }} dokumen
                    </p>

                    <div class="flex flex-wrap gap-1">
                        <button
                            v-for="(link, index) in dokumen.links"
                            :key="index"
                            @click="goToPage(link.url)"
                            :disabled="!link.url"
                            v-html="link.label"
                            class="rounded-lg border px-3 py-1.5 text-xs transition"
                            :class="link.active
                                ? 'border-green-800 bg-green-800 text-white'
                                : 'border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-40 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700'"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Create / Edit -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4"
            @click.self="closeModal"
        >
            <div class="w-full max-w-lg rounded-xl bg-white shadow-xl dark:bg-gray-800">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                    <h2 class="text-lg font-bold text-gray-800 dark:text-white">
                        {{ editing ? 'Edit Dokumen' : 'Tambah Dokumen' }}
                    </h2>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-700">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4 p-6">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Nama Dokumen <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nama_dokumen"
                            type="text"
                            maxlength="100"
                            placeholder="Masukkan nama dokumen"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none focus:border-green-700 focus:ring-1 focus:ring-green-700 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                        <p v-if="form.errors.nama_dokumen" class="mt-1 text-xs text-red-500">
                            {{ form.errors.nama_dokumen }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Tahun Dokumen <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.tahun_dokumen"
                            type="text"
                            maxlength="4"
                            inputmode="numeric"
                            placeholder="Contoh: 2026"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none focus:border-green-700 focus:ring-1 focus:ring-green-700 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                        <p v-if="form.errors.tahun_dokumen" class="mt-1 text-xs text-red-500">
                            {{ form.errors.tahun_dokumen }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            File Dokumen
                            <span v-if="!editing" class="text-red-500">*</span>
                        </label>

                        <label class="flex cursor-pointer flex-col items-center rounded-lg border-2 border-dashed border-gray-300 p-6 text-center hover:border-green-600 dark:border-gray-600">
                            <Upload class="mb-2 h-7 w-7 text-gray-400" />
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-300">
                                {{ form.dokumen?.name || 'Pilih file dokumen' }}
                            </span>
                            <span class="mt-1 text-xs text-gray-400">
                                PDF, Word, Excel, JPG, PNG. Maksimal 10 MB.
                            </span>
                            <input
                                ref="fileInput"
                                type="file"
                                class="hidden"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                                @change="handleFile"
                            />
                        </label>

                        <p v-if="editing" class="mt-1 text-xs text-gray-400">
                            Kosongkan jika tidak ingin mengganti file.
                        </p>
                        <p v-if="form.errors.dokumen" class="mt-1 text-xs text-red-500">
                            {{ form.errors.dokumen }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-700">
                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-green-800 px-5 py-2 text-sm font-semibold text-white hover:bg-green-900 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Detail -->
        <div
            v-if="detailModalOpen && selectedDokumen"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4"
            @click.self="detailModalOpen = false"
        >
            <div class="w-full max-w-md rounded-xl bg-white shadow-xl dark:bg-gray-800">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                    <h2 class="font-bold text-gray-800 dark:text-white">
                        Detail Dokumen
                    </h2>
                    <button @click="detailModalOpen = false" class="text-gray-400 hover:text-gray-700">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <div>
                        <p class="text-xs text-gray-500">Nama Dokumen</p>
                        <p class="mt-1 font-semibold text-gray-800 dark:text-white">
                            {{ selectedDokumen.nama_dokumen }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Tahun Dokumen</p>
                        <p class="mt-1 font-semibold text-gray-800 dark:text-white">
                            {{ selectedDokumen.tahun_dokumen }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Tanggal Upload</p>
                        <p class="mt-1 text-sm text-gray-800 dark:text-white">
                            {{ formatTanggal(selectedDokumen.created_at) }}
                        </p>
                    </div>

                    <a
                        :href="downloadUrl(selectedDokumen)"
                        class="flex items-center justify-center gap-2 rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900"
                    >
                        <Download class="h-4 w-4" />
                        Download Dokumen
                    </a>
                </div>
            </div>
        </div>

        <!-- Modal Hapus -->
        <div
            v-if="deleteModalOpen"
            class="fixed inset-0 z-[110] flex items-center justify-center bg-black/50 p-4"
            @click.self="deleteModalOpen = false"
        >
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <Trash2 class="h-6 w-6" />
                </div>

                <h2 class="text-center text-lg font-bold text-gray-800 dark:text-white">
                    Hapus Dokumen?
                </h2>

                <p class="mt-2 text-center text-sm text-gray-500 dark:text-gray-400">
                    Dokumen
                    <strong>{{ selectedDokumen?.nama_dokumen }}</strong>
                    akan dihapus secara permanen.
                </p>

                <div class="mt-6 flex justify-center gap-2">
                    <button
                        @click="deleteModalOpen = false"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-600 dark:border-gray-600 dark:text-gray-300"
                    >
                        Batal
                    </button>
                    <button
                        @click="deleteDokumen"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast -->
        <Transition
            enter-active-class="transition duration-300"
            enter-from-class="translate-y-3 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200"
            leave-to-class="translate-y-3 opacity-0"
        >
            <div
                v-if="toast.show"
                class="fixed bottom-5 right-5 z-[200] flex items-center gap-3 rounded-lg px-5 py-3 text-sm font-medium text-white shadow-lg"
                :class="toast.type === 'success' ? 'bg-green-700' : 'bg-red-600'"
            >
                <span>{{ toast.message }}</span>
                <button @click="toast.show = false">
                    <X class="h-4 w-4" />
                </button>
            </div>
        </Transition>
    </DashboardLayout>
</template>
