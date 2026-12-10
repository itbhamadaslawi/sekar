<script setup>
import ExcelJS from "exceljs";
import { jsPDF } from "jspdf";
import autoTable from "jspdf-autotable";
import { computed, reactive } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
  ArrowLeft,
  FileSpreadsheet,
  FileText,
  FileSearch,
  RefreshCw,
  CalendarDays,
  ClipboardList,
  Clock,
  Users,
  Download,
} from "lucide-vue-next";

const props = defineProps({
  filters: {
    type: Object,
    default: () => ({}),
  },
  laporan: {
    type: Array,
    default: () => [],
  },
  generated: {
    type: Boolean,
    default: false,
  },
});

const URL_ABSENSI = "/kepegawaian/presensi";

const form = reactive({
  jenis_laporan: props.filters?.jenis_laporan ?? "",
  tanggal_mulai: props.filters?.tanggal_mulai ?? "",
  tanggal_selesai: props.filters?.tanggal_selesai ?? "",
});

const jenisLaporan = [
  {
    value: "struktural_tendik",
    label: "Struktural dan Tendik",
    description: "Ketentuan jam kerja 08.00–16.00 dengan beban kerja 8 jam.",
  },
  {
    value: "non_struktural",
    label: "Dosen Non Struktural",
    description:
      "Ketentuan jam masuk 08.00 dan jam keluar 16.00 dengan beban kerja minimal 4 jam.",
  },
];

const isNonStruktural = computed(() => form.jenis_laporan === "non_struktural");

const selectedJenis = computed(
  () => jenisLaporan.find((item) => item.value === form.jenis_laporan) ?? null
);

const targetJam = computed(() => (isNonStruktural.value ? 4 : 8));

const targetDetik = computed(() => targetJam.value * 3600);

const columns = computed(() => {
  if (isNonStruktural.value) {
    return [
      "No",
      "Nama Dosen",
      "Divisi",
      "Tanggal",
      "Jam Masuk Ketentuan",
      "Jam Masuk",
      "Jam Keluar Ketentuan",
      "Jam Keluar",
      "Total Jam Kerja",
      "Status Jam Kerja",
      "Keterangan",
    ];
  }

  return [
    "No",
    "Nama Pegawai",
    "Divisi",
    "Tanggal",
    "Jam Masuk Ketentuan",
    "Jam Masuk Aktual",
    "Jam Pulang Ketentuan",
    "Jam Pulang Aktual",
    "Total Jam Kerja",
    "Keterlambatan",
    "Kekurangan Jam Kerja",
    "Status",
    "Keterangan",
  ];
});

const formatTanggal = (tanggal) => {
  if (!tanggal) return "-";

  const nilai = String(tanggal).substring(0, 10);
  const [tahun, bulan, hari] = nilai.split("-");

  if (!tahun || !bulan || !hari) return "-";

  return `${hari}-${bulan}-${tahun}`;
};

const formatJam = (jam) => {
  if (!jam) return "-";

  const nilai = String(jam);

  if (nilai.length >= 8) {
    return nilai.substring(0, 8);
  }

  return nilai;
};

const formatNilai = (value) => {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  return value;
};

const formatDivisi = (row) => row.divisi ?? row.nama_departemen ?? "-";

const statusRow = (row) => row.status_jam_kerja ?? row.status ?? "Kurang";

const namaPegawai = (row) => row.nama ?? "-";

const isSeparator = (row) => row?._separator === true;

const displayRows = computed(() => {
  const hasil = [];
  let kodeSebelumnya = null;
  let nomor = 0;

  props.laporan.forEach((row) => {
    const kode = row.kode ?? row.nama;

    if (kode !== kodeSebelumnya) {
      if (hasil.length > 0) {
        hasil.push({
          _separator: true,
          _key: `separator-${kode}`,
        });
      }

      nomor = 1;
      kodeSebelumnya = kode;
    } else {
      nomor++;
    }

    hasil.push({
      ...row,
      no: nomor,
    });
  });

  return hasil;
});

const rowClass = (row) => {
  if (isSeparator(row)) {
    return "bg-gray-100";
  }

  if (row.is_tidak_hadir) {
    return "bg-red-50";
  }

  if (statusRow(row) === "Kurang") {
    return "bg-amber-50";
  }

  return "bg-white";
};

const statusClass = (row) => {
  if (statusRow(row) === "Memenuhi") {
    return "bg-green-100 text-green-800";
  }

  return "bg-red-100 text-red-700";
};

const isFormValid = computed(() => {
  return (
    !!form.jenis_laporan &&
    !!form.tanggal_mulai &&
    !!form.tanggal_selesai &&
    form.tanggal_mulai <= form.tanggal_selesai
  );
});

