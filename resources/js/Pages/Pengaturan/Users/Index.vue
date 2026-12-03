
<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
    summary: Object,
});

const search = ref(props.filters?.search ?? '');
const modalOpen = ref(false);
const editMode = ref(false);
const selectedUser = ref(null);
const deleteModal = ref(false);
const userToDelete = ref(null);

let searchTimer = null;

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'user',
    is_active: true,
});

watch(search, (value) => {
    clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
        router.get(
            route('pengaturan.users.index'),
            { search: value || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        );
    }, 400);
});

onUnmounted(() => {
    clearTimeout(searchTimer);
});

const openCreate = () => {
    editMode.value = false;
    selectedUser.value = null;

    form.reset();
    form.clearErrors();

    form.role = 'user';
    form.is_active = true;

    modalOpen.value = true;
};

const openEdit = (user) => {
    editMode.value = true;
    selectedUser.value = user;

    form.clearErrors();

    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.password_confirmation = '';
    form.role = user.roles?.[0]?.name ?? 'user';
    form.is_active = Boolean(user.is_active);

    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    if (editMode.value) {
        form.put(route('pengaturan.users.update', selectedUser.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('pengaturan.users.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const confirmDelete = (user) => {
    userToDelete.value = user;
    deleteModal.value = true;
};

const deleteUser = () => {
    if (!userToDelete.value) return;

    router.delete(
        route('pengaturan.users.destroy', userToDelete.value.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteModal.value = false;
                userToDelete.value = null;
            },
        }
    );
};

const roleLabel = (role) => {
    const labels = {
        superadmin: 'Super Admin',
        admin: 'Admin',
        user: 'User',
    };

    return labels[role] ?? role;
};

const roleClass = (role) => {
    const classes = {
        superadmin: 'bg-purple-50 text-purple-700 ring-purple-200',
        admin: 'bg-blue-50 text-blue-700 ring-blue-200',
        user: 'bg-slate-100 text-slate-600 ring-slate-200',
    };

    return classes[role] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
};

const formatDate = (date) => {
    if (!date) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(date));
};
</script>

<template>
    <Head title="Manajemen User" />

    <DashboardLayout>
        <div class="space-y-6 pb-10">

            <!-- HEADER -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <span>Pengaturan</span>
                        <span>/</span>
                        <span class="font-medium text-green-700">Manajemen User</span>
                    </div>

                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">
                        Manajemen User
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola akun pengguna, hak akses, dan status akun SISEKAR.
                    </p>
                </div>

                <button
                    @click="openCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-800"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Pengguna
                </button>
            </div>

            <!-- SUMMARY -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

                <div class="rounded-2xl border border-green-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Total Pengguna</p>
                            <h3 class="mt-2 text-3xl font-bold text-slate-800">
                                {{ summary.total ?? 0 }}
                            </h3>
                        </div>
                        <div class="rounded-xl bg-green-50 p-3 text-green-700">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M17 20h5v-2a4 4 0 00-5.6-3.67M17 20H7m10 0v-2c0-.67-.13-1.31-.36-1.9M7 20H2v-2a4 4 0 015.6-3.67M7 20v-2c0-.67.13-1.31.36-1.9m0 0a5 5 0 019.28 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Seluruh akun terdaftar</p>
                </div>

                <div class="rounded-2xl border border-green-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Pengguna Aktif</p>
                            <h3 class="mt-2 text-3xl font-bold text-green-700">
                                {{ summary.active ?? 0 }}
                            </h3>
                        </div>
                        <div class="rounded-xl bg-green-50 p-3 text-green-700">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Akun dapat digunakan</p>
                </div>

                <div class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Pengguna Nonaktif</p>
                            <h3 class="mt-2 text-3xl font-bold text-red-600">
                                {{ summary.inactive ?? 0 }}
                            </h3>
                        </div>
                        <div class="rounded-xl bg-red-50 p-3 text-red-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Akun dinonaktifkan</p>
                </div>

                <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Super Admin</p>
                            <h3 class="mt-2 text-3xl font-bold text-purple-700">
                                {{ summary.superadmin ?? 0 }}
                            </h3>
                        </div>
                        <div class="rounded-xl bg-purple-50 p-3 text-purple-700">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15l-2 5 2-1 2 1-2-5zm0-12l2.4 4.8 5.3.8-3.8 3.7.9 5.2-4.8-2.5-4.8 2.5.9-5.2-3.8-3.7 5.3-.8L12 3z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Pengelola seluruh sistem</p>
                </div>

                <div class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Admin</p>
                            <h3 class="mt-2 text-3xl font-bold text-blue-700">
                                {{ summary.admin ?? 0 }}
                            </h3>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-3 text-blue-700">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-10a4 4 0 10-8 0 4 4 0 008 0zm2 10v-2a4 4 0 00-3-3.87" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Pengelola data kepegawaian</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">User</p>
                            <h3 class="mt-2 text-3xl font-bold text-slate-700">
                                {{ summary.user ?? 0 }}
                            </h3>
                        </div>
                        <div class="rounded-xl bg-slate-100 p-3 text-slate-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 12a4 4 0 100-8 4 4 0 000 8zm-8 9a8 8 0 0116 0H4z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Pengguna biasa</p>
                </div>

            </div>

            <!-- TABLE -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="font-bold text-slate-800">Daftar Pengguna</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Data akun yang terdaftar pada sistem SISEKAR
                        </p>
                    </div>

                    <div class="relative w-full sm:w-72">
                        <svg class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7" stroke-width="2" />
                            <path stroke-linecap="round" stroke-width="2" d="m16 16 4 4" />
                        </svg>

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama atau email..."
                            class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-4 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left">
                        <thead class="bg-slate-50">
                            <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-6 py-4">Pengguna</th>
                                <th class="px-6 py-4">Role</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Tanggal Dibuat</th>
                                <th class="px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(user, index) in users.data" :key="user.id"
                                class="transition hover:bg-green-50/40">

                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-100 font-bold text-green-700">
                                            {{ user.name?.charAt(0)?.toUpperCase() }}
                                        </div>

                                        <div>
                                            <p class="font-semibold text-slate-800">
                                                {{ user.name }}
                                            </p>
                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ user.email }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        v-for="role in user.roles"
                                        :key="role.id"
                                        class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                                        :class="roleClass(role.name)"
                                    >
                                        {{ roleLabel(role.name) }}
                                    </span>
                                    <span v-if="!user.roles?.length" class="text-xs text-slate-400">
                                        Belum ada role
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="user.is_active
                                            ? 'bg-green-50 text-green-700'
                                            : 'bg-red-50 text-red-600'"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full"
                                            :class="user.is_active ? 'bg-green-600' : 'bg-red-500'">
                                        </span>
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-500">
                                    {{ formatDate(user.created_at) }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            @click="openEdit(user)"
                                            class="rounded-lg p-2 text-blue-600 transition hover:bg-blue-50"
                                            title="Edit pengguna"
                                        >
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.5-8.5a2.12 2.12 0 013 3L12 16l-4 1 1-4 9.5-9.5z" />
                                            </svg>
                                        </button>

                                        <button
                                            @click="confirmDelete(user)"
                                            class="rounded-lg p-2 text-red-600 transition hover:bg-red-50"
                                            title="Hapus pengguna"
                                        >
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!users.data?.length">
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                                            <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4" />
                                        </svg>
                                    </div>
                                    <p class="mt-3 font-semibold text-slate-700">
                                        Data pengguna tidak ditemukan
                                    </p>
                                    <p class="mt-1 text-sm text-slate-400">
                                        Coba gunakan kata kunci pencarian lain.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-700">{{ users.from ?? 0 }}</span>
                        sampai
                        <span class="font-semibold text-slate-700">{{ users.to ?? 0 }}</span>
                        dari
                        <span class="font-semibold text-slate-700">{{ users.total ?? 0 }}</span>
                        pengguna
                    </p>

                    <div class="flex flex-wrap items-center gap-1">
                        <template v-for="(link, index) in users.links" :key="index">
                            <button
                                v-if="link.url"
                                @click="router.get(link.url, {}, {
                                    preserveState: true,
                                    preserveScroll: true
                                })"
                                v-html="link.label"
                                class="min-w-9 rounded-lg border px-3 py-2 text-xs font-medium transition"
                                :class="link.active
                                    ? 'border-green-700 bg-green-700 text-white'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-green-50'"
                            ></button>

                            <span
                                v-else
                                v-html="link.label"
                                class="min-w-9 rounded-lg border border-slate-100 px-3 py-2 text-center text-xs text-slate-300"
                            ></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT -->
        <div v-if="modalOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm"
            @click.self="closeModal">

            <div class="my-auto w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">
                            {{ editMode ? 'Edit Pengguna' : 'Tambah Pengguna' }}
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Lengkapi informasi akun pengguna berikut.
                        </p>
                    </div>

                    <button @click="closeModal"
                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-5 p-6">

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input v-model="form.name" type="text"
                            placeholder="Masukkan nama lengkap"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            :class="{ 'border-red-400': form.errors.name }" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <input v-model="form.email" type="email"
                            placeholder="contoh@email.com"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            :class="{ 'border-red-400': form.errors.email }" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-500">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Password
                                <span v-if="!editMode" class="text-red-500">*</span>
                            </label>
                            <input v-model="form.password" type="password"
                                :placeholder="editMode ? 'Kosongkan jika tetap' : 'Minimal 8 karakter'"
                                autocomplete="new-password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                                :class="{ 'border-red-400': form.errors.password }" />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-red-500">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Konfirmasi Password
                            </label>
                            <input v-model="form.password_confirmation" type="password"
                                placeholder="Ulangi password"
                                autocomplete="new-password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Role Pengguna <span class="text-red-500">*</span>
                        </label>
                        <select v-model="form.role"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                            :class="{ 'border-red-400': form.errors.role }">
                            <option v-for="role in roles" :key="role.id" :value="role.name">
                                {{ roleLabel(role.name) }}
                            </option>
                        </select>
                        <p v-if="form.errors.role" class="mt-1 text-xs text-red-500">
                            {{ form.errors.role }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Status Akun
                        </label>

                        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-700">
                                    {{ form.is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Atur apakah pengguna dapat masuk ke sistem.
                                </p>
                            </div>

                            <input v-model="form.is_active" type="checkbox"
                                class="h-5 w-5 rounded border-slate-300 text-green-700 focus:ring-green-600" />
                        </label>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" @click="closeModal"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>

                        <button type="submit" :disabled="form.processing"
                            class="rounded-xl bg-green-700 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60">
                            {{ form.processing ? 'Menyimpan...' : (editMode ? 'Simpan Perubahan' : 'Tambah Pengguna') }}
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- MODAL HAPUS -->
        <div v-if="deleteModal"
            class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">

            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                    </svg>
                </div>

                <div class="mt-4 text-center">
                    <h3 class="text-lg font-bold text-slate-800">
                        Hapus Pengguna?
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                        Apakah Anda yakin ingin menghapus akun
                        <span class="font-semibold text-slate-700">
                            {{ userToDelete?.name }}
                        </span>?
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <div class="mt-6 flex gap-3">
                    <button @click="deleteModal = false"
                        class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </button>

                    <button @click="deleteUser"
                        class="flex-1 rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-700">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

    </DashboardLayout>
</template>
