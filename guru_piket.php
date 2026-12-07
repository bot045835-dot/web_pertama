<?php
include "auth.php";
wajibLogin("piket");

/** @var mysqli $conn */
$conn = $GLOBALS["conn"];
migrasikanIzinSession($conn, (int) $_SESSION["akun"]["id"]);
$dataIzin = ambilDataIzin($conn);
$pesan = "";
$izinEdit = null;
$jumlahMurid = isset($_POST["jumlahMurid"]) && $_POST["jumlahMurid"] === "2" ? "2" : "1";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = isset($_POST["aksi"]) ? $_POST["aksi"] : "";

    if ($aksi === "kirim") {
        $nama = trim(isset($_POST["nama"]) ? $_POST["nama"] : "");
        $namaKedua = trim(isset($_POST["namaKedua"]) ? $_POST["namaKedua"] : "");
        $nis = trim(isset($_POST["nis"]) ? $_POST["nis"] : "");
        $nisKedua = trim(isset($_POST["nisKedua"]) ? $_POST["nisKedua"] : "");
        $kelas = trim(isset($_POST["kelas"]) ? $_POST["kelas"] : "");

        if ($nama === "" || $nis === "" || $kelas === "" ||
            ($jumlahMurid === "2" && ($namaKedua === "" || $nisKedua === ""))) {
            $pesan = "Nama, NIS murid, dan kelas harus diisi.";
        } elseif (!ctype_digit($nis) || ($jumlahMurid === "2" && !ctype_digit($nisKedua))) {
            $pesan = "NIS harus diisi dengan angka.";
        } else {
            $namaMurid = $jumlahMurid === "2"
                ? array($nama, $namaKedua)
                : array($nama);
            $nisMurid = $jumlahMurid === "2"
                ? array($nis, $nisKedua)
                : array($nis);
            $jenis = isset($_POST["jenis"]) && $_POST["jenis"] === "Pulang"
                ? "Pulang"
                : "Sementara";
            $alasanYangDiizinkan = array(
                "Urusan keluarga",
                "Sakit",
                "Keperluan sekolah",
                "Lainnya"
            );
            $alasan = isset($_POST["alasan"]) &&
                in_array($_POST["alasan"], $alasanYangDiizinkan, true)
                ? $_POST["alasan"]
                : "Lainnya";

            simpanIzin(
                $conn,
                array(
                    "namaMurid" => $namaMurid,
                    "nisMurid" => $nisMurid,
                    "kelas" => $kelas,
                    "alasan" => $alasan,
                    "jenis" => $jenis,
                    "jamKeluar" => isset($_POST["jamKeluar"])
                        ? $_POST["jamKeluar"]
                        : "",
                    "jamKembali" => isset($_POST["jamKembali"])
                        ? $_POST["jamKembali"]
                        : "",
                    "tanggal" => tanggalHariIni(),
                    "status" => "Menunggu",
                    "catatan" => "Izin diajukan oleh Guru Piket"
                ),
                (int) $_SESSION["akun"]["id"]
            );

            header("Location: guru_piket.php");
            exit;
        }
    } elseif ($aksi === "ubah") {
        $nomorIzin = isset($_POST["nomorIzin"])
            ? (int) $_POST["nomorIzin"]
            : -1;
        if (isset($dataIzin[$nomorIzin]) &&
            $dataIzin[$nomorIzin]["status"] === "Menunggu") {
            $izinEdit = $dataIzin[$nomorIzin];
        }
    } elseif ($aksi === "hapus") {
        $nomorIzin = isset($_POST["nomorIzin"])
            ? (int) $_POST["nomorIzin"]
            : -1;
        if (isset($dataIzin[$nomorIzin]) &&
            $dataIzin[$nomorIzin]["status"] === "Menunggu") {
            hapusIzin(
                $conn,
                $nomorIzin,
                (int) $_SESSION["akun"]["id"]
            );
            $pesan = "Izin berhasil dihapus.";
            $dataIzin = ambilDataIzin($conn);
        }
    } elseif ($aksi === "simpan_ubah") {
        $nomorIzin = isset($_POST["nomorIzin"])
            ? (int) $_POST["nomorIzin"]
            : -1;

        if (!isset($dataIzin[$nomorIzin]) ||
            $dataIzin[$nomorIzin]["status"] !== "Menunggu") {
            $pesan = "Izin tidak dapat diubah karena sudah diproses.";
        } else {
            $nama = trim(isset($_POST["nama"]) ? $_POST["nama"] : "");
            $namaKedua = trim(isset($_POST["namaKedua"]) ? $_POST["namaKedua"] : "");
            $nis = trim(isset($_POST["nis"]) ? $_POST["nis"] : "");
            $nisKedua = trim(isset($_POST["nisKedua"]) ? $_POST["nisKedua"] : "");
            $kelas = trim(isset($_POST["kelas"]) ? $_POST["kelas"] : "");
            $jumlahEdit = isset($_POST["jumlahMurid"]) && $_POST["jumlahMurid"] === "2" ? 2 : 1;

            if ($nama === "" || $nis === "" || $kelas === "" ||
                ($jumlahEdit === 2 && ($namaKedua === "" || $nisKedua === ""))) {
                $pesan = "Nama, NIS murid, dan kelas harus diisi.";
            } elseif (!ctype_digit($nis) || ($jumlahEdit === 2 && !ctype_digit($nisKedua))) {
                $pesan = "NIS harus diisi dengan angka.";
            } else {
                $namaMurid = $jumlahEdit === 2 ? array($nama, $namaKedua) : array($nama);
                $nisMurid = $jumlahEdit === 2 ? array($nis, $nisKedua) : array($nis);
                $jenis = isset($_POST["jenis"]) && $_POST["jenis"] === "Pulang"
                    ? "Pulang"
                    : "Sementara";
                $alasanYangDiizinkan = array("Urusan keluarga", "Sakit", "Keperluan sekolah", "Lainnya");
                $alasan = isset($_POST["alasan"]) && in_array($_POST["alasan"], $alasanYangDiizinkan, true)
                    ? $_POST["alasan"]
                    : "Lainnya";

                ubahIzin(
                    $conn,
                    $nomorIzin,
                    array(
                        "namaMurid" => $namaMurid,
                        "nisMurid" => $nisMurid,
                        "kelas" => $kelas,
                        "alasan" => $alasan,
                        "jenis" => $jenis,
                        "jamKeluar" => isset($_POST["jamKeluar"])
                            ? $_POST["jamKeluar"]
                            : "",
                        "jamKembali" => isset($_POST["jamKembali"])
                            ? $_POST["jamKembali"]
                            : ""
                    ),
                    (int) $_SESSION["akun"]["id"]
                );
                $pesan = "Izin berhasil diubah.";
                $dataIzin = ambilDataIzin($conn);
            }
        }
    } elseif ($aksi === "teruskan") {
        $nomorIzin = isset($_POST["nomorIzin"])
            ? (int) $_POST["nomorIzin"]
            : -1;
        if (isset($dataIzin[$nomorIzin]) &&
            $dataIzin[$nomorIzin]["status"] === "Disetujui Guru Mapel") {
            ubahStatusIzin(
                $conn,
                $nomorIzin,
                "Disetujui Guru Mapel",
                "Disetujui",
                (int) $_SESSION["akun"]["id"],
                "Guru Piket meneruskan izin ke Satpam"
            );
        }

        header("Location: guru_piket.php");
        exit;
    }
}

