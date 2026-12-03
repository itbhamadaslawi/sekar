
<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

import {
    Plus,
    Search,
    Pencil,
    Trash2,
    X,
    FileText,
    Download,
    CalendarDays,
    CheckCircle2,
    Clock,
    FolderKanban,
    Upload,
    AlertCircle,
    Eye,
} from 'lucide-vue-next';

const props = defineProps({
    programKerja: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    tahunList: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            total: 0,
            berjalan: 0,
            selesai: 0,
        }),
    },
});

const search = ref(props.filters.search || '');
const filterTahun = ref(props.filters.tahun || '');
const filterStatus = ref(props.filters.status || '');

const showModal = ref(false);
const modalMode = ref('create');
const selectedId = ref(null);
const deleteTarget = ref(null);
const showDeleteModal = ref(false);
const detailTarget = ref(null);
const showDetailModal = ref(false);

const toast = ref({
    show: false,
    message: '',
    type: 'success',
});

let searchTimer = null;
let toastTimer = null;

const form = useForm({
    tahun_proker: new Date().getFullYear().toString(),
    nama: '',
    keterangan: '',
    status: 'Berjalan',
    dokumen: null,
});

function showToast(message, type = 'success') {
    toast.value = {
        show: true,
        message,
        type,
    };

    clearTimeout(toastTimer);

    toastTimer = setTimeout(() => {
        toast.value.show = false;
    }, 4000);
}

function closeToast() {
    toast.value.show = false;
    clearTimeout(toastTimer);
}

function applyFilter() {
    router.get('/kepegawaian/program', {
        search: search.value || undefined,
        tahun: filterTahun.value || undefined,
        status: filterStatus.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilter, 400);
});

watch([filterTahun, filterStatus], applyFilter);

function openCreateModal() {
    modalMode.value = 'create';
    selectedId.value = null;

    form.reset();
    form.clearErrors();

    form.tahun_proker = new Date().getFullYear().toString();
    form.status = 'Berjalan';
    form.dokumen = null;

    showModal.value = true;
}

function openEditModal(item) {
    modalMode.value = 'edit';
    selectedId.value = item.id_proker;

    form.clearErrors();

    form.tahun_proker = item.tahun_proker;
    form.nama = item.nama;
    form.keterangan = item.keterangan;
    form.status = item.status;
    form.dokumen = null;

    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    form.clearErrors();
    form.reset();
}

function submitForm() {
    const options = {
        forceFormData: true,
        preserveScroll: true,

        onSuccess: () => {
            closeModal();

            showToast(
                modalMode.value === 'create'
                    ? 'Program kerja berhasil ditambahkan.'
                    : 'Program kerja berhasil diperbarui.'
            );
        },

        onError: () => {
            showToast('Periksa kembali data yang Anda masukkan.', 'error');
        },
    };

    if (modalMode.value === 'create') {
        form.post('/kepegawaian/program', options);
    } else {
        form.transform((data) => ({
            ...data,
            _method: 'PUT',
        })).post(`/kepegawaian/program/${selectedId.value}`, options);
    }
}

function openDeleteModal(item) {
    deleteTarget.value = item;
    showDeleteModal.value = true;
}

function closeDeleteModal() {
    showDeleteModal.value = false;
    deleteTarget.value = null;
}

