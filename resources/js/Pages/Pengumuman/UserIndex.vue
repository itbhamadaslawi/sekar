<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import DashboardLayout from "../../Layouts/DashboardLayout.vue";
import {
  Megaphone,
  CalendarDays,
  Search,
  ArrowRight,
  FileText,
  UserRound,
  ChevronLeft,
  ChevronRight,
  Bell,
} from "lucide-vue-next";

defineOptions({
  layout: DashboardLayout,
});

const props = defineProps({
  pengumuman: {
    type: Object,
    default: () => ({
      data: [],
      links: [],
      current_page: 1,
      last_page: 1,
      total: 0,
    }),
  },
  filters: {
    type: Object,
    default: () => ({
      search: "",
    }),
  },
});

const search = ref(props.filters.search || "");

let timer = null;

watch(search, (value) => {
  clearTimeout(timer);

  timer = setTimeout(() => {
    router.get(
      "/pengumuman",
      { search: value || undefined },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
      }
    );
  }, 400);
});

const formatTanggal = (tanggal) => {
  if (!tanggal) return "-";

  const date = new Date(`${String(tanggal).substring(0, 10)}T00:00:00`);

  if (Number.isNaN(date.getTime())) return tanggal;

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(date);
};

const detailUrl = (item) => {
  return `/pengumuman/${item.id || item.id_pengumuman}`;
};
</script>

<template>
  <Head title="Pengumuman" />

  <div class="space-y-6 pb-10">
    <!-- HEADER -->
    <section
      class="relative overflow-hidden rounded-2xl bg-[#14532D] p-6 text-white sm:p-8"
    >
      <div
        class="absolute -right-12 -top-16 h-56 w-56 rounded-full border-[30px] border-white/5"
      ></div>

      <div class="relative z-10">
        <div class="flex items-center gap-3">
          <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10">
            <Megaphone class="h-6 w-6 text-[#FDE68A]" />
          </div>

          <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-green-100">
              Informasi Institusi
            </p>
            <h1 class="mt-1 text-2xl font-bold">Pengumuman</h1>
          </div>
        </div>

        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-green-100">
          Informasi dan pemberitahuan resmi Universitas Bhamada Slawi. Silakan periksa
          pengumuman terbaru secara berkala.
        </p>
      </div>
    </section>

    <!-- PENCARIAN -->
    <section class="rounded-2xl border border-[#E8EDE5] bg-white p-4 sm:p-5">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-sm font-bold text-slate-800">Daftar Pengumuman</h2>
          <p class="mt-1 text-xs text-slate-500">
            {{ pengumuman.total || 0 }} pengumuman diterbitkan
          </p>
        </div>

        <div class="relative w-full sm:max-w-sm">
          <Search
            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
          />

          <input
            v-model="search"
            type="text"
            placeholder="Cari pengumuman..."
            class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-4 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
          />
        </div>
      </div>
    </section>

    <!-- LIST PENGUMUMAN -->
    <section v-if="pengumuman.data?.length" class="space-y-4">
      <article
        v-for="item in pengumuman.data"
        :key="item.id || item.id_pengumuman"
        class="rounded-2xl border border-[#E8EDE5] bg-white p-5 transition hover:border-green-200 hover:shadow-md sm:p-6"
      >
        <div class="flex items-start gap-4">
          <div
            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700 sm:flex"
          >
            <Megaphone class="h-6 w-6" />
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <span
                class="rounded-full bg-green-50 px-3 py-1 text-[10px] font-bold text-green-700"
              >
                <span class="flex items-center gap-1">
                  <Bell class="h-3 w-3" />
                  TERBIT
                </span>
              </span>

              <span class="flex items-center gap-1 text-xs text-slate-400">
                <CalendarDays class="h-3.5 w-3.5" />
                {{ formatTanggal(item.tanggal) }}
              </span>
            </div>

            <h3 class="mt-3 text-base font-bold leading-snug text-slate-800">
              {{ item.judul }}
            </h3>

            <p
              class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-600"
            >
              {{ item.pengumuman }}
            </p>

            <div
              class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4"
            >
              <div class="flex items-center gap-2 text-xs text-slate-400">
                <UserRound class="h-4 w-4" />
                {{ item.oleh || "Administrator" }}
              </div>

              <Link
                :href="detailUrl(item)"
                class="inline-flex items-center gap-2 rounded-xl bg-[#14532D] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-green-800"
              >
                Baca Selengkapnya
                <ArrowRight class="h-4 w-4" />
              </Link>
            </div>
          </div>
        </div>
      </article>
    </section>

    <!-- KOSONG -->
    <section
      v-else
      class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center"
    >
      <div
        class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-green-50 text-green-700"
      >
        <FileText class="h-8 w-8" />
      </div>

      <h3 class="mt-4 text-sm font-bold text-slate-700">
        {{ search ? "Pengumuman Tidak Ditemukan" : "Belum Ada Pengumuman" }}
      </h3>

      <p class="mt-1 text-xs text-slate-400">
        {{
          search
            ? "Coba gunakan kata kunci pencarian lainnya."
            : "Pengumuman terbaru akan ditampilkan di halaman ini."
        }}
      </p>
    </section>

    <!-- PAGINATION -->
    <section
      v-if="pengumuman.last_page > 1"
      class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E8EDE5] bg-white p-4"
    >
      <p class="text-xs text-slate-500">
        Halaman {{ pengumuman.current_page }} dari {{ pengumuman.last_page }}
      </p>

      <div class="flex items-center gap-2">
        <template v-for="(link, index) in pengumuman.links" :key="index">
          <Link
            v-if="link.url && (index === 0 || index === pengumuman.links.length - 1)"
            :href="link.url"
            preserve-scroll
            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-green-600 hover:bg-green-50"
            :class="{
              'pointer-events-none opacity-40': !link.url,
            }"
          >
            <ChevronLeft v-if="index === 0" class="h-4 w-4" />
            <ChevronRight v-else class="h-4 w-4" />
          </Link>

          <Link
            v-else-if="link.url && !isNaN(Number(link.label))"
            :href="link.url"
            preserve-scroll
            class="flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-xs font-semibold transition"
            :class="
              link.active
                ? 'border-[#14532D] bg-[#14532D] text-white'
                : 'border-slate-200 text-slate-600 hover:bg-green-50'
            "
          >
            {{ link.label }}
          </Link>
        </template>
      </div>
    </section>

    <!-- FOOTER -->
    <footer class="border-t border-slate-100 pt-5 text-center">
      <p class="text-xs text-slate-400">
        © {{ new Date().getFullYear() }} SEKAR · UNIVERSITAS BHAMADA SLAWI
      </p>
    </footer>
  </div>
</template>
