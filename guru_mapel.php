<?php
include "auth.php";
wajibLogin("mapel");

/** @var mysqli $conn */
$conn = $GLOBALS["conn"];
migrasikanIzinSession($conn, (int) $_SESSION["akun"]["id"]);
$dataIzin = ambilDataIzin($conn);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomorIzin = isset($_POST["nomorIzin"]) ? (int) $_POST["nomorIzin"] : -1;
    $aksi = isset($_POST["aksi"]) ? $_POST["aksi"] : "";

    if (isset($dataIzin[$nomorIzin]) &&
        $dataIzin[$nomorIzin]["status"] === "Menunggu") {
        if ($aksi === "setujui") {
            ubahStatusIzin(
                $conn,
                $nomorIzin,
                "Menunggu",
                "Disetujui Guru Mapel",
                (int) $_SESSION["akun"]["id"],
                "Izin disetujui Guru Mapel"
            );
        } elseif ($aksi === "tolak") {
            ubahStatusIzin(
                $conn,
                $nomorIzin,
                "Menunggu",
                "Ditolak Guru Mapel",
                (int) $_SESSION["akun"]["id"],
                "Izin ditolak Guru Mapel"
            );
        }
    }

    header("Location: guru_mapel.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SIP Sekolah - Guru Mapel</title>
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

.isi {
  flex: 1;
  min-width: 0;
  padding: 20px;
}

button {
  padding: 10px 16px;
  border: none;
  border-radius: 8px;
  color: white;
  cursor: pointer;
}

.hijau {
  background: #1f9d4d;
}

.merah {
  background: #e0454f;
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

.aksi {
  white-space: nowrap;
}

.aksi button {
  margin-right: 5px;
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

  .buka-data-siswa[open] .panel-data-siswa {
    top: 10px;
    right: 10px;
    left: 10px;
    width: auto;
    max-height: calc(100vh - 20px);
    padding: 16px;
  }

  .profil-menu {
    margin: 12px 0;
  }

  .judul-navigasi {
    margin-top: 16px;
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
        <strong>Guru Mapel</strong>
        <span>Panel petugas</span>
      </div>
    </div>
    <p class="judul-navigasi">MENU UTAMA</p>
    <nav aria-label="Navigasi utama">
      <a href="guru_mapel.php" aria-current="page">
        <span class="ikon-tautan">📚</span>
        <span>Guru Mapel</span>
      </a>
    </nav>
    <?php tampilkanPanelRiwayatIzin($dataIzin); ?>
    <form class="form-logout" action="logout.php" method="post">
      <input type="hidden" name="tokenCsrf" value="<?= aman(tokenCsrf()) ?>">
      <button class="tombol-logout" type="submit">Keluar</button>
    </form>
  </aside>

  <main class="isi">
    <h2>Guru Mapel - Permintaan Izin</h2>
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>NIS</th>
          <th>Kelas</th>
          <th>Alasan</th>
          <th>Jenis</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $adaPermintaan = false;
        foreach ($dataIzin as $nomor => $izin) {
            if ($izin["status"] !== "Menunggu") {
                continue;
            }
            $adaPermintaan = true;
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
                  <td><?= aman($izin["jenis"]) ?></td>
                  <td class="aksi">
                    <?php if ($nomorMurid === 0) { ?>
                      <form method="post">
                        <input type="hidden" name="nomorIzin" value="<?= (int) $nomor ?>">
                        <button class="hijau" type="submit" name="aksi" value="setujui">Setujui</button>
                        <button class="merah" type="submit" name="aksi" value="tolak">Tolak</button>
                      </form>
                    <?php } else { ?>
                      -
                    <?php } ?>
                  </td>
                </tr>
                <?php
            }
        }
        if (!$adaPermintaan) {
            ?>
            <tr><td colspan="6">Belum ada permintaan izin.</td></tr>
            <?php
        }
        ?>
      </tbody>
    </table>
    <?php tampilkanRingkasanIzin($dataIzin); ?>
  </main>
</div>
</body>
</html>
