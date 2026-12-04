<script setup>
import { ref, computed, nextTick } from "vue";
import { Head } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  ArcElement,
  CategoryScale,
  LinearScale,
  BarElement,
  PointElement,
  LineElement,
  Filler,
} from "chart.js";

import { Doughnut, Bar, Line } from "vue-chartjs";

import * as XLSX from "xlsx";
import html2canvas from "html2canvas-pro";
import jsPDF from "jspdf";
import autoTable from "jspdf-autotable";

import {
  Users,
  UserCheck,
  UserX,
  GraduationCap,
  BriefcaseBusiness,
  ClipboardList,
  FileText,
  Download,
  FileSpreadsheet,
  FileDown,
  Search,
  RefreshCw,
  UserRound,
  TrendingUp,
  ChartPie,
  Building2,
  Award,
  BookOpen,
  ShieldCheck,
  CalendarDays,
} from "lucide-vue-next";

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  ArcElement,
  CategoryScale,
  LinearScale,
  BarElement,
  PointElement,
  LineElement,
  Filler
);

defineOptions({
  layout: DashboardLayout,
});

const props = defineProps({
  ringkasan: {
    type: Object,
    default: () => ({}),
  },
  grafik: {
    type: Object,
    default: () => ({}),
  },
  jumlahRiwayat: {
    type: Object,
    default: () => ({}),
  },
  pegawaiTerbaru: {
    type: Array,
    default: () => [],
  },
  rekapPegawai: {
    type: Array,
    default: () => [],
  },
  tanggalLaporan: {
    type: String,
    default: "",
  },
});

// Area khusus untuk export grafik saja
const grafikElement = ref(null);

// ======================================================
// FORMAT
// ======================================================

const formatAngka = (angka) => {
  return Number(angka || 0).toLocaleString("id-ID");
};

const formatLabel = (value) => {
  if (value === null || value === undefined || value === "") {
    return "Tidak diisi";
  }

  return String(value);
};

const warna = [
  "#14532d",
  "#16a34a",
  "#84cc16",
  "#eab308",
  "#f59e0b",
  "#0f766e",
  "#0891b2",
  "#2563eb",
  "#7c3aed",
  "#db2777",
  "#ea580c",
  "#64748b",
];

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: "bottom",
      labels: {
        usePointStyle: true,
        padding: 18,
        boxWidth: 8,
        font: {
          size: 11,
        },
      },
    },
    tooltip: {
      callbacks: {
        label(context) {
          return `${context.label}: ${formatAngka(context.raw)}`;
        },
      },
    },
  },
};

const barOptions = {
  ...chartOptions,
  plugins: {
    ...chartOptions.plugins,
    legend: {
      display: false,
    },
  },
  scales: {
    x: {
      grid: {
        display: false,
      },
    },
    y: {
      beginAtZero: true,
      ticks: {
        precision: 0,
      },
    },
  },
};

// ======================================================
// PEMBENTUK DATA GRAFIK
// ======================================================

const normalisasi = (data) => {
  if (!Array.isArray(data)) return [];

  return data.map((item) => ({
    label: formatLabel(item.label),
    total: Number(item.total || 0),
  }));
};

const buatDoughnut = (data) => {
  const items = normalisasi(data);

  return {
    labels: items.map((item) => item.label),
    datasets: [
      {
        data: items.map((item) => item.total),
        backgroundColor: items.map((_, index) => warna[index % warna.length]),
        borderWidth: 2,
        borderColor: "#ffffff",
        hoverOffset: 7,
      },
    ],
  };
};

const buatBar = (data, horizontal = false) => {
  const items = normalisasi(data);

  return {
    labels: items.map((item) => item.label),
    datasets: [
      {
        label: "Jumlah Pegawai",
        data: items.map((item) => item.total),
        backgroundColor: items.map((_, index) => warna[index % warna.length]),
        borderRadius: 6,
        maxBarThickness: 45,
      },
    ],
  };
};

const buatLine = (data) => {
  const items = normalisasi(data);

  return {
    labels: items.map((item) => item.label),
    datasets: [
      {
        label: "Jumlah Pegawai",
        data: items.map((item) => item.total),
        borderColor: "#15803d",
        backgroundColor: "rgba(21, 128, 61, 0.12)",
        fill: true,
        tension: 0.35,
        pointRadius: 4,
        pointHoverRadius: 6,
      },
    ],
  };
};

// ======================================================
// GRAFIK
// ======================================================

