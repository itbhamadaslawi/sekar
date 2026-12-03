
<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

import {
    Plus,
    Search,
    Eye,
    Pencil,
    Trash2,
    X,
    Megaphone,
    FileText,
    Paperclip,
    CalendarDays,
    RefreshCw,
    CheckCircle2,
    AlertCircle,
} from 'lucide-vue-next';

const props = defineProps({
    pengumuman: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    summary: {
        type: Object,
        default: () => ({
            total: 0,
            draft: 0,
            terbit: 0,
        }),
    },
});

const page = usePage();

const permissions = page.props.auth?.permissions ?? [];
const can = (permission) => permissions.includes(permission);

const search = ref(props.filters?.search ?? '');
const modalOpen = ref(false);
const editMode = ref(false);
const selectedId = ref(null);
const fileInput = ref(null);

const deleteModalOpen = ref(false);
const itemToDelete = ref(null);
const deleteProcessing = ref(false);

// ========================================
// TOAST NOTIFICATION
// ========================================

const toast = ref({
    show: false,
    type: 'success',
    message: '',
});

let toastTimer = null;

const showToast = (message, type = 'success') => {
    clearTimeout(toastTimer);

    toast.value = {
        show: true,
        type,
        message,
    };

    toastTimer = setTimeout(() => {
        closeToast();
    }, 4000);
};

const closeToast = () => {
    clearTimeout(toastTimer);
    toast.value.show = false;
};

onUnmounted(() => {
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
});

// ========================================
// FORM
// ========================================

const form = useForm({
    tanggal: '',
    judul: '',
    pengumuman: '',
    lampiran: null,
    hapus_lampiran: false,
    status: 0,
});

// ========================================
// FORMAT TANGGAL
// ========================================

const formatTanggal = (value) => {
    if (!value) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date(value));
};

const formatTanggalInput = (value) => {
    if (!value) return '';
    return String(value).substring(0, 10);
};

// ========================================
// TAMBAH DATA
// ========================================

const openCreate = () => {
    editMode.value = false;
    selectedId.value = null;

    form.reset();
    form.clearErrors();

    form.tanggal = new Date().toISOString().substring(0, 10);
    form.status = 0;
    form.lampiran = null;
    form.hapus_lampiran = false;

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    modalOpen.value = true;
};

// ========================================
// EDIT DATA
// ========================================

const openEdit = (item) => {
    editMode.value = true;
    selectedId.value = item.id;

    form.clearErrors();

    form.tanggal = formatTanggalInput(item.tanggal);
    form.judul = item.judul ?? '';
    form.pengumuman = item.pengumuman ?? '';
    form.lampiran = null;
    form.hapus_lampiran = false;
    form.status = Number(item.status);

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    modalOpen.value = true;
};

// ========================================
// TUTUP MODAL
// ========================================