$izinDuaMurid = $jumlahMurid === "2";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SIP Sekolah - Guru Piket</title>
<style>
body {
  margin: 0;
  font-family: Arial, sans-serif;
  background: #f3f6fc;
  color: #0f1b4c;
}

#aplikasi {
  display: flex;
  min-height: 100vh;
}

.sidebar {
  box-sizing: border-box;
  width: 240px;
  flex-shrink: 0;
  padding: 24px 18px;
  background: linear-gradient(180deg, #194bb8, #133987);
  color: white;
}

.identitas-aplikasi {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 4px 4px 22px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.logo-aplikasi {
  display: grid;
  width: 48px;
  height: 48px;
  flex-shrink: 0;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.28);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.16);
  font-size: 25px;
}

.identitas-aplikasi h1 {
  margin: 0;
  font-size: 16px;
}

.identitas-aplikasi p {
  margin: 4px 0 0;
  color: #d3e2ff;
  font-size: 12px;
}

.profil-menu {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 20px 2px 24px;
  padding: 12px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.1);
}

.ikon-profil {
  display: grid;
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  place-items: center;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  font-size: 18px;
}

.profil-menu strong {
  display: block;
  font-size: 13px;
}

.profil-menu span {
  display: block;
  margin-top: 3px;
  color: #d3e2ff;
  font-size: 11px;
}