const generateLaporan = () => {
  if (!isFormValid.value) {
    alert("Lengkapi jenis laporan dan tanggal terlebih dahulu.");
    return;
  }

  router.get(
    `${URL_ABSENSI}/export`,
    {
      jenis_laporan: form.jenis_laporan,
      tanggal_mulai: form.tanggal_mulai,
      tanggal_selesai: form.tanggal_selesai,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
};

const resetFilter = () => {
  form.jenis_laporan = "";
  form.tanggal_mulai = "";
  form.tanggal_selesai = "";

  router.get(
    `${URL_ABSENSI}/export`,
    {},
    {
      preserveState: false,
      replace: true,
    }
  );
};

// ======================================================
// HELPER REKAP BULANAN
// ======================================================

const durasiKeDetik = (durasi) => {
  if (!durasi || durasi === "-") return 0;

  const bagian = String(durasi).split(":").map(Number);

  if (bagian.length < 2 || bagian.some(Number.isNaN)) {
    return 0;
  }

  const jam = bagian[0] || 0;
  const menit = bagian[1] || 0;
  const detik = bagian[2] || 0;

  return jam * 3600 + menit * 60 + detik;
};

const detikKeDurasi = (detik) => {
  const total = Math.max(0, Math.floor(detik || 0));

  const jam = Math.floor(total / 3600);
  const menit = Math.floor((total % 3600) / 60);
  const detikSisa = total % 60;

  return [
    String(jam).padStart(2, "0"),
    String(menit).padStart(2, "0"),
    String(detikSisa).padStart(2, "0"),
  ].join(":");
};

const formatPeriode = () => {
  if (!form.tanggal_mulai || !form.tanggal_selesai) {
    return "-";
  }

  return `${formatTanggal(form.tanggal_mulai)} s.d. ${formatTanggal(
    form.tanggal_selesai
  )}`;
};

const buatRekapBulanan = () => {
  const kelompok = new Map();

  props.laporan.forEach((row) => {
    const kode = row.kode ?? row.nama;

    if (!kelompok.has(kode)) {
      kelompok.set(kode, {
        kode,
        nama: namaPegawai(row),
        divisi: formatDivisi(row),
        totalKehadiran: 0,
        totalJamKerja: 0,
        totalKeterlambatan: 0,
        totalKekurangan: 0,
        hariMemenuhi: 0,
        hariKurang: 0,
      });
    }

    const item = kelompok.get(kode);

    const jamMasuk = isNonStruktural.value ? row.jam_masuk : row.jam_masuk_aktual;

    const jamPulang = isNonStruktural.value ? row.jam_keluar : row.jam_keluar_aktual;

    // Satu kali absen tetap dihitung hadir.
    if (jamMasuk || jamPulang) {
      item.totalKehadiran++;
    }

    item.totalJamKerja += durasiKeDetik(row.total_jam_kerja);

    if (!isNonStruktural.value) {
      item.totalKeterlambatan += durasiKeDetik(row.keterlambatan);

      item.totalKekurangan += durasiKeDetik(row.kekurangan_jam_kerja);
    }

    if (statusRow(row) === "Memenuhi") {
      item.hariMemenuhi++;
    } else {
      item.hariKurang++;
    }
  });

  return [...kelompok.values()]
    .sort((a, b) => a.nama.localeCompare(b.nama, "id"))
    .map((item, index) => ({
      no: index + 1,
      ...item,
    }));
};

const rekapBulanan = computed(() => buatRekapBulanan());

// ======================================================
// DATA SHEET EXCEL
// ======================================================

const buatSheetHarian = () => {
  const headers = isNonStruktural.value
    ? [
        "No",
        "Nama Dosen",
        "Divisi",
        "Tanggal",
        "Jam Masuk Ketentuan",
        "Jam Masuk",
        "Jam Keluar Ketentuan",
        "Jam Keluar",
        "Total Jam Kerja",
        "Status Jam Kerja",
        "Keterangan",
      ]
    : [
        "No",
        "Nama Pegawai",
        "Divisi",
        "Tanggal",
        "Jam Masuk Ketentuan",
        "Jam Masuk Aktual",
        "Jam Pulang Ketentuan",
        "Jam Pulang Aktual",
        "Total Jam Kerja",
        "Keterlambatan",
        "Kekurangan Jam Kerja",
        "Status",
        "Keterangan",
      ];

  const rows = displayRows.value.map((row) => {
    if (isSeparator(row)) {
      return headers.map(() => "");
    }

    if (isNonStruktural.value) {
      return [
        row.no,
        namaPegawai(row),
        formatDivisi(row),
        formatTanggal(row.tanggal),
        formatJam(row.jam_masuk_ketentuan),
        formatJam(row.jam_masuk),
        formatJam(row.jam_keluar_ketentuan),
        formatJam(row.jam_keluar),
        formatNilai(row.total_jam_kerja),
        statusRow(row),
        formatNilai(row.keterangan),
      ];
    }

    return [
      row.no,
      namaPegawai(row),
      formatDivisi(row),
      formatTanggal(row.tanggal),
      formatJam(row.jam_masuk_ketentuan),
      formatJam(row.jam_masuk_aktual),
      formatJam(row.jam_keluar_ketentuan),
      formatJam(row.jam_keluar_aktual),
      formatNilai(row.total_jam_kerja),
      formatNilai(row.keterlambatan),
      formatNilai(row.kekurangan_jam_kerja),
      statusRow(row),
      formatNilai(row.keterangan),
    ];
  });

  const judul = isNonStruktural.value
    ? "REKAPITULASI HARIAN ABSENSI DOSEN NON STRUKTURAL"
    : "REKAPITULASI ABSENSI HARIAN PEGAWAI";

  const ketentuan = isNonStruktural.value
    ? "Jam Kerja: 08:00 - 16:00 | Beban Kerja Minimal: 4 Jam"
    : "Jam Kerja Wajib: 08:00 - 16:00 (8 Jam)";

  return [[judul], [`${ketentuan} | Periode: ${formatPeriode()}`], [], headers, ...rows];
};

const buatSheetBulanan = () => {
  const target = targetJam.value;

  const headers = isNonStruktural.value
    ? [
        "No",
        "Nama Dosen",
        "Divisi",
        "Total Kehadiran (Hari)",
        "Total Jam Kerja",
        `Hari Memenuhi (>=${target} Jam)`,
        `Hari Kurang (<${target} Jam)`,
      ]
    : [
        "No",
        "Nama Pegawai",
        "Divisi",
        "Total Kehadiran (Hari)",
        "Total Jam Kerja",
        "Total Keterlambatan",
        "Total Kekurangan Jam",
        `Hari Memenuhi (>=${target} Jam)`,
        `Hari Kurang (<${target} Jam)`,
      ];

  const rows = rekapBulanan.value.map((item) => {
    if (isNonStruktural.value) {
      return [
        item.no,
        item.nama,
        item.divisi,
        item.totalKehadiran,
        detikKeDurasi(item.totalJamKerja),
        item.hariMemenuhi,
        item.hariKurang,
      ];
    }

    return [
      item.no,
      item.nama,
      item.divisi,
      item.totalKehadiran,
      detikKeDurasi(item.totalJamKerja),
      detikKeDurasi(item.totalKeterlambatan),
      detikKeDurasi(item.totalKekurangan),
      item.hariMemenuhi,
      item.hariKurang,
    ];
  });

  const judul = isNonStruktural.value
    ? "REKAPITULASI BULANAN ABSENSI DOSEN NON STRUKTURAL"
    : "REKAPITULASI BULANAN ABSENSI PEGAWAI";

  const ketentuan = isNonStruktural.value
    ? "Beban Kerja Minimal: 4 Jam / Hari"
    : "Jam Kerja Wajib: 8 Jam / Hari (08:00 - 16:00)";

  return [[judul], [`Periode: ${formatPeriode()} | ${ketentuan}`], [], headers, ...rows];
};

// ======================================================
// EXPORT EXCEL - 2 SHEET
// ======================================================

const exportExcel = async () => {
  if (!props.laporan.length) {
    alert("Tidak ada data untuk diekspor.");
    return;
  }

  try {
    const workbook = new ExcelJS.Workbook();

    workbook.creator = "SEKAR - Bhamada";
    workbook.subject = "Rekapitulasi Presensi Pegawai";
    workbook.title = "Laporan Presensi";
    workbook.created = new Date();

    const hijau = "14532D";
    const hijauMuda = "DCFCE7";
    const merahMuda = "FEE2E2";
    const kuningMuda = "FEF3C7";
    const putih = "FFFFFF";
    const abu = "E5E7EB";
    const hitam = "1F2937";

    const borderTipis = {
      top: { style: "thin", color: { argb: "FFBFC7C2" } },
      left: { style: "thin", color: { argb: "FFBFC7C2" } },
      bottom: { style: "thin", color: { argb: "FFBFC7C2" } },
      right: { style: "thin", color: { argb: "FFBFC7C2" } },
    };

    const styleJudul = {
      font: {
        name: "Arial",
        size: 14,
        bold: true,
        color: { argb: `FF${hijau}` },
      },
      alignment: {
        horizontal: "center",
        vertical: "middle",
      },
    };

    const styleSubjudul = {
      font: {
        name: "Arial",
        size: 10,
        color: { argb: `FF${hitam}` },
      },
      alignment: {
        horizontal: "center",
        vertical: "middle",
      },
    };

    const styleHeader = {
      font: {
        name: "Arial",
        size: 10,
        bold: true,
        color: { argb: `FF${putih}` },
      },
      fill: {
        type: "pattern",
        pattern: "solid",
        fgColor: { argb: `FF${hijau}` },
      },
      alignment: {
        horizontal: "center",
        vertical: "middle",
        wrapText: true,
      },
      border: borderTipis,
    };

    const styleBody = {
      font: {
        name: "Arial",
        size: 9,
        color: { argb: `FF${hitam}` },
      },
      alignment: {
        vertical: "middle",
        wrapText: true,
      },
      border: borderTipis,
    };

    const tambahJudul = (sheet, judul, subjudul, jumlahKolom) => {
      sheet.mergeCells(1, 1, 1, jumlahKolom);
      sheet.mergeCells(2, 1, 2, jumlahKolom);

      const cellJudul = sheet.getCell(1, 1);
      cellJudul.value = judul;
      cellJudul.style = styleJudul;

      const cellSubjudul = sheet.getCell(2, 1);
      cellSubjudul.value = subjudul;
      cellSubjudul.style = styleSubjudul;

      sheet.getRow(1).height = 28;
      sheet.getRow(2).height = 22;
      sheet.getRow(3).height = 8;
    };

    const aturHeader = (sheet, nomorBaris, headers) => {
      const row = sheet.getRow(nomorBaris);
      row.values = headers;
      row.height = 36;

      row.eachCell((cell) => {
        cell.style = styleHeader;
      });
    };

    const aturBody = (sheet, nomorBaris, data, opsi = {}) => {
      const row = sheet.getRow(nomorBaris);
      row.values = data;
      row.height = 23;

      row.eachCell((cell, nomorKolom) => {
        cell.style = {
          ...styleBody,
          alignment: {
            vertical: "middle",
            horizontal: opsi.centerColumns?.includes(nomorKolom)
              ? "center"
              : opsi.leftColumns?.includes(nomorKolom)
              ? "left"
              : "left",
            wrapText: true,
          },
        };

        if (opsi.durationColumns?.includes(nomorKolom)) {
          cell.alignment = {
            horizontal: "center",
            vertical: "middle",
          };
        }
      });

      if (opsi.status) {
        const warna = opsi.status === "Memenuhi" ? hijauMuda : merahMuda;

        row.eachCell((cell) => {
          cell.fill = {
            type: "pattern",
            pattern: "solid",
            fgColor: { argb: `FF${warna}` },
          };
        });

        const kolomStatus = opsi.statusColumn;

        if (kolomStatus) {
          const cell = row.getCell(kolomStatus);
          cell.font = {
            name: "Arial",
            size: 9,
            bold: true,
            color: {
              argb: opsi.status === "Memenuhi" ? "FF166534" : "FFB91C1C",
            },
          };
        }
      }

      if (opsi.separator) {
        row.height = 5;

        row.eachCell((cell) => {
          cell.fill = {
            type: "pattern",
            pattern: "solid",
            fgColor: { argb: `FF${abu}` },
          };
          cell.border = {};
        });
      }
    };

    // ==========================================
    // SHEET 1: REKAP HARIAN
    // ==========================================

    const sheetHarian = workbook.addWorksheet("Rekap Harian", {
      views: [{ state: "frozen", xSplit: 2, ySplit: 4 }],
      pageSetup: {
        orientation: "landscape",
        fitToPage: true,
        fitToWidth: 1,
        fitToHeight: 0,
      },
    });

    const headersHarian = isNonStruktural.value
      ? [
          "No",
          "Nama Dosen",
          "Divisi",
          "Tanggal",
          "Jam Masuk Ketentuan",
          "Jam Masuk",
          "Jam Keluar Ketentuan",
          "Jam Keluar",
          "Total Jam Kerja",
          "Status Jam Kerja",
          "Keterangan",
        ]
      : [
          "No",
          "Nama Pegawai",
          "Divisi",
          "Tanggal",
          "Jam Masuk Ketentuan",
          "Jam Masuk Aktual",
          "Jam Pulang Ketentuan",
          "Jam Pulang Aktual",
          "Total Jam Kerja",
          "Keterlambatan",
          "Kekurangan Jam Kerja",
          "Status",
          "Keterangan",
        ];

    tambahJudul(
      sheetHarian,
      isNonStruktural.value
        ? "REKAPITULASI HARIAN ABSENSI DOSEN NON STRUKTURAL"
        : "REKAPITULASI ABSENSI HARIAN PEGAWAI",
      `Periode: ${formatPeriode()} | ${
        isNonStruktural.value
          ? "Beban Kerja Minimal: 4 Jam"
          : "Jam Kerja Wajib: 08:00 - 16:00 (8 Jam)"
      }`,
      headersHarian.length
    );

    aturHeader(sheetHarian, 4, headersHarian);

    displayRows.value.forEach((row, index) => {
      const nomorBaris = index + 5;

      if (isSeparator(row)) {
        aturBody(
          sheetHarian,
          nomorBaris,
          headersHarian.map(() => ""),
          { separator: true }
        );
        return;
      }

      const data = isNonStruktural.value
        ? [
            row.no,
            namaPegawai(row),
            formatDivisi(row),
            formatTanggal(row.tanggal),
            formatJam(row.jam_masuk_ketentuan),
            formatJam(row.jam_masuk),
            formatJam(row.jam_keluar_ketentuan ?? row.jam_pulang_ketentuan),
            formatJam(row.jam_keluar),
            formatNilai(row.total_jam_kerja),
            statusRow(row),
            formatNilai(row.keterangan),
          ]
        : [
            row.no,
            namaPegawai(row),
            formatDivisi(row),
            formatTanggal(row.tanggal),
            formatJam(row.jam_masuk_ketentuan),
            formatJam(row.jam_masuk_aktual),
            formatJam(row.jam_pulang_ketentuan ?? row.jam_keluar_ketentuan),
            formatJam(row.jam_pulang_aktual ?? row.jam_keluar_aktual),
            formatNilai(row.total_jam_kerja),
            formatNilai(row.keterlambatan),
            formatNilai(row.kekurangan_jam_kerja),
            statusRow(row),
            formatNilai(row.keterangan),
          ];

      const kolomStatus = isNonStruktural.value ? 10 : 12;

      aturBody(sheetHarian, nomorBaris, data, {
        status: statusRow(row),
        statusColumn: kolomStatus,
        centerColumns: [1, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        durationColumns: isNonStruktural.value
          ? [5, 6, 7, 8, 9]
          : [5, 6, 7, 8, 9, 10, 11],
      });
    });

    sheetHarian.columns = headersHarian.map((header, index) => ({
      width: [7, 28, 22, 15, 22, 18, 22, 18, 20, 20, 24, 16, 28][index] ?? 18,
    }));

    // ==========================================
    // SHEET 2: REKAP BULANAN
    // ==========================================

    const sheetBulanan = workbook.addWorksheet("Rekap Bulanan", {
      views: [{ state: "frozen", xSplit: 2, ySplit: 4 }],
      pageSetup: {
        orientation: "landscape",
        fitToPage: true,
        fitToWidth: 1,
        fitToHeight: 0,
      },
    });

    const headersBulanan = isNonStruktural.value
      ? [
          "No",
          "Nama Dosen",
          "Divisi",
          "Total Kehadiran (Hari)",
          "Total Jam Kerja",
          `Hari Memenuhi (>=${targetJam.value} Jam)`,
          `Hari Kurang (<${targetJam.value} Jam)`,
        ]
      : [
          "No",
          "Nama Pegawai",
          "Divisi",
          "Total Kehadiran (Hari)",
          "Total Jam Kerja",
          "Total Keterlambatan",
          "Total Kekurangan Jam",
          `Hari Memenuhi (>=${targetJam.value} Jam)`,
          `Hari Kurang (<${targetJam.value} Jam)`,
        ];

    tambahJudul(
      sheetBulanan,
      isNonStruktural.value
        ? "REKAPITULASI BULANAN ABSENSI DOSEN NON STRUKTURAL"
        : "REKAPITULASI BULANAN ABSENSI PEGAWAI",
      `Periode: ${formatPeriode()} | Beban Kerja Minimal: ${targetJam.value} Jam / Hari`,
      headersBulanan.length
    );

    aturHeader(sheetBulanan, 4, headersBulanan);

    rekapBulanan.value.forEach((item, index) => {
      const data = isNonStruktural.value
        ? [
            item.no,
            item.nama,
            item.divisi,
            item.totalKehadiran,
            detikKeDurasi(item.totalJamKerja),
            item.hariMemenuhi,
            item.hariKurang,
          ]
        : [
            item.no,
            item.nama,
            item.divisi,
            item.totalKehadiran,
            detikKeDurasi(item.totalJamKerja),
            detikKeDurasi(item.totalKeterlambatan),
            detikKeDurasi(item.totalKekurangan),
            item.hariMemenuhi,
            item.hariKurang,
          ];

      aturBody(sheetBulanan, index + 5, data, {
        centerColumns: isNonStruktural.value ? [1, 4, 5, 6, 7] : [1, 4, 5, 6, 7, 8, 9],
        durationColumns: isNonStruktural.value ? [5] : [5, 6, 7],
      });
    });

    sheetBulanan.columns = headersBulanan.map((header, index) => ({
      width: [7, 28, 22, 23, 21, 23, 25, 25, 23][index] ?? 18,
    }));

    // ==========================================
    // DOWNLOAD
    // ==========================================

    const buffer = await workbook.xlsx.writeBuffer();

    const blob = new Blob([buffer], {
      type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    });

    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");

    const jenis = isNonStruktural.value ? "Dosen_Non_Struktural" : "Struktural_Tendik";

    link.href = url;
    link.download = `Rekap_Presensi_${jenis}_${form.tanggal_mulai}_${form.tanggal_selesai}.xlsx`;

    document.body.appendChild(link);
    link.click();
    link.remove();

    URL.revokeObjectURL(url);
  } catch (error) {
    console.error("Export Excel:", error);
    alert("Gagal membuat file Excel. Periksa console browser.");
  }
};

// ======================================================
// EXPORT PDF - REKAP HARIAN DAN BULANAN
// ======================================================

const exportPdf = async () => {
  if (!props.laporan.length) {
    alert("Tidak ada data untuk diekspor.");
    return;
  }

  try {
    const doc = new jsPDF({
      orientation: "landscape",
      unit: "mm",
      format: "a4",
    });

    const lebarHalaman = doc.internal.pageSize.getWidth();

    const judulHarian = isNonStruktural.value
      ? "REKAPITULASI HARIAN ABSENSI DOSEN NON STRUKTURAL"
      : "REKAPITULASI ABSENSI HARIAN PEGAWAI";

    const judulBulanan = isNonStruktural.value
      ? "REKAPITULASI BULANAN ABSENSI DOSEN NON STRUKTURAL"
      : "REKAPITULASI BULANAN ABSENSI PEGAWAI";

    const ketentuan = isNonStruktural.value
      ? "Ketentuan jam 08:00 - 16:00 | Beban kerja minimal 4 jam per hari"
      : "Jam kerja wajib 08:00 - 16:00 (8 jam per hari)";

    const warnaJudul = [20, 83, 45];

    // ------------------------------
    // HALAMAN / BAGIAN REKAP HARIAN
    // ------------------------------

    doc.setFont("helvetica", "bold");
    doc.setFontSize(14);
    doc.setTextColor(...warnaJudul);

    doc.text(judulHarian, lebarHalaman / 2, 14, { align: "center" });

    doc.setFont("helvetica", "normal");
    doc.setFontSize(9);
    doc.setTextColor(60, 60, 60);

    doc.text(`Periode: ${formatPeriode()}`, lebarHalaman / 2, 21, { align: "center" });

    doc.text(ketentuan, lebarHalaman / 2, 27, { align: "center" });

    const headerHarian = isNonStruktural.value
      ? [
          [
            "No",
            "Nama Dosen",
            "Divisi",
            "Tanggal",
            "Masuk Ketentuan",
            "Jam Masuk",
            "Keluar Ketentuan",
            "Jam Keluar",
            "Total Jam Kerja",
            "Status",
            "Keterangan",
          ],
        ]
      : [
          [
            "No",
            "Nama Pegawai",
            "Divisi",
            "Tanggal",
            "Masuk Ketentuan",
            "Masuk Aktual",
            "Pulang Ketentuan",
            "Pulang Aktual",
            "Total Jam Kerja",
            "Keterlambatan",
            "Kekurangan",
            "Status",
            "Keterangan",
          ],
        ];

    const bodyHarian = displayRows.value.map((row) => {
      if (isSeparator(row)) {
        return headerHarian[0].map(() => "");
      }

      if (isNonStruktural.value) {
        return [
          row.no,
          namaPegawai(row),
          formatDivisi(row),
          formatTanggal(row.tanggal),
          formatJam(row.jam_masuk_ketentuan),
          formatJam(row.jam_masuk),
          formatJam(row.jam_keluar_ketentuan),
          formatJam(row.jam_keluar),
          formatNilai(row.total_jam_kerja),
          statusRow(row),
          formatNilai(row.keterangan),
        ];
      }

      return [
        row.no,
        namaPegawai(row),
        formatDivisi(row),
        formatTanggal(row.tanggal),
        formatJam(row.jam_masuk_ketentuan),
        formatJam(row.jam_masuk_aktual),
        formatJam(row.jam_keluar_ketentuan),
        formatJam(row.jam_keluar_aktual),
        formatNilai(row.total_jam_kerja),
        formatNilai(row.keterlambatan),
        formatNilai(row.kekurangan_jam_kerja),
        statusRow(row),
        formatNilai(row.keterangan),
      ];
    });

    autoTable(doc, {
      startY: 33,
      head: headerHarian,
      body: bodyHarian,
      theme: "grid",
      margin: {
        left: 8,
        right: 8,
        bottom: 12,
      },
      styles: {
        font: "helvetica",
        fontSize: 6.5,
        cellPadding: 1.7,
        overflow: "linebreak",
        valign: "middle",
        lineColor: [210, 210, 210],
        lineWidth: 0.1,
      },
      headStyles: {
        fillColor: warnaJudul,
        textColor: [255, 255, 255],
        fontStyle: "bold",
        halign: "center",
        valign: "middle",
      },
      alternateRowStyles: {
        fillColor: [248, 250, 248],
      },
      didParseCell: (data) => {
        if (data.section !== "body") return;

        const row = displayRows.value[data.row.index];

        if (!row) return;

        if (isSeparator(row)) {
          data.cell.styles.fillColor = [235, 235, 235];
          data.cell.styles.minCellHeight = 2;
          data.cell.text = [""];
          return;
        }

        if (row.is_tidak_hadir) {
          data.cell.styles.fillColor = [254, 226, 226];
        } else if (statusRow(row) === "Kurang") {
          data.cell.styles.fillColor = [255, 247, 237];
        }

        if (data.column.index === (isNonStruktural.value ? 9 : 11)) {
          data.cell.styles.fontStyle = "bold";

          if (statusRow(row) === "Memenuhi") {
            data.cell.styles.textColor = [22, 101, 52];
          } else {
            data.cell.styles.textColor = [185, 28, 28];
          }
        }
      },
      didDrawPage: () => {
        const halaman = doc.internal.getNumberOfPages();

        doc.setFontSize(8);
        doc.setTextColor(100);

        doc.text(
          `Halaman ${halaman}`,
          lebarHalaman - 10,
          doc.internal.pageSize.getHeight() - 5,
          { align: "right" }
        );
      },
    });

    // ------------------------------
    // REKAP BULANAN
    // ------------------------------

    doc.addPage("a4", "landscape");

    doc.setFont("helvetica", "bold");
    doc.setFontSize(14);
    doc.setTextColor(...warnaJudul);

    doc.text(judulBulanan, lebarHalaman / 2, 14, { align: "center" });

    doc.setFont("helvetica", "normal");
    doc.setFontSize(9);
    doc.setTextColor(60, 60, 60);

    doc.text(`Periode: ${formatPeriode()}`, lebarHalaman / 2, 21, { align: "center" });

    doc.text(ketentuan, lebarHalaman / 2, 27, { align: "center" });

    const headerBulanan = isNonStruktural.value
      ? [
          [
            "No",
            "Nama Dosen",
            "Divisi",
            "Total Kehadiran (Hari)",
            "Total Jam Kerja",
            `Hari Memenuhi (>=${targetJam.value} Jam)`,
            `Hari Kurang (<${targetJam.value} Jam)`,
          ],
        ]
      : [
          [
            "No",
            "Nama Pegawai",
            "Divisi",
            "Total Kehadiran (Hari)",
            "Total Jam Kerja",
            "Total Keterlambatan",
            "Total Kekurangan Jam",
            `Hari Memenuhi (>=${targetJam.value} Jam)`,
            `Hari Kurang (<${targetJam.value} Jam)`,
          ],
        ];

    const bodyBulanan = rekapBulanan.value.map((item) => {
      if (isNonStruktural.value) {
        return [
          item.no,
          item.nama,
          item.divisi,
          item.totalKehadiran,
          detikKeDurasi(item.totalJamKerja),
          item.hariMemenuhi,
          item.hariKurang,
        ];
      }

      return [
        item.no,
        item.nama,
        item.divisi,
        item.totalKehadiran,
        detikKeDurasi(item.totalJamKerja),
        detikKeDurasi(item.totalKeterlambatan),
        detikKeDurasi(item.totalKekurangan),
        item.hariMemenuhi,
        item.hariKurang,
      ];
    });

    autoTable(doc, {
      startY: 34,
      head: headerBulanan,
      body: bodyBulanan,
      theme: "grid",
      margin: {
        left: 12,
        right: 12,
        bottom: 12,
      },
      styles: {
        font: "helvetica",
        fontSize: 8,
        cellPadding: 2.5,
        overflow: "linebreak",
        valign: "middle",
        lineColor: [210, 210, 210],
        lineWidth: 0.1,
      },
      headStyles: {
        fillColor: warnaJudul,
        textColor: [255, 255, 255],
        fontStyle: "bold",
        halign: "center",
        valign: "middle",
      },
      alternateRowStyles: {
        fillColor: [248, 250, 248],
      },
      columnStyles: {
        0: { halign: "center", cellWidth: 10 },
        3: { halign: "center" },
      },
      didDrawPage: () => {
        const halaman = doc.internal.getNumberOfPages();

        doc.setFontSize(8);
        doc.setTextColor(100);

        doc.text(
          `Halaman ${halaman}`,
          lebarHalaman - 10,
          doc.internal.pageSize.getHeight() - 5,
          { align: "right" }
        );
      },
    });

    const jenis = isNonStruktural.value ? "Dosen_Non_Struktural" : "Struktural_Tendik";

    doc.save(`Rekap_Presensi_${jenis}_${form.tanggal_mulai}_${form.tanggal_selesai}.pdf`);
  } catch (error) {
    console.error(error);
    alert("Gagal membuat file PDF. Periksa instalasi jspdf dan jspdf-autotable.");
  }
};
</script>

<template>
  <Head title="Export Laporan Presensi" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- HEADER -->
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="flex items-center gap-2">
            <div class="rounded-xl bg-green-100 p-2.5 text-green-800">
              <ClipboardList class="h-6 w-6" />
            </div>

            <div>
              <h1 class="text-xl font-bold text-gray-800">Export Laporan Presensi</h1>

              <p class="text-sm text-gray-500">
                Rekapitulasi absensi harian dan bulanan pegawai.
              </p>
            </div>
          </div>
        </div>

        <a
          :href="URL_ABSENSI"
          class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
        >
          <ArrowLeft class="h-4 w-4" />
          Kembali
        </a>
      </div>

      <!-- FILTER -->
      <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <FileSearch class="h-5 w-5 text-green-700" />

          <h2 class="font-semibold text-gray-800">Filter Laporan</h2>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label class="mb-1.5 block text-sm font-semibold text-gray-700">
              Jenis Laporan
            </label>

            <select
              v-model="form.jenis_laporan"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
            >
              <option value="">Pilih jenis laporan</option>

              <option v-for="item in jenisLaporan" :key="item.value" :value="item.value">
                {{ item.label }}
              </option>
            </select>

            <p v-if="selectedJenis" class="mt-1.5 text-xs text-gray-500">
              {{ selectedJenis.description }}
            </p>
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-semibold text-gray-700">
              Tanggal Mulai
            </label>

            <div class="relative">
              <CalendarDays
                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />

              <input
                v-model="form.tanggal_mulai"
                type="date"
                class="w-full rounded-lg border border-gray-300 py-2.5 pl-9 pr-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
              />
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-semibold text-gray-700">
              Tanggal Selesai
            </label>

            <div class="relative">
              <CalendarDays
                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />

              <input
                v-model="form.tanggal_selesai"
                type="date"
                :min="form.tanggal_mulai || undefined"
                class="w-full rounded-lg border border-gray-300 py-2.5 pl-9 pr-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
              />
            </div>
          </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
          <button
            type="button"
            @click="generateLaporan"
            :disabled="!isFormValid"
            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <FileSearch class="h-4 w-4" />
            Tampilkan Laporan
          </button>

          <button
            type="button"
            @click="resetFilter"
            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
          >
            <RefreshCw class="h-4 w-4" />
            Reset
          </button>
        </div>
      </div>

      <!-- HASIL LAPORAN -->
      <template v-if="generated">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
          <div
            class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-5"
          >
            <div>
              <h2 class="font-bold text-gray-800">Hasil Laporan</h2>

              <p class="mt-1 text-sm text-gray-500">
                {{ selectedJenis?.label ?? "-" }}
                <span class="mx-1">•</span>
                {{ formatPeriode() }}
              </p>
            </div>

            <div class="flex flex-wrap gap-2">
              <button
                v-if="laporan.length"
                type="button"
                @click="exportExcel"
                class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
              >
                <FileSpreadsheet class="h-4 w-4" />
                Export Excel (2 Sheet)
              </button>

              <button
                v-if="laporan.length"
                type="button"
                @click="exportPdf"
                class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700"
              >
                <FileText class="h-4 w-4" />
                Export PDF (Harian + Bulanan)
              </button>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-3 border-b border-gray-200 p-5 sm:grid-cols-3">
            <div class="rounded-lg bg-green-50 p-4">
              <div class="flex items-center gap-2 text-sm text-green-800">
                <Users class="h-4 w-4" />
                Total Baris Data
              </div>

              <p class="mt-1 text-2xl font-bold text-green-900">
                {{ laporan.length }}
              </p>
            </div>

            <div class="rounded-lg bg-blue-50 p-4">
              <div class="flex items-center gap-2 text-sm text-blue-800">
                <Clock class="h-4 w-4" />
                Beban Kerja Minimal
              </div>

              <p class="mt-1 text-2xl font-bold text-blue-900">
                {{ targetJam }} Jam / Hari
              </p>
            </div>

            <div class="rounded-lg bg-amber-50 p-4">
              <div class="flex items-center gap-2 text-sm text-amber-800">
                <CalendarDays class="h-4 w-4" />
                Periode Laporan
              </div>

              <p class="mt-1 text-sm font-bold text-amber-900">
                {{ formatPeriode() }}
              </p>
            </div>
          </div>

          <div v-if="laporan.length" class="overflow-x-auto">
            <table class="min-w-full border-collapse text-left text-xs">
              <thead class="sticky top-0 z-20 bg-green-800 text-white">
                <tr>
                  <th
                    v-for="(column, index) in columns"
                    :key="column"
                    class="whitespace-nowrap border border-green-700 px-3 py-3 text-center font-semibold"
                    :class="{
                      'sticky left-0 z-30 bg-green-800': index === 0,
                      'sticky left-12 z-30 bg-green-800': index === 1,
                    }"
                  >
                    {{ column }}
                  </th>
                </tr>
              </thead>

              <tbody>
                <template
                  v-for="(row, index) in displayRows"
                  :key="row._key ?? `${row.kode}-${row.tanggal}-${index}`"
                >
                  <tr v-if="isSeparator(row)" class="h-2 bg-gray-200">
                    <td :colspan="columns.length" class="border-y border-gray-300 p-0" />
                  </tr>

                  <tr v-else :class="rowClass(row)">
                    <td
                      class="sticky left-0 z-10 border border-gray-200 px-3 py-2 text-center font-medium"
                      :class="rowClass(row)"
                    >
                      {{ row.no }}
                    </td>

                    <td
                      class="sticky left-12 z-10 min-w-[190px] border border-gray-200 px-3 py-2 font-semibold text-gray-800"
                      :class="rowClass(row)"
                    >
                      {{ namaPegawai(row) }}
                    </td>

                    <td
                      class="min-w-[150px] whitespace-nowrap border border-gray-200 px-3 py-2"
                    >
                      {{ formatDivisi(row) }}
                    </td>

                    <td class="whitespace-nowrap border border-gray-200 px-3 py-2">
                      {{ formatTanggal(row.tanggal) }}
                    </td>

                    <td
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center"
                    >
                      {{ formatJam(row.jam_masuk_ketentuan) }}
                    </td>

                    <td
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center"
                    >
                      {{
                        formatJam(isNonStruktural ? row.jam_masuk : row.jam_masuk_aktual)
                      }}
                    </td>

                    <td
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center"
                    >
                      {{
                        formatJam(row.jam_keluar_ketentuan ?? row.jam_pulang_ketentuan)
                      }}
                    </td>

                    <td
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center"
                    >
                      {{
                        formatJam(
                          isNonStruktural ? row.jam_keluar : row.jam_keluar_aktual
                        )
                      }}
                    </td>

                    <td
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center font-medium"
                    >
                      {{ formatNilai(row.total_jam_kerja) }}
                    </td>

                    <td
                      v-if="!isNonStruktural"
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center"
                    >
                      {{ formatNilai(row.keterlambatan) }}
                    </td>

                    <td
                      v-if="!isNonStruktural"
                      class="whitespace-nowrap border border-gray-200 px-3 py-2 text-center"
                    >
                      {{ formatNilai(row.kekurangan_jam_kerja) }}
                    </td>

                    <td class="border border-gray-200 px-3 py-2 text-center">
                      <span
                        class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold"
                        :class="statusClass(row)"
                      >
                        {{ statusRow(row) }}
                      </span>
                    </td>

                    <td class="min-w-[180px] border border-gray-200 px-3 py-2">
                      {{ formatNilai(row.keterangan) }}
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>

          <div v-else class="p-10 text-center">
            <FileSearch class="mx-auto h-10 w-10 text-gray-300" />

            <p class="mt-3 font-semibold text-gray-600">Tidak ada data presensi</p>

            <p class="mt-1 text-sm text-gray-400">
              Tidak ditemukan data pada rentang tanggal tersebut.
            </p>
          </div>

          <div class="border-t border-gray-200 px-5 py-3 text-xs text-gray-500">
            <span class="font-semibold text-green-800"> Keterangan: </span>

            <span class="ml-1">
              Memenuhi = memenuhi ketentuan beban kerja atau hanya memiliki satu kali
              rekaman absen.
            </span>

            <span class="ml-1">
              Kurang = tidak memiliki rekaman atau total jam kerja kurang dari ketentuan.
            </span>
          </div>
        </div>
      </template>

      <!-- BELUM GENERATE -->
      <div
        v-else
        class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center"
      >
        <div
          class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-50 text-green-700"
        >
          <FileSearch class="h-7 w-7" />
        </div>

        <h3 class="mt-4 font-semibold text-gray-800">Laporan Belum Ditampilkan</h3>

        <p class="mt-1 text-sm text-gray-500">
          Pilih jenis laporan dan rentang tanggal, kemudian klik Tampilkan Laporan.
        </p>
      </div>
    </div>
  </DashboardLayout>
</template>