function deleteProgram() {
    if (!deleteTarget.value) return;

    router.delete(
        `/kepegawaian/program/${deleteTarget.value.id_proker}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                closeDeleteModal();
                showToast('Program kerja berhasil dihapus.');
            },

            onError: () => {
                showToast('Program kerja gagal dihapus.', 'error');
            },
        }
    );
}

function openDetailModal(item) {
    detailTarget.value = item;
    showDetailModal.value = true;
}

function formatDate(date) {
    if (!date) return '-';

    return new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function formatFileName(path) {
    if (!path) return '-';

    return path.split('/').pop();
}

function resetFilter() {
    search.value = '';
    filterTahun.value = '';
    filterStatus.value = '';

    router.get('/kepegawaian/program', {}, {
        preserveState: true,
        preserveScroll: true,
    });
}

onUnmounted(() => {
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
});
</script>

<template>
    <Head title="Program Kerja" />

    <DashboardLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-green-950">
                        Program Kerja
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Kelola data program kerja dan dokumen kegiatan kepegawaian.
                    </p>
                </div>

                <button
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-900"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Program
                </button>
            </div>

            <!-- SUMMARY -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

                <div class="rounded-2xl border border-green-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Total Program
                            </p>
                            <h3 class="mt-2 text-3xl font-bold text-green-950">
                                {{ summary.total }}
                            </h3>
                        </div>

                        <div class="rounded-xl bg-green-100 p-3 text-green-800">
                            <FolderKanban class="h-6 w-6" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">
                        Seluruh program kerja terdaftar
                    </p>
                </div>

                <div class="rounded-2xl border border-yellow-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Program Berjalan
                            </p>
                            <h3 class="mt-2 text-3xl font-bold text-yellow-600">
                                {{ summary.berjalan }}
                            </h3>
                        </div>

                        <div class="rounded-xl bg-yellow-100 p-3 text-yellow-700">
                            <Clock class="h-6 w-6" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">
                        Program yang masih berlangsung
                    </p>
                </div>

                <div class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Program Selesai
                            </p>
                            <h3 class="mt-2 text-3xl font-bold text-blue-700">
                                {{ summary.selesai }}
                            </h3>
                        </div>

                        <div class="rounded-xl bg-blue-100 p-3 text-blue-700">
                            <CheckCircle2 class="h-6 w-6" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">
                        Program yang telah diselesaikan
                    </p>
                </div>

            </div>

            <!-- TABLE CARD -->
            <div class="overflow-hidden rounded-2xl border border-green-100 bg-white shadow-sm">

                <!-- FILTER -->
                <div class="border-b border-gray-100 p-5">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">

                        <div>
                            <h2 class="font-semibold text-green-950">
                                Daftar Program Kerja
                            </h2>
                            <p class="mt-1 text-xs text-gray-400">
                                Data program kerja yang telah dicatat.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row">

                            <div class="relative">
                                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Cari program kerja..."
                                    class="w-full rounded-xl border border-gray-200 py-2.5 pl-10 pr-4 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100 sm:w-64"
                                />
                            </div>

                            <select
                                v-model="filterTahun"
                                class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            >
                                <option value="">Semua Tahun</option>
                                <option
                                    v-for="tahun in tahunList"
                                    :key="tahun"
                                    :value="tahun"
                                >
                                    {{ tahun }}
                                </option>
                            </select>

                            <select
                                v-model="filterStatus"
                                class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            >
                                <option value="">Semua Status</option>
                                <option value="Berjalan">Berjalan</option>
                                <option value="Selesai">Selesai</option>
                            </select>

                            <button
                                @click="resetFilter"
                                class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-600 transition hover:bg-gray-50"
                            >
                                Reset
                            </button>

                        </div>
                    </div>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-sm">

                        <thead class="bg-green-50 text-xs uppercase text-green-900">
                            <tr>
                                <th class="px-5 py-4 font-semibold">No.</th>
                                <th class="px-5 py-4 font-semibold">Program Kerja</th>
                                <th class="px-5 py-4 font-semibold">Tahun</th>
                                <th class="px-5 py-4 font-semibold">Status</th>
                                <th class="px-5 py-4 font-semibold">Dokumen</th>
                                <th class="px-5 py-4 text-center font-semibold">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">

                            <tr
                                v-for="(item, index) in programKerja.data"
                                :key="item.id_proker"
                                class="transition hover:bg-green-50/40"
                            >
                                <td class="px-5 py-4 text-gray-500">
                                    {{ programKerja.from + index }}
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-gray-800">
                                        {{ item.nama }}
                                    </p>
                                    <p class="mt-1 max-w-sm truncate text-xs text-gray-400">
                                        {{ item.keterangan }}
                                    </p>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700">
                                        <CalendarDays class="h-3.5 w-3.5" />
                                        {{ item.tahun_proker }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <span
                                        v-if="item.status === 'Berjalan'"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-yellow-100 px-3 py-1.5 text-xs font-semibold text-yellow-800"
                                    >
                                        <Clock class="h-3.5 w-3.5" />
                                        Berjalan
                                    </span>

                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-800"
                                    >
                                        <CheckCircle2 class="h-3.5 w-3.5" />
                                        Selesai
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <a
                                        v-if="item.dokumen"
                                        :href="`/kepegawaian/program/${item.id_proker}/download`"
                                        class="inline-flex items-center gap-2 text-xs font-medium text-green-700 hover:text-green-900"
                                    >
                                        <FileText class="h-4 w-4" />
                                        Unduh
                                        <Download class="h-3.5 w-3.5" />
                                    </a>

                                    <span v-else class="text-xs text-gray-400">
                                        Tidak ada
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1">

                                        <button
                                            @click="openDetailModal(item)"
                                            title="Detail"
                                            class="rounded-lg p-2 text-blue-600 transition hover:bg-blue-50"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>

                                        <button
                                            @click="openEditModal(item)"
                                            title="Edit"
                                            class="rounded-lg p-2 text-yellow-600 transition hover:bg-yellow-50"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            @click="openDeleteModal(item)"
                                            title="Hapus"
                                            class="rounded-lg p-2 text-red-600 transition hover:bg-red-50"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>

                                    </div>
                                </td>
                            </tr>

                            <tr v-if="programKerja.data.length === 0">
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="rounded-2xl bg-gray-100 p-4 text-gray-400">
                                            <FolderKanban class="h-8 w-8" />
                                        </div>
                                        <p class="mt-3 font-semibold text-gray-700">
                                            Data program kerja belum tersedia
                                        </p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            Silakan tambah program kerja atau ubah filter pencarian.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div
                    v-if="programKerja.links && programKerja.links.length > 3"
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row"
                >
                    <p class="text-xs text-gray-500">
                        Menampilkan {{ programKerja.from || 0 }}
                        sampai {{ programKerja.to || 0 }}
                        dari {{ programKerja.total }} data
                    </p>

                    <div class="flex flex-wrap items-center gap-1">
                        <template
                            v-for="(link, index) in programKerja.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg px-3 py-2 text-xs font-medium transition"
                                :class="link.active
                                    ? 'bg-green-800 text-white'
                                    : 'text-gray-600 hover:bg-green-50 hover:text-green-800'"
                                v-html="link.label"
                            />

                            <span
                                v-else
                                class="rounded-lg px-3 py-2 text-xs text-gray-300"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>

            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4"
            @click.self="closeModal"
        >
            <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
                    <div>
                        <h3 class="text-lg font-bold text-green-950">
                            {{ modalMode === 'create' ? 'Tambah Program Kerja' : 'Edit Program Kerja' }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-400">
                            Lengkapi informasi program kerja berikut.
                        </p>
                    </div>

                    <button
                        @click="closeModal"
                        class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-5 p-6">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Tahun Program <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.tahun_proker"
                                type="text"
                                maxlength="20"
                                placeholder="Contoh: 2026"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-500': form.errors.tahun_proker }"
                            />
                            <p v-if="form.errors.tahun_proker" class="mt-1 text-xs text-red-500">
                                {{ form.errors.tahun_proker }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Status <span class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="form.status"
                                class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            >
                                <option value="Berjalan">Berjalan</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                            <p v-if="form.errors.status" class="mt-1 text-xs text-red-500">
                                {{ form.errors.status }}
                            </p>
                        </div>

                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">
                            Nama Program Kerja <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nama"
                            type="text"
                            maxlength="100"
                            placeholder="Masukkan nama program kerja"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            :class="{ 'border-red-500': form.errors.nama }"
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-red-500">
                            {{ form.errors.nama }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">
                            Keterangan <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            v-model="form.keterangan"
                            rows="4"
                            placeholder="Tuliskan keterangan program kerja..."
                            class="w-full resize-y rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            :class="{ 'border-red-500': form.errors.keterangan }"
                        ></textarea>
                        <p v-if="form.errors.keterangan" class="mt-1 text-xs text-red-500">
                            {{ form.errors.keterangan }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">
                            Dokumen Pendukung
                        </label>

                        <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-green-200 bg-green-50/50 px-4 py-6 transition hover:border-green-400 hover:bg-green-50">
                            <Upload class="mb-2 h-7 w-7 text-green-700" />

                            <span class="text-sm font-semibold text-green-900">
                                {{ form.dokumen ? form.dokumen.name : 'Pilih dokumen untuk diunggah' }}
                            </span>

                            <span class="mt-1 text-xs text-gray-500">
                                PDF, DOC, DOCX, XLS, XLSX · Maksimal 10 MB
                            </span>

                            <input
                                type="file"
                                class="hidden"
                                accept=".pdf,.doc,.docx,.xls,.xlsx"
                                @change="form.dokumen = $event.target.files[0] || null"
                            />
                        </label>

                        <p v-if="form.errors.dokumen" class="mt-1 text-xs text-red-500">
                            {{ form.errors.dokumen }}
                        </p>

                        <p
                            v-if="modalMode === 'edit' && !form.dokumen"
                            class="mt-2 text-xs text-gray-500"
                        >
                            Dokumen lama akan tetap digunakan jika tidak memilih dokumen baru.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-6 py-3 text-sm font-semibold text-white transition hover:bg-green-900 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span v-if="form.processing">Menyimpan...</span>
                            <span v-else>
                                {{ modalMode === 'create' ? 'Simpan Program' : 'Simpan Perubahan' }}
                            </span>
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- MODAL DETAIL -->
        <div
            v-if="showDetailModal && detailTarget"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4"
            @click.self="showDetailModal = false"
        >
            <div class="my-auto w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
                    <div>
                        <h3 class="text-lg font-bold text-green-950">
                            Detail Program Kerja
                        </h3>
                        <p class="mt-1 text-xs text-gray-400">
                            Informasi lengkap program kerja.
                        </p>
                    </div>

                    <button
                        @click="showDetailModal = false"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-5 p-6">

                    <div>
                        <p class="text-xs font-medium text-gray-400">Nama Program</p>
                        <p class="mt-1 font-semibold text-gray-800">
                            {{ detailTarget.nama }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs font-medium text-gray-400">Tahun Program</p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ detailTarget.tahun_proker }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-gray-400">Status</p>
                            <span
                                class="mt-1 inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                :class="detailTarget.status === 'Berjalan'
                                    ? 'bg-yellow-100 text-yellow-800'
                                    : 'bg-green-100 text-green-800'"
                            >
                                {{ detailTarget.status }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-400">Keterangan</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-700">
                            {{ detailTarget.keterangan }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-400">Dokumen</p>

                        <a
                            v-if="detailTarget.dokumen"
                            :href="`/kepegawaian/program/${detailTarget.id_proker}/download`"
                            class="mt-2 inline-flex items-center gap-2 rounded-xl border border-green-100 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 hover:bg-green-100"
                        >
                            <FileText class="h-4 w-4" />
                            {{ formatFileName(detailTarget.dokumen) }}
                            <Download class="h-4 w-4" />
                        </a>

                        <p v-else class="mt-1 text-sm text-gray-400">
                            Tidak ada dokumen.
                        </p>
                    </div>

                    <div class="border-t border-gray-100 pt-4 text-xs text-gray-400">
                        Dibuat: {{ formatDate(detailTarget.created_at) }}
                    </div>

                </div>

                <div class="flex justify-end border-t border-gray-100 px-6 py-4">
                    <button
                        @click="showDetailModal = false"
                        class="rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-900"
                    >
                        Tutup
                    </button>
                </div>

            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS -->
        <div
            v-if="showDeleteModal && deleteTarget"
            class="fixed inset-0 z-[110] flex items-center justify-center bg-black/50 p-4"
            @click.self="closeDeleteModal"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <AlertCircle class="h-7 w-7" />
                </div>

                <div class="mt-4 text-center">
                    <h3 class="text-lg font-bold text-gray-900">
                        Hapus Program Kerja?
                    </h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Apakah Anda yakin ingin menghapus program
                        <span class="font-semibold text-gray-800">
                            "{{ deleteTarget.nama }}"
                        </span>?
                        Data dan dokumen terkait akan dihapus permanen.
                    </p>
                </div>

                <div class="mt-6 flex gap-3">
                    <button
                        @click="closeDeleteModal"
                        class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold text-gray-600 hover:bg-gray-50"
                    >
                        Batal
                    </button>

                    <button
                        @click="deleteProgram"
                        class="flex-1 rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white hover:bg-red-700"
                    >
                        Ya, Hapus
                    </button>
                </div>

            </div>
        </div>

        <!-- TOAST NOTIFICATION -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-3 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-3 opacity-0"
        >
            <div
                v-if="toast.show"
                class="fixed bottom-5 right-5 z-[200] flex w-[calc(100%-40px)] max-w-sm items-start gap-3 rounded-xl border bg-white p-4 shadow-xl"
                :class="toast.type === 'success' ? 'border-green-200' : 'border-red-200'"
            >
                <CheckCircle2
                    v-if="toast.type === 'success'"
                    class="mt-0.5 h-5 w-5 shrink-0 text-green-600"
                />

                <AlertCircle
                    v-else
                    class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                />

                <div class="min-w-0 flex-1">
                    <p
                        class="text-sm font-semibold"
                        :class="toast.type === 'success' ? 'text-green-800' : 'text-red-800'"
                    >
                        {{ toast.type === 'success' ? 'Berhasil' : 'Terjadi Kesalahan' }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ toast.message }}
                    </p>
                </div>

                <button
                    @click="closeToast"
                    class="text-gray-400 hover:text-gray-700"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </Transition>

    </DashboardLayout>
</template>