const chartJenisKelamin = computed(() => buatDoughnut(props.grafik.jenis_kelamin));

const chartJenisPegawai = computed(() => buatDoughnut(props.grafik.jenis_pegawai));

const chartStatusPegawai = computed(() => buatDoughnut(props.grafik.status_pegawai));

const chartAgama = computed(() => buatDoughnut(props.grafik.agama));

const chartPendidikan = computed(() => buatBar(props.grafik.pendidikan));

const chartKepangkatan = computed(() => buatBar(props.grafik.kepangkatan));

const chartFungsional = computed(() => buatBar(props.grafik.fungsional));

const chartStruktural = computed(() => buatBar(props.grafik.struktural));

const chartPenempatan = computed(() => buatBar(props.grafik.penempatan));

const chartTahunMasuk = computed(() => buatLine(props.grafik.tahun_masuk));

const chartPerkawinan = computed(() => buatDoughnut(props.grafik.perkawinan));

const chartWarganegara = computed(() => buatDoughnut(props.grafik.warganegara));

const chartDisabilitas = computed(() => buatDoughnut(props.grafik.disabilitas));

const chartDokumen = computed(() => buatBar(props.grafik.dokumen));

// ======================================================
// KARTU STATISTIK
// ======================================================

const kartuStatistik = computed(() => [
  {
    label: "Total Pegawai",
    nilai: props.ringkasan.total_pegawai,
    icon: Users,
    warna: "green",
    deskripsi: "Seluruh data pegawai",
  },
  {
    label: "Pegawai Aktif",
    nilai: props.ringkasan.pegawai_aktif,
    icon: UserCheck,
    warna: "emerald",
    deskripsi: "Pegawai berstatus aktif",
  },
  {
    label: "Pegawai Nonaktif",
    nilai: props.ringkasan.pegawai_nonaktif,
    icon: UserX,
    warna: "red",
    deskripsi: "Pegawai berstatus nonaktif",
  },
  {
    label: "Dosen",
    nilai: props.ringkasan.dosen,
    icon: GraduationCap,
    warna: "blue",
    deskripsi: "Jumlah dosen",
  },
  {
    label: "Tendik",
    nilai: props.ringkasan.tendik,
    icon: BriefcaseBusiness,
    warna: "purple",
    deskripsi: "Tenaga kependidikan",
  },
  {
    label: "Tenaga Penunjang",
    nilai: props.ringkasan.tenaga_penunjang,
    icon: Building2,
    warna: "orange",
    deskripsi: "Tenaga penunjang",
  },
  {
    label: "Total Riwayat",
    nilai: props.ringkasan.total_riwayat,
    icon: ClipboardList,
    warna: "yellow",
    deskripsi: "Seluruh riwayat pegawai",
  },
  {
    label: "Total Dokumen",
    nilai: props.ringkasan.total_dokumen,
    icon: FileText,
    warna: "cyan",
    deskripsi: "Dokumen kepegawaian",
  },
]);

const warnaKartu = {
  green: "bg-green-100 text-green-700",
  emerald: "bg-emerald-100 text-emerald-700",
  red: "bg-red-100 text-red-700",
  blue: "bg-blue-100 text-blue-700",
  purple: "bg-purple-100 text-purple-700",
  orange: "bg-orange-100 text-orange-700",
  yellow: "bg-yellow-100 text-yellow-700",
  cyan: "bg-cyan-100 text-cyan-700",
};

// ======================================================
// TABEL PEGAWAI
// ======================================================

const pencarian = ref("");
const filterStatus = ref("semua");

const pegawaiTerfilter = computed(() => {
  const keyword = pencarian.value.toLowerCase().trim();

  return props.rekapPegawai.filter((pegawai) => {
    const nama = String(pegawai.nama_lengkap || pegawai.nama || "").toLowerCase();

    const nipy = String(pegawai.nipy || "").toLowerCase();
    const nidn = String(pegawai.nidn || "").toLowerCase();

    const cocokPencarian =
      !keyword ||
      nama.includes(keyword) ||
      nipy.includes(keyword) ||
      nidn.includes(keyword);

    const cocokStatus =
      filterStatus.value === "semua" ||
      (filterStatus.value === "aktif" && Number(pegawai.is_active) === 1) ||
      (filterStatus.value === "nonaktif" && Number(pegawai.is_active) === 0);

    return cocokPencarian && cocokStatus;
  });
});

const jumlahTampil = ref(10);

const daftarPegawai = computed(() => pegawaiTerfilter.value.slice(0, jumlahTampil.value));

