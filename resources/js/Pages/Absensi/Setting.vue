<script setup>
import { ref, watch, onUnmounted } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
  ArrowLeft,
  Search,
  RefreshCw,
  Save,
  Settings,
  Users,
  Building2,
  CheckCircle2,
  AlertCircle,
  X,
} from "lucide-vue-next";

const props = defineProps({
  pegawai: Object,
  departemen: Array,
  filters: Object,
  summary: Object,
});

const URL_ABSENSI = "/kepegawaian/presensi";

const search = ref(props.filters?.search ?? "");
const departemenFilter = ref(props.filters?.jenis_pegawai ?? "");

const selected = ref(
  (props.pegawai?.data ?? [])
    .filter((item) => item.is_struktural)
    .map((item) => item.kode)
);

const saving = ref(false);

// TOAST
const toast = ref({
  show: false,
  type: "success",
  message: "",
});

let toastTimer = null;
let searchTimer = null;

const showToast = (message, type = "success") => {
  clearTimeout(toastTimer);

  toast.value = {
    show: true,
    type,
    message,
  };

  toastTimer = setTimeout(() => {
    toast.value.show = false;
  }, 3000);
};

const closeToast = () => {
  clearTimeout(toastTimer);
  toast.value.show = false;
};

// FILTER
watch([search, departemenFilter], () => {
  clearTimeout(searchTimer);

  searchTimer = setTimeout(() => {
    router.get(
      `${URL_ABSENSI}/setting`,
      {
        search: search.value || undefined,
        jenis_pegawai: departemenFilter.value || undefined,
      },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
      }
    );
  }, 400);
});

// UPDATE CHECKBOX BERDASARKAN DATA HALAMAN
watch(
  () => props.pegawai,
  (value) => {
    selected.value = (value?.data ?? [])
      .filter((item) => item.is_struktural)
      .map((item) => item.kode);
  }
);

// PILIH / BATAL PILIH PEGAWAI
const togglePegawai = (kode) => {
  if (selected.value.includes(kode)) {
    selected.value = selected.value.filter((item) => item !== kode);
  } else {
    selected.value.push(kode);
  }
};

// PILIH SEMUA DI HALAMAN AKTIF
const pilihSemua = () => {
  const semuaKode = (props.pegawai?.data ?? []).map((item) => item.kode);

  const semuaTerpilih = semuaKode.every((kode) => selected.value.includes(kode));

  if (semuaTerpilih) {
    selected.value = selected.value.filter((kode) => !semuaKode.includes(kode));
  } else {
    selected.value = [...new Set([...selected.value, ...semuaKode])];
  }
};

// SIMPAN PENGATURAN
const simpan = () => {
  if (saving.value) return;

  const kodeHalaman = (props.pegawai?.data ?? []).map((item) => item.kode);

  saving.value = true;

  router.post(
    `${URL_ABSENSI}/setting`,
    {
      kode_halaman: kodeHalaman,
      kode_struktural: selected.value,
    },
    {
      preserveScroll: true,

      onSuccess: () => {
        showToast("Pengaturan absensi berhasil disimpan.", "success");
      },

      onError: () => {
        showToast("Pengaturan absensi gagal disimpan.", "error");
      },

      onFinish: () => {
        saving.value = false;
      },
    }
  );
};

// RESET FILTER
const resetFilter = () => {
  search.value = "";
  departemenFilter.value = "";
};

// PAGINATION
const pindahHalaman = (url) => {
  if (url) {
    router.visit(url, {
      preserveScroll: true,
      preserveState: true,
    });
  }
};

// NAMA LENGKAP
const namaLengkap = (item) => {
  return [item.nama, item.nama_belakang].filter(Boolean).join(" ");
};

onUnmounted(() => {
  clearTimeout(searchTimer);
  clearTimeout(toastTimer);
});
</script>