.judul-navigasi {
  margin: 0 10px 8px;
  color: #c2d5ff;
  font-size: 10px;
  font-weight: bold;
  letter-spacing: 1.2px;
}

.sidebar a {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 5px 0;
  padding: 11px 12px;
  border: 1px solid transparent;
  border-radius: 10px;
  color: white;
  text-decoration: none;
}

.ikon-tautan {
  display: grid;
  width: 28px;
  height: 28px;
  flex-shrink: 0;
  place-items: center;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.12);
  font-size: 15px;
}

.form-logout {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid rgba(255, 255, 255, 0.2);
}

.tombol-logout {
  box-sizing: border-box;
  width: 100%;
  padding: 11px 12px;
  border: 1px solid rgba(255, 255, 255, 0.24);
  border-radius: 10px;
  background: transparent;
  color: white;
  text-align: left;
}

.isi {
  flex: 1;
  min-width: 0;
  padding: 28px;
}

.judul-halaman {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 22px;
  padding-bottom: 18px;
  border-bottom: 1px solid #dce4f2;
}

.judul-halaman h2 {
  margin: 0 0 6px;
  font-size: 25px;
}

.judul-halaman p {
  margin: 0;
  color: #66738d;
}

.label-halaman {
  margin: 0 0 6px !important;
  color: #1d5fe0 !important;
  font-size: 12px;
  font-weight: bold;
  letter-spacing: 1px;
  text-transform: uppercase;
}

.lencana {
  padding: 9px 13px;
  border: 1px solid #dbe6ff;
  border-radius: 20px;
  background: #eaf1ff;
  color: #1d5fe0;
  font-size: 13px;
  font-weight: bold;
  white-space: nowrap;
}

.kartu {
  margin-bottom: 20px;
  padding: 24px;
  border: 1px solid #e1e8f4;
  border-radius: 12px;
  background: white;
  box-shadow: 0 8px 24px rgba(27, 55, 110, 0.06);
}

.judul-form {
  margin: 0 0 18px;
  padding-bottom: 14px;
  border-bottom: 1px solid #e8edf5;
  font-size: 18px;
}

.kartu form > label,
#kotakNamaKedua label,
#kotakJamKembali label {
  display: block;
  margin-top: 8px;
  color: #28385f;
  font-size: 14px;
  font-weight: bold;
}

.pilihan-jumlah {
  display: flex;
  align-items: center;
  gap: 20px;
  margin: 8px 0 14px;
}

.pilihan-jumlah label {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 9px 13px;
  border: 1px solid #dce4f2;
  border-radius: 8px;
  background: #f8faff;
  cursor: pointer;
}

input, select {
  box-sizing: border-box;
  width: 100%;
  margin: 7px 0 14px;
  padding: 11px 12px;
  border: 1px solid #d5deed;
  border-radius: 8px;
  background: white;
  color: #0f1b4c;
}

input:focus, select:focus {
  border-color: #4a83ee;
  outline: 3px solid rgba(74, 131, 238, 0.14);
}

input[type="radio"] {
  width: auto;
  margin: 0;
}

#kotakNamaKedua {
  display: <?= $izinDuaMurid ? "block" : "none" ?>;
}

.kartu form:has(#jumlahDua:checked) #kotakNamaKedua {
  display: block;
}

