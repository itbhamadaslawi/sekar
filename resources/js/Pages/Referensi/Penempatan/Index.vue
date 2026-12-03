<script setup>
import { ref, watch, onUnmounted } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

const props = defineProps({
  penempatan: Object,
  filters: Object,
  summary: Object,
});

const search = ref(props.filters?.search ?? "");
const loading = ref(false);
const modalOpen = ref(false);
const deleteModalOpen = ref(false);
const isEdit = ref(false);
const selectedId = ref(null);

const toast = ref({
  show: false,
  message: "",
  type: "success",
});

let searchTimer = null;
let toastTimer = null;

const form = useForm({
  penempatan: "",
  keterangan: "",
});

const deleteForm = useForm({});

const showToast = (message, type = "success") => {
  toast.value = { show: true, message, type };

  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toast.value.show = false;
  }, 3500);
};

const openCreateModal = () => {
  isEdit.value = false;
  selectedId.value = null;

  form.reset();
  form.clearErrors();

  modalOpen.value = true;
};

const openEditModal = (item) => {
  isEdit.value = true;
  selectedId.value = item.id_penempatan;

  form.clearErrors();
  form.penempatan = item.penempatan;
  form.keterangan = item.keterangan;

  modalOpen.value = true;
};

const closeModal = () => {
  modalOpen.value = false;
  form.clearErrors();
};

const submit = () => {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      closeModal();

      showToast(
        isEdit.value
          ? "Penempatan berhasil diperbarui."
          : "Penempatan berhasil ditambahkan."
      );
    },
  };

  if (isEdit.value) {
    form.put(`/referensi/penempatan/${selectedId.value}`, options);
  } else {
    form.post("/referensi/penempatan", options);
  }
};

const confirmDelete = (item) => {
  selectedId.value = item.id_penempatan;
  form.penempatan = item.penempatan;
  deleteModalOpen.value = true;
};

const closeDeleteModal = () => {
  deleteModalOpen.value = false;
  selectedId.value = null;
};

const deleteData = () => {
  deleteForm.delete(`/referensi/penempatan/${selectedId.value}`, {
    preserveScroll: true,
    onSuccess: () => {
      closeDeleteModal();
      showToast("Penempatan berhasil dihapus.");
    },
  });
};

watch(search, (value) => {
  clearTimeout(searchTimer);
  loading.value = true;

  searchTimer = setTimeout(() => {
    router.get(
      "/referensi/penempatan",
      { search: value },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
          loading.value = false;
        },
      }
    );
  }, 400);
});

onUnmounted(() => {
  clearTimeout(searchTimer);
  clearTimeout(toastTimer);
});

const formatNumber = (number) => {
  return new Intl.NumberFormat("id-ID").format(number ?? 0);
};
</script>

