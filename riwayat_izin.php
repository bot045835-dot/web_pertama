<?php
ini_set("session.gc_maxlifetime", "2592000");
session_set_cookie_params(2592000);
date_default_timezone_set("Asia/Jakarta");

function aman($isi)
{
    return htmlspecialchars((string) $isi, ENT_QUOTES, "UTF-8");
}

function tanggalHariIni()
{
    return date("Y-m-d");
}

function formatTanggalIndonesia($tanggal)
{
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", (string) $tanggal)) {
        return "Tidak tercatat";
    }

    $namaBulan = array(
        1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
        5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
        9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
    );
    $bagian = explode("-", $tanggal);
    $bulan = (int) $bagian[1];

    return (int) $bagian[2] . " " . $namaBulan[$bulan] . " " . $bagian[0];
}

function formatNamaSiswa($nama)
{
    return mb_convert_case(trim((string) $nama), MB_CASE_TITLE, "UTF-8");
}

function formatNamaKelas($kelas)
{
    $kelas = trim((string) $kelas);
    if (preg_match("/(RPL|TKJ|DKV|AKL)/i", $kelas, $jurusan)) {
        preg_match("/(\d+)\s*$/", $kelas, $nomor);
        $nomorKelas = isset($nomor[1]) ? $nomor[1] : "1";
        $angkaRomawi = array("10" => "X", "11" => "XI", "12" => "XII");
        preg_match("/^\s*(X{0,3}I{0,3}|X|XI|XII|\d+)/i", $kelas, $tingkat);
        $tingkatKelas = isset($tingkat[1]) ? strtoupper($tingkat[1]) : "XI";
        if (isset($angkaRomawi[$tingkatKelas])) {
            $tingkatKelas = $angkaRomawi[$tingkatKelas];
        }

        return $tingkatKelas . " " . strtoupper($jurusan[1]) . " " . $nomorKelas;
    }

    return $kelas;
}

function namaMuridDalamIzin($izin)
{
    if (isset($izin["namaMurid"]) && is_array($izin["namaMurid"])) {
        return $izin["namaMurid"];
    }

    return array($izin["nama"]);
}

function tanggalLimaHariSekolah()
{
    $tanggalSekolah = array();
    $tanggal = new DateTime("today");

    while (count($tanggalSekolah) < 5) {
        $nomorHari = (int) $tanggal->format("N");
        if ($nomorHari <= 5) {
            $tanggalSekolah[] = $tanggal->format("Y-m-d");
        }
        $tanggal->modify("-1 day");
    }

    return $tanggalSekolah;
}

function izinTermasukPeriode($izin, $periode, $nilaiPeriode)
{
    if (!isset($izin["tanggal"])) {
        return false;
    }

    if ($periode === "hari") {
        return $izin["tanggal"] === $nilaiPeriode;
    }

    if ($periode === "bulan") {
        return substr($izin["tanggal"], 0, 7) === $nilaiPeriode;
    }

    if ($periode === "tahun") {
        return substr($izin["tanggal"], 0, 4) === $nilaiPeriode;
    }

    return true;
}

function hitungIzinMurid($namaMurid, $dataIzin, $tanggalSekolah)
{
    $jumlahIzin = 0;

    foreach ($dataIzin as $izin) {
        $sudahKeluar = $izin["status"] === "Sudah Keluar" ||
            $izin["status"] === "Selesai";

        if (!$sudahKeluar || !isset($izin["tanggal"]) ||
            !in_array($izin["tanggal"], $tanggalSekolah, true)) {
            continue;
        }

        foreach (namaMuridDalamIzin($izin) as $nama) {
            if (strcasecmp(trim($nama), trim($namaMurid)) === 0) {
                $jumlahIzin++;
                break;
            }
        }
    }

    return $jumlahIzin;
}