.kartu form:has(#jenis option[value="Pulang"]:checked) #kotakJamKembali {
  display: none;
}

button {
  padding: 11px 18px;
  border: none;
  border-radius: 8px;
  background: #1d5fe0;
  color: white;
  font-weight: bold;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.2s ease;
}

button:hover {
  transform: translateY(-1px);
  background: #174fbe;
}

.pemisah-form {
  margin: 4px 0 16px;
  border: 0;
  border-top: 1px solid #e8edf5;
}

.ringkasan {
  margin-top: 28px;
  padding: 22px;
  border: 1px solid #e1e8f4;
  border-radius: 12px;
  background: white;
  box-shadow: 0 8px 24px rgba(27, 55, 110, 0.05);
}

.ringkasan h3 {
  padding-bottom: 12px;
  border-bottom: 1px solid #e8edf5;
}

.ringkasan .bungkus-tabel {
  overflow-x: auto;
}

.ringkasan .nama-sering-izin {
  color: #e0454f;
  font-weight: bold;
}

.ringkasan .keterangan {
  color: #66738d;
  font-size: 14px;
}

.data-siswa-menu {
  margin: 8px 0;
  padding: 0 4px;
  color: white;
}

.data-siswa-menu p {
  color: #d3e2ff;
  font-size: 14px;
}

.bungkus-tabel-siswa {
  overflow-x: auto;
  margin-bottom: 12px;
}

.tabel-siswa {
  min-width: 520px;
  border-collapse: collapse;
  background: white;
  color: #0f1b4c;
  font-size: 12px;
}

.tabel-siswa th, .tabel-siswa td {
  padding: 8px;
  border-bottom: 1px solid #e1e7f3;
  text-align: left;
  white-space: nowrap;
}

.tabel-siswa th {
  background: #f3f6fc;
}

.buka-data-siswa {
  margin-top: 16px;
}

.buka-data-siswa summary {
  display: block;
  padding: 11px 12px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.1);
  color: white;
  cursor: pointer;
  font-size: 14px;
  font-weight: normal;
  list-style: none;
}

.buka-data-siswa summary::-webkit-details-marker {
  display: none;
}

.buka-data-siswa[open] summary {
  margin-bottom: 8px;
}

.panel-data-siswa {
  display: none;
}

.buka-data-siswa[open] .panel-data-siswa {
  position: fixed;
  z-index: 20;
  top: 20px;
  left: 260px;
  display: block;
  box-sizing: border-box;
  width: min(720px, calc(100vw - 280px));
  max-height: calc(100vh - 40px);
  overflow: auto;
  padding: 22px;
  border: 1px solid #dce4f2;
  border-radius: 12px;
  background: white;
  box-shadow: 0 12px 36px rgba(15, 27, 76, 0.24);
  color: #0f1b4c;
}

.panel-data-siswa > h2 {
  margin: 0;
  padding-bottom: 12px;
  border-bottom: 1px solid #e8edf5;
  font-size: 19px;
}

.panel-data-siswa > p {
  color: #66738d;
  font-size: 14px;
}

.kotak-pencarian-siswa {
  margin: 12px 0 6px;
}

.kotak-pencarian-siswa input {
  box-sizing: border-box;
  width: 100%;
  margin: 0;
  padding: 10px 12px;
  border: 1px solid #d5deed;
  border-radius: 8px;
  background: white;
  color: #0f1b4c;
}

.hasil-pencarian-siswa {
  min-height: 18px;
  margin: 6px 0 0 !important;
}

.kelas-siswa {
  margin-top: 14px;
}

.kelas-siswa h4 {
  margin: 8px 0;
  color: #0f1b4c;
  font-size: 13px;
}

.pesan {
  color: #e0454f;
}