<template>
  <Head title="Referensi Penempatan" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- HEADER -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="flex items-center gap-2 text-sm text-slate-400">
            <span>Master Data</span>
            <span>/</span>
            <span>Referensi</span>
            <span>/</span>
            <span class="font-medium text-green-700">Penempatan</span>
          </div>

          <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">
            Referensi Penempatan
          </h1>

          <p class="mt-1 text-sm text-slate-500">
            Kelola data referensi lokasi atau unit penempatan pegawai.
          </p>
        </div>

        <button
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-900"
        >
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M12 4v16m8-8H4"
            />
          </svg>
          Tambah Penempatan
        </button>
      </div>

      <!-- SUMMARY -->
      <!-- SUMMARY -->
      <div class="grid grid-cols-12 gap-4 sm:grid-cols-12 xl:grid-cols-12">
        <div
          class="relative col-span-12 overflow-hidden rounded-2xl border border-green-100 bg-white p-5 shadow-sm"
        >
          <div class="relative z-10 flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Total Data Referensi</p>

              <h3 class="mt-2 text-3xl font-bold tracking-tight text-slate-800">
                {{ formatNumber(summary?.total) }}
              </h3>

              <p class="mt-1 text-xs text-slate-400">Jumlah seluruh data penempatan</p>
            </div>

            <div
              class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-700"
            >
              <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"
                />
              </svg>
            </div>
          </div>

          <div
            class="absolute -bottom-8 -right-5 h-24 w-24 rounded-full bg-green-50/70"
          ></div>
        </div>
      </div>

      <!-- TABLE CARD -->
      <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <!-- TOOLBAR -->
        <div
          class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-slate-800">Daftar Penempatan</h2>

            <p class="mt-1 text-xs text-slate-500">
              Data referensi penempatan pegawai dalam sistem.
            </p>
          </div>

          <div class="relative w-full sm:w-72">
            <svg
              class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="m21 21-4.5-4.5m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
              />
            </svg>

            <input
              v-model="search"
              type="text"
              placeholder="Cari penempatan..."
              class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-10 text-sm outline-none transition placeholder:text-slate-400 focus:border-green-600 focus:bg-white focus:ring-2 focus:ring-green-100"
            />

            <button
              v-if="search"
              @click="search = ''"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="m18 6-12 12M6 6l12 12"
                />
              </svg>
            </button>
          </div>
        </div>

        <!-- TABLE -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead
              class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500"
            >
              <tr>
                <th class="w-16 px-6 py-4">No</th>
                <th class="px-6 py-4">Penempatan</th>
                <th class="px-6 py-4">Keterangan</th>
                <th class="w-32 px-6 py-4 text-center">Aksi</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
              <!-- SKELETON -->
              <template v-if="loading">
                <tr v-for="i in 5" :key="i">
                  <td colspan="4" class="px-6 py-4">
                    <div class="h-5 animate-pulse rounded-lg bg-slate-100"></div>
                  </td>
                </tr>
              </template>

              <!-- DATA -->
              <template v-else-if="penempatan.data.length">
                <tr
                  v-for="(item, index) in penempatan.data"
                  :key="item.id_penempatan"
                  class="transition hover:bg-green-50/40"
                >
                  <td class="px-6 py-4 text-slate-400">
                    {{ penempatan.from + index }}
                  </td>

                  <td class="px-6 py-4">
                    <div class="font-semibold text-slate-800">
                      {{ item.penempatan }}
                    </div>
                  </td>

                  <td class="max-w-xl px-6 py-4 text-slate-500">
                    <p class="line-clamp-2">
                      {{ item.keterangan }}
                    </p>
                  </td>

                  <td class="px-6 py-4">
                    <div class="flex items-center justify-center gap-2">
                      <button
                        @click="openEditModal(item)"
                        title="Edit"
                        class="rounded-lg p-2 text-green-700 transition hover:bg-green-100"
                      >
                        <svg
                          class="h-4 w-4"
                          fill="none"
                          viewBox="0 0 24 24"
                          stroke="currentColor"
                        >
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="m16.862 4.487 1.687-1.687a2.121 2.121 0 0 1 3 3l-9.193 9.193a4 4 0 0 1-1.697 1.06l-3.182.955.955-3.182a4 4 0 0 1 1.06-1.697l7.37-7.642z"
                          />
                        </svg>
                      </button>

                      <button
                        @click="confirmDelete(item)"
                        title="Hapus"
                        class="rounded-lg p-2 text-red-600 transition hover:bg-red-50"
                      >
                        <svg
                          class="h-4 w-4"
                          fill="none"
                          viewBox="0 0 24 24"
                          stroke="currentColor"
                        >
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M19 7 18.132 19.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.994-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3M4 7h16"
                          />
                        </svg>
                      </button>
                    </div>
                  </td>
                </tr>
              </template>

              <!-- EMPTY -->
              <tr v-else>
                <td colspan="4" class="px-6 py-16 text-center">
                  <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-green-50 text-green-700"
                  >
                    <svg
                      class="h-7 w-7"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke="currentColor"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M3 7h18M5 7V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2m-14 0v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7"
                      />
                    </svg>
                  </div>

                  <h3 class="mt-4 font-semibold text-slate-700">Data tidak ditemukan</h3>

                  <p class="mt-1 text-sm text-slate-400">
                    Belum ada data penempatan yang tersedia.
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          v-if="penempatan.links && penempatan.links.length > 3"
          class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-xs text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{
              formatNumber(penempatan.from ?? 0)
            }}</span>
            sampai
            <span class="font-semibold text-slate-700">{{
              formatNumber(penempatan.to ?? 0)
            }}</span>
            dari
            <span class="font-semibold text-slate-700">{{
              formatNumber(penempatan.total)
            }}</span>
            data
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in penempatan.links" :key="index">
              <Link
                v-if="link.url"
                :href="link.url"
                v-html="link.label"
                preserve-scroll
                class="flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-xs font-medium transition"
                :class="
                  link.active
                    ? 'bg-green-800 text-white'
                    : 'text-slate-600 hover:bg-green-50 hover:text-green-800'
                "
              />

              <span
                v-else
                v-html="link.label"
                class="flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-xs text-slate-300"
              />
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- CREATE / EDIT MODAL -->
    <Teleport to="body">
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
          class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
          @click.self="closeModal"
        >
          <div
            class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
          >
            <div
              class="flex items-center justify-between border-b border-slate-100 px-6 py-5"
            >
              <div>
                <h3 class="text-lg font-bold text-slate-800">
                  {{ isEdit ? "Edit Penempatan" : "Tambah Penempatan" }}
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                  Lengkapi informasi penempatan berikut.
                </p>
              </div>

              <button
                @click="closeModal"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
              >
                <svg
                  class="h-5 w-5"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="m6 18 12-12M6 6l12 12"
                  />
                </svg>
              </button>
            </div>

            <form @submit.prevent="submit" class="space-y-5 p-6">
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Nama Penempatan <span class="text-red-500">*</span>
                </label>

                <input
                  v-model="form.penempatan"
                  type="text"
                  maxlength="100"
                  placeholder="Contoh: Fakultas Ilmu Kesehatan"
                  class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                  :class="{ 'border-red-400': form.errors.penempatan }"
                />

                <p v-if="form.errors.penempatan" class="mt-1.5 text-xs text-red-600">
                  {{ form.errors.penempatan }}
                </p>
              </div>

              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Keterangan <span class="text-red-500">*</span>
                </label>

                <textarea
                  v-model="form.keterangan"
                  rows="4"
                  placeholder="Masukkan keterangan penempatan..."
                  class="w-full resize-none rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
                  :class="{ 'border-red-400': form.errors.keterangan }"
                ></textarea>

                <p v-if="form.errors.keterangan" class="mt-1.5 text-xs text-red-600">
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
                  class="inline-flex items-center gap-2 rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-900 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  <svg
                    v-if="form.processing"
                    class="h-4 w-4 animate-spin"
                    fill="none"
                    viewBox="0 0 24 24"
                  >
                    <circle
                      class="opacity-25"
                      cx="12"
                      cy="12"
                      r="10"
                      stroke="currentColor"
                      stroke-width="4"
                    />
                    <path
                      class="opacity-75"
                      fill="currentColor"
                      d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                    />
                  </svg>

                  {{
                    form.processing
                      ? "Menyimpan..."
                      : isEdit
                      ? "Simpan Perubahan"
                      : "Simpan Penempatan"
                  }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- DELETE MODAL -->
    <Teleport to="body">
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
          class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
          @click.self="closeDeleteModal"
        >
          <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
            <div
              class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50 text-red-600"
            >
              <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M12 9v4m0 4h.01M10.3 3.86 2.7 17a2 2 0 0 0 1.76 3h15.08a2 2 0 0 0 1.76-3L13.7 3.86a2 2 0 0 0-3.4 0z"
                />
              </svg>
            </div>

            <h3 class="mt-4 text-lg font-bold text-slate-800">Hapus Penempatan?</h3>

            <p class="mt-2 text-sm leading-relaxed text-slate-500">
              Apakah Anda yakin ingin menghapus
              <span class="font-semibold text-slate-700">{{ form.penempatan }}</span
              >? Tindakan ini tidak dapat dibatalkan.
            </p>

            <div class="mt-6 flex gap-3">
              <button
                @click="closeDeleteModal"
                class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
              >
                Batal
              </button>

              <button
                @click="deleteData"
                :disabled="deleteForm.processing"
                class="flex-1 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
              >
                {{ deleteForm.processing ? "Menghapus..." : "Ya, Hapus" }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- TOAST -->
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
          class="fixed bottom-6 right-6 z-[200] flex max-w-sm items-center gap-3 rounded-xl border border-slate-100 bg-white px-5 py-4 shadow-xl"
        >
          <div
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
            :class="
              toast.type === 'success'
                ? 'bg-green-100 text-green-700'
                : 'bg-red-100 text-red-700'
            "
          >
            <svg
              v-if="toast.type === 'success'"
              class="h-5 w-5"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="m5 12 4 4L19 6"
              />
            </svg>

            <svg
              v-else
              class="h-5 w-5"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18 18 6M6 6l12 12"
              />
            </svg>
          </div>

          <div>
            <p class="text-sm font-semibold text-slate-800">
              {{ toast.type === "success" ? "Berhasil" : "Informasi" }}
            </p>

            <p class="mt-0.5 text-xs text-slate-500">
              {{ toast.message }}
            </p>
          </div>

          <button
            @click="toast.show = false"
            class="ml-2 text-slate-400 hover:text-slate-700"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="m6 6 12 12M18 6 6 18"
              />
            </svg>
          </button>
        </div>
      </Transition>
    </Teleport>
  </DashboardLayout>
</template>