function tampilkanRingkasanIzin($dataIzin, $untukPiket = false)
{
    $jumlahKolomHariIni = $untukPiket ? 8 : 7;
    $tanggalSekolah = tanggalLimaHariSekolah();
    ?>
    <section class="ringkasan">
      <h3>Data Izin Hari Ini</h3>
      <div class="bungkus-tabel">
        <table>
          <thead>
            <tr>
              <th>Nama</th>
              <th>NIS</th>
              <th>Kelas</th>
              <th>Alasan</th>
              <th>Jam Keluar</th>
              <th>Jenis</th>
              <th>Status</th>
              <?php if ($untukPiket) { ?><th>Aksi</th><?php } ?>
            </tr>
          </thead>
          <tbody>
            <?php
            $adaDataHariIni = false;
            foreach ($dataIzin as $nomor => $izin) {
                if (!isset($izin["tanggal"]) || $izin["tanggal"] !== tanggalHariIni()) {
                    continue;
                }
                $adaDataHariIni = true;
                $namaMurid = namaMuridDalamIzin($izin);
                foreach ($namaMurid as $nomorMurid => $nama) {
                    $nis = isset($izin["nisMurid"][$nomorMurid])
                        ? $izin["nisMurid"][$nomorMurid]
                        : "-";
                    ?>
                    <tr>
                      <td><?= aman($nama) ?></td>
                      <td><?= aman($nis) ?></td>
                      <td><?= aman($izin["kelas"]) ?></td>
                      <td><?= aman($izin["alasan"]) ?></td>
                      <td><?= aman($izin["jamKeluar"]) ?></td>
                      <td><?= aman($izin["jenis"]) ?></td>
                      <td><?= aman($izin["status"]) ?></td>
                      <?php if ($untukPiket) { ?>
                        <td>
                          <?php if ($nomorMurid === 0) { ?>
                            <?php if ($izin["status"] === "Disetujui Guru Mapel") { ?>
                              <form method="post">
                                <input type="hidden" name="aksi" value="teruskan">
                                <input type="hidden" name="nomorIzin" value="<?= (int) $nomor ?>">
                                <button type="submit">Kirim ke Satpam</button>
                              </form>
                            <?php } elseif ($izin["status"] === "Ditolak Guru Mapel") { ?>
                              Tidak diteruskan
                            <?php } elseif ($izin["status"] === "Disetujui") { ?>
                              Sudah dikirim ke Satpam
                            <?php } elseif ($izin["status"] === "Menunggu") { ?>
                              <form method="post" action="guru_piket.php">
                                <input type="hidden" name="aksi" value="ubah">
                                <input type="hidden" name="nomorIzin" value="<?= (int) $nomor ?>">
                                <button type="submit">Ubah</button>
                              </form>
                              <form method="post" action="guru_piket.php" onsubmit="return confirm('Hapus izin ini?')">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="nomorIzin" value="<?= (int) $nomor ?>">
                                <button type="submit">Hapus</button>
                              </form>
                            <?php } else { ?>
                              -
                            <?php } ?>
                          <?php } else { ?>
                            -
                          <?php } ?>
                        </td>
                      <?php } ?>
                    </tr>
                    <?php
                }
            }
            if (!$adaDataHariIni) {
                ?>
                <tr>
                  <td colspan="<?= $jumlahKolomHariIni ?>">Belum ada izin hari ini.</td>
                </tr>
                <?php
            }
            ?>
          </tbody>
        </table>
      </div>

      <?php if (false) { ?>
      <h3>Riwayat Izin Keluar</h3>
      <details class="riwayat-tersembunyi">
        <summary>Lihat Riwayat Izin</summary>
        <?php
        $hariFilter = isset($_GET["tanggalFilter"])
            ? (int) $_GET["tanggalFilter"]
            : 0;
        $bulanFilter = isset($_GET["bulanFilter"])
            ? (int) $_GET["bulanFilter"]
            : 0;
        $tahunFilter = isset($_GET["tahunFilter"])
            ? (int) $_GET["tahunFilter"]
            : 0;

        $hariFilter = $hariFilter >= 1 && $hariFilter <= 31 ? $hariFilter : 0;
        $bulanFilter = $bulanFilter >= 1 && $bulanFilter <= 12 ? $bulanFilter : 0;
        $tahunFilter = $tahunFilter >= 2020 && $tahunFilter <= 2100 ? $tahunFilter : 0;

        $periode = "semua";
        $nilaiPeriode = "";
        if ($hariFilter > 0 && $bulanFilter > 0 && $tahunFilter > 0) {
            $periode = "hari";
            $nilaiPeriode = sprintf("%04d-%02d-%02d", $tahunFilter, $bulanFilter, $hariFilter);
        } elseif ($bulanFilter > 0 && $tahunFilter > 0) {
            $periode = "bulan";
            $nilaiPeriode = sprintf("%04d-%02d", $tahunFilter, $bulanFilter);
        } elseif ($tahunFilter > 0) {
            $periode = "tahun";
            $nilaiPeriode = (string) $tahunFilter;
        }
        ?>
        <form method="get" class="filter-riwayat">
          <label for="filterHari">Tanggal</label>
          <select id="filterHari" name="tanggalFilter">
            <option value="0" <?= $hariFilter === 0 ? "selected" : "" ?>>-- Pilih Tanggal --</option>
            <?php for ($hari = 1; $hari <= 31; $hari++) { ?>
              <option value="<?= $hari ?>" <?= $hariFilter === $hari ? "selected" : "" ?>><?= str_pad((string) $hari, 2, "0", STR_PAD_LEFT) ?></option>
            <?php } ?>
          </select>

          <label for="filterBulan">Bulan</label>
          <select id="filterBulan" name="bulanFilter">
            <option value="0" <?= $bulanFilter === 0 ? "selected" : "" ?>>-- Pilih Bulan --</option>
            <?php
            $namaBulan = array("Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
            foreach ($namaBulan as $indeksBulan => $nama) {
                $nomorBulan = $indeksBulan + 1;
                ?>
                <option value="<?= $nomorBulan ?>" <?= $bulanFilter === $nomorBulan ? "selected" : "" ?>><?= aman($nama) ?></option>
                <?php
            }
            ?>
          </select>

          <label for="filterTahun">Tahun</label>
          <select id="filterTahun" name="tahunFilter">
            <option value="0" <?= $tahunFilter === 0 ? "selected" : "" ?>>-- Pilih Tahun --</option>
            <?php for ($tahun = (int) date("Y"); $tahun >= 2020; $tahun--) { ?>
              <option value="<?= $tahun ?>" <?= $tahunFilter === $tahun ? "selected" : "" ?>><?= $tahun ?></option>
            <?php } ?>
          </select>
          <button type="submit">Tampilkan</button>
          <button type="submit" name="tampilkan_semua" value="1" formnovalidate>Semua Riwayat</button>
        </form>
        <p class="keterangan">Nama berwarna merah berarti sudah izin keluar 7 kali atau lebih dalam 5 hari sekolah terakhir.</p>
        <div class="bungkus-tabel">
          <table>
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Nama</th>
                <th>NIS</th>
                <th>Kelas</th>
                <th>Jam Keluar</th>
                <th>Jenis</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $riwayat = array_reverse($dataIzin, true);
              $adaRiwayat = false;

              foreach ($riwayat as $izin) {
                  if ($izin["status"] !== "Sudah Keluar" && $izin["status"] !== "Selesai") {
                      continue;
                  }
                  if (!izinTermasukPeriode($izin, $periode, $nilaiPeriode)) {
                      continue;
                  }
                  $adaRiwayat = true;

                  foreach (namaMuridDalamIzin($izin) as $nomorMurid => $nama) {
                      $seringIzin = hitungIzinMurid($nama, $dataIzin, $tanggalSekolah) >= 7;
                      $nis = isset($izin["nisMurid"][$nomorMurid])
                          ? $izin["nisMurid"][$nomorMurid]
                          : "-";
                      ?>
                      <tr>
                        <td><?= aman(isset($izin["tanggal"]) ? $izin["tanggal"] : "Tidak tercatat") ?></td>
                        <td class="<?= $seringIzin ? "nama-sering-izin" : "" ?>"><?= aman($nama) ?></td>
                        <td><?= aman($nis) ?></td>
                        <td><?= aman($izin["kelas"]) ?></td>
                        <td><?= aman($izin["jamKeluar"]) ?></td>
                        <td><?= aman($izin["jenis"]) ?></td>
                        <td><?= aman($izin["status"]) ?></td>
                      </tr>
                      <?php
                  }
              }

              if (!$adaRiwayat) {
                  ?>
                  <tr>
                    <td colspan="7">Belum ada riwayat izin keluar.</td>
                  </tr>
                  <?php
              }
              ?>
            </tbody>
          </table>
        </div>
      </details>
      <?php } ?>
    </section>
    <?php
}

function tampilkanPanelRiwayatIzin($dataIzin)
{
    if (isset($_GET["tampilkan_semua"])) {
        $tanggalFilter = 0;
        $bulanFilter = 0;
        $tahunFilter = 0;
        $periode = "semua";
    } else {
        $tanggalFilter = isset($_GET["tanggalFilter"])
            ? (int) $_GET["tanggalFilter"]
            : 0;
        $bulanFilter = isset($_GET["bulanFilter"]) ? (int) $_GET["bulanFilter"] : 0;
        $tahunFilter = isset($_GET["tahunFilter"]) ? (int) $_GET["tahunFilter"] : 0;
        $periode = "semua";
    }

    $nilaiPeriode = "";

    $tanggalFilter = $tanggalFilter >= 1 && $tanggalFilter <= 31 ? $tanggalFilter : 0;
    $bulanFilter = $bulanFilter >= 1 && $bulanFilter <= 12 ? $bulanFilter : 0;
    $tahunFilter = $tahunFilter >= 2020 && $tahunFilter <= 2100 ? $tahunFilter : 0;

    if ($tanggalFilter > 0 && $bulanFilter > 0 && $tahunFilter > 0) {
        $periode = "hari";
        $nilaiPeriode = sprintf("%04d-%02d-%02d", $tahunFilter, $bulanFilter, $tanggalFilter);
    } elseif ($bulanFilter > 0 && $tahunFilter > 0) {
        $periode = "bulan";
        $nilaiPeriode = sprintf("%04d-%02d", $tahunFilter, $bulanFilter);
    } elseif ($tahunFilter > 0) {
        $periode = "tahun";
        $nilaiPeriode = (string) $tahunFilter;
    }

    $tanggalSekolah = tanggalLimaHariSekolah();
    ?>
    <section class="data-siswa-menu">
      <details class="buka-data-siswa"<?= isset($_GET["tanggalFilter"]) || isset($_GET["bulanFilter"]) || isset($_GET["tahunFilter"]) || isset($_GET["tampilkan_semua"]) ? " open" : "" ?>>
        <summary>Riwayat Izin Keluar</summary>
        <div class="panel-data-siswa">
          <h2>Riwayat Izin Keluar</h2>
          <form method="get" class="filter-riwayat">
            <label for="filterTanggal">Tanggal</label>
            <select id="filterTanggal" name="tanggalFilter">
              <option value="0" <?= $tanggalFilter === 0 ? "selected" : "" ?>>-- Pilih Tanggal --</option>
              <?php for ($tanggal = 1; $tanggal <= 31; $tanggal++) { ?>
                <option value="<?= $tanggal ?>" <?= $tanggalFilter === $tanggal ? "selected" : "" ?>><?= str_pad((string) $tanggal, 2, "0", STR_PAD_LEFT) ?></option>
              <?php } ?>
            </select>

            <label for="filterBulan">Bulan</label>
            <select id="filterBulan" name="bulanFilter">
              <option value="0" <?= $bulanFilter === 0 ? "selected" : "" ?>>-- Pilih Bulan --</option>
              <?php
              $namaBulan = array("Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
              foreach ($namaBulan as $indeksBulan => $nama) {
                  $nomorBulan = $indeksBulan + 1;
                  ?>
                  <option value="<?= $nomorBulan ?>" <?= $bulanFilter === $nomorBulan ? "selected" : "" ?>><?= aman($nama) ?></option>
                  <?php
              }
              ?>
            </select>

            <label for="filterTahun">Tahun</label>
            <select id="filterTahun" name="tahunFilter">
              <option value="0" <?= $tahunFilter === 0 ? "selected" : "" ?>>-- Pilih Tahun --</option>
              <?php for ($tahun = (int) date("Y"); $tahun >= 2020; $tahun--) { ?>
                <option value="<?= $tahun ?>" <?= $tahunFilter === $tahun ? "selected" : "" ?>><?= $tahun ?></option>
              <?php } ?>
            </select>
            <button type="submit">Tampilkan</button>
            <button type="submit" name="tampilkan_semua" value="1" formnovalidate>Semua Riwayat</button>
          </form>

          <div class="bungkus-tabel">
            <table>
              <thead>
                <tr><th>Tanggal</th><th>Nama</th><th>NIS</th><th>Kelas</th><th>Jam Keluar</th><th>Jenis</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php
                $riwayat = array_reverse($dataIzin, true);
                $adaRiwayat = false;
                foreach ($riwayat as $izin) {
                    if ($izin["status"] !== "Sudah Keluar" && $izin["status"] !== "Selesai") continue;
                    if (!izinTermasukPeriode($izin, $periode, $nilaiPeriode)) continue;
                    $adaRiwayat = true;
                    foreach (namaMuridDalamIzin($izin) as $nomorMurid => $nama) {
                        $nis = isset($izin["nisMurid"][$nomorMurid]) ? $izin["nisMurid"][$nomorMurid] : "-";
                        $seringIzin = hitungIzinMurid($nama, $dataIzin, $tanggalSekolah) >= 7;
                        ?>
                        <tr>
                          <td class="kolom-tanggal"><?= aman(formatTanggalIndonesia(isset($izin["tanggal"]) ? $izin["tanggal"] : "")) ?></td>
                          <td class="kolom-nama <?= $seringIzin ? "nama-sering-izin" : "" ?>"><?= aman(formatNamaSiswa($nama)) ?></td>
                          <td class="kolom-nis"><?= aman($nis) ?></td>
                          <td><?= aman(formatNamaKelas($izin["kelas"])) ?></td>
                          <td class="kolom-jam"><?= aman($izin["jamKeluar"]) ?></td>
                          <td><span class="lencana-jenis <?= $izin["jenis"] === "Pulang" ? "jenis-pulang" : "jenis-sementara" ?>"><?= aman($izin["jenis"]) ?></span></td>
                          <td><span class="lencana-status status-selesai"><?= aman($izin["status"]) ?></span></td>
                        </tr>
                        <?php
                    }
                }
                if (!$adaRiwayat) {
                    ?><tr><td colspan="7">Belum ada riwayat izin keluar.</td></tr><?php
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>
      </details>
    </section>
    <?php
}
?>
<style>
.riwayat-tersembunyi summary {
  display: inline-block;
  padding: 10px 16px;
  border-radius: 8px;
  background: #1d5fe0;
  color: white;
  cursor: pointer;
  list-style: none;
}

.riwayat-tersembunyi summary::-webkit-details-marker {
  display: none;
}

.riwayat-tersembunyi[open] summary {
  margin-bottom: 8px;
}

.filter-riwayat {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin: 12px 0;
}

.filter-riwayat label {
  font-size: 13px;
  font-weight: bold;
}

.filter-riwayat select,
.filter-riwayat input {
  box-sizing: border-box;
  width: auto;
  margin: 0;
  padding: 8px 10px;
}

.filter-riwayat button {
  padding: 9px 12px;
  border: none;
  border-radius: 8px;
  background: #1d5fe0;
  color: white;
  cursor: pointer;
}

.panel-data-siswa table {
  border-collapse: collapse;
  table-layout: auto;
  background: white;
}

.panel-data-siswa th,
.panel-data-siswa td {
  padding: 10px 12px;
  border: 1px solid #e1e7f3;
  text-align: left;
  vertical-align: middle;
  white-space: nowrap;
}

.panel-data-siswa th {
  background: #f3f6fc;
  color: #26355d;
  font-size: 12px;
  font-weight: bold;
}

.panel-data-siswa tbody tr:nth-child(even) {
  background: #f8faff;
}

.panel-data-siswa tbody tr:hover {
  background: #eef4ff;
}

.panel-data-siswa .kolom-tanggal {
  width: 150px;
}

.panel-data-siswa .kolom-nama {
  min-width: 150px;
}

.panel-data-siswa .kolom-nis {
  width: 95px;
  font-variant-numeric: tabular-nums;
}

.panel-data-siswa .kolom-jam {
  width: 90px;
  font-variant-numeric: tabular-nums;
}

.panel-data-siswa .lencana-jenis,
.panel-data-siswa .lencana-status {
  display: inline-block;
  min-width: 72px;
  padding: 5px 8px;
  border-radius: 6px;
  text-align: center;
  font-size: 11px;
  font-weight: bold;
}

.panel-data-siswa .jenis-pulang {
  background: #fff1d6;
  color: #9a6500;
}

.panel-data-siswa .jenis-sementara {
  background: #e7f0ff;
  color: #245db7;
}

.panel-data-siswa .status-selesai {
  background: #def4e6;
  color: #197044;
}
</style>
