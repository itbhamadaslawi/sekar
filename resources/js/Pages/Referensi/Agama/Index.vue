<script setup>
import { ref, computed, watch, onUnmounted } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

const props = defineProps({
  agama: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// ========================================
// STATE
// ========================================

const search = ref(props.filters?.search ?? "");

const modalOpen = ref(false);
const editing = ref(false);
const selectedAgama = ref(null);

const loading = ref(false);
const processingDelete = ref(null);
const showDeleteConfirm = ref(false);

const toast = ref({
  show: false,
  message: "",
  type: "success",
});

let searchTimer = null;
let toastTimer = null;

// ========================================
// FORM
// ========================================

const form = useForm({
  agama: "",
  keterangan: "",
});

// ========================================
// TOAST NOTIFICATION
// ========================================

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

const closeToast = () => {
  clearTimeout(toastTimer);
  toast.value.show = false;
};

// ========================================
// SEARCH
// ========================================

watch(search, (value) => {
  clearTimeout(searchTimer);

  searchTimer = setTimeout(() => {
    loading.value = true;

    router.get(
      "/referensi/agama",
      {
        search: value || undefined,
      },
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

// ========================================
// MODAL CREATE
// ========================================

const openCreate = () => {
  editing.value = false;
  selectedAgama.value = null;

  form.reset();
  form.clearErrors();

  modalOpen.value = true;
};

// ========================================
// MODAL EDIT
// ========================================

const openEdit = (item) => {
  editing.value = true;
  selectedAgama.value = item;

  form.clearErrors();

  form.agama = item.agama;
  form.keterangan = item.keterangan;

  modalOpen.value = true;
};

// ========================================
// CLOSE MODAL
// ========================================

const closeModal = () => {
  if (form.processing) return;

  modalOpen.value = false;

  form.reset();
  form.clearErrors();

  selectedAgama.value = null;
};

// ========================================
// SUBMIT CREATE / UPDATE
// ========================================

const submit = () => {
  const isEditing = editing.value;

  const url = isEditing
    ? `/referensi/agama/${selectedAgama.value.id_agama}`
    : "/referensi/agama";

  const options = {
    preserveScroll: true,

    onSuccess: () => {
      modalOpen.value = false;

      form.reset();
      form.clearErrors();

      selectedAgama.value = null;

      showToast(
        isEditing ? "Data agama berhasil diperbarui." : "Data agama berhasil ditambahkan."
      );
    },

    onError: () => {
      showToast("Periksa kembali data yang kamu masukkan.", "error");
    },
  };

  if (isEditing) {
    form.put(url, options);
  } else {
    form.post(url, options);
  }
};

// ========================================
// DELETE CONFIRMATION
// ========================================

const confirmDelete = (item) => {
  selectedAgama.value = item;
  showDeleteConfirm.value = true;
};

const closeDeleteConfirm = () => {
  if (processingDelete.value !== null) return;

  showDeleteConfirm.value = false;
  selectedAgama.value = null;
};

// ========================================
// DELETE DATA
// ========================================

const deleteAgama = () => {
  if (!selectedAgama.value) return;

  const id = selectedAgama.value.id_agama;

  processingDelete.value = id;

  router.delete(`/referensi/agama/${id}`, {
    preserveScroll: true,

    onSuccess: () => {
      showToast("Data agama berhasil dihapus.");
    },

    onError: () => {
      showToast("Data agama gagal dihapus.", "error");
    },

    onFinish: () => {
      processingDelete.value = null;
      showDeleteConfirm.value = false;
      selectedAgama.value = null;
    },
  });
};

// ========================================
// PAGINATION
// ========================================

const changePage = (url) => {
  if (!url || loading.value) return;

  loading.value = true;

  router.visit(url, {
    preserveScroll: true,

    onFinish: () => {
      loading.value = false;
    },
  });
};

const paginationLinks = computed(() => {
  return (props.agama?.links ?? []).filter(
    (link) => link.label !== "&laquo; Previous" && link.label !== "Next &raquo;"
  );
});

const isFirstPage = computed(() => {
  return props.agama?.current_page === 1;
});

const isLastPage = computed(() => {
  return props.agama?.current_page === props.agama?.last_page;
});

onUnmounted(() => {
  clearTimeout(searchTimer);
  clearTimeout(toastTimer);
});
</script>

<template>
  <Head title="Referensi Agama" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- PAGE HEADER -->
      <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <div class="flex items-center gap-2 text-xs font-semibold text-green-700">
            <span>MASTER DATA</span>
            <span class="text-slate-300">/</span>
            <span class="text-yellow-600">REFERENSI</span>
          </div>

          <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">
            Referensi Agama
          </h1>

          <p class="mt-1 text-sm text-slate-500">
            Kelola data referensi agama untuk keperluan kepegawaian.
          </p>
        </div>

        <button
          @click="openCreate"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-green-900 active:scale-[0.98]"
        >
          <svg
            class="h-5 w-5"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <path d="M12 5v14M5 12h14" stroke-linecap="round" />
          </svg>

          Tambah Agama
        </button>
      </div>
      <!-- SUMMARY -->
      <div class="grid grid-cols-12 gap-4">
        <div
          class="col-span-12 relative overflow-hidden rounded-2xl border border-green-100 bg-white p-5 shadow-sm"
        >
          <div class="relative z-10 flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Total Referensi Agama</p>

              <h3 class="mt-2 text-3xl font-bold text-slate-800">
                {{ new Intl.NumberFormat("id-ID").format(agama.total ?? 0) }}
              </h3>

              <p class="mt-1 text-xs text-slate-400">Seluruh data agama terdaftar</p>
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
                  d="M12 3a9 9 0 1 0 9 9"
                />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3h5v5" />
              </svg>
            </div>
          </div>

          <div
            class="absolute -right-8 -bottom-10 h-32 w-32 rounded-full bg-green-50 opacity-70"
          ></div>
        </div>
      </div>

      <!-- TABLE CARD -->
      <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <!-- TOOLBAR -->
        <div
          class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-slate-800">Daftar Agama</h2>

            <p class="mt-1 text-xs text-slate-500">
              Data referensi agama yang terdaftar di sistem.
            </p>
          </div>

          <div class="relative w-full sm:max-w-xs">
            <svg
              class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="11" cy="11" r="7" />
              <path d="m16 16 4 4" stroke-linecap="round" />
            </svg>

            <input
              v-model="search"
              type="text"
              placeholder="Cari agama..."
              class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-green-600 focus:bg-white focus:ring-2 focus:ring-green-100"
            />
          </div>
        </div>

        <!-- TABLE -->
        <div class="overflow-x-auto">
          <table class="w-full min-w-[650px] text-left text-sm">
            <thead
              class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500"
            >
              <tr>
                <th class="w-16 px-6 py-4">No.</th>
                <th class="px-6 py-4">Nama Agama</th>
                <th class="px-6 py-4">Keterangan</th>
                <th class="w-36 px-6 py-4 text-center">Aksi</th>
              </tr>
            </thead>

            <!-- SKELETON LOADING -->
            <tbody v-if="loading">
              <tr v-for="n in 5" :key="n" class="border-t border-slate-100">
                <td class="px-6 py-5">
                  <div class="h-4 w-6 animate-pulse rounded bg-slate-200"></div>
                </td>

                <td class="px-6 py-5">
                  <div class="flex items-center gap-3">
                    <div class="h-9 w-9 animate-pulse rounded-xl bg-slate-200"></div>
                    <div class="h-4 w-32 animate-pulse rounded bg-slate-200"></div>
                  </div>
                </td>

                <td class="px-6 py-5">
                  <div class="h-4 w-48 animate-pulse rounded bg-slate-200"></div>
                </td>

                <td class="px-6 py-5">
                  <div
                    class="mx-auto h-8 w-20 animate-pulse rounded-lg bg-slate-200"
                  ></div>
                </td>
              </tr>
            </tbody>

            <!-- DATA -->
            <tbody v-else-if="agama.data?.length">
              <tr
                v-for="(item, index) in agama.data"
                :key="item.id_agama"
                class="border-t border-slate-100 transition hover:bg-green-50/40"
              >
                <td class="px-6 py-4 text-slate-400">
                  {{ agama.from + index }}
                </td>

                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <div
                      class="flex h-9 w-9 items-center justify-center rounded-xl bg-green-50 text-sm font-bold text-green-800"
                    >
                      {{ item.agama.charAt(0).toUpperCase() }}
                    </div>

                    <span class="font-semibold text-slate-700">
                      {{ item.agama }}
                    </span>
                  </div>
                </td>

                <td class="px-6 py-4 text-slate-500">
                  <span class="line-clamp-2">
                    {{ item.keterangan }}
                  </span>
                </td>

                <td class="px-6 py-4">
                  <div class="flex items-center justify-center gap-2">
                    <!-- EDIT -->
                    <button
                      @click="openEdit(item)"
                      title="Edit"
                      class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-yellow-50 hover:text-yellow-700"
                    >
                      <svg
                        class="h-4 w-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                      >
                        <path
                          d="m14 6 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        />
                      </svg>
                    </button>

                    <!-- DELETE -->
                    <button
                      @click="confirmDelete(item)"
                      title="Hapus"
                      class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-red-50 hover:text-red-600"
                    >
                      <svg
                        class="h-4 w-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                      >
                        <path
                          d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>

            <!-- EMPTY STATE -->
            <tbody v-else>
              <tr>
                <td colspan="4" class="px-6 py-16 text-center">
                  <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"
                  >
                    <svg
                      class="h-7 w-7"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.5"
                    >
                      <path
                        d="M4 5h16v14H4zM8 9h8M8 13h5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                    </svg>
                  </div>

                  <h3 class="mt-4 font-semibold text-slate-700">Data tidak ditemukan</h3>

                  <p class="mt-1 text-sm text-slate-400">
                    Belum ada data agama yang tersedia.
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-xs text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ agama.from ?? 0 }}</span>
            sampai
            <span class="font-semibold text-slate-700">{{ agama.to ?? 0 }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ agama.total }}</span>
            data
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <button
              @click="changePage(agama.prev_page_url)"
              :disabled="!agama.prev_page_url || loading || isFirstPage"
              class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-green-50 disabled:cursor-not-allowed disabled:opacity-40"
            >
              Sebelumnya
            </button>

            <button
              v-for="(link, index) in paginationLinks"
              :key="index"
              @click="changePage(link.url)"
              :disabled="!link.url || loading"
              class="min-w-9 rounded-lg border px-3 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-40"
              :class="
                link.active
                  ? 'border-green-800 bg-green-800 text-white'
                  : 'border-slate-200 text-slate-600 hover:bg-green-50'
              "
              v-html="link.label"
            />

            <button
              @click="changePage(agama.next_page_url)"
              :disabled="!agama.next_page_url || loading || isLastPage"
              class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-green-50 disabled:cursor-not-allowed disabled:opacity-40"
            >
              Berikutnya
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ================================== -->
    <!-- MODAL TAMBAH / EDIT -->
    <!-- ================================== -->

    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150"
        leave-to-class="opacity-0"
      >
        <div
          v-if="modalOpen"
          class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
          @click.self="closeModal"
        >
          <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <!-- MODAL HEADER -->
            <div
              class="flex items-center justify-between border-b border-slate-100 px-6 py-5"
            >
              <div>
                <h3 class="font-bold text-slate-800">
                  {{ editing ? "Edit Agama" : "Tambah Agama" }}
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                  Lengkapi informasi referensi agama.
                </p>
              </div>

              <button
                @click="closeModal"
                :disabled="form.processing"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:opacity-40"
              >
                <svg
                  class="h-5 w-5"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path d="m18 6-12 12M6 6l12 12" stroke-linecap="round" />
                </svg>
              </button>
            </div>

            <!-- FORM -->
            <form @submit.prevent="submit" class="space-y-5 p-6">
              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Nama Agama
                  <span class="text-red-500">*</span>
                </label>

                <input
                  v-model="form.agama"
                  type="text"
                  maxlength="50"
                  placeholder="Contoh: Islam"
                  :disabled="form.processing"
                  class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100 disabled:bg-slate-50"
                  :class="{ 'border-red-400': form.errors.agama }"
                />

                <p v-if="form.errors.agama" class="mt-1.5 text-xs text-red-600">
                  {{ form.errors.agama }}
                </p>
              </div>

              <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                  Keterangan
                  <span class="text-red-500">*</span>
                </label>

                <textarea
                  v-model="form.keterangan"
                  rows="4"
                  placeholder="Masukkan keterangan agama..."
                  :disabled="form.processing"
                  class="w-full resize-none rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100 disabled:bg-slate-50"
                  :class="{ 'border-red-400': form.errors.keterangan }"
                ></textarea>

                <p v-if="form.errors.keterangan" class="mt-1.5 text-xs text-red-600">
                  {{ form.errors.keterangan }}
                </p>
              </div>

              <!-- FORM FOOTER -->
              <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <button
                  type="button"
                  @click="closeModal"
                  :disabled="form.processing"
                  class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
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
                    viewBox="0 0 24 24"
                    fill="none"
                  >
                    <circle
                      cx="12"
                      cy="12"
                      r="9"
                      stroke="currentColor"
                      stroke-opacity=".25"
                      stroke-width="3"
                    />
                    <path
                      d="M21 12a9 9 0 0 0-9-9"
                      stroke="currentColor"
                      stroke-width="3"
                      stroke-linecap="round"
                    />
                  </svg>

                  {{ form.processing ? "Menyimpan..." : "Simpan Data" }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- ================================== -->
    <!-- MODAL KONFIRMASI HAPUS -->
    <!-- ================================== -->

    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150"
        leave-to-class="opacity-0"
      >
        <div
          v-if="showDeleteConfirm"
          class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
          @click.self="closeDeleteConfirm"
        >
          <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
            <div
              class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50 text-red-600"
            >
              <svg
                class="h-7 w-7"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  d="M12 9v4m0 4h.01M10.3 3.8 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.2a2 2 0 0 0-3.4 0Z"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
              </svg>
            </div>

            <h3 class="mt-4 text-lg font-bold text-slate-800">Hapus Data Agama?</h3>

            <p class="mt-2 text-sm leading-relaxed text-slate-500">
              Data
              <strong class="text-slate-700">
                {{ selectedAgama?.agama }}
              </strong>
              akan dihapus secara permanen.
            </p>

            <div class="mt-6 flex justify-center gap-3">
              <button
                @click="closeDeleteConfirm"
                :disabled="processingDelete !== null"
                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40"
              >
                Batal
              </button>

              <button
                @click="deleteAgama"
                :disabled="processingDelete !== null"
                class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
              >
                {{ processingDelete !== null ? "Menghapus..." : "Ya, Hapus" }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- ================================== -->
    <!-- TOAST NOTIFICATION -->
    <!-- ================================== -->

    <Teleport to="body">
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
          class="fixed right-5 top-5 z-[200] flex w-[calc(100%-40px)] max-w-sm items-start gap-3 rounded-2xl border border-slate-100 bg-white p-4 shadow-xl"
        >
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
            :class="
              toast.type === 'success'
                ? 'bg-green-50 text-green-700'
                : 'bg-red-50 text-red-600'
            "
          >
            <svg
              v-if="toast.type === 'success'"
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>

            <svg
              v-else
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M12 9v4m0 4h.01M10.3 3.8 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.2a2 2 0 0 0-3.4 0Z"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>

          <div class="min-w-0 flex-1 pt-0.5">
            <p class="text-sm font-bold text-slate-800">
              {{ toast.type === "success" ? "Berhasil!" : "Terjadi Kesalahan" }}
            </p>

            <p class="mt-1 text-xs leading-relaxed text-slate-500">
              {{ toast.message }}
            </p>
          </div>

          <button
            @click="closeToast"
            class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
          >
            <svg
              class="h-4 w-4"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="m18 6-12 12M6 6l12 12" stroke-linecap="round" />
            </svg>
          </button>
        </div>
      </Transition>
    </Teleport>
  </DashboardLayout>
</template>
