
<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    struktural: Object,
    filters: Object,
});

const search = ref(props.filters?.search ?? '');
const loading = ref(false);
const showModal = ref(false);
const showDeleteModal = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const toast = ref({
    show: false,
    message: '',
});

let searchTimer = null;
let toastTimer = null;

const form = useForm({
    struktural: '',
    keterangan: '',
});

const showToast = (message) => {
    clearTimeout(toastTimer);

    toast.value = {
        show: true,
        message,
    };

    toastTimer = setTimeout(() => {
        toast.value.show = false;
    }, 3500);
};

const openCreate = () => {
    isEdit.value = false;
    selectedId.value = null;

    form.reset();
    form.clearErrors();

    showModal.value = true;
};

const openEdit = (item) => {
    isEdit.value = true;
    selectedId.value = item.id_struktural;

    form.struktural = item.struktural;
    form.keterangan = item.keterangan;

    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.clearErrors();
};

const submit = () => {
    if (isEdit.value) {
        form.put(`/referensi/struktural/${selectedId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                showToast('Data struktural berhasil diperbarui.');
            },
        });
    } else {
        form.post('/referensi/struktural', {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                showToast('Data struktural berhasil ditambahkan.');
            },
        });
    }
};

const confirmDelete = (item) => {
    selectedId.value = item.id_struktural;
    form.struktural = item.struktural;
    showDeleteModal.value = true;
};

const deleteData = () => {
    router.delete(`/referensi/struktural/${selectedId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            showToast('Data struktural berhasil dihapus.');
        },
    });
};

