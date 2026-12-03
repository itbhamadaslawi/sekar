<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { ref } from "vue";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

const props = defineProps({
  user: {
    type: Object,
    required: true,
  },
});

const page = usePage();
const editMode = ref(false);

const form = useForm({
  name: props.user.name ?? "",
  email: props.user.email ?? "",
});

const submit = () => {
  form.put(route("profil.update"), {
    preserveScroll: true,
    onSuccess: () => {
      editMode.value = false;
    },
  });
};

const cancelEdit = () => {
  form.name = props.user.name;
  form.email = props.user.email;
  form.clearErrors();
  editMode.value = false;
};

const initials = (name) => {
  return (name || "U")
    .split(" ")
    .filter(Boolean)
    .slice(0, 2)
    .map((word) => word.charAt(0).toUpperCase())
    .join("");
};
</script>

<template>
  <Head title="Profil Saya" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div>
        <h1 class="text-2xl font-bold text-slate-800">Profil Saya</h1>
        <p class="mt-1 text-sm text-slate-500">Informasi akun dan identitas pengguna.</p>
      </div>

      <!-- Profile Card -->
      <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="bg-gradient-to-r from-green-700 to-green-600 px-6 py-8">
          <div class="flex flex-col items-center gap-4 sm:flex-row">
            <div
              class="flex h-20 w-20 items-center justify-center rounded-2xl border-4 border-white/30 bg-white text-2xl font-bold text-green-700 shadow-lg"
            >
              {{ initials(user.name) }}
            </div>

            <div class="text-center sm:text-left">
              <h2 class="text-xl font-bold text-white">
                {{ user.name }}
              </h2>
              <p class="mt-1 text-sm text-green-100">
                {{ user.email }}
              </p>

              <div class="mt-3 flex flex-wrap justify-center gap-2 sm:justify-start">
                <span
                  v-for="role in user.roles"
                  :key="role"
                  class="rounded-full border border-white/30 bg-white/15 px-3 py-1 text-xs font-semibold text-white"
                >
                  {{ role }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Profile Information -->
        <div class="p-6">
          <div
            class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
          >
            <div>
              <h3 class="text-lg font-bold text-slate-800">Informasi Pengguna</h3>
              <p class="mt-1 text-sm text-slate-500">Informasi dasar akun Anda.</p>
            </div>

            <button
              v-if="!editMode"
              type="button"
              @click="editMode = true"
              class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
            >
              <svg
                class="h-4 w-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path d="m16 4 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16l-1 4Z" />
              </svg>
              Edit Profil
            </button>
          </div>

          <form @submit.prevent="submit" class="space-y-5">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
              <!-- Nama -->
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Nama Lengkap
                </label>

                <input
                  v-model="form.name"
                  type="text"
                  :disabled="!editMode"
                  class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100 disabled:bg-slate-50 disabled:text-slate-500"
                  placeholder="Nama lengkap"
                />

                <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Email -->
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Alamat Email
                </label>

                <input
                  v-model="form.email"
                  type="email"
                  :disabled="!editMode"
                  class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100 disabled:bg-slate-50 disabled:text-slate-500"
                  placeholder="Email pengguna"
                />

                <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Role -->
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Hak Akses
                </label>

                <div
                  class="flex min-h-[46px] flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2"
                >
                  <span
                    v-for="role in user.roles"
                    :key="role"
                    class="rounded-lg bg-green-100 px-3 py-1 text-xs font-semibold text-green-700"
                  >
                    {{ role }}
                  </span>
                  <span v-if="!user.roles?.length" class="text-sm text-slate-400">
                    Belum memiliki role
                  </span>
                </div>
              </div>

              <!-- Status -->
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Status Akun
                </label>

                <div
                  class="flex min-h-[46px] items-center rounded-xl border border-slate-200 bg-slate-50 px-4"
                >
                  <span
                    :class="
                      user.is_active
                        ? 'bg-green-100 text-green-700'
                        : 'bg-red-100 text-red-700'
                    "
                    class="rounded-full px-3 py-1 text-xs font-semibold"
                  >
                    {{ user.is_active ? "Aktif" : "Tidak Aktif" }}
                  </span>
                </div>
              </div>

              <!-- Tanggal Bergabung -->
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Tanggal Bergabung
                </label>

                <input
                  :value="user.created_at || '-'"
                  type="text"
                  disabled
                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500"
                />
              </div>
            </div>

            <!-- Action -->
            <div
              v-if="editMode"
              class="flex flex-col justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row"
            >
              <button
                type="button"
                @click="cancelEdit"
                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
              >
                Batal
              </button>

              <button
                type="submit"
                :disabled="form.processing"
                class="rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60"
              >
                {{ form.processing ? "Menyimpan..." : "Simpan Perubahan" }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