const resetFilter = () => {
  pencarian.value = "";
  filterStatus.value = "semua";
  jumlahTampil.value = 10;
};

// ======================================================
// DATA EXCEL
// ======================================================

const dataExcel = (data) => {
  return normalisasi(data).map((item) => ({
    Kategori: item.label,
    Jumlah: item.total,
  }));
};

const exportExcel = () => {
  const workbook = XLSX.utils.book_new();

  const tambahSheet = (nama, data) => {
    const worksheet = XLSX.utils.json_to_sheet(data);
    XLSX.utils.book_append_sheet(workbook, worksheet, nama.substring(0, 31));
  };

  // Sheet ringkasan
  tambahSheet("Ringkasan", [
    { Informasi: "Tanggal Laporan", Jumlah: props.tanggalLaporan },
    { Informasi: "Total Pegawai", Jumlah: props.ringkasan.total_pegawai || 0 },
    { Informasi: "Pegawai Aktif", Jumlah: props.ringkasan.pegawai_aktif || 0 },
    { Informasi: "Pegawai Nonaktif", Jumlah: props.ringkasan.pegawai_nonaktif || 0 },
    { Informasi: "Dosen", Jumlah: props.ringkasan.dosen || 0 },
    { Informasi: "Tendik", Jumlah: props.ringkasan.tendik || 0 },
    { Informasi: "Tenaga Penunjang", Jumlah: props.ringkasan.tenaga_penunjang || 0 },
    { Informasi: "Total Riwayat", Jumlah: props.ringkasan.total_riwayat || 0 },
    { Informasi: "Total Dokumen", Jumlah: props.ringkasan.total_dokumen || 0 },
  ]);

  // Sheet profil dan statistik
  const daftarGrafik = [
    ["Jenis Kelamin", props.grafik.jenis_kelamin],
    ["Jenis Pegawai", props.grafik.jenis_pegawai],
    ["Status Pegawai", props.grafik.status_pegawai],
    ["Kepegawaian", props.grafik.kepegawaian],
    ["Agama", props.grafik.agama],
    ["Pendidikan", props.grafik.pendidikan],
    ["Detail Pendidikan", props.grafik.pendidikan_detail],
    ["Kepangkatan", props.grafik.kepangkatan],
    ["Fungsional", props.grafik.fungsional],
    ["Struktural", props.grafik.struktural],
    ["Penempatan", props.grafik.penempatan],
    ["Tahun Masuk", props.grafik.tahun_masuk],
    ["Perkawinan", props.grafik.perkawinan],
    ["Warganegara", props.grafik.warganegara],
    ["Disabilitas", props.grafik.disabilitas],
    ["Dokumen", props.grafik.dokumen],
  ];

  daftarGrafik.forEach(([nama, data]) => {
    tambahSheet(nama, dataExcel(data));
  });

  // Sheet jumlah riwayat
  tambahSheet(
    "Jumlah Riwayat",
    Object.entries(props.jumlahRiwayat).map(([label, total]) => ({
      Jenis: label,
      Jumlah: total,
    }))
  );

  // Sheet seluruh pegawai
  tambahSheet(
    "Data Pegawai",
    props.rekapPegawai.map((pegawai, index) => ({
      No: index + 1,
      "Nama Lengkap": pegawai.nama_lengkap || pegawai.nama,
      "Jenis Kelamin": pegawai.jk,
      "Tempat Lahir": pegawai.tmp_lahir,
      "Tanggal Lahir": pegawai.tgl_lahir,
      "Jenis Pegawai": pegawai.jenis_pegawai,
      "Status Pegawai": pegawai.status_pegawai,
      Kepegawaian: pegawai.kepegawaian,
      "Tahun Masuk": pegawai.tahun_masuk,
      Status: Number(pegawai.is_active) === 1 ? "Aktif" : "Nonaktif",
    }))
  );

  XLSX.writeFile(
    workbook,
    `Laporan-Infografis-SEKAR-${new Date().toISOString().slice(0, 10)}.xlsx`
  );
};

// ======================================================
// EXPORT PDF
// ======================================================

