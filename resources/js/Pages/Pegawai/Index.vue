
<script setup>
import { ref, watch, onUnmounted } from "vue";
import * as XLSX from "xlsx";
import { jsPDF } from "jspdf";
import autoTable from "jspdf-autotable";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DetailPegawaiModal from "@/Components/Pegawai/DetailPegawaiModal.vue";

import {
    Plus,
    Search,
    Pencil,
    Trash2,
    X,
    Users,
    UserRound,
    Camera,
    Eye,
    FileSpreadsheet,
    FileText,
} from "lucide-vue-next";

const props = defineProps({
    pegawai: Object,
    agama: Array,
    filters: Object,
    summary: Object,
});

const search = ref(props.filters?.search || "");
const jenisFilter = ref(props.filters?.jenis_pegawai || "");
const statusFilter = ref(props.filters?.status ?? "");
const perPage = ref(
    Number(props.filters?.per_page || props.pegawai.per_page || 10)
);

const modalOpen = ref(false);
const detailModal = ref(false);
const detailPegawai = ref(null);
const detailRiwayat = ref({});
const detailLoading = ref(false);

const toast = ref({
    show: false,
    message: "",
    type: "success",
});

const fotoPreview = ref(null);
const fotoInput = ref(null);
const deleteModal = ref(false);
const deleteTarget = ref(null);

let searchTimer = null;
let toastTimer = null;

const jenisOptions = [
    "DOSEN TETAP",
    "DOSEN TIDAK TETAP",
    "TENDIK",
    "TENAGA PENUNJANG",
];

const form = useForm({
    foto: null,
    nama: "",
    gelar_depan: "",
    gelar_belakang: "",
    tmp_lahir: "",
    tgl_lahir: "",
    ibu_kandung: "",
    jk: "Laki-laki",
    warganegara: "Indonesia",
    agama_id: "",
    nik: "",
    alamat: "",
    kabupaten: "",
    status_pegawai: "NON PNS",
    kepegawaian: "KONTRAK",
    jenis_pegawai: "TENDIK",
    nipy: "",
    nidn: "",
    tahun_masuk: new Date().getFullYear().toString(),
    disabilitas: "NON DISABILITAS",
    perkawinan: "Lajang",
    is_active: true,
    is_dosen: false,
});

function showToast(message, type = "success") {
    toast.value = {
        show: true,
        message,
        type,
    };

    clearTimeout(toastTimer);

    toastTimer = setTimeout(() => {
        toast.value.show = false;
    }, 3000);
}

function applyFilter() {
    router.get(
        "/pegawai",
        {
            search: search.value,
            jenis_pegawai: jenisFilter.value,
            status: statusFilter.value,
            per_page: perPage.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilter, 400);
});

watch([jenisFilter, statusFilter, perPage], () => {
    applyFilter();
});

function openCreate() {
    form.reset();
    form.clearErrors();

    form.foto = null;
    form.nama = "";
    form.jk = "Laki-laki";
    form.warganegara = "Indonesia";
    form.status_pegawai = "NON PNS";
    form.kepegawaian = "KONTRAK";
    form.jenis_pegawai = "TENDIK";
    form.tahun_masuk = new Date().getFullYear().toString();
    form.disabilitas = "NON DISABILITAS";
    form.perkawinan = "Lajang";
    form.is_active = true;
    form.is_dosen = false;

    if (fotoPreview.value?.startsWith("blob:")) {
        URL.revokeObjectURL(fotoPreview.value);
    }

    fotoPreview.value = null;

    if (fotoInput.value) {
        fotoInput.value.value = "";
    }

    modalOpen.value = true;
}

function openEdit(item) {
    router.visit(`/pegawai/${item.id_pegawai}/edit`);
}