const searchData = () => {
    loading.value = true;

    router.get('/referensi/struktural', {
        search: search.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(searchData, 400);
});

const clearSearch = () => {
    search.value = '';
};

const formatNumber = (number) => {
    return new Intl.NumberFormat('id-ID').format(number ?? 0);
};

onUnmounted(() => {
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
});
</script>

<template>
    <Head title="Referensi Struktural" />

    <DashboardLayout>
        <div class="space-y-6">

            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <span>Master Data</span>
                        <span>/</span>
                        <span>Referensi</span>
                        <span>/</span>
                        <span class="font-medium text-green-700">Struktural</span>
                    </div>

                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">
                        Referensi Struktural
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola data jabatan struktural di lingkungan Universitas Bhamada.
                    </p>
                </div>

                <button
                    @click="openCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-800 active:scale-[0.98]"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                    </svg>
                    Tambah Struktural
                </button>
            </div>

            <!-- Summary -->
            <div class="rounded-2xl border border-green-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Total Jabatan Struktural</p>
                        <p class="mt-2 text-2xl font-bold text-slate-800">
                            {{ formatNumber(struktural.total) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            Jumlah seluruh referensi jabatan struktural.
                        </p>
                    </div>

                    <div class="rounded-xl bg-green-50 p-3 text-green-700">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01m8-5v.01m0 3v.01" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800">Daftar Jabatan Struktural</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Daftar referensi jabatan struktural yang terdaftar di sistem.
                        </p>
                    </div>

                    <div class="relative w-full sm:w-72">
                        <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7" stroke-width="2" />
                            <path stroke-linecap="round" stroke-width="2" d="m20 20-4-4" />
                        </svg>

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari struktural..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-10 text-sm outline-none transition focus:border-green-600 focus:bg-white focus:ring-2 focus:ring-green-100"
                        />

                        <button
                            v-if="search"
                            @click="clearSearch"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-width="2" d="m18 6-12 12M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="w-16 px-6 py-4">No</th>
                                <th class="px-6 py-4">Jabatan Struktural</th>
                                <th class="px-6 py-4">Keterangan</th>
                                <th class="w-32 px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <template v-if="loading">
                                <tr v-for="n in 5" :key="n">
                                    <td colspan="4" class="px-6 py-4">
                                        <div class="h-5 animate-pulse rounded bg-slate-100"></div>
                                    </td>
                                </tr>
                            </template>

                            <template v-else-if="struktural.data.length">
                                <tr
                                    v-for="(item, index) in struktural.data"
                                    :key="item.id_struktural"
                                    class="transition hover:bg-green-50/40"
                                >
                                    <td class="px-6 py-4 text-slate-500">
                                        {{ struktural.from + index }}
                                    </td>

                                    <td class="px-6 py-4 font-semibold text-slate-800">
                                        {{ item.struktural }}
                                    </td>

                                    <td class="max-w-md px-6 py-4 text-slate-600">
                                        {{ item.keterangan }}
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <button
                                                @click="openEdit(item)"
                                                title="Edit"
                                                class="rounded-lg p-2 text-amber-600 transition hover:bg-amber-50"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16 4 4 4M4 20l4-1 11-11a2.12 2.12 0 00-3-3L5 16l-1 4z" />
                                                </svg>
                                            </button>

                                            <button
                                                @click="confirmDelete(item)"
                                                title="Hapus"
                                                class="rounded-lg p-2 text-red-600 transition hover:bg-red-50"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18m-2 0-1 14H6L5 6m3 0V4h8v2m-7 4v6m4-6v6" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <tr v-else>
                                <td colspan="4" class="px-6 py-16 text-center">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 5h16v14H4zM8 9h8M8 13h5" />
                                        </svg>
                                    </div>
                                    <p class="mt-4 font-semibold text-slate-700">Data tidak ditemukan</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Belum ada data jabatan struktural yang tersedia.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-700">{{ struktural.from ?? 0 }}</span>
                        sampai
                        <span class="font-semibold text-slate-700">{{ struktural.to ?? 0 }}</span>
                        dari
                        <span class="font-semibold text-slate-700">{{ formatNumber(struktural.total) }}</span>
                        data
                    </p>

                    <div class="flex flex-wrap items-center gap-1">
                        <template
                            v-for="(link, index) in struktural.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg px-3 py-2 text-xs font-medium transition"
                                :class="link.active
                                    ? 'bg-green-700 text-white'
                                    : 'text-slate-600 hover:bg-green-50 hover:text-green-700'"
                            >
                                <span v-html="link.label"></span>
                            </Link>

                            <span
                                v-else
                                class="cursor-not-allowed rounded-lg px-3 py-2 text-xs text-slate-300"
                                v-html="link.label"
                            ></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="closeModal"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">
                                {{ isEdit ? 'Edit Struktural' : 'Tambah Struktural' }}
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Lengkapi informasi jabatan struktural berikut.
                            </p>
                        </div>

                        <button
                            @click="closeModal"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-width="2" d="m18 6-12 12M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="submit" class="space-y-5 p-6">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Nama Jabatan Struktural <span class="text-red-500">*</span>
                            </label>

                            <input
                                v-model="form.struktural"
                                type="text"
                                maxlength="100"
                                placeholder="Contoh: Rektor, Dekan, Ketua Program Studi"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-400': form.errors.struktural }"
                            />

                            <p v-if="form.errors.struktural" class="mt-1 text-xs text-red-600">
                                {{ form.errors.struktural }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Keterangan <span class="text-red-500">*</span>
                            </label>

                            <textarea
                                v-model="form.keterangan"
                                rows="3"
                                maxlength="100"
                                placeholder="Masukkan keterangan jabatan struktural..."
                                class="w-full resize-none rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-400': form.errors.keterangan }"
                            ></textarea>

                            <p v-if="form.errors.keterangan" class="mt-1 text-xs text-red-600">
                                {{ form.errors.keterangan }}
                            </p>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                Batal
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg v-if="form.processing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                </svg>
                                {{ isEdit ? 'Simpan Perubahan' : 'Simpan Data' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modal Hapus -->
        <Teleport to="body">
            <div
                v-if="showDeleteModal"
                class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="showDeleteModal = false"
            >
                <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-600">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v4m0 4h.01M10.3 3.8 2.7 17a2 2 0 001.8 3h15a2 2 0 001.8-3L13.7 3.8a2 2 0 00-3.4 0z" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-center text-lg font-bold text-slate-800">
                        Hapus Jabatan Struktural?
                    </h3>

                    <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">
                        Apakah Anda yakin ingin menghapus
                        <span class="font-semibold text-slate-700">{{ form.struktural }}</span>?
                        Data yang dihapus tidak dapat dikembalikan.
                    </p>

                    <div class="mt-6 flex gap-3">
                        <button
                            @click="showDeleteModal = false"
                            class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>

                        <button
                            @click="deleteData"
                            class="flex-1 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700"
                        >
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Toast -->
        <Teleport to="body">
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
                    class="fixed bottom-6 right-6 z-[200] flex max-w-sm items-center gap-3 rounded-xl bg-green-700 px-5 py-4 text-sm font-medium text-white shadow-xl"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                    </svg>

                    <span>{{ toast.message }}</span>

                    <button @click="toast.show = false" class="ml-2 text-white/80 hover:text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
            </Transition>
        </Teleport>
    </DashboardLayout>
</template>