const exportPdf = () => {
  const doc = new jsPDF({
    orientation: "portrait",
    unit: "mm",
    format: "a4",
  });

  const halamanLebar = doc.internal.pageSize.getWidth();

  doc.setFont("helvetica", "bold");
  doc.setFontSize(18);
  doc.text("LAPORAN INFOGRAFIS KEPEGAWAIAN", halamanLebar / 2, 18, {
    align: "center",
  });

  doc.setFont("helvetica", "normal");
  doc.setFontSize(10);
  doc.text("SEKAR - Sistem Informasi Kepegawaian", halamanLebar / 2, 25, {
    align: "center",
  });

  doc.text(`Tanggal Laporan: ${props.tanggalLaporan}`, 14, 34);

  autoTable(doc, {
    startY: 40,
    head: [["Ringkasan", "Jumlah"]],
    body: [
      ["Total Pegawai", formatAngka(props.ringkasan.total_pegawai)],
      ["Pegawai Aktif", formatAngka(props.ringkasan.pegawai_aktif)],
      ["Pegawai Nonaktif", formatAngka(props.ringkasan.pegawai_nonaktif)],
      ["Dosen", formatAngka(props.ringkasan.dosen)],
      ["Tendik", formatAngka(props.ringkasan.tendik)],
      ["Tenaga Penunjang", formatAngka(props.ringkasan.tenaga_penunjang)],
      ["Total Riwayat", formatAngka(props.ringkasan.total_riwayat)],
      ["Total Dokumen", formatAngka(props.ringkasan.total_dokumen)],
    ],
    theme: "grid",
    headStyles: {
      fillColor: [20, 83, 45],
    },
    styles: {
      fontSize: 9,
    },
  });

  let posisiY = doc.lastAutoTable.finalY + 10;

  const bagianGrafik = [
    ["Jenis Kelamin", props.grafik.jenis_kelamin],
    ["Jenis Pegawai", props.grafik.jenis_pegawai],
    ["Status Pegawai", props.grafik.status_pegawai],
    ["Kepegawaian", props.grafik.kepegawaian],
    ["Agama", props.grafik.agama],
    ["Pendidikan", props.grafik.pendidikan],
    ["Detail Pendidikan", props.grafik.pendidikan_detail],
    ["Kepangkatan", props.grafik.kepangkatan],
    ["Fungsional", props.grafik.fungsional],
    ["Struktural", props.grafik.struktural],
    ["Penempatan", props.grafik.penempatan],
    ["Tahun Masuk", props.grafik.tahun_masuk],
    ["Perkawinan", props.grafik.perkawinan],
    ["Warganegara", props.grafik.warganegara],
    ["Disabilitas", props.grafik.disabilitas],
    ["Dokumen", props.grafik.dokumen],
  ];

  bagianGrafik.forEach(([judul, data]) => {
    const items = normalisasi(data);

    if (!items.length) return;

    if (posisiY > 245) {
      doc.addPage();
      posisiY = 20;
    }

    doc.setFont("helvetica", "bold");
    doc.setFontSize(11);
    doc.text(judul, 14, posisiY);

    autoTable(doc, {
      startY: posisiY + 3,
      head: [["Kategori", "Jumlah"]],
      body: items.map((item) => [item.label, formatAngka(item.total)]),
      theme: "striped",
      headStyles: {
        fillColor: [20, 83, 45],
      },
      styles: {
        fontSize: 8,
      },
      margin: {
        left: 14,
        right: 14,
      },
    });

    posisiY = doc.lastAutoTable.finalY + 8;
  });

  // Data seluruh pegawai
  doc.addPage();

  doc.setFont("helvetica", "bold");
  doc.setFontSize(13);
  doc.text("REKAP DATA PEGAWAI", 14, 18);

  autoTable(doc, {
    startY: 24,
    head: [["No", "Nama", "Jenis", "Status Pegawai", "Tahun Masuk", "Status"]],
    body: props.rekapPegawai.map((pegawai, index) => [
      index + 1,
      pegawai.nama_lengkap || pegawai.nama || "-",
      pegawai.jenis_pegawai || "-",
      pegawai.status_pegawai || "-",
      pegawai.tahun_masuk || "-",
      Number(pegawai.is_active) === 1 ? "Aktif" : "Nonaktif",
    ]),
    theme: "grid",
    headStyles: {
      fillColor: [20, 83, 45],
    },
    styles: {
      fontSize: 7,
      cellPadding: 2,
      overflow: "linebreak",
    },
    columnStyles: {
      0: { cellWidth: 9 },
      1: { cellWidth: 55 },
      2: { cellWidth: 28 },
      3: { cellWidth: 35 },
      4: { cellWidth: 20 },
      5: { cellWidth: 22 },
    },
  });

  // Nomor halaman
  const jumlahHalaman = doc.internal.getNumberOfPages();

  for (let i = 1; i <= jumlahHalaman; i++) {
    doc.setPage(i);

    const tinggi = doc.internal.pageSize.getHeight();

    doc.setFontSize(8);
    doc.setFont("helvetica", "normal");

    doc.text(
      `SEKAR | Laporan Infografis | Halaman ${i} dari ${jumlahHalaman}`,
      halamanLebar / 2,
      tinggi - 8,
      { align: "center" }
    );
  }

  doc.save(`Laporan-Infografis-SEKAR-${new Date().toISOString().slice(0, 10)}.pdf`);
};