async function openDetail(item) {
    detailPegawai.value = item;
    detailRiwayat.value = {};
    detailModal.value = true;
    detailLoading.value = true;

    try {
        const response = await fetch(
            `/pegawai/${item.id_pegawai}/detail`,
            {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            }
        );

        if (!response.ok) {
            throw new Error("Gagal mengambil detail pegawai.");
        }

        const result = await response.json();

        // Mendukung format response {pegawai, riwayat}
        // maupun format langsung {data: {pegawai, riwayat}}.
        const data = result.data ?? result;

        detailPegawai.value = data.pegawai ?? item;
        detailRiwayat.value = data.riwayat ?? {};
    } catch (error) {
        showToast(
            error.message || "Gagal memuat detail pegawai.",
            "error"
        );
    } finally {
        detailLoading.value = false;
    }
}

function closeDetail() {
    detailModal.value = false;
    detailPegawai.value = null;
    detailRiwayat.value = {};
}

function handleFoto(event) {
    const file = event.target.files?.[0];

    if (!file) return;

    form.foto = file;

    if (fotoPreview.value?.startsWith("blob:")) {
        URL.revokeObjectURL(fotoPreview.value);
    }

    fotoPreview.value = URL.createObjectURL(file);
}

watch(
    () => form.jenis_pegawai,
    (value) => {
        form.is_dosen =
            value === "DOSEN TETAP" ||
            value === "DOSEN TIDAK TETAP";
    }
);

function submitForm() {
    if (!form.foto) {
        showToast("Foto pegawai wajib diunggah.", "error");
        return;
    }

    form.transform((data) => data).post("/pegawai", {
        forceFormData: true,
        preserveScroll: true,

        onSuccess: () => {
            modalOpen.value = false;

            if (fotoPreview.value?.startsWith("blob:")) {
                URL.revokeObjectURL(fotoPreview.value);
            }

            fotoPreview.value = null;
            form.reset();

            showToast("Data pegawai berhasil ditambahkan.");
        },

        onError: () => {
            showToast(
                "Periksa kembali data yang wajib diisi.",
                "error"
            );
        },
    });
}

function confirmDelete(item) {
    deleteTarget.value = item;
    deleteModal.value = true;
}

