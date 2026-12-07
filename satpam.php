<?php
include "auth.php";
wajibLogin("satpam");

/** @var mysqli $conn */
$conn = $GLOBALS["conn"];
migrasikanIzinSession($conn, (int) $_SESSION["akun"]["id"]);
$dataIzin = ambilDataIzin($conn);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomorIzin = isset($_POST["nomorIzin"]) ? (int) $_POST["nomorIzin"] : -1;
    $aksi = isset($_POST["aksi"]) ? $_POST["aksi"] : "";

    if (isset($dataIzin[$nomorIzin])) {
        $izinSiapKeluar = $dataIzin[$nomorIzin]["status"] === "Disetujui"
            && isset($dataIzin[$nomorIzin]["disetujui_mapel"])
            && $dataIzin[$nomorIzin]["disetujui_mapel"];

        if ($aksi === "keluar" && $izinSiapKeluar) {
            $statusBaru = $dataIzin[$nomorIzin]["jenis"] === "Pulang"
                ? "Selesai"
                : "Sudah Keluar";
            ubahStatusIzin(
                $conn,
                $nomorIzin,
                "Disetujui",
                $statusBaru,
                (int) $_SESSION["akun"]["id"],
                "Satpam mengonfirmasi murid keluar"
            );
        } elseif ($aksi === "kembali" &&
            $dataIzin[$nomorIzin]["status"] === "Sudah Keluar") {
            ubahStatusIzin(
                $conn,
                $nomorIzin,
                "Sudah Keluar",
                "Selesai",
                (int) $_SESSION["akun"]["id"],
                "Satpam mengonfirmasi murid kembali"
            );
        }
    }

    header("Location: satpam.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SIP Sekolah - Satpam</title>
<style>
body {
  margin: 0;
  font-family: Arial, sans-serif;
  background: #eef3fb;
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
  padding: 20px;
}

.kartu {
  margin-bottom: 20px;
  padding: 20px;
  border-radius: 12px;
  background: white;
}

button {
  padding: 10px 16px;
  border: none;
  border-radius: 8px;
  background: #1d5fe0;
  color: white;
  cursor: pointer;
}

.hijau {
  background: #1f9d4d;
}

table {
  width: 100%;
  border-collapse: collapse;
  background: white;
}

th, td {
  padding: 10px;
  border-bottom: 1px solid #e1e7f3;
  text-align: left;
}

.ringkasan {
  margin-top: 24px;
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
  list-style: none;
}

.buka-data-siswa summary::-webkit-details-marker {
  display: none;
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

.panel-data-siswa .bungkus-tabel {
  overflow-x: auto;
}

.panel-data-siswa table {
  min-width: 720px;
  font-size: 12px;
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
      <div class="ikon-profil">🛡️</div>
      <div>
        <strong>Satpam</strong>
        <span>Panel petugas</span>
      </div>
    </div>
    <p class="judul-navigasi">MENU UTAMA</p>
    <nav aria-label="Navigasi utama">
      <a href="satpam.php" aria-current="page">
        <span class="ikon-tautan">🛡️</span>
        <span>Satpam</span>
      </a>
    </nav>
    <?php tampilkanPanelRiwayatIzin($dataIzin); ?>
    <form class="form-logout" action="logout.php" method="post">
      <input type="hidden" name="tokenCsrf" value="<?= aman(tokenCsrf()) ?>">
      <button class="tombol-logout" type="submit">Keluar</button>
    </form>
  </aside>

  <main class="isi">
    <h2>Satpam - Validasi Izin Keluar</h2>
    <?php
    $adaIzin = false;
    foreach ($dataIzin as $nomor => $izin) {
        if ($izin["status"] !== "Disetujui" && $izin["status"] !== "Sudah Keluar") {
            continue;
        }
        if ($izin["status"] === "Disetujui") {
            $izinSiapKeluar = isset($izin["disetujui_mapel"])
                && $izin["disetujui_mapel"];
            if (!$izinSiapKeluar) {
                continue;
            }
        }
        $adaIzin = true;
        ?>
        <div class="kartu">
          <h2><?= aman($izin["nama"]) ?></h2>
          <p>NIS: <?= aman(isset($izin["nisMurid"]) ? implode(" dan ", $izin["nisMurid"]) : "-") ?></p>
          <p>Kelas: <?= aman($izin["kelas"]) ?></p>
          <p>Alasan: <?= aman($izin["alasan"]) ?></p>
          <p>Jenis izin: <?= aman($izin["jenis"]) ?></p>
          <form method="post">
            <input type="hidden" name="nomorIzin" value="<?= (int) $nomor ?>">
            <?php if ($izin["status"] === "Disetujui") { ?>
              <button class="hijau" type="submit" name="aksi" value="keluar">Konfirmasi Keluar</button>
            <?php } else { ?>
              <button type="submit" name="aksi" value="kembali">Konfirmasi Kembali</button>
            <?php } ?>
          </form>
        </div>
        <?php
    }
    if (!$adaIzin) {
        ?>
        <p>Belum ada izin yang perlu divalidasi.</p>
        <?php
    }

    tampilkanRingkasanIzin($dataIzin);
    ?>
  </main>
</div>
</body>
</html>