// ======================================================
// EXPORT GRAFIK SAJA (TAMPILAN HTML)
// ======================================================

const exportGrafikPdf = async () => {
  const area = grafikElement.value;

  if (!area) {
    alert("Area grafik tidak ditemukan.");
    return;
  }

  const kartuGrafik = Array.from(area.querySelectorAll("[data-grafik-pdf-card]"));

  if (!kartuGrafik.length) {
    alert("Tidak ada grafik yang dapat diekspor.");
    return;
  }

  try {
    await nextTick();

    if (document.fonts?.ready) {
      await document.fonts.ready;
    }

    // Pastikan Chart.js selesai menggambar seluruh grafik.
    await new Promise((resolve) => setTimeout(resolve, 500));

    const pdf = new jsPDF({
      orientation: "landscape",
      unit: "mm",
      format: "a4",
      compress: true,
    });

    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();
    const marginX = 10;
    const gapX = 7;
    const gapY = 7;
    const headerHeight = 18;
    const footerY = pageHeight - 6;
    const slotWidth = (pageWidth - marginX * 2 - gapX) / 2;
    const slotHeight = 82;
    const startY = 25;
    const positions = [
      { x: marginX, y: startY },
      { x: marginX + slotWidth + gapX, y: startY },
      { x: marginX, y: startY + slotHeight + gapY },
      { x: marginX + slotWidth + gapX, y: startY + slotHeight + gapY },
    ];

    for (let index = 0; index < kartuGrafik.length; index++) {
      const posisiDalamHalaman = index % 4;
      const halaman = Math.floor(index / 4);

      if (index > 0 && posisiDalamHalaman === 0) {
        pdf.addPage();
      }

      const kartu = kartuGrafik[index];
      const canvas = await html2canvas(kartu, {
        scale: 2,
        useCORS: true,
        allowTaint: false,
        backgroundColor: "#ffffff",
        logging: false,
        width: kartu.scrollWidth,
        height: kartu.scrollHeight,
        windowWidth: Math.max(kartu.scrollWidth, document.documentElement.clientWidth),
        windowHeight: Math.max(kartu.scrollHeight, document.documentElement.clientHeight),
        scrollX: 0,
        scrollY: 0,
      });

      const image = canvas.toDataURL("image/jpeg", 0.94);
      const scale = Math.min(slotWidth / canvas.width, slotHeight / canvas.height);
      const imageWidth = canvas.width * scale;
      const imageHeight = canvas.height * scale;
      const position = positions[posisiDalamHalaman];
      const x = position.x + (slotWidth - imageWidth) / 2;
      const y = position.y + (slotHeight - imageHeight) / 2;

      if (posisiDalamHalaman === 0) {
        pdf.setFillColor(20, 83, 45);
        pdf.rect(0, 0, pageWidth, 19, "F");
        pdf.setTextColor(255, 255, 255);
        pdf.setFont("helvetica", "bold");
        pdf.setFontSize(13);
        pdf.text("GRAFIK INFOGRAFIS KEPEGAWAIAN", marginX, 9);
        pdf.setFont("helvetica", "normal");
        pdf.setFontSize(8);
        pdf.text(`SEKAR | Tanggal laporan: ${props.tanggalLaporan || "-"}`, marginX, 14);
      }

      // Bingkai ringan agar setiap grafik terpisah dan rapi.
      pdf.setDrawColor(225, 232, 227);
      pdf.setLineWidth(0.25);
      pdf.roundedRect(position.x, position.y, slotWidth, slotHeight, 2, 2, "S");

      pdf.addImage(image, "JPEG", x, y, imageWidth, imageHeight, undefined, "FAST");

      if (posisiDalamHalaman === 3 || index === kartuGrafik.length - 1) {
        pdf.setTextColor(110, 110, 110);
        pdf.setFont("helvetica", "normal");
        pdf.setFontSize(8);
        pdf.text(
          `SEKAR | Halaman ${halaman + 1} dari ${Math.ceil(kartuGrafik.length / 4)}`,
          pageWidth / 2,
          footerY,
          { align: "center" }
        );
      }
    }

    pdf.save(`Grafik-Infografis-SEKAR-${new Date().toISOString().slice(0, 10)}.pdf`);
  } catch (error) {
    console.error("Export Grafik PDF gagal:", error);
    alert("Gagal mengekspor grafik ke PDF. Silakan coba kembali.");
  }
};

