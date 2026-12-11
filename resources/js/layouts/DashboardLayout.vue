<script setup>
import { ref, computed, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import UbahPasswordModal from "@/Components/Modal/UbahPasswordModal.vue";

const page = usePage();

const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const profileMenuOpen = ref(false);
const notificationOpen = ref(false);
const passwordModalOpen = ref(false);

// ==========================================
// URL AKTIF TANPA QUERY PARAMETER
// ==========================================

const currentPath = computed(() => {
  return (page.url || "/").split("?")[0].split("#")[0].replace(/\/+$/, "") || "/";
});

// ==========================================
// NOTIFIKASI PENGUMUMAN
// ==========================================

const pengumumanNotif = computed(
  () =>
    page.props.pengumumanNotif ?? {
      unread_count: 0,
      items: [],
    }
);

const unreadCount = computed(() => Number(pengumumanNotif.value.unread_count ?? 0));

const notificationItems = computed(() => pengumumanNotif.value.items ?? []);

const formatNotificationDate = (date) => {
  if (!date) return "";

  const parsed = new Date(date);

  if (isNaN(parsed.getTime())) return "";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(parsed);
};

// ==========================================
// ROLE USER
// ==========================================

const roleNames = computed(() =>
  (page.props.auth?.user?.roles ?? []).map((role) => role.name)
);

const isSuperAdmin = computed(() => roleNames.value.includes("superadmin"));

const isAdmin = computed(() => roleNames.value.includes("admin"));

const isUser = computed(() => roleNames.value.includes("user"));

// ==========================================
// PERMISSION
// ==========================================

const permissions = computed(() => page.props.auth?.permissions ?? []);

const can = (permission) => {
  if (!permission) return true;

  return permissions.value.includes(permission);
};

// ==========================================
// DROPDOWN SIDEBAR
// ==========================================

const dropdowns = ref({
  "/pegawai":
    currentPath.value === "/pegawai" || currentPath.value.startsWith("/pegawai/"),

  "/pegawai/dosen":
    currentPath.value === "/pegawai/dosen" ||
    currentPath.value.startsWith("/pegawai/dosen/"),

  "/pegawai/sertifikat":
    currentPath.value === "/pegawai/sertifikat" ||
    currentPath.value.startsWith("/pegawai/sertifikat/"),

  "/referensi":
    currentPath.value === "/referensi" || currentPath.value.startsWith("/referensi/"),

  "/kepegawaian":
    currentPath.value === "/kepegawaian" || currentPath.value.startsWith("/kepegawaian/"),

  "/pengaturan":
    currentPath.value === "/pengaturan" || currentPath.value.startsWith("/pengaturan/"),
});

watch(currentPath, (path) => {
  Object.keys(dropdowns.value).forEach((route) => {
    if (path === route || path.startsWith(`${route}/`)) {
      dropdowns.value[route] = true;
    }
  });
});

// ==========================================
// MENU SIDEBAR ADMIN & SUPERADMIN
// ==========================================

const menuGroups = [
  {
    title: "MENU UTAMA",
    items: [
      {
        label: "Dashboard",
        icon: "grid",
        route: "/dashboard",
        permission: "dashboard.view",
        roles: ["superadmin", "admin", "user"],
      },
      {
        label: "Infografis",
        icon: "chart",
        route: "/infografis",
        roles: ["superadmin", "admin"],
      },
      {
        label: "Pengumuman",
        icon: "megaphone",
        route: "/pengumuman",
        permission: "pengumuman.view",
        roles: ["superadmin", "admin", "user"],
      },
      {
        label: "Data Saya",
        icon: "users",
        route: "/data-saya",
        roles: ["superadmin", "admin", "user"],
      },
      {
        label: "Data Pegawai",
        icon: "users",
        route: "/pegawai",
        permission: "pegawai.view",
        roles: ["superadmin", "admin", "user"],
        children: [
          {
            label: "Semua Pegawai",
            route: "/pegawai",
            permission: "pegawai.view",
          },
          {
            label: "Dosen",
            route: "/pegawai/dosen",
            permission: "pegawai.view",
            children: [
              {
                label: "Seluruh Dosen",
                route: "/pegawai/dosen",
                permission: "pegawai.view",
              },
              {
                label: "Sertifikasi Dosen",
                route: "/pegawai/dosen/sertifikasi",
                permission: "pegawai.view",
              },
            ],
          },
          {
            label: "Sertifikat",
            route: "/pegawai/sertifikat",
            permission: "pegawai.view",
            children: [
              {
                label: "Sertifikat Pendidik",
                route: "/pegawai/sertifikat/pendidik",
                permission: "pegawai.view",
              },
              {
                label: "Sertifikat Kompetensi",
                route: "/pegawai/sertifikat/kompetensi",
                permission: "pegawai.view",
              },
              {
                label: "Sertifikat Tendik",
                route: "/pegawai/sertifikat/tendik",
                permission: "pegawai.view",
              },
            ],
          },
        ],
      },
      {
        label: "Referensi",
        icon: "reference",
        route: "/referensi",
        permission: "referensi.view",
        roles: ["superadmin", "admin"],
        children: [
          {
            label: "Agama",
            route: "/referensi/agama",
            permission: "referensi.view",
          },
          {
            label: "Pendidikan",
            route: "/referensi/pendidikan",
            permission: "referensi.view",
          },
          {
            label: "Kepangkatan",
            route: "/referensi/kepangkatan",
            permission: "referensi.view",
          },
          {
            label: "Dokumen",
            route: "/referensi/dokumen",
            permission: "referensi.view",
          },
          {
            label: "Penempatan",
            route: "/referensi/penempatan",
            permission: "referensi.view",
          },
          {
            label: "Fungsional",
            route: "/referensi/fungsional",
            permission: "referensi.view",
          },
          {
            label: "Struktural",
            route: "/referensi/struktural",
            permission: "referensi.view",
          },
        ],
      },
      {
        label: "Kepegawaian",
        icon: "briefcase",
        route: "/kepegawaian",
        permission: "kepegawaian.view",
        roles: ["superadmin", "admin", "user"],
        children: [
          {
            label: "Program",
            route: "/kepegawaian/program",
            permission: "kepegawaian.view",
          },
          {
            label: "Dokumen",
            route: "/kepegawaian/dokumen",
            permission: "kepegawaian.view",
          },
          {
            label: "Penilaian",
            route: "/kepegawaian/penilaian",
            permission: "kepegawaian.view",
          },
          {
            label: "Presensi",
            route: "/kepegawaian/presensi",
            permission: "kepegawaian.view",
          },
        ],
      },
    ],
  },
  {
    title: "PENGATURAN",
    items: [
      {
        label: "Pengaturan",
        icon: "setting",
        route: "/pengaturan",
        roles: ["superadmin"],
        children: [
          {
            label: "Log Sistem",
            icon: "activity",
            route: "/pengaturan/log",
            roles: ["superadmin"],
            permission: "logs.view",
          },
          {
            label: "Manajemen User",
            icon: "users",
            route: "/pengaturan/users",
            roles: ["superadmin"],
            permission: "users.view",
          },
          {
            label: "Sinkronisasi Akun",
            icon: "users",
            route: "/pengaturan/sinkronisasi-akun",
            roles: ["superadmin"],
          },
        ],
      },
    ],
  },
];

// ==========================================
// MENU KHUSUS PENGGUNA
// ==========================================

const userMenuGroups = [
  {
    title: "MENU PENGGUNA",
    items: [
      {
        label: "Dashboard",
        icon: "grid",
        route: "/dashboard",
        permission: "dashboard.view",
        roles: ["user"],
      },
      {
        label: "Pengumuman",
        icon: "megaphone",
        route: "/pengumuman",
        permission: "pengumuman.view",
        roles: ["user"],
      },
      {
        label: "Data Saya",
        icon: "users",
        route: "/data-saya",
        roles: ["user"],
      },
      {
        label: "Presensi Saya",
        icon: "clipboard-check",
        route: "/kepegawaian/presensi",
        permission: "kepegawaian.view",
        roles: ["user"],
      },
    ],
  },
];

// ==========================================
// FILTER MENU BERDASARKAN ROLE & PERMISSION
// ==========================================

const filterItems = (items) => {
  return items
    .map((item) => {
      const roleAllowed =
        !item.roles || item.roles.some((role) => roleNames.value.includes(role));

      const children = item.children ? filterItems(item.children) : undefined;

      const hasChildren = children?.length > 0;
      const permissionAllowed = can(item.permission);

      if (!roleAllowed && !hasChildren) return null;

      if (!permissionAllowed && !hasChildren) return null;

      return {
        ...item,
        children: item.children ? children : undefined,
      };
    })
    .filter(Boolean);
};

// ==========================================
// MENU YANG DITAMPILKAN
// ==========================================

const visibleMenuGroups = computed(() => {
  // User biasa mendapatkan menu khusus
  if (isUser.value && !isAdmin.value && !isSuperAdmin.value) {
    return userMenuGroups
      .map((group) => ({
        ...group,
        items: filterItems(group.items),
      }))
      .filter((group) => group.items.length > 0);
  }

  // Admin dan superadmin tetap menggunakan menu asli
  return menuGroups
    .map((group) => ({
      ...group,
      items: filterItems(group.items),
    }))
    .filter((group) => group.items.length > 0);
});

// ==========================================
// DATA USER
// ==========================================

const userName = computed(() => page.props.auth?.user?.name ?? "Administrator");

const userInitial = computed(() => userName.value.charAt(0).toUpperCase());

const userRole = computed(() => {
  if (isSuperAdmin.value) return "Super Administrator";
  if (isAdmin.value) return "Administrator";
  if (isUser.value) return "Pengguna";

  return "Pengguna";
});

// ==========================================
// STATUS MENU AKTIF
// ==========================================

const isActive = (url) => {
  const current = currentPath.value;
  const target = url.replace(/\/+$/, "") || "/";

  return current === target || current.startsWith(`${target}/`);
};

// Khusus menu Semua Pegawai
const isPegawaiIndexActive = () => {
  return (
    currentPath.value === "/pegawai" || /^\/pegawai\/\d+(\/|$)/.test(currentPath.value)
  );
};

// Status aktif menu dan submenu
const isMenuItemActive = (url) => {
  const target = url.replace(/\/+$/, "") || "/";

  if (target === "/pegawai") {
    return isPegawaiIndexActive();
  }

  return currentPath.value === target || currentPath.value.startsWith(`${target}/`);
};

// Cek submenu bertingkat
const isChildActive = (children = []) => {
  return children.some((child) => {
    return isMenuItemActive(child.route) || isChildActive(child.children ?? []);
  });
};

// ==========================================
// DROPDOWN ACTION
// ==========================================

const toggleDropdown = (route) => {
  if (sidebarCollapsed.value) {
    sidebarCollapsed.value = false;
    dropdowns.value[route] = true;
    return;
  }

  dropdowns.value[route] = !dropdowns.value[route];
};

const isDropdownOpen = (route) => {
  return !!dropdowns.value[route];
};

// ==========================================
// LOGOUT
// ==========================================

const logout = () => {
  profileMenuOpen.value = false;
  router.post("/logout");
};

const closeMobileSidebar = () => {
  sidebarOpen.value = false;
};
</script>

<template>
  <div
    class="min-h-screen bg-[#F8FAF6] text-slate-800"
    @click="
      profileMenuOpen = false;
      notificationOpen = false;
    "
  >
    <!-- MOBILE OVERLAY -->
    <Transition name="fade">
      <div
        v-if="sidebarOpen"
        class="fixed inset-0 z-40 bg-slate-950/40 backdrop-blur-[2px] lg:hidden"
        @click="closeMobileSidebar"
      ></div>
    </Transition>

    <!-- SIDEBAR -->
    <aside
      class="fixed inset-y-0 left-0 z-50 flex flex-col bg-[#14532D] text-white shadow-xl transition-all duration-300 ease-in-out"
      :class="[
        sidebarCollapsed ? 'lg:w-[82px]' : 'lg:w-[270px]',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        'w-[270px]',
      ]"
    >
      <!-- BRAND -->
      <div
        class="flex h-[82px] shrink-0 items-center border-b border-white/10"
        :class="sidebarCollapsed ? 'justify-center px-3' : 'gap-3 px-6'"
      >
        <img
          src="/images/logo/logo-bhamada-sm.png"
          alt="Logo Bhamada"
          class="h-11 w-11 shrink-0 rounded-lg bg-white object-contain p-1"
        />

        <div v-if="!sidebarCollapsed" class="min-w-0 overflow-hidden">
          <h1 class="text-lg font-bold tracking-[0.12em]">SEKAR</h1>
          <p class="whitespace-nowrap text-[9px] tracking-wider text-green-100">
            SISTEM KEPEGAWAIAN
          </p>
        </div>

        <button
          class="ml-auto text-white/70 transition hover:text-white lg:hidden"
          @click="closeMobileSidebar"
        >
          <svg
            class="h-5 w-5"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <path d="m6 6 12 12M18 6 6 18" />
          </svg>
        </button>
      </div>

      <!-- NAVIGATION -->
      <nav class="flex-1 space-y-7 overflow-x-hidden overflow-y-auto px-4 py-7">
        <div v-for="group in visibleMenuGroups" :key="group.title">
          <p
            v-if="!sidebarCollapsed"
            class="mb-3 whitespace-nowrap px-3 text-[10px] font-semibold tracking-[0.15em] text-green-200/60"
          >
            {{ group.title }}
          </p>

          <div v-else class="mb-3 border-t border-white/10"></div>

          <div class="space-y-1">
            <template v-for="item in group.items" :key="item.route">
              <!-- MENU DROPDOWN -->
              <div v-if="item.children?.length">
                <button
                  type="button"
                  :title="sidebarCollapsed ? item.label : undefined"
                  class="group flex w-full items-center rounded-xl py-3 text-[13px] font-medium transition-all duration-200"
                  :class="[
                    sidebarCollapsed ? 'justify-center px-0' : 'gap-3 px-3',
                    isActive(item.route) || isChildActive(item.children)
                      ? 'bg-[#EAB308] text-[#14532D] shadow-sm'
                      : 'text-green-50/80 hover:bg-white/10 hover:text-white',
                  ]"
                  @click.stop="toggleDropdown(item.route)"
                >
                  <!-- ICON USERS -->
                  <svg
                    v-if="item.icon === 'users'"
                    class="h-[19px] w-[19px] shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                  >
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                  </svg>

                  <!-- ICON REFERENCE -->
                  <svg
                    v-else-if="item.icon === 'reference'"
                    class="h-[19px] w-[19px] shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                  >
                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z" />
                    <path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 11h7" />
                  </svg>

                  <!-- ICON BRIEFCASE -->
                  <svg
                    v-else-if="item.icon === 'briefcase'"
                    class="h-[19px] w-[19px] shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <rect x="3" y="7" width="18" height="14" rx="2" />
                    <path
                      d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"
                    />
                  </svg>

                  <!-- ICON SETTING -->
                  <svg
                    v-else
                    class="h-[19px] w-[19px] shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z" />
                    <path
                      d="m19.4 15 .1.1a1.8 1.8 0 0 1-2.5 2.5l-.1-.1a1.8 1.8 0 0 0-3.1 1.3v.2a1.8 1.8 0 0 1-3.6 0v-.2a1.8 1.8 0 0 0-3.1-1.3l-.1.1a1.8 1.8 0 0 1-2.5-2.5l.1-.1a1.8 1.8 0 0 0-1.3-3.1h-.2a1.8 1.8 0 0 1 0-3.6h.2a1.8 1.8 0 0 0 1.3-3.1l-.1-.1a1.8 1.8 0 0 1 2.5-2.5l.1.1a1.8 1.8 0 0 0 3.1-1.3v-.2a1.8 1.8 0 0 1 3.6 0v.2a1.8 1.8 0 0 0 3.1 1.3l.1-.1a1.8 1.8 0 0 1 2.5 2.5l-.1.1a1.8 1.8 0 0 0 1.3 3.1h.2a1.8 1.8 0 0 1 0 3.6h-.2a1.8 1.8 0 0 0-1.3 3.1Z"
                      transform="translate(1 1) scale(.92)"
                    />
                  </svg>

                  <span v-if="!sidebarCollapsed" class="flex-1 text-left">
                    {{ item.label }}
                  </span>

                  <svg
                    v-if="!sidebarCollapsed"
                    class="h-4 w-4 shrink-0 transition-transform duration-200"
                    :class="isDropdownOpen(item.route) ? 'rotate-180' : ''"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                  >
                    <path d="m6 9 6 6 6-6" />
                  </svg>
                </button>

                <!-- SUBMENU LEVEL 1 -->
                <Transition
                  enter-active-class="transition-all duration-200 ease-out"
                  enter-from-class="opacity-0 -translate-y-1"
                  enter-to-class="opacity-100 translate-y-0"
                  leave-active-class="transition-all duration-150 ease-in"
                  leave-from-class="opacity-100 translate-y-0"
                  leave-to-class="opacity-0 -translate-y-1"
                >
                  <div
                    v-if="isDropdownOpen(item.route) && !sidebarCollapsed"
                    class="relative ml-[21px] mt-1 space-y-1 border-l border-white/20 pl-5"
                  >
                    <template v-for="child in item.children" :key="child.route">
                      <!-- NESTED DROPDOWN -->
                      <div v-if="child.children?.length">
                        <button
                          type="button"
                          class="relative flex w-full items-center rounded-lg px-3 py-2.5 text-left text-[12px] transition-all duration-200"
                          :class="
                            isChildActive(child.children) || isActive(child.route)
                              ? 'font-semibold text-[#EAB308]'
                              : 'text-green-100/75 hover:bg-white/10 hover:text-white'
                          "
                          @click.stop="toggleDropdown(child.route)"
                        >
                          <span
                            class="absolute -left-[25px] h-1.5 w-1.5 rounded-full"
                            :class="
                              isChildActive(child.children) || isActive(child.route)
                                ? 'bg-[#EAB308]'
                                : 'bg-green-100/40'
                            "
                          ></span>

                          <span class="flex-1">
                            {{ child.label }}
                          </span>

                          <svg
                            class="h-3.5 w-3.5 shrink-0 transition-transform duration-200"
                            :class="isDropdownOpen(child.route) ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                          >
                            <path d="m6 9 6 6 6-6" />
                          </svg>
                        </button>

                        <!-- SUBMENU LEVEL 2 / LEVEL 3 -->
                        <Transition
                          enter-active-class="transition-all duration-200 ease-out"
                          enter-from-class="opacity-0 -translate-y-1"
                          enter-to-class="opacity-100 translate-y-0"
                          leave-active-class="transition-all duration-150 ease-in"
                          leave-from-class="opacity-100 translate-y-0"
                          leave-to-class="opacity-0 -translate-y-1"
                        >
                          <div
                            v-if="isDropdownOpen(child.route)"
                            class="relative ml-3 mt-1 space-y-1 border-l border-white/15 pl-4"
                          >
                            <Link
                              v-for="subchild in child.children"
                              :key="subchild.route"
                              :href="subchild.route"
                              class="relative flex items-center rounded-lg px-3 py-2.5 text-[11px] transition-all duration-200"
                              :class="
                                isMenuItemActive(subchild.route)
                                  ? 'bg-white/15 font-semibold text-[#EAB308]'
                                  : 'text-green-100/70 hover:bg-white/10 hover:text-white'
                              "
                              @click="closeMobileSidebar"
                            >
                              <span
                                class="absolute -left-[20px] h-1.5 w-1.5 rounded-full"
                                :class="
                                  isMenuItemActive(subchild.route)
                                    ? 'bg-[#EAB308]'
                                    : 'bg-green-100/30'
                                "
                              ></span>

                              {{ subchild.label }}
                            </Link>
                          </div>
                        </Transition>
                      </div>

                      <!-- NORMAL SUBMENU -->
                      <Link
                        v-else
                        :href="child.route"
                        class="relative flex items-center rounded-lg px-3 py-2.5 text-[12px] transition-all duration-200"
                        :class="
                          isMenuItemActive(child.route)
                            ? 'bg-white/15 font-semibold text-[#EAB308]'
                            : 'text-green-100/75 hover:bg-white/10 hover:text-white'
                        "
                        @click="closeMobileSidebar"
                      >
                        <span
                          class="absolute -left-[25px] h-1.5 w-1.5 rounded-full"
                          :class="
                            isMenuItemActive(child.route)
                              ? 'bg-[#EAB308]'
                              : 'bg-green-100/40'
                          "
                        ></span>

                        {{ child.label }}
                      </Link>
                    </template>
                  </div>
                </Transition>
              </div>

              <!-- NORMAL MENU -->
              <Link
                v-else
                :href="item.route"
                :title="sidebarCollapsed ? item.label : undefined"
                class="group flex items-center rounded-xl py-3 text-[13px] font-medium transition-all duration-200"
                :class="[
                  sidebarCollapsed ? 'justify-center px-0' : 'gap-3 px-3',
                  isActive(item.route)
                    ? 'bg-[#EAB308] text-[#14532D] shadow-sm'
                    : 'text-green-50/80 hover:bg-white/10 hover:text-white',
                ]"
                @click="closeMobileSidebar"
              >
                <!-- ICON DASHBOARD -->
                <svg
                  v-if="item.icon === 'grid'"
                  class="h-[19px] w-[19px] shrink-0"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                >
                  <rect x="3" y="3" width="7" height="7" rx="1" />
                  <rect x="14" y="3" width="7" height="7" rx="1" />
                  <rect x="3" y="14" width="7" height="7" rx="1" />
                  <rect x="14" y="14" width="7" height="7" rx="1" />
                </svg>

                <!-- ICON INFOGRAFIS -->
                <svg
                  v-else-if="item.icon === 'chart'"
                  class="h-[19px] w-[19px] shrink-0"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <path d="M3 3v18h18" />
                  <path d="m19 9-5 5-4-4-5 5" />
                </svg>

                <!-- ICON PENGUMUMAN -->
                <svg
                  v-else-if="item.icon === 'megaphone'"
                  class="h-[19px] w-[19px] shrink-0"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <path d="m3 11 18-5v12L3 13z" />
                  <path d="M11.6 14.8 13 21H8l-2-7" />
                  <path d="M21 10v4" />
                </svg>

                <!-- ICON PRESENSI SAYA -->
                <svg
                  v-else-if="item.icon === 'clipboard-check'"
                  class="h-[19px] w-[19px] shrink-0"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <rect x="5" y="4" width="14" height="17" rx="2" />
                  <path d="M9 4.5h6a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1Z" />
                  <path d="m8.5 13 2 2 5-5" />
                </svg>

                <!-- ICON USERS -->
                <svg
                  v-else-if="item.icon === 'users'"
                  class="h-[19px] w-[19px] shrink-0"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                >
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                  <circle cx="9" cy="7" r="4" />
                  <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>

                <span v-if="!sidebarCollapsed" class="whitespace-nowrap">
                  {{ item.label }}
                </span>
              </Link>
            </template>
          </div>
        </div>
      </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <div
      class="min-h-screen transition-[padding] duration-300"
      :class="sidebarCollapsed ? 'lg:pl-[82px]' : 'lg:pl-[270px]'"
    >
      <!-- NAVBAR -->
      <header
        class="sticky top-0 z-50 flex shrink-0 items-center justify-between border-b border-[#E8EDE5] bg-white px-4 shadow-sm sm:px-8"
        style="
          height: 82px !important;
          min-height: 82px !important;
          max-height: 82px !important;
          box-sizing: border-box !important;
          flex-shrink: 0 !important;
        "
      >
        <div class="flex min-w-0 items-center gap-3 sm:gap-4">
          <!-- MOBILE MENU -->
          <button
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-50 lg:hidden"
            @click="sidebarOpen = true"
          >
            <svg
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
            >
              <path d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>

          <!-- COLLAPSE SIDEBAR -->
          <button
            class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 lg:flex"
            :title="sidebarCollapsed ? 'Buka sidebar' : 'Perkecil sidebar'"
            @click="sidebarCollapsed = !sidebarCollapsed"
          >
            <svg
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
            >
              <rect x="3" y="4" width="18" height="16" rx="2" />
              <path d="M9 4v16" />
            </svg>
          </button>

          <div class="min-w-0">
            <p
              class="hidden text-[10px] font-medium tracking-wider text-slate-400 sm:block"
            >
              UNIVERSITAS BHAMADA SLAWI
            </p>
            <h2 class="truncate text-sm font-bold text-slate-800 sm:text-base">
              Sistem Informasi Kepegawaian
            </h2>
          </div>
        </div>

        <!-- NAVBAR RIGHT -->
        <div class="flex shrink-0 items-center gap-2 sm:gap-5">
          <!-- NOTIFIKASI -->
          <div v-if="can('pengumuman.view')" class="relative" @click.stop>
            <button
              type="button"
              class="relative flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100"
              title="Notifikasi pengumuman"
              :aria-expanded="notificationOpen"
              @click="
                notificationOpen = !notificationOpen;
                profileMenuOpen = false;
              "
            >
              <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
              >
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                <path d="M10 21h4" />
              </svg>

              <span
                v-if="unreadCount > 0"
                class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full border-2 border-white bg-red-500 px-1 text-[9px] font-bold text-white"
              >
                {{ unreadCount > 99 ? "99+" : unreadCount }}
              </span>
            </button>

            <Transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="opacity-0 translate-y-2 scale-95"
              enter-to-class="opacity-100 translate-y-0 scale-100"
              leave-active-class="transition duration-100 ease-in"
              leave-from-class="opacity-100 translate-y-0 scale-100"
              leave-to-class="opacity-0 translate-y-2 scale-95"
            >
              <div
                v-if="notificationOpen"
                class="absolute right-0 top-full z-[70] mt-3 w-[min(360px,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-xl shadow-slate-900/10"
              >
                <div
                  class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5"
                >
                  <div>
                    <h3 class="text-sm font-bold text-slate-800">Pengumuman</h3>
                    <p class="mt-0.5 text-[11px] text-slate-400">
                      {{ unreadCount }} belum dibaca
                    </p>
                  </div>

                  <span
                    v-if="unreadCount > 0"
                    class="rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-600"
                  >
                    Baru
                  </span>
                </div>

                <div
                  v-if="notificationItems.length"
                  class="max-h-[360px] overflow-y-auto"
                >
                  <Link
                    v-for="item in notificationItems"
                    :key="item.id"
                    :href="`/pengumuman/${item.id}`"
                    class="flex gap-3 border-b border-slate-50 px-4 py-3.5 transition hover:bg-green-50/70"
                    @click="notificationOpen = false"
                  >
                    <span
                      class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                      :class="item.is_read ? 'bg-slate-200' : 'bg-red-500'"
                    ></span>

                    <span class="min-w-0 flex-1">
                      <span
                        class="block truncate text-xs font-semibold"
                        :class="item.is_read ? 'text-slate-600' : 'text-slate-900'"
                      >
                        {{ item.judul }}
                      </span>

                      <span class="mt-1 block text-[10px] text-slate-400">
                        {{ formatNotificationDate(item.tanggal) }}
                      </span>
                    </span>

                    <span
                      v-if="!item.is_read"
                      class="shrink-0 self-center rounded-md bg-red-50 px-2 py-1 text-[9px] font-semibold text-red-600"
                    >
                      Baru
                    </span>
                  </Link>
                </div>

                <div v-else class="px-4 py-8 text-center">
                  <svg
                    class="mx-auto h-8 w-8 text-slate-300"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                  >
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                    <path d="M10 21h4" />
                  </svg>

                  <p class="mt-2 text-xs font-medium text-slate-500">
                    Belum ada pengumuman
                  </p>
                </div>

                <Link
                  href="/pengumuman"
                  class="block border-t border-slate-100 bg-[#F8FAF6] px-4 py-3 text-center text-xs font-semibold text-[#166534] transition hover:bg-green-50"
                  @click="notificationOpen = false"
                >
                  Lihat semua pengumuman
                </Link>
              </div>
            </Transition>
          </div>

          <div class="hidden h-9 w-px bg-slate-200 sm:block"></div>

          <!-- PROFILE -->
          <div class="relative flex items-center">
            <button
              type="button"
              class="flex items-center gap-2 rounded-xl px-2 py-1.5 transition hover:bg-slate-50 sm:gap-3"
              :class="profileMenuOpen ? 'bg-slate-50' : ''"
              @click.stop="
                profileMenuOpen = !profileMenuOpen;
                notificationOpen = false;
              "
            >
              <div class="hidden text-right sm:block">
                <p class="text-xs font-semibold text-slate-800">
                  {{ userName }}
                </p>
                <p class="text-[10px] text-slate-400">
                  {{ userRole }}
                </p>
              </div>

              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-green-100 bg-[#E8F3E8] text-sm font-bold text-[#166534]"
              >
                {{ userInitial }}
              </div>

              <svg
                class="hidden h-4 w-4 text-slate-400 transition-transform duration-200 sm:block"
                :class="profileMenuOpen ? 'rotate-180' : ''"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path d="m6 9 6 6 6-6" />
              </svg>
            </button>

            <Transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="opacity-0 translate-y-2 scale-95"
              enter-to-class="opacity-100 translate-y-0 scale-100"
              leave-active-class="transition duration-100 ease-in"
              leave-from-class="opacity-100 translate-y-0 scale-100"
              leave-to-class="opacity-0 translate-y-2 scale-95"
            >
              <div
                v-if="profileMenuOpen"
                class="absolute right-0 top-full z-[60] mt-3 w-64 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-xl shadow-slate-900/10"
                @click.stop
              >
                <div class="border-b border-slate-100 bg-[#F8FAF6] px-4 py-4">
                  <p class="text-sm font-bold text-slate-800">
                    {{ userName }}
                  </p>
                  <p class="mt-1 text-xs text-slate-500">{{ userRole }} SEKAR</p>
                </div>

                <div class="p-2">
                  <Link
                    href="/profil"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 transition hover:bg-green-50 hover:text-[#166534]"
                    @click="profileMenuOpen = false"
                  >
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.7"
                    >
                      <circle cx="12" cy="8" r="4" />
                      <path d="M5 21a7 7 0 0 1 14 0" />
                    </svg>
                    Profil Saya
                  </Link>

                  <button
                    type="button"
                    @click="
                      passwordModalOpen = true;
                      profileMenuOpen = false;
                    "
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-slate-600 transition hover:bg-green-50 hover:text-[#166534]"
                  >
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.7"
                    >
                      <rect x="4" y="10" width="16" height="11" rx="2" />
                      <path d="M8 10V7a4 4 0 1 1 8 0v3" />
                    </svg>
                    Ubah Password
                  </button>
                </div>

                <div class="border-t border-slate-100 p-2">
                  <button
                    type="button"
                    @click="logout"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50"
                  >
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.7"
                    >
                      <path
                        d="M10 17l5-5-5-5M15 12H3"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                      <path
                        d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"
                        stroke-linecap="round"
                      />
                    </svg>
                    Keluar dari Sistem
                  </button>
                </div>
              </div>
            </Transition>
          </div>
        </div>
      </header>

      <!-- PAGE CONTENT -->
      <main class="p-4 sm:p-6 lg:p-8">
        <slot />
      </main>
    </div>

    <!-- MODAL UBAH PASSWORD -->
    <UbahPasswordModal v-if="passwordModalOpen" @close="passwordModalOpen = false" />
  </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
