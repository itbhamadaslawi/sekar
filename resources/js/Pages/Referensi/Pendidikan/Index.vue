<script setup>
import { ref, computed, watch, onUnmounted } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

const props = defineProps({
  pendidikan: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({ search: "" }),
  },
});

const search = ref(props.filters.search ?? "");
const loading = ref(false);

let searchTimer = null;

watch(search, (value) => {
  clearTimeout(searchTimer);

  searchTimer = setTimeout(() => {
    loading.value = true;

    router.get(
      "/referensi/pendidikan",
      { search: value || undefined },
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

onUnmounted(() => clearTimeout(searchTimer));

const modalOpen = ref(false);
const editMode = ref(false);

const form = useForm({
  id_pendidikan: null,
  pendidikan: "",
  jenjang: "",
  keterangan: "",
});

const openCreate = () => {
  editMode.value = false;
  form.reset();
  form.clearErrors();
  modalOpen.value = true;
};

const openEdit = (item) => {
  editMode.value = true;

  form.clearErrors();
  form.id_pendidikan = item.id_pendidikan;
  form.pendidikan = item.pendidikan;
  form.jenjang = item.jenjang;
  form.keterangan = item.keterangan;

  modalOpen.value = true;
};

const closeModal = () => {
  if (form.processing) return;

  modalOpen.value = false;
  form.reset();
  form.clearErrors();
};

const toast = ref({
  show: false,
  message: "",
  type: "success",
});

let toastTimer = null;

const showToast = (message, type = "success") => {
  clearTimeout(toastTimer);

  toast.value = {
    show: true,
    message,
    type,
  };

  toastTimer = setTimeout(() => {
    toast.value.show = false;
  }, 3500);
};

const submit = () => {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      modalOpen.value = false;
      form.reset();
      form.clearErrors();

      showToast(
        editMode.value
          ? "Data pendidikan berhasil diperbarui."
          : "Data pendidikan berhasil ditambahkan."
      );
    },
    onError: () => {
      showToast("Periksa kembali data yang dimasukkan.", "error");
    },
  };

  if (editMode.value) {
    form.put(`/referensi/pendidikan/${form.id_pendidikan}`, options);
  } else {
    form.post("/referensi/pendidikan", options);
  }
};

const deleteModal = ref(false);
const selectedItem = ref(null);
const processingDelete = ref(false);

const confirmDelete = (item) => {
  selectedItem.value = item;
  deleteModal.value = true;
};

const cancelDelete = () => {
  if (processingDelete.value) return;

  deleteModal.value = false;
  selectedItem.value = null;
};

const deleteData = () => {
  if (!selectedItem.value || processingDelete.value) return;

  processingDelete.value = true;

  router.delete(`/referensi/pendidikan/${selectedItem.value.id_pendidikan}`, {
    preserveScroll: true,
    onSuccess: () => {
      deleteModal.value = false;
      showToast("Data pendidikan berhasil dihapus.");
      selectedItem.value = null;
    },
    onError: () => {
      showToast("Data gagal dihapus.", "error");
    },
    onFinish: () => {
      processingDelete.value = false;
    },
  });
};

const paginationLinks = computed(() => {
  return (props.pendidikan?.links ?? []).filter((link) => {
    return link.label !== "&laquo; Previous" && link.label !== "Next &raquo;";
  });
});

const formatNumber = (number) => {
  return new Intl.NumberFormat("id-ID").format(number ?? 0);
};
</script>

<template>
  <Head title="Referensi Pendidikan" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="flex items-center gap-2 text-sm text-slate-500">
            <span>Master Data</span>
            <span>/</span>
            <span class="font-medium text-green-700">Referensi Pendidikan</span>
          </div>

          <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">
            Referensi Pendidikan
          </h1>

          <p class="mt-1 text-sm text-slate-500">
            Kelola data referensi pendidikan dan jenjang pendidikan pegawai.
          </p>
        </div>

        <button
          type="button"
          @click="openCreate"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-900 focus:outline-none focus:ring-4 focus:ring-green-100"
        >
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            class="h-5 w-5"
          >
            <path d="M12 5v14M5 12h14" stroke-linecap="round" />
          </svg>
          Tambah Pendidikan
        </button>
      </div>

      <!-- Summary -->
      <div class="grid grid-cols-12 gap-4">
        <div
          class="col-span-12 relative overflow-hidden rounded-2xl border border-green-100 bg-white p-5 shadow-sm"
        >
          <div class="relative z-10 flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Total Referensi Pendidikan</p>

              <h3 class="mt-2 text-3xl font-bold text-slate-800">
                {{ formatNumber(pendidikan.total) }}
              </h3>

              <p class="mt-1 text-xs text-slate-400">Seluruh data pendidikan terdaftar</p>
            </div>

            <div
              class="flex h-14 w-14 items-center justify-center rounded-2xl bg-green-50 text-green-600"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-7 w-7"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M12 14l9-5-9-5-9 5 9 5z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M5 12v5c4.5 3 9.5 3 14 0v-5M21 9v6"
                />
              </svg>
            </div>
          </div>

          <div
            class="absolute -right-8 -bottom-10 h-32 w-32 rounded-full bg-green-50 opacity-70"
          ></div>
        </div>
      </div>

      <!-- Main Card -->
      <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <!-- Toolbar -->
        <div
          class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-slate-800">Daftar Pendidikan</h2>
            <p class="mt-1 text-xs text-slate-500">
              Total {{ formatNumber(pendidikan.total) }} data pendidikan
            </p>
          </div>

          <div class="relative w-full sm:w-80">
            <svg
              class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="11" cy="11" r="8" />
              <path d="m21 21-4.35-4.35" />
            </svg>

            <input
              v-model="search"
              type="text"
              placeholder="Cari pendidikan atau jenjang..."
              class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-green-700 focus:bg-white focus:ring-4 focus:ring-green-50"
            />
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="w-full min-w-[850px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
              <tr>
                <th class="w-16 px-6 py-4 font-semibold">No.</th>
                <th class="px-6 py-4 font-semibold">Pendidikan</th>
                <th class="w-48 px-6 py-4 font-semibold">Jenjang</th>
                <th class="px-6 py-4 font-semibold">Keterangan</th>
                <th class="w-32 px-6 py-4 text-center font-semibold">Aksi</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
              <!-- Loading Skeleton -->
              <template v-if="loading">
                <tr v-for="n in 5" :key="n">
                  <td v-for="col in 5" :key="col" class="px-6 py-5">
                    <div class="h-4 animate-pulse rounded-md bg-slate-100"></div>
                  </td>
                </tr>
              </template>

              <!-- Data -->
              <template v-else-if="pendidikan.data?.length">
                <tr
                  v-for="(item, index) in pendidikan.data"
                  :key="item.id_pendidikan"
                  class="transition hover:bg-green-50/40"
                >
                  <td class="px-6 py-4 text-slate-400">
                    {{ pendidikan.from + index }}
                  </td>

                  <td class="px-6 py-4">
                    <span class="font-semibold text-slate-700">
                      {{ item.pendidikan }}
                    </span>
                  </td>

                  <td class="px-6 py-4">
                    <span
                      class="inline-flex rounded-lg bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-800"
                    >
                      {{ item.jenjang }}
                    </span>
                  </td>

                  <td class="px-6 py-4 text-slate-500">
                    <span class="line-clamp-2">
                      {{ item.keterangan || "-" }}
                    </span>
                  </td>

                  <td class="px-6 py-4">
                    <div class="flex items-center justify-center gap-2">
                      <button
                        type="button"
                        @click="openEdit(item)"
                        title="Edit"
                        class="rounded-lg p-2 text-amber-600 transition hover:bg-amber-50"
                      >
                        <svg
                          viewBox="0 0 24 24"
                          fill="none"
                          stroke="currentColor"
                          stroke-width="1.8"
                          class="h-4 w-4"
                        >
                          <path
                            d="m16 4 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"
                          />
                        </svg>
                      </button>

                      <button
                        type="button"
                        @click="confirmDelete(item)"
                        title="Hapus"
                        class="rounded-lg p-2 text-red-600 transition hover:bg-red-50"
                      >
                        <svg
                          viewBox="0 0 24 24"
                          fill="none"
                          stroke="currentColor"
                          stroke-width="1.8"
                          class="h-4 w-4"
                        >
                          <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6" />
                        </svg>
                      </button>
                    </div>
                  </td>
                </tr>
              </template>

              <!-- Empty State -->
              <tr v-else>
                <td colspan="5" class="px-6 py-16 text-center">
                  <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-green-50 text-green-700"
                  >
                    <svg
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.6"
                      class="h-7 w-7"
                    >
                      <path d="M4 5h16v14H4zM8 9h8M8 13h5" />
                    </svg>
                  </div>

                  <h3 class="mt-4 font-semibold text-slate-700">
                    Data pendidikan belum tersedia
                  </h3>

                  <p class="mt-1 text-sm text-slate-400">
                    {{
                      search
                        ? "Tidak ditemukan data yang sesuai."
                        : "Silakan tambahkan data pendidikan."
                    }}
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div
          v-if="pendidikan.last_page > 1"
          class="flex flex-col gap-4 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-xs text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ pendidikan.from }}</span>
            sampai
            <span class="font-semibold text-slate-700">{{ pendidikan.to }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ pendidikan.total }}</span>
            data
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <Link
              v-for="(link, index) in pendidikan.links"
              :key="index"
              :href="link.url || '#'"
              preserve-scroll
              class="flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-xs font-medium transition"
              :class="[
                link.active
                  ? 'bg-green-800 text-white'
                  : link.url
                  ? 'text-slate-600 hover:bg-green-50 hover:text-green-800'
                  : 'cursor-not-allowed text-slate-300',
              ]"
              v-html="link.label"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Tambah / Edit -->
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
            <!-- Modal Header -->
            <div
              class="flex items-center justify-between border-b border-slate-100 px-6 py-5"
            >
              <div>
                <h3 class="text-lg font-bold text-slate-800">
                  {{ editMode ? "Edit Pendidikan" : "Tambah Pendidikan" }}
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                  Lengkapi informasi pendidikan berikut.
                </p>
              </div>

              <button
                type="button"
                @click="closeModal"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
              >
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  class="h-5 w-5"
                >
                  <path d="m18 6-12 12M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Modal Body -->
            <form @submit.prevent="submit" class="space-y-5 px-6 py-6">
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Nama Pendidikan
                  <span class="text-red-500">*</span>
                </label>

                <input
                  v-model="form.pendidikan"
                  type="text"
                  maxlength="50"
                  placeholder="Contoh: Sarjana"
                  class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-700 focus:ring-4 focus:ring-green-50"
                  :class="{ 'border-red-400': form.errors.pendidikan }"
                />

                <p v-if="form.errors.pendidikan" class="mt-1.5 text-xs text-red-600">
                  {{ form.errors.pendidikan }}
                </p>
              </div>

              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Jenjang Pendidikan
                  <span class="text-red-500">*</span>
                </label>

                <input
                  v-model="form.jenjang"
                  type="text"
                  maxlength="25"
                  placeholder="Contoh: S1"
                  class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-700 focus:ring-4 focus:ring-green-50"
                  :class="{ 'border-red-400': form.errors.jenjang }"
                />

                <p v-if="form.errors.jenjang" class="mt-1.5 text-xs text-red-600">
                  {{ form.errors.jenjang }}
                </p>
              </div>

              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Keterangan
                  <span class="text-red-500">*</span>
                </label>

                <textarea
                  v-model="form.keterangan"
                  rows="3"
                  placeholder="Masukkan keterangan pendidikan..."
                  class="w-full resize-none rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-700 focus:ring-4 focus:ring-green-50"
                  :class="{ 'border-red-400': form.errors.keterangan }"
                ></textarea>

                <p v-if="form.errors.keterangan" class="mt-1.5 text-xs text-red-600">
                  {{ form.errors.keterangan }}
                </p>
              </div>

              <!-- Modal Footer -->
              <div
                class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"
              >
                <button
                  type="button"
                  @click="closeModal"
                  :disabled="form.processing"
                  class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
                >
                  Batal
                </button>

                <button
                  type="submit"
                  :disabled="form.processing"
                  class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-900 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  <svg
                    v-if="form.processing"
                    class="h-4 w-4 animate-spin"
                    viewBox="0 0 24 24"
                    fill="none"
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
                      d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"
                    />
                  </svg>

                  {{
                    form.processing
                      ? "Menyimpan..."
                      : editMode
                      ? "Simpan Perubahan"
                      : "Simpan Data"
                  }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Modal Konfirmasi Hapus -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 scale-95"
        enter-to-class="opacity-100 scale-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 scale-100"
        leave-to-class="opacity-0 scale-95"
      >
        <div
          v-if="deleteModal"
          class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
          @click.self="cancelDelete"
        >
          <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
            <div
              class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-600"
            >
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                class="h-7 w-7"
              >
                <path
                  d="M12 9v4m0 4h.01M10.3 3.9 2.7 17.5A2 2 0 0 0 4.4 20h15.2a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0Z"
                />
              </svg>
            </div>

            <h3 class="mt-4 text-lg font-bold text-slate-800">Hapus Pendidikan?</h3>

            <p class="mt-2 text-sm leading-relaxed text-slate-500">
              Apakah Anda yakin ingin menghapus data
              <span class="font-semibold text-slate-700">
                {{ selectedItem?.pendidikan }} </span
              >? Tindakan ini tidak dapat dibatalkan.
            </p>

            <div class="mt-6 flex gap-3">
              <button
                type="button"
                @click="cancelDelete"
                :disabled="processingDelete"
                class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
              >
                Batal
              </button>

              <button
                type="button"
                @click="deleteData"
                :disabled="processingDelete"
                class="flex-1 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
              >
                {{ processingDelete ? "Menghapus..." : "Ya, Hapus" }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Toast Notification -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-x-5 opacity-0"
        enter-to-class="translate-x-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="translate-x-0 opacity-100"
        leave-to-class="translate-x-5 opacity-0"
      >
        <div
          v-if="toast.show"
          class="fixed right-5 top-5 z-[200] flex w-[calc(100%-2.5rem)] max-w-sm items-center gap-3 rounded-xl border bg-white p-4 shadow-xl"
          :class="toast.type === 'success' ? 'border-green-200' : 'border-red-200'"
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
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.5"
              class="h-5 w-5"
            >
              <path d="m5 12 4 4L19 6" />
            </svg>

            <svg
              v-else
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.5"
              class="h-5 w-5"
            >
              <path d="M12 8v4m0 4h.01M5 19h14" />
            </svg>
          </div>

          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-slate-800">
              {{ toast.type === "success" ? "Berhasil" : "Terjadi Kesalahan" }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500">
              {{ toast.message }}
            </p>
          </div>

          <button
            type="button"
            @click="toast.show = false"
            class="text-slate-400 transition hover:text-slate-700"
          >
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              class="h-4 w-4"
            >
              <path d="m18 6-12 12M6 6l12 12" />
            </svg>
          </button>
        </div>
      </Transition>
    </Teleport>
  </DashboardLayout>
</template>