const closeModal = () => {
    if (form.processing) return;

    modalOpen.value = false;

    form.transform((data) => data);
    form.reset();
    form.clearErrors();

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

// ========================================
// PILIH LAMPIRAN
// ========================================

const pilihLampiran = (event) => {
    form.lampiran = event.target.files?.[0] ?? null;
};

// ========================================
// SIMPAN DATA
// ========================================

const simpan = () => {
    if (form.processing) return;

    const isEdit = editMode.value;
    const url = isEdit
        ? `/pengumuman/${selectedId.value}`
        : '/pengumuman';

    const options = {
        forceFormData: true,
        preserveScroll: true,

        onSuccess: () => {
            modalOpen.value = false;

            showToast(
                isEdit
                    ? 'Pengumuman berhasil diperbarui.'
                    : 'Pengumuman berhasil ditambahkan.',
                'success'
            );

            form.transform((data) => data);
            form.reset();
            form.clearErrors();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },

        onError: (errors) => {
            const firstError = Object.values(errors)[0];

            showToast(
                firstError || 'Terjadi kesalahan. Periksa kembali data Anda.',
                'error'
            );
        },

        onFinish: () => {
            form.transform((data) => data);
        },
    };

    if (isEdit) {
        form
            .transform((data) => ({
                ...data,
                _method: 'put',
            }))
            .post(url, options);
    } else {
        form
            .transform((data) => data)
            .post(url, options);
    }
};

// ========================================
// MODAL KONFIRMASI HAPUS
// ========================================

const hapus = (item) => {
    itemToDelete.value = item;
    deleteModalOpen.value = true;
};

const batalHapus = () => {
    if (deleteProcessing.value) return;

    deleteModalOpen.value = false;
    itemToDelete.value = null;
};

const konfirmasiHapus = () => {
    if (!itemToDelete.value || deleteProcessing.value) return;

    deleteProcessing.value = true;

    router.delete(`/pengumuman/${itemToDelete.value.id}`, {
        preserveScroll: true,

        onSuccess: () => {
            deleteModalOpen.value = false;
            itemToDelete.value = null;

            showToast(
                'Pengumuman berhasil dihapus.',
                'success'
            );
        },

        onError: () => {
            showToast(
                'Gagal menghapus pengumuman. Silakan coba kembali.',
                'error'
            );
        },

        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
};

// ========================================
// PENCARIAN
// ========================================

let searchTimer = null;

const cariData = () => {
    router.get(
        '/pengumuman',
        {
            search: search.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
        cariData();
    }, 400);
});

// ========================================
// PAGINATION
// ========================================

const gantiHalaman = (url) => {
    if (!url) return;

    router.visit(url, {
        preserveScroll: true,
        preserveState: true,
    });
};
</script>

<template>
    <Head title="Manajemen Pengumuman" />

    <DashboardLayout>

        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-sm text-gray-500">
                        <Megaphone class="h-4 w-4 text-green-600" />
                        <span>Manajemen</span>
                        <span>/</span>
                        <span class="font-medium text-green-700">
                            Pengumuman
                        </span>
                    </div>

                    <h1 class="mt-2 text-2xl font-bold text-gray-800">
                        Manajemen Pengumuman
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Kelola informasi dan pengumuman untuk seluruh pengguna.
                    </p>
                </div>

                <button
                    v-if="can('pengumuman.create')"
                    @click="openCreate"
                    type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-800"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Pengumuman
                </button>
            </div>

            <!-- SUMMARY -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Total Pengumuman
                            </p>
                            <h3 class="mt-2 text-3xl font-bold text-gray-800">
                                {{ summary.total ?? 0 }}
                            </h3>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-700">
                            <Megaphone class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Pengumuman Terbit
                            </p>
                            <h3 class="mt-2 text-3xl font-bold text-green-700">
                                {{ summary.terbit ?? 0 }}
                            </h3>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-700">
                            <FileText class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Pengumuman Draft
                            </p>
                            <h3 class="mt-2 text-3xl font-bold text-yellow-600">
                                {{ summary.draft ?? 0 }}
                            </h3>
                        </div>

                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-yellow-50 text-yellow-600">
                            <FileText class="h-6 w-6" />
                        </div>
                    </div>
                </div>

            </div>

            <!-- TABEL PENGUMUMAN -->
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">

                <!-- HEADER TABEL -->
                <div class="flex flex-col gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-bold text-gray-800">
                            Daftar Pengumuman
                        </h2>
                        <p class="mt-1 text-xs text-gray-500">
                            Daftar informasi dan pengumuman yang tersimpan.
                        </p>
                    </div>

                    <div class="relative w-full sm:w-72">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari pengumuman..."
                            class="w-full rounded-xl border border-gray-200 py-2.5 pl-10 pr-4 text-sm outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100"
                        />
                    </div>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-sm">

                        <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-5 py-4 text-center">No</th>
                                <th class="px-5 py-4">Pengumuman</th>
                                <th class="px-5 py-4">Tanggal</th>
                                <th class="px-5 py-4">Dibuat Oleh</th>
                                <th class="px-5 py-4 text-center">Status</th>
                                <th class="px-5 py-4 text-center">Lampiran</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">

                            <tr
                                v-for="(item, index) in pengumuman.data"
                                :key="item.id"
                                class="transition hover:bg-gray-50/70"
                            >
                                <td class="px-5 py-4 text-center text-gray-500">
                                    {{ (pengumuman.from ?? 1) + index }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="max-w-sm">
                                        <p class="font-semibold text-gray-800">
                                            {{ item.judul }}
                                        </p>
                                        <p class="mt-1 line-clamp-2 text-xs text-gray-500">
                                            {{ item.pengumuman }}
                                        </p>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                    <div class="flex items-center gap-2">
                                        <CalendarDays class="h-4 w-4 text-gray-400" />
                                        {{ formatTanggal(item.tanggal) }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ item.oleh }}
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <span
                                        v-if="Number(item.status) === 1"
                                        class="inline-flex items-center rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700"
                                    >
                                        Terbit
                                    </span>

                                    <span
                                        v-else
                                        class="inline-flex items-center rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700"
                                    >
                                        Draft
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <a
                                        v-if="item.lampiran"
                                        :href="`/storage/${item.lampiran}`"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 text-xs font-medium text-green-700 hover:text-green-900"
                                    >
                                        <Paperclip class="h-4 w-4" />
                                        Lihat
                                    </a>

                                    <span
                                        v-else
                                        class="text-xs text-gray-400"
                                    >
                                        Tidak ada
                                    </span>
                                </td>

                                <!-- AKSI -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1">

                                        <Link
                                            :href="`/pengumuman/${item.id}`"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-blue-600 transition hover:bg-blue-50"
                                            title="Detail Pengumuman"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </Link>

                                        <button
                                            v-if="can('pengumuman.update')"
                                            @click="openEdit(item)"
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-yellow-600 transition hover:bg-yellow-50"
                                            title="Edit Pengumuman"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            v-if="can('pengumuman.delete')"
                                            @click="hapus(item)"
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-600 transition hover:bg-red-50"
                                            title="Hapus Pengumuman"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>

                                    </div>
                                </td>
                            </tr>

                            <!-- DATA KOSONG -->
                            <tr v-if="!pengumuman.data?.length">
                                <td colspan="7" class="px-5 py-16 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                            <Megaphone class="h-7 w-7" />
                                        </div>

                                        <p class="mt-4 font-semibold text-gray-700">
                                            Belum ada pengumuman
                                        </p>

                                        <p class="mt-1 text-sm text-gray-400">
                                            Data pengumuman yang tersedia akan ditampilkan di sini.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div
                    v-if="pengumuman.links?.length"
                    class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-xs text-gray-500">
                        Menampilkan
                        <span class="font-semibold text-gray-700">
                            {{ pengumuman.from ?? 0 }} - {{ pengumuman.to ?? 0 }}
                        </span>
                        dari
                        <span class="font-semibold text-gray-700">
                            {{ pengumuman.total ?? 0 }}
                        </span>
                        data
                    </p>

                    <div class="flex flex-wrap items-center gap-1">
                        <button
                            v-for="(link, index) in pengumuman.links"
                            :key="index"
                            @click="gantiHalaman(link.url)"
                            :disabled="!link.url"
                            v-html="link.label"
                            class="min-w-9 rounded-lg border px-3 py-2 text-xs font-medium transition"
                            :class="[
                                link.active
                                    ? 'border-green-700 bg-green-700 text-white'
                                    : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                !link.url ? 'cursor-not-allowed opacity-40' : ''
                            ]"
                        />
                    </div>
                </div>

            </div>
        </div>

        <!-- ================================== -->
        <!-- MODAL TAMBAH / EDIT -->
        <!-- ================================== -->

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="modalOpen"
                class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/50 p-4"
                @click.self="closeModal"
            >
                <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-xl">

                    <!-- HEADER MODAL -->
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800">
                                {{ editMode ? 'Edit Pengumuman' : 'Tambah Pengumuman' }}
                            </h3>
                            <p class="mt-1 text-xs text-gray-500">
                                Lengkapi informasi pengumuman di bawah ini.
                            </p>
                        </div>

                        <button
                            @click="closeModal"
                            type="button"
                            :disabled="form.processing"
                            class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-40"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- FORM -->
                    <form @submit.prevent="simpan" class="space-y-5 p-6">

                        <!-- TANGGAL -->
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Tanggal Pengumuman
                            </label>

                            <input
                                v-model="form.tanggal"
                                type="date"
                                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-500': form.errors.tanggal }"
                            />

                            <p v-if="form.errors.tanggal" class="mt-1 text-xs text-red-500">
                                {{ form.errors.tanggal }}
                            </p>
                        </div>

                        <!-- JUDUL -->
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Judul Pengumuman
                            </label>

                            <input
                                v-model="form.judul"
                                type="text"
                                maxlength="100"
                                placeholder="Masukkan judul pengumuman"
                                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-500': form.errors.judul }"
                            />

                            <p v-if="form.errors.judul" class="mt-1 text-xs text-red-500">
                                {{ form.errors.judul }}
                            </p>
                        </div>

                        <!-- ISI PENGUMUMAN -->
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Isi Pengumuman
                            </label>

                            <textarea
                                v-model="form.pengumuman"
                                rows="6"
                                placeholder="Tuliskan isi pengumuman..."
                                class="w-full resize-y rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-500': form.errors.pengumuman }"
                            ></textarea>

                            <p v-if="form.errors.pengumuman" class="mt-1 text-xs text-red-500">
                                {{ form.errors.pengumuman }}
                            </p>
                        </div>

                        <!-- LAMPIRAN -->
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Lampiran
                                <span class="font-normal text-gray-400">
                                    (Opsional, maksimal 10 MB)
                                </span>
                            </label>

                            <div class="rounded-xl border border-dashed border-gray-300 p-4">

                                <input
                                    ref="fileInput"
                                    type="file"
                                    @change="pilihLampiran"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip"
                                    class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-green-700 hover:file:bg-green-100"
                                />

                                <p v-if="form.lampiran" class="mt-2 text-xs text-green-700">
                                    File dipilih: {{ form.lampiran.name }}
                                </p>

                                <div
                                    v-if="editMode && selectedId"
                                    class="mt-3 flex items-center justify-between gap-3 rounded-lg bg-gray-50 p-3"
                                >
                                    <div class="flex min-w-0 items-center gap-2">
                                        <Paperclip class="h-4 w-4 shrink-0 text-gray-500" />
                                        <span class="truncate text-xs text-gray-600">
                                            Lampiran sebelumnya
                                        </span>
                                    </div>

                                    <label class="flex shrink-0 cursor-pointer items-center gap-2 text-xs text-red-600">
                                        <input
                                            v-model="form.hapus_lampiran"
                                            type="checkbox"
                                            class="rounded border-gray-300 text-red-600 focus:ring-red-500"
                                        />
                                        Hapus lampiran
                                    </label>
                                </div>

                                <p v-if="form.errors.lampiran" class="mt-2 text-xs text-red-500">
                                    {{ form.errors.lampiran }}
                                </p>

                            </div>
                        </div>

                        <!-- STATUS -->
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Status Pengumuman
                            </label>

                            <select
                                v-model="form.status"
                                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                            >
                                <option :value="0">Draft</option>
                                <option :value="1">Terbit</option>
                            </select>

                            <p class="mt-1 text-xs text-gray-400">
                                Draft tidak ditampilkan kepada pengguna. Pengumuman terbit dapat dilihat pengguna.
                            </p>
                        </div>

                        <!-- FOOTER MODAL -->
                        <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">

                            <button
                                type="button"
                                @click="closeModal"
                                :disabled="form.processing"
                                class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
                            >
                                Batal
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <RefreshCw
                                    v-if="form.processing"
                                    class="h-4 w-4 animate-spin"
                                />

                                <span>
                                    {{
                                        form.processing
                                            ? 'Menyimpan...'
                                            : (editMode ? 'Simpan Perubahan' : 'Simpan Pengumuman')
                                    }}
                                </span>
                            </button>

                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <!-- ================================== -->
        <!-- MODAL KONFIRMASI HAPUS -->
        <!-- ================================== -->

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="deleteModalOpen"
                class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="batalHapus"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">

                    <div class="flex justify-end px-5 pt-5">
                        <button
                            type="button"
                            @click="batalHapus"
                            :disabled="deleteProcessing"
                            class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-40"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="px-7 pb-7 text-center">

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50">
                            <Trash2 class="h-8 w-8 text-red-600" />
                        </div>

                        <h3 class="mt-5 text-xl font-bold text-gray-800">
                            Hapus Pengumuman?
                        </h3>

                        <p class="mt-2 text-sm leading-relaxed text-gray-500">
                            Apakah Anda yakin ingin menghapus pengumuman berikut?
                        </p>

                        <div class="mt-4 rounded-xl border border-red-100 bg-red-50/60 p-4 text-left">
                            <p class="text-xs font-medium text-red-500">
                                Pengumuman yang akan dihapus
                            </p>

                            <p class="mt-1 break-words font-semibold text-gray-800">
                                {{ itemToDelete?.judul }}
                            </p>
                        </div>

                        <p class="mt-4 text-xs leading-relaxed text-gray-400">
                            Data dan lampiran pengumuman akan dihapus secara permanen.
                            Tindakan ini tidak dapat dibatalkan.
                        </p>

                        <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row">

                            <button
                                type="button"
                                @click="batalHapus"
                                :disabled="deleteProcessing"
                                class="flex-1 rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
                            >
                                Batal
                            </button>

                            <button
                                type="button"
                                @click="konfirmasiHapus"
                                :disabled="deleteProcessing"
                                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <RefreshCw
                                    v-if="deleteProcessing"
                                    class="h-4 w-4 animate-spin"
                                />

                                <Trash2
                                    v-else
                                    class="h-4 w-4"
                                />

                                {{ deleteProcessing ? 'Menghapus...' : 'Ya, Hapus' }}
                            </button>

                        </div>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- ================================== -->
        <!-- TOAST NOTIFICATION -->
        <!-- ================================== -->

        <div class="fixed right-4 top-4 z-[200] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-3">

            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-x-8 opacity-0"
                enter-to-class="translate-x-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-x-0 opacity-100"
                leave-to-class="translate-x-8 opacity-0"
            >
                <div
                    v-if="toast.show"
                    class="flex items-start gap-3 rounded-xl border bg-white p-4 shadow-xl"
                    :class="toast.type === 'success'
                        ? 'border-green-200'
                        : 'border-red-200'"
                >

                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                        :class="toast.type === 'success'
                            ? 'bg-green-100 text-green-600'
                            : 'bg-red-100 text-red-600'"
                    >
                        <CheckCircle2
                            v-if="toast.type === 'success'"
                            class="h-5 w-5"
                        />

                        <AlertCircle
                            v-else
                            class="h-5 w-5"
                        />
                    </div>

                    <div class="min-w-0 flex-1 pt-0.5">
                        <p
                            class="text-sm font-bold"
                            :class="toast.type === 'success'
                                ? 'text-green-800'
                                : 'text-red-800'"
                        >
                            {{ toast.type === 'success' ? 'Berhasil' : 'Gagal' }}
                        </p>

                        <p class="mt-1 break-words text-xs leading-relaxed text-gray-600">
                            {{ toast.message }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="closeToast"
                        class="shrink-0 rounded-lg p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Tutup notifikasi"
                    >
                        <X class="h-4 w-4" />
                    </button>

                </div>
            </Transition>

        </div>

    </DashboardLayout>
</template>