// ======================================================
// DATA RIWAYAT
// ======================================================

const daftarRiwayat = computed(() => [
  {
    label: "Riwayat Pendidikan",
    nilai: props.jumlahRiwayat.pendidikan,
    icon: BookOpen,
  },
  {
    label: "Riwayat Kepangkatan",
    nilai: props.jumlahRiwayat.kepangkatan,
    icon: Award,
  },
  {
    label: "Riwayat Fungsional",
    nilai: props.jumlahRiwayat.fungsional,
    icon: GraduationCap,
  },
  {
    label: "Riwayat Struktural",
    nilai: props.jumlahRiwayat.struktural,
    icon: Building2,
  },
  {
    label: "Riwayat Penempatan",
    nilai: props.jumlahRiwayat.penempatan,
    icon: BriefcaseBusiness,
  },
  {
    label: "Dokumen Pegawai",
    nilai: props.jumlahRiwayat.dokumen,
    icon: FileText,
  },
]);
</script>

<template>
  <Head title="Infografis Kepegawaian - SEKAR" />

  <div class="space-y-6 pb-10">
    <!-- HEADER -->
    <div
      class="overflow-hidden rounded-2xl bg-gradient-to-r from-green-900 via-green-800 to-green-700 p-6 text-white shadow-lg"
    >
      <div class="flex flex-col justify-between gap-5 md:flex-row md:items-center">
        <div>
          <div class="mb-2 flex items-center gap-2 text-sm font-medium text-green-200">
            <ChartPie class="h-4 w-4" />
            Dashboard Pimpinan
          </div>

          <h1 class="text-2xl font-bold md:text-3xl">Infografis Kepegawaian</h1>

          <p class="mt-2 max-w-2xl text-sm text-green-100">
            Pusat informasi, statistik, dan laporan data kepegawaian Bhamada dalam satu
            dashboard.
          </p>

          <div class="mt-4 flex items-center gap-2 text-xs text-green-100">
            <CalendarDays class="h-4 w-4" />
            Data laporan: {{ tanggalLaporan }}
          </div>
        </div>

        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            @click="exportGrafikPdf"
            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white shadow transition hover:bg-blue-700"
          >
            <ChartPie class="h-4 w-4" />
            Export Grafik PDF
          </button>

          <button
            type="button"
            @click="exportExcel"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-green-800 shadow transition hover:bg-green-50"
          >
            <FileSpreadsheet class="h-4 w-4" />
            Export Excel
          </button>

          <button
            type="button"
            @click="exportPdf"
            class="inline-flex items-center gap-2 rounded-xl bg-yellow-400 px-4 py-3 text-sm font-semibold text-green-950 shadow transition hover:bg-yellow-300"
          >
            <FileDown class="h-4 w-4" />
            Export PDF
          </button>
        </div>
      </div>
    </div>

    <!-- KARTU STATISTIK -->
    <section>
      <div class="mb-4 flex items-center justify-between">
        <div>
          <h2 class="text-lg font-bold text-gray-800">Ringkasan Kepegawaian</h2>
          <p class="text-sm text-gray-500">Gambaran umum kondisi sumber daya manusia</p>
        </div>

        <span
          class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700"
        >
          Data terkini
        </span>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div
          v-for="item in kartuStatistik"
          :key="item.label"
          class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
        >
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">
                {{ item.label }}
              </p>

              <h3 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">
                {{ formatAngka(item.nilai) }}
              </h3>

              <p class="mt-2 text-xs text-gray-400">
                {{ item.deskripsi }}
              </p>
            </div>

            <div
              class="flex h-12 w-12 items-center justify-center rounded-xl"
              :class="warnaKartu[item.warna]"
            >
              <component :is="item.icon" class="h-6 w-6" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- AREA EXPORT GRAFIK SAJA -->
    <div ref="grafikElement" class="space-y-6">
      <!-- GRAFIK PROFIL -->
      <section>
        <div class="mb-4">
          <h2 class="text-lg font-bold text-gray-800">Profil Pegawai</h2>
          <p class="text-sm text-gray-500">
            Distribusi pegawai berdasarkan karakteristik dan status
          </p>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Jenis Kelamin</h3>
            <p class="mb-4 text-xs text-gray-400">
              Distribusi pegawai berdasarkan jenis kelamin
            </p>
            <div class="h-72">
              <Doughnut :data="chartJenisKelamin" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Jenis Pegawai</h3>
            <p class="mb-4 text-xs text-gray-400">Perbandingan kategori pegawai</p>
            <div class="h-72">
              <Doughnut :data="chartJenisPegawai" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Status Pegawai</h3>
            <p class="mb-4 text-xs text-gray-400">
              Distribusi berdasarkan status pegawai
            </p>
            <div class="h-72">
              <Doughnut :data="chartStatusPegawai" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Agama</h3>
            <p class="mb-4 text-xs text-gray-400">Distribusi agama pegawai</p>
            <div class="h-72">
              <Doughnut :data="chartAgama" :options="chartOptions" />
            </div>
          </div>
        </div>
      </section>

      <!-- GRAFIK PENDIDIKAN DAN JABATAN -->
      <section>
        <div class="mb-4">
          <h2 class="text-lg font-bold text-gray-800">Pendidikan dan Jabatan</h2>
          <p class="text-sm text-gray-500">
            Informasi kualifikasi pendidikan dan jabatan pegawai
          </p>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Pendidikan Berdasarkan Jenjang</h3>
            <div class="mt-4 h-72">
              <Bar :data="chartPendidikan" :options="barOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Kepangkatan</h3>
            <div class="mt-4 h-72">
              <Bar :data="chartKepangkatan" :options="barOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Jabatan Fungsional</h3>
            <div class="mt-4 h-72">
              <Bar :data="chartFungsional" :options="barOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Jabatan Struktural</h3>
            <div class="mt-4 h-72">
              <Bar :data="chartStruktural" :options="barOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:col-span-2"
          >
            <h3 class="font-semibold text-gray-800">Penempatan Pegawai</h3>
            <div class="mt-4 h-72">
              <Bar :data="chartPenempatan" :options="barOptions" />
            </div>
          </div>
        </div>
      </section>

      <!-- TREN DAN PROFIL TAMBAHAN -->
      <section>
        <div class="mb-4">
          <h2 class="text-lg font-bold text-gray-800">Tren dan Informasi Tambahan</h2>
          <p class="text-sm text-gray-500">
            Gambaran perkembangan dan karakteristik pegawai
          </p>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:col-span-2"
          >
            <h3 class="font-semibold text-gray-800">
              Tren Pegawai Berdasarkan Tahun Masuk
            </h3>
            <p class="mb-4 text-xs text-gray-400">
              Jumlah pegawai berdasarkan tahun mulai bekerja
            </p>
            <div class="h-72">
              <Line :data="chartTahunMasuk" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Status Perkawinan</h3>
            <div class="mt-4 h-64">
              <Doughnut :data="chartPerkawinan" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Kewarganegaraan</h3>
            <div class="mt-4 h-64">
              <Doughnut :data="chartWarganegara" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Data Disabilitas</h3>
            <div class="mt-4 h-64">
              <Doughnut :data="chartDisabilitas" :options="chartOptions" />
            </div>
          </div>

          <div
            data-grafik-pdf-card
            class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
          >
            <h3 class="font-semibold text-gray-800">Dokumen Kepegawaian</h3>
            <div class="mt-4 h-64">
              <Bar :data="chartDokumen" :options="barOptions" />
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- RINGKASAN RIWAYAT -->
    <section>
      <div class="mb-4">
        <h2 class="text-lg font-bold text-gray-800">Ringkasan Riwayat Kepegawaian</h2>
        <p class="text-sm text-gray-500">Jumlah data riwayat yang tercatat di sistem</p>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div
          v-for="item in daftarRiwayat"
          :key="item.label"
          class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"
        >
          <div
            class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-700"
          >
            <component :is="item.icon" class="h-6 w-6" />
          </div>

          <div>
            <p class="text-sm text-gray-500">
              {{ item.label }}
            </p>
            <p class="mt-1 text-2xl font-bold text-gray-900">
              {{ formatAngka(item.nilai) }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- TABEL DATA PEGAWAI -->
    <section
      class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm"
    >
      <div class="border-b border-gray-100 p-5">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
          <div>
            <h2 class="text-lg font-bold text-gray-800">Rekap Data Pegawai</h2>
            <p class="text-sm text-gray-500">
              {{ formatAngka(pegawaiTerfilter.length) }} data pegawai ditemukan
            </p>
          </div>

          <div class="flex flex-col gap-2 sm:flex-row">
            <div class="relative">
              <Search
                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
              <input
                v-model="pencarian"
                type="text"
                placeholder="Cari nama, NIPY, NIDN..."
                class="w-full rounded-xl border border-gray-200 py-2.5 pl-9 pr-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100 sm:w-64"
              />
            </div>

            <select
              v-model="filterStatus"
              class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-green-600"
            >
              <option value="semua">Semua Status</option>
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </select>

            <button
              type="button"
              @click="resetFilter"
              class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-3 py-2.5 text-sm font-medium text-gray-600 transition hover:bg-gray-50"
            >
              <RefreshCw class="h-4 w-4" />
              Reset
            </button>
          </div>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">
          <thead class="bg-green-50 text-xs uppercase tracking-wide text-green-900">
            <tr>
              <th class="px-5 py-4">No</th>
              <th class="px-5 py-4">Nama Pegawai</th>
              <th class="px-5 py-4">Jenis Kelamin</th>
              <th class="px-5 py-4">Jenis Pegawai</th>
              <th class="px-5 py-4">Status Pegawai</th>
              <th class="px-5 py-4">Tahun Masuk</th>
              <th class="px-5 py-4">Status Sistem</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="(pegawai, index) in daftarPegawai"
              :key="pegawai.id_pegawai"
              class="transition hover:bg-green-50/50"
            >
              <td class="px-5 py-4 text-gray-500">
                {{ index + 1 }}
              </td>

              <td class="px-5 py-4">
                <div class="flex items-center gap-3">
                  <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700"
                  >
                    <UserRound class="h-4 w-4" />
                  </div>

                  <div>
                    <p class="font-semibold text-gray-800">
                      {{ pegawai.nama_lengkap || pegawai.nama }}
                    </p>
                  </div>
                </div>
              </td>

              <td class="px-5 py-4 text-gray-600">
                {{ pegawai.jk || "-" }}
              </td>

              <td class="px-5 py-4 text-gray-600">
                {{ pegawai.jenis_pegawai || "-" }}
              </td>

              <td class="px-5 py-4 text-gray-600">
                {{ pegawai.status_pegawai || "-" }}
              </td>

              <td class="px-5 py-4 text-gray-600">
                {{ pegawai.tahun_masuk || "-" }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                  :class="
                    Number(pegawai.is_active) === 1
                      ? 'bg-green-100 text-green-700'
                      : 'bg-red-100 text-red-700'
                  "
                >
                  {{ Number(pegawai.is_active) === 1 ? "Aktif" : "Nonaktif" }}
                </span>
              </td>
            </tr>

            <tr v-if="daftarPegawai.length === 0">
              <td colspan="7" class="px-5 py-12 text-center">
                <div class="flex flex-col items-center">
                  <Search class="mb-2 h-8 w-8 text-gray-300" />
                  <p class="font-medium text-gray-500">Data pegawai tidak ditemukan</p>
                  <p class="mt-1 text-xs text-gray-400">Coba ubah kata kunci pencarian</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row"
      >
        <p class="text-xs text-gray-500">
          Menampilkan {{ daftarPegawai.length }} dari {{ pegawaiTerfilter.length }} data
          hasil filter
        </p>

        <button
          v-if="jumlahTampil < pegawaiTerfilter.length"
          type="button"
          @click="jumlahTampil += 10"
          class="rounded-xl bg-green-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-green-800"
        >
          Tampilkan Lebih Banyak
        </button>
      </div>
    </section>

    <!-- CATATAN -->
    <div
      class="flex items-start gap-3 rounded-xl border border-yellow-200 bg-yellow-50 p-4"
    >
      <ShieldCheck class="mt-0.5 h-5 w-5 shrink-0 text-yellow-700" />
      <div>
        <p class="text-sm font-semibold text-yellow-900">Informasi Laporan</p>
        <p class="mt-1 text-xs leading-relaxed text-yellow-800">
          Data infografis ditampilkan berdasarkan data yang tersimpan di sistem SEKAR.
          Ekspor Excel dan PDF diproses langsung melalui browser. Pastikan file laporan
          disimpan dan dibagikan hanya kepada pihak yang berwenang.
        </p>
      </div>
    </div>
  </div>
</template>