function deletePegawai() {
    if (!deleteTarget.value) return;

    router.delete(
        `/pegawai/${deleteTarget.value.id_pegawai}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                deleteModal.value = false;
                deleteTarget.value = null;

                showToast("Data pegawai berhasil dihapus.");
            },

            onError: () => {
                showToast("Data pegawai gagal dihapus.", "error");
            },
        }
    );
}

function namaLengkap(item) {
    return [
        item?.gelar_depan,
        item?.nama,
        item?.gelar_belakang,
    ]
        .filter(Boolean)
        .join(" ");
}

function fotoUrl(item) {
    return item?.foto ? `/storage/${item.foto}` : null;
}

function dataExportPegawai() {
    return (props.pegawai?.data || []).map((item, index) => ({
        no: index + 1,
        nama: namaLengkap(item) || "-",
        nik: item.nik || "-",
        nipy: item.nipy || "-",
        nidn: item.nidn || "-",
        jenis_pegawai: item.jenis_pegawai || "-",
        status_pegawai: item.status_pegawai || "-",
        kepegawaian: item.kepegawaian || "-",
        status: Number(item.is_active) === 1 || item.is_active === true
            ? "Aktif"
            : "Tidak Aktif",
        tahun_masuk: item.tahun_masuk || "-",
    }));
}

function exportExcel() {
    const rows = dataExportPegawai();

    if (!rows.length) {
        showToast("Tidak ada data pegawai untuk diekspor.", "error");
        return;
    }

    const data = [
        ["LAPORAN DATA PEGAWAI"],
        [`Tanggal Export: ${new Date().toLocaleDateString("id-ID")}`],
        [`Jumlah Data: ${rows.length}`],
        [],
        [
            "No",
            "Nama Pegawai",
            "NIK",
            "NIPY",
            "NIDN",
            "Jenis Pegawai",
            "Status Pegawai",
            "Kepegawaian",
            "Status",
            "Tahun Masuk",
        ],
        ...rows.map((item) => [
            item.no,
            item.nama,
            item.nik,
            item.nipy,
            item.nidn,
            item.jenis_pegawai,
            item.status_pegawai,
            item.kepegawaian,
            item.status,
            item.tahun_masuk,
        ]),
    ];

    const worksheet = XLSX.utils.aoa_to_sheet(data);
    worksheet["!cols"] = [
        { wch: 6 },
        { wch: 32 },
        { wch: 20 },
        { wch: 18 },
        { wch: 18 },
        { wch: 22 },
        { wch: 18 },
        { wch: 20 },
        { wch: 15 },
        { wch: 14 },
    ];

    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, "Data Pegawai");

    const tanggal = new Date().toISOString().slice(0, 10);
    XLSX.writeFile(workbook, `Laporan-Data-Pegawai-${tanggal}.xlsx`);

    showToast("Laporan Excel berhasil dibuat.");
}

function exportPDF() {
    const rows = dataExportPegawai();

    if (!rows.length) {
        showToast("Tidak ada data pegawai untuk diekspor.", "error");
        return;
    }

    const doc = new jsPDF({
        orientation: "landscape",
        unit: "mm",
        format: "a4",
    });

    doc.setFont("helvetica", "bold");
    doc.setFontSize(16);
    doc.text("LAPORAN DATA PEGAWAI", 14, 16);

    doc.setFont("helvetica", "normal");
    doc.setFontSize(9);
    doc.text(
        `Tanggal Export: ${new Date().toLocaleDateString("id-ID")} | Jumlah Data: ${rows.length}`,
        14,
        23
    );

    autoTable(doc, {
        startY: 29,
        head: [[
            "No",
            "Nama Pegawai",
            "NIK",
            "NIPY",
            "NIDN",
            "Jenis Pegawai",
            "Status Pegawai",
            "Kepegawaian",
            "Status",
            "Tahun Masuk",
        ]],
        body: rows.map((item) => [
            item.no,
            item.nama,
            item.nik,
            item.nipy,
            item.nidn,
            item.jenis_pegawai,
            item.status_pegawai,
            item.kepegawaian,
            item.status,
            item.tahun_masuk,
        ]),
        theme: "grid",
        styles: {
            font: "helvetica",
            fontSize: 7,
            cellPadding: 2,
            overflow: "linebreak",
        },
        headStyles: {
            fillColor: [20, 83, 45],
            textColor: [255, 255, 255],
            fontStyle: "bold",
        },
        alternateRowStyles: {
            fillColor: [240, 253, 244],
        },
        margin: {
            top: 29,
            right: 10,
            bottom: 15,
            left: 10,
        },
    });

    const tanggal = new Date().toISOString().slice(0, 10);
    doc.save(`Laporan-Data-Pegawai-${tanggal}.pdf`);

    showToast("Laporan PDF berhasil dibuat.");
}

function resetFilter() {
    search.value = "";
    jenisFilter.value = "";
    statusFilter.value = "";
    perPage.value = 10;
}

onUnmounted(() => {
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);

    if (fotoPreview.value?.startsWith("blob:")) {
        URL.revokeObjectURL(fotoPreview.value);
    }
});
</script>

<template>
    <Head title="Data Pegawai" />

    <DashboardLayout>
        <div class="space-y-6 pb-10">

            <!-- HEADER -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Data Pegawai
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Pengelolaan data dosen, tenaga kependidikan,
                        dan tenaga penunjang
                    </p>
                </div>

                <button
                    @click="openCreate"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-green-900"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Pegawai
                </button>
            </div>

            <!-- RINGKASAN -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500">
                                Total Pegawai
                            </p>

                            <p class="mt-2 text-2xl font-bold text-gray-800">
                                {{ summary?.total ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-green-100 p-3 text-green-800">
                            <Users class="h-5 w-5" />
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">
                        Dosen Tetap
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ summary?.dosen_tetap ?? 0 }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">
                        Dosen Tidak Tetap
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ summary?.dosen_tidak_tetap ?? 0 }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">
                        Tendik
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ summary?.tendik ?? 0 }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">
                        Tenaga Penunjang
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ summary?.tenaga_penunjang ?? 0 }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">
                        Pegawai Aktif
                    </p>

                    <p class="mt-2 text-2xl font-bold text-green-700">
                        {{ summary?.aktif ?? 0 }}
                    </p>
                </div>
            </div>

            <!-- FILTER -->
            <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-4">

                    <div class="relative md:col-span-2">
                        <Search
                            class="absolute left-3 top-3 h-4 w-4 text-gray-400"
                        />

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama, NIK, NIPY, atau NIDN..."
                            class="w-full rounded-lg border border-gray-200 py-2.5 pl-10 pr-3 text-sm focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700"
                        />
                    </div>

                    <select
                        v-model="jenisFilter"
                        class="rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-green-700 focus:outline-none"
                    >
                        <option value="">Semua Jenis Pegawai</option>

                        <option
                            v-for="jenis in jenisOptions"
                            :key="jenis"
                            :value="jenis"
                        >
                            {{ jenis }}
                        </option>
                    </select>

                    <select
                        v-model="statusFilter"
                        class="rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-green-700 focus:outline-none"
                    >
                        <option value="">Semua Status</option>
                        <option value="1">Aktif</option>
                        <option value="0">Tidak Aktif</option>
                    </select>
                </div>

                <div class="mt-3 flex justify-end">
                    <button
                        @click="resetFilter"
                        class="text-xs font-medium text-gray-500 hover:text-green-800"
                    >
                        Reset filter
                    </button>
                </div>
            </div>

            <!-- TABEL -->
            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">

                <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <h2 class="font-semibold text-gray-800">
                        Daftar Pegawai
                    </h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="exportExcel"
                            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-green-800"
                        >
                            <FileSpreadsheet class="h-4 w-4" />
                            Export Excel
                        </button>

                        <button
                            type="button"
                            @click="exportPDF"
                            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-red-700"
                        >
                            <FileText class="h-4 w-4" />
                            Export PDF
                        </button>

                        <div class="flex items-center gap-2 text-xs text-gray-600">
                            <label for="perPage">Tampilkan</label>

                            <select
                                id="perPage"
                                v-model.number="perPage"
                                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs focus:border-green-700 focus:outline-none"
                            >
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                                <option :value="100">100</option>
                                <option :value="1000">1000</option>
                            </select>

                            <span>
                                data dari {{ pegawai.total }} data
                            </span>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-5 py-4">Pegawai</th>
                                <th class="px-5 py-4">NIPY / NIDN</th>
                                <th class="px-5 py-4">Jenis Pegawai</th>
                                <th class="px-5 py-4">Status</th>
                                <th class="px-5 py-4">Tahun Masuk</th>
                                <th class="px-5 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <tr
                                v-for="item in pegawai.data"
                                :key="item.id_pegawai"
                                class="hover:bg-green-50/40"
                            >
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="fotoUrl(item)"
                                            :src="fotoUrl(item)"
                                            class="h-10 w-10 rounded-full border border-gray-200 object-cover"
                                            alt="Foto pegawai"
                                        />

                                        <div
                                            v-else
                                            class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 text-green-800"
                                        >
                                            <UserRound class="h-5 w-5" />
                                        </div>

                                        <div>
                                            <p class="font-semibold text-gray-800">
                                                {{ namaLengkap(item) }}
                                            </p>

                                            <p class="mt-1 text-xs text-gray-500">
                                                NIK: {{ item.nik || "-" }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    <p v-if="item.nipy">
                                        NIPY: {{ item.nipy }}
                                    </p>

                                    <p v-if="item.nidn">
                                        NIDN: {{ item.nidn }}
                                    </p>

                                    <span v-if="!item.nipy && !item.nidn">
                                        -
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                        {{ item.jenis_pegawai }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <span
                                        :class="item.is_active
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-red-100 text-red-700'"
                                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                                    >
                                        {{ item.is_active ? "Aktif" : "Tidak Aktif" }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ item.tahun_masuk || "-" }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            @click="openDetail(item)"
                                            title="Detail"
                                            class="rounded-lg p-2 text-green-700 hover:bg-green-50"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>

                                        <button
                                            @click="openEdit(item)"
                                            title="Edit"
                                            class="rounded-lg p-2 text-blue-600 hover:bg-blue-50"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            @click="confirmDelete(item)"
                                            title="Hapus"
                                            class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="pegawai.data.length === 0">
                                <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                                    <Users class="mx-auto mb-3 h-8 w-8 text-gray-300" />
                                    Data pegawai tidak ditemukan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row">
                    <p class="text-xs text-gray-500">
                        Menampilkan {{ pegawai.from || 0 }}–{{ pegawai.to || 0 }}
                        dari {{ pegawai.total }} data
                    </p>

                    <div class="flex flex-wrap gap-1">
                        <template
                            v-for="(link, index) in pegawai.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg border px-3 py-1.5 text-xs"
                                :class="link.active
                                    ? 'border-green-800 bg-green-800 text-white'
                                    : 'border-gray-200 text-gray-600 hover:bg-gray-50'"
                                v-html="link.label"
                            />

                            <span
                                v-else
                                class="rounded-lg border border-gray-100 px-3 py-1.5 text-xs text-gray-300"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH PEGAWAI -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/30 p-3 backdrop-blur-md sm:p-5"
            @click.self="modalOpen = false"
        >
            <div class="flex max-h-[95vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl">

                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">
                            Tambah Pegawai
                        </h2>

                        <p class="text-xs text-gray-500">
                            Lengkapi informasi pegawai baru berikut
                        </p>
                    </div>

                    <button
                        @click="modalOpen = false"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form
                    @submit.prevent="submitForm"
                    class="overflow-y-auto px-6 py-5"
                >
                    <!-- FOTO -->
                    <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row">
                        <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-full border-2 border-dashed border-gray-300 bg-gray-50">
                            <img
                                v-if="fotoPreview"
                                :src="fotoPreview"
                                class="h-full w-full object-cover"
                            />

                            <Camera
                                v-else
                                class="h-8 w-8 text-gray-400"
                            />
                        </div>

                        <div>
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                <Camera class="h-4 w-4" />
                                Pilih Foto

                                <input
                                    ref="fotoInput"
                                    type="file"
                                    accept="image/png,image/jpeg"
                                    class="hidden"
                                    @change="handleFoto"
                                />
                            </label>

                            <p class="mt-1 text-xs text-gray-500">
                                JPG/PNG, maksimal 2 MB
                            </p>

                            <p
                                v-if="form.errors.foto"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.foto }}
                            </p>
                        </div>
                    </div>

                    <!-- IDENTITAS -->
                    <h3 class="mb-3 border-b pb-2 text-sm font-bold text-green-800">
                        Identitas Pegawai
                    </h3>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="form-label">Gelar Depan</label>
                            <input
                                v-model="form.gelar_depan"
                                class="form-input"
                                placeholder="Dr., Ir., dll."
                            />
                            <p v-if="form.errors.gelar_depan" class="form-error">
                                {{ form.errors.gelar_depan }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="form-label">Nama Lengkap *</label>
                            <input
                                v-model="form.nama"
                                required
                                class="form-input"
                            />
                            <p v-if="form.errors.nama" class="form-error">
                                {{ form.errors.nama }}
                            </p>
                        </div>

                        <div>
                            <label class="form-label">Gelar Belakang</label>
                            <input
                                v-model="form.gelar_belakang"
                                class="form-input"
                                placeholder="S.Kom., M.Pd., dll."
                            />
                        </div>

                        <div>
                            <label class="form-label">NIK *</label>
                            <input
                                v-model="form.nik"
                                required
                                maxlength="16"
                                class="form-input"
                            />
                            <p v-if="form.errors.nik" class="form-error">
                                {{ form.errors.nik }}
                            </p>
                        </div>

                        <div>
                            <label class="form-label">Jenis Kelamin *</label>
                            <select v-model="form.jk" required class="form-input">
                                <option>Laki-laki</option>
                                <option>Perempuan</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Tempat Lahir *</label>
                            <input
                                v-model="form.tmp_lahir"
                                required
                                class="form-input"
                            />
                        </div>

                        <div>
                            <label class="form-label">Tanggal Lahir *</label>
                            <input
                                v-model="form.tgl_lahir"
                                type="date"
                                required
                                class="form-input"
                            />
                        </div>

                        <div>
                            <label class="form-label">Nama Ibu Kandung *</label>
                            <input
                                v-model="form.ibu_kandung"
                                required
                                class="form-input"
                            />
                        </div>

                        <div>
                            <label class="form-label">Agama *</label>
                            <select
                                v-model="form.agama_id"
                                required
                                class="form-input"
                            >
                                <option value="">Pilih Agama</option>

                                <option
                                    v-for="item in agama"
                                    :key="item.id_agama"
                                    :value="item.id_agama"
                                >
                                    {{ item.agama }}
                                </option>
                            </select>

                            <p v-if="form.errors.agama_id" class="form-error">
                                {{ form.errors.agama_id }}
                            </p>
                        </div>

                        <div>
                            <label class="form-label">Kewarganegaraan *</label>
                            <input
                                v-model="form.warganegara"
                                required
                                class="form-input"
                            />
                        </div>

                        <div>
                            <label class="form-label">Status Perkawinan *</label>
                            <select
                                v-model="form.perkawinan"
                                required
                                class="form-input"
                            >
                                <option value="">Pilih Status Perkawinan</option>
                                <option value="Lajang">Lajang</option>
                                <option value="Kawin">Kawin</option>
                            </select>

                            <p v-if="form.errors.perkawinan" class="form-error">
                                {{ form.errors.perkawinan }}
                            </p>
                        </div>

                        <div>
                            <label class="form-label">Disabilitas *</label>
                            <select
                                v-model="form.disabilitas"
                                required
                                class="form-input"
                            >
                                <option>NON DISABILITAS</option>
                                <option>DISABILITAS</option>
                            </select>
                        </div>
                    </div>

                    <!-- ALAMAT -->
                    <h3 class="mb-3 mt-7 border-b pb-2 text-sm font-bold text-green-800">
                        Alamat
                    </h3>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="form-label">Alamat Lengkap *</label>
                            <textarea
                                v-model="form.alamat"
                                required
                                rows="3"
                                class="form-input"
                            ></textarea>

                            <p v-if="form.errors.alamat" class="form-error">
                                {{ form.errors.alamat }}
                            </p>
                        </div>

                        <div>
                            <label class="form-label">Kabupaten/Kota *</label>
                            <input
                                v-model="form.kabupaten"
                                required
                                class="form-input"
                            />

                            <p v-if="form.errors.kabupaten" class="form-error">
                                {{ form.errors.kabupaten }}
                            </p>
                        </div>
                    </div>

                    <!-- KEPEGAWAIAN -->
                    <h3 class="mb-3 mt-7 border-b pb-2 text-sm font-bold text-green-800">
                        Informasi Kepegawaian
                    </h3>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="form-label">Jenis Pegawai *</label>
                            <select
                                v-model="form.jenis_pegawai"
                                required
                                class="form-input"
                            >
                                <option
                                    v-for="jenis in jenisOptions"
                                    :key="jenis"
                                    :value="jenis"
                                >
                                    {{ jenis }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Status Pegawai *</label>
                            <select
                                v-model="form.status_pegawai"
                                required
                                class="form-input"
                            >
                                <option>NON PNS</option>
                                <option>PNS</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Kepegawaian *</label>
                            <select
                                v-model="form.kepegawaian"
                                required
                                class="form-input"
                            >
                                <option>KONTRAK</option>
                                <option>CALON PEGAWAI</option>
                                <option>PEGAWAI TETAP</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">NIPY</label>
                            <input
                                v-model="form.nipy"
                                class="form-input"
                            />
                        </div>

                        <div>
                            <label class="form-label">NIDN</label>
                            <input
                                v-model="form.nidn"
                                maxlength="12"
                                class="form-input"
                            />
                        </div>

                        <div>
                            <label class="form-label">Tahun Masuk *</label>
                            <input
                                v-model="form.tahun_masuk"
                                required
                                maxlength="4"
                                class="form-input"
                            />

                            <p v-if="form.errors.tahun_masuk" class="form-error">
                                {{ form.errors.tahun_masuk }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                            <input
                                id="is_active"
                                v-model="form.is_active"
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-green-700 focus:ring-green-700"
                            />

                            <label
                                for="is_active"
                                class="text-sm font-medium text-gray-700"
                            >
                                Pegawai Aktif
                            </label>
                        </div>
                    </div>

                    <!-- TOMBOL FORM -->
                    <div class="mt-6 flex flex-col-reverse justify-end gap-2 border-t border-gray-100 pt-4 sm:flex-row">
                        <button
                            type="button"
                            @click="modalOpen = false"
                            class="rounded-lg border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-green-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-900 disabled:opacity-50"
                        >
                            {{ form.processing ? "Menyimpan..." : "Simpan Pegawai" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- KOMPONEN DETAIL PEGAWAI -->
        <DetailPegawaiModal
            :show="detailModal"
            :pegawai="detailPegawai"
            :riwayat="detailRiwayat"
            :loading="detailLoading"
            @close="closeDetail"
            @edit="openEdit"
        />

        <!-- KONFIRMASI HAPUS -->
        <div
            v-if="deleteModal"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900/30 p-4 backdrop-blur-md"
            @click.self="deleteModal = false"
        >
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <Trash2 class="h-6 w-6" />
                </div>

                <h3 class="text-center text-lg font-bold text-gray-800">
                    Hapus Data Pegawai?
                </h3>

                <p class="mt-2 text-center text-sm text-gray-500">
                    Data {{ namaLengkap(deleteTarget) }} akan dihapus secara permanen.
                </p>

                <div class="mt-6 flex gap-2">
                    <button
                        @click="deleteModal = false"
                        class="flex-1 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600"
                    >
                        Batal
                    </button>

                    <button
                        @click="deletePegawai"
                        class="flex-1 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- TOAST -->
        <div
            v-if="toast.show"
            class="fixed right-5 top-5 z-[70] flex items-center gap-3 rounded-xl px-5 py-3 text-sm font-medium text-white shadow-lg"
            :class="toast.type === 'success' ? 'bg-green-700' : 'bg-red-600'"
        >
            <span>{{ toast.message }}</span>

            <button @click="toast.show = false">
                <X class="h-4 w-4" />
            </button>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.form-label {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #4b5563;
}

.form-input {
    width: 100%;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 9px 12px;
    font-size: 13px;
    color: #374151;
    outline: none;
}

.form-input:focus {
    border-color: #15803d;
    box-shadow: 0 0 0 1px #15803d;
}

.form-error {
    margin-top: 4px;
    font-size: 11px;
    color: #dc2626;
}
</style>