@media (max-width: 600px) {
  #aplikasi {
    flex-direction: column;
  }

  .sidebar {
    width: auto;
    padding: 16px;
  }

  .identitas-aplikasi {
    padding-bottom: 14px;
  }

  .profil-menu {
    margin: 12px 0;
  }

  .judul-navigasi {
    margin-top: 16px;
  }

  .buka-data-siswa[open] .panel-data-siswa {
    top: 10px;
    right: 10px;
    left: 10px;
    width: auto;
    max-height: calc(100vh - 20px);
    padding: 16px;
  }

  .isi {
    padding: 18px;
  }

  .judul-halaman {
    align-items: flex-start;
  }

  .judul-halaman h2 {
    font-size: 21px;
  }

  .lencana {
    display: none;
  }

  .kartu, .ringkasan {
    padding: 18px;
  }
}
</style>
</head>
<body>
<div id="aplikasi">
  <aside class="sidebar">
    <div class="identitas-aplikasi">
      <div class="logo-aplikasi">🏫</div>
      <div>
        <h1>SIP Sekolah</h1>
        <p>Sistem Informasi Perizinan</p>
      </div>
    </div>
    <div class="profil-menu">
      <div class="ikon-profil">👩‍🏫</div>
      <div>
        <strong>Guru Piket</strong>
        <span>Panel petugas</span>
      </div>
    </div>
    <p class="judul-navigasi">MENU UTAMA</p>
    <nav aria-label="Navigasi utama">
      <a href="guru_piket.php" aria-current="page">
        <span class="ikon-tautan">📝</span>
        <span>Input Izin</span>
      </a>
    </nav>
    <?php include "data_siswa.php"; ?>
    <?php tampilkanPanelRiwayatIzin($dataIzin); ?>
    <form class="form-logout" action="logout.php" method="post">
      <input type="hidden" name="tokenCsrf" value="<?= aman(tokenCsrf()) ?>">
      <button class="tombol-logout" type="submit">Keluar</button>
    </form>
  </aside>

  <main class="isi">
    <header class="judul-halaman">
      <div>
        <p class="label-halaman">SIP Sekolah</p>
        <h2>Dashboard Guru Piket</h2>
        <p>Kelola pengajuan izin keluar murid dengan mudah.</p>
      </div>
      <span class="lencana">Panel Guru Piket</span>
    </header>
    <?php if ($pesan !== "") { ?>
      <p class="pesan"><?= aman($pesan) ?></p>
    <?php } ?>
    <?php if ($izinEdit !== null) { ?>
      <div class="kartu">
        <form method="post">
          <input type="hidden" name="aksi" value="simpan_ubah">
          <input type="hidden" name="nomorIzin" value="<?= (int) $izinEdit["id"] ?>">
          <h3 class="judul-form">Ubah Izin Keluar</h3>

          <label>Jumlah Murid</label>
          <div class="pilihan-jumlah">
            <label><input type="radio" name="jumlahMurid" value="1" <?= count($izinEdit["namaMurid"]) === 1 ? "checked" : "" ?>> 1 Murid</label>
            <label><input type="radio" name="jumlahMurid" value="2" <?= count($izinEdit["namaMurid"]) === 2 ? "checked" : "" ?>> 2 Murid</label>
          </div>

          <label for="namaEdit">Nama Murid 1</label>
          <input id="namaEdit" name="nama" value="<?= aman($izinEdit["namaMurid"][0] ?? "") ?>" required>
          <label for="nisEdit">NIS Murid 1</label>
          <input id="nisEdit" name="nis" value="<?= aman($izinEdit["nisMurid"][0] ?? "") ?>" inputmode="numeric" pattern="[0-9]+" required>

          <div id="kotakNamaKedua">
            <label for="namaKeduaEdit">Nama Murid 2</label>
            <input id="namaKeduaEdit" name="namaKedua" value="<?= aman($izinEdit["namaMurid"][1] ?? "") ?>" <?= count($izinEdit["namaMurid"]) === 2 ? "required" : "" ?>>
            <label for="nisKeduaEdit">NIS Murid 2</label>
            <input id="nisKeduaEdit" name="nisKedua" value="<?= aman($izinEdit["nisMurid"][1] ?? "") ?>" inputmode="numeric" pattern="[0-9]+" <?= count($izinEdit["nisMurid"]) === 2 ? "required" : "" ?>>
          </div>

          <label for="kelasEdit">Kelas</label>
          <input id="kelasEdit" name="kelas" value="<?= aman($izinEdit["kelas"]) ?>" required>
          <label for="alasanEdit">Alasan</label>
          <select id="alasanEdit" name="alasan">
            <?php foreach (array("Urusan keluarga", "Sakit", "Keperluan sekolah", "Lainnya") as $alasan) { ?>
              <option <?= $izinEdit["alasan"] === $alasan ? "selected" : "" ?>><?= aman($alasan) ?></option>
            <?php } ?>
          </select>

          <label for="jenisEdit">Jenis Izin</label>
          <select id="jenisEdit" name="jenis">
            <option value="Sementara" <?= $izinEdit["jenis"] === "Sementara" ? "selected" : "" ?>>Izin Sementara (kembali)</option>
            <option value="Pulang" <?= $izinEdit["jenis"] === "Pulang" ? "selected" : "" ?>>Izin Pulang (tidak kembali)</option>
          </select>

          <label for="jamKeluarEdit">Jam Keluar</label>
          <input id="jamKeluarEdit" name="jamKeluar" type="time" value="<?= aman($izinEdit["jamKeluar"]) ?>">
          <label for="jamKembaliEdit">Jam Kembali</label>
          <input id="jamKembaliEdit" name="jamKembali" type="time" value="<?= aman($izinEdit["jamKembali"]) ?>">

          <button type="submit">Simpan Perubahan</button>
          <a href="guru_piket.php">Batal</a>
        </form>
      </div>
    <?php } ?>
    <div class="kartu">
      <form method="post">
        <input type="hidden" name="aksi" value="kirim">
        <h3 class="judul-form">Formulir Izin Keluar</h3>

        <label>Jumlah Murid</label>
        <div class="pilihan-jumlah">
          <label>
            <input type="radio" name="jumlahMurid" value="1" <?= !$izinDuaMurid ? "checked" : "" ?>>
            1 Murid
          </label>
          <label>
            <input id="jumlahDua" type="radio" name="jumlahMurid" value="2" <?= $izinDuaMurid ? "checked" : "" ?>>
            2 Murid
          </label>
        </div>
        <hr class="pemisah-form">

        <label for="nama">Nama Murid 1</label>
        <input id="nama" name="nama" placeholder="Nama murid" required>
        <label for="nis">NIS Murid 1</label>
        <input id="nis" name="nis" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="Nomor induk siswa" required>

        <div id="kotakNamaKedua">
          <label for="namaKedua">Nama Murid 2</label>
          <input id="namaKedua" name="namaKedua" placeholder="Nama murid kedua" <?= $izinDuaMurid ? "required" : "" ?>>
          <label for="nisKedua">NIS Murid 2</label>
          <input id="nisKedua" name="nisKedua" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="Nomor induk siswa kedua" <?= $izinDuaMurid ? "required" : "" ?>>
        </div>

        <label for="kelas">Kelas</label>
        <input id="kelas" name="kelas" placeholder="Contoh: XI RPL 1" required>
        <hr class="pemisah-form">

        <label for="alasan">Alasan</label>
        <select id="alasan" name="alasan">
          <option>Urusan keluarga</option>
          <option>Sakit</option>
          <option>Keperluan sekolah</option>
          <option>Lainnya</option>
        </select>

        <label for="jenis">Jenis Izin</label>
        <select id="jenis" name="jenis">
          <option value="Sementara">Izin Sementara (kembali)</option>
          <option value="Pulang">Izin Pulang (tidak kembali)</option>
        </select>

        <label for="jamKeluar">Jam Keluar</label>
        <input id="jamKeluar" name="jamKeluar" type="time" value="10:00">

        <div id="kotakJamKembali">
          <label for="jamKembali">Jam Kembali</label>
          <input id="jamKembali" name="jamKembali" type="time" value="12:00">
        </div>

        <button type="submit">Kirim ke Guru Mapel</button>
      </form>
    </div>

    <?php tampilkanRingkasanIzin($dataIzin, true); ?>
  </main>
</div>
</body>
</html>