<template>
  <Head title="Setting Absensi" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- TOAST NOTIFICATION -->
      <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-[-10px] opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="translate-y-[-10px] opacity-0"
      >
        <div
          v-if="toast.show"
          class="fixed right-5 top-5 z-[100] flex w-[calc(100%-40px)] max-w-sm items-start gap-3 rounded-xl border bg-white p-4 shadow-xl"
          :class="toast.type === 'success' ? 'border-green-200' : 'border-red-200'"
        >
          <div
            class="rounded-full p-2"
            :class="
              toast.type === 'success'
                ? 'bg-green-100 text-green-700'
                : 'bg-red-100 text-red-700'
            "
          >
            <CheckCircle2 v-if="toast.type === 'success'" class="h-5 w-5" />

            <AlertCircle v-else class="h-5 w-5" />
          </div>

          <div class="min-w-0 flex-1">
            <p
              class="text-sm font-semibold"
              :class="toast.type === 'success' ? 'text-green-800' : 'text-red-800'"
            >
              {{ toast.type === "success" ? "Berhasil" : "Gagal" }}
            </p>

            <p class="mt-1 text-sm text-gray-600">
              {{ toast.message }}
            </p>
          </div>

          <button
            type="button"
            @click="closeToast"
            class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
          >
            <X class="h-4 w-4" />
          </button>
        </div>
      </Transition>

      <!-- HEADER -->
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="flex items-center gap-2 text-sm text-gray-500">
            <Settings class="h-4 w-4" />
            Kepegawaian / Presensi / Setting
          </div>

          <h1 class="mt-2 text-2xl font-bold text-green-900">Setting Absensi</h1>

          <p class="mt-1 text-sm text-gray-500">
            Pilih pegawai yang termasuk dalam kategori struktural.
          </p>
        </div>

        <a
          :href="URL_ABSENSI"
          class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
        >
          <ArrowLeft class="h-4 w-4" />
          Kembali
        </a>
      </div>

      <!-- SUMMARY -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Pegawai</p>

              <h2 class="mt-2 text-2xl font-bold text-gray-800">
                {{ summary?.total ?? 0 }}
              </h2>
            </div>

            <div class="rounded-xl bg-green-50 p-3">
              <Users class="h-6 w-6 text-green-700" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Pegawai Struktural</p>

              <h2 class="mt-2 text-2xl font-bold text-green-700">
                {{ summary?.struktural ?? 0 }}
              </h2>
            </div>

            <div class="rounded-xl bg-yellow-50 p-3">
              <CheckCircle2 class="h-6 w-6 text-yellow-600" />
            </div>
          </div>
        </div>
      </div>

      <!-- FILTER -->
      <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div class="md:col-span-2">
            <label class="mb-2 block text-sm font-medium text-gray-700">
              Cari Pegawai
            </label>

            <div class="relative">
              <Search
                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />

              <input
                v-model="search"
                type="text"
                placeholder="Cari kode, nama, atau departemen..."
                class="w-full rounded-lg border border-gray-300 py-2.5 pl-10 pr-4 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
              />
            </div>
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
              Departemen
            </label>

            <select
              v-model="departemenFilter"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
            >
              <option value="">Semua Departemen</option>

              <option v-for="item in departemen" :key="item" :value="item">
                {{ item }}
              </option>
            </select>
          </div>
        </div>

        <div class="mt-3 flex justify-end">
          <button
            type="button"
            @click="resetFilter"
            class="inline-flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-green-700"
          >
            <RefreshCw class="h-4 w-4" />
            Reset Filter
          </button>
        </div>
      </div>

      <!-- TABLE -->
      <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div
          class="flex flex-col gap-3 border-b border-gray-200 p-5 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-gray-800">Daftar Pengaturan Pegawai</h2>

            <p class="mt-1 text-sm text-gray-500">
              Centang pegawai yang memiliki jabatan struktural.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <span
              class="rounded-lg bg-green-50 px-3 py-2 text-sm font-semibold text-green-800"
            >
              {{ selected.length }} dipilih
            </span>

            <button
              type="button"
              @click="simpan"
              :disabled="saving"
              class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <Save class="h-4 w-4" />

              {{ saving ? "Menyimpan..." : "Simpan Pengaturan" }}
            </button>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-green-50">
              <tr>
                <th class="w-12 px-4 py-3 text-center">
                  <input
                    type="checkbox"
                    @change="pilihSemua"
                    :checked="
                      pegawai?.data?.length > 0 &&
                      pegawai.data.every((item) => selected.includes(item.kode))
                    "
                    class="h-4 w-4 rounded border-gray-300 text-green-700 focus:ring-green-600"
                  />
                </th>

                <th
                  class="px-4 py-3 text-left text-xs font-bold uppercase text-green-900"
                >
                  No
                </th>

                <th
                  class="px-4 py-3 text-left text-xs font-bold uppercase text-green-900"
                >
                  Kode
                </th>

                <th
                  class="px-4 py-3 text-left text-xs font-bold uppercase text-green-900"
                >
                  Nama Pegawai
                </th>

                <th
                  class="px-4 py-3 text-left text-xs font-bold uppercase text-green-900"
                >
                  Departemen
                </th>

                <th
                  class="px-4 py-3 text-center text-xs font-bold uppercase text-green-900"
                >
                  Struktural
                </th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="(item, index) in pegawai?.data ?? []"
                :key="item.kode"
                class="transition hover:bg-green-50/50"
              >
                <td class="px-4 py-3 text-center">
                  <input
                    type="checkbox"
                    :checked="selected.includes(item.kode)"
                    @change="togglePegawai(item.kode)"
                    class="h-4 w-4 rounded border-gray-300 text-green-700 focus:ring-green-600"
                  />
                </td>

                <td class="px-4 py-3 text-gray-500">
                  {{ (pegawai.from ?? 1) + index }}
                </td>

                <td class="px-4 py-3 font-medium text-gray-700">
                  {{ item.kode }}
                </td>

                <td class="px-4 py-3 font-medium text-gray-800">
                  {{ namaLengkap(item) || "-" }}
                </td>

                <td class="px-4 py-3 text-gray-600">
                  <div class="flex items-center gap-2">
                    <Building2 class="h-4 w-4 text-gray-400" />
                    {{ item.nama_departemen || "-" }}
                  </div>
                </td>

                <td class="px-4 py-3 text-center">
                  <span
                    v-if="selected.includes(item.kode)"
                    class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800"
                  >
                    Struktural
                  </span>

                  <span
                    v-else
                    class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600"
                  >
                    Non Struktural
                  </span>
                </td>
              </tr>

              <tr v-if="!pegawai?.data?.length">
                <td colspan="6" class="px-4 py-12 text-center text-gray-500">
                  Tidak ada data pegawai.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          v-if="pegawai?.links?.length"
          class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-sm text-gray-500">
            Menampilkan

            <span class="font-semibold text-gray-700">
              {{ pegawai.from ?? 0 }}
            </span>

            sampai

            <span class="font-semibold text-gray-700">
              {{ pegawai.to ?? 0 }}
            </span>

            dari

            <span class="font-semibold text-gray-700">
              {{ pegawai.total ?? 0 }}
            </span>

            pegawai
          </p>

          <div class="flex flex-wrap gap-1">
            <button
              v-for="(link, index) in pegawai.links"
              :key="index"
              type="button"
              @click="pindahHalaman(link.url)"
              :disabled="!link.url"
              v-html="link.label.replace('&laquo;', '‹').replace('&raquo;', '›')"
              :class="[
                'min-w-9 rounded-lg border px-3 py-2 text-sm',
                link.active
                  ? 'border-green-700 bg-green-700 text-white'
                  : 'border-gray-200 bg-white text-gray-600 hover:bg-green-50',
                !link.url ? 'cursor-not-allowed opacity-40' : '',
              ]"
            />
          </div>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
