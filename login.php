<?php
include_once "koneksi.php";
include "auth.php";

if (isset($_SESSION["akun"]["id"]) && isset($_SESSION["akun"]["peran"])) {
    header("Location: " . halamanUntukPeran($_SESSION["akun"]["peran"]));
    exit;
}
unset($_SESSION["akun"]);

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = isset($_POST["tokenCsrf"]) ? $_POST["tokenCsrf"] : "";

    if (!tokenCsrfSesuai($token)) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {
        $peran = isset($_POST["peran"]) ? $_POST["peran"] : "";
        $username = trim(isset($_POST["username"]) ? $_POST["username"] : "");
        $kataSandi = isset($_POST["kataSandi"]) ? $_POST["kataSandi"] : "";

        $perintah = mysqli_prepare(
            $conn,
            "SELECT id, username, nama, peran, password_hash
             FROM users
             WHERE username = ? AND peran = ? AND aktif = 1
             LIMIT 1"
        );
        mysqli_stmt_bind_param($perintah, "ss", $username, $peran);
        mysqli_stmt_execute($perintah);
        $hasilAkun = mysqli_stmt_get_result($perintah);
        $akun = mysqli_fetch_assoc($hasilAkun);
        mysqli_stmt_close($perintah);

        if ($akun && password_verify($kataSandi, $akun["password_hash"])) {
            session_regenerate_id(true);
            $_SESSION["tokenCsrf"] = bin2hex(random_bytes(32));
            $_SESSION["akun"] = array(
                "id" => (int) $akun["id"],
                "username" => $username,
                "nama" => $akun["nama"],
                "peran" => $akun["peran"]
            );

            header("Location: " . halamanUntukPeran($peran));
            exit;
        }

        $pesan = "Peran, username, atau kata sandi tidak sesuai.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - SIP Sekolah</title>
<style>
body {
  display: grid;
  min-height: 100vh;
  margin: 0;
  place-items: center;
  background: #f3f6fc;
  color: #0f1b4c;
  font-family: Arial, sans-serif;
}

.kartu-login {
  box-sizing: border-box;
  width: min(420px, calc(100% - 32px));
  padding: 28px;
  border: 1px solid #e1e8f4;
  border-radius: 14px;
  background: white;
  box-shadow: 0 8px 24px rgba(27, 55, 110, 0.08);
}

.logo-login {
  display: grid;
  width: 52px;
  height: 52px;
  margin-bottom: 18px;
  place-items: center;
  border-radius: 14px;
  background: #eaf1ff;
  font-size: 27px;
}

h1 {
  margin: 0 0 8px;
  font-size: 23px;
}

.keterangan {
  margin: 0 0 22px;
  color: #66738d;
  line-height: 1.5;
}

label {
  display: block;
  margin: 14px 0 6px;
  font-size: 14px;
  font-weight: bold;
}

input, select {
  box-sizing: border-box;
  width: 100%;
  padding: 11px 12px;
  border: 1px solid #d5deed;
  border-radius: 8px;
  font: inherit;
}

input:focus, select:focus {
  border-color: #4a83ee;
  outline: 3px solid rgba(74, 131, 238, 0.14);
}

button {
  width: 100%;
  margin-top: 20px;
  padding: 12px;
  border: 0;
  border-radius: 8px;
  background: #1d5fe0;
  color: white;
  font-size: 15px;
  font-weight: bold;
}

.pesan {
  padding: 10px 12px;
  border-radius: 8px;
  background: #fff0f0;
  color: #c62828;
  font-size: 14px;
}
</style>
</head>
<body>
  <main class="kartu-login">
    <div class="logo-login">🏫</div>
    <h1>Masuk ke SIP Sekolah</h1>
    <p class="keterangan">Silakan masuk menggunakan akun petugas.</p>
    <?php if ($pesan !== "") { ?>
      <p class="pesan"><?= aman($pesan) ?></p>
    <?php } ?>
    <form method="post">
      <input type="hidden" name="tokenCsrf" value="<?= aman(tokenCsrf()) ?>">
      <label for="peran">Pilih peran</label>
      <select id="peran" name="peran" required>
        <option value="">-- Pilih peran --</option>
        <option value="piket">Guru Piket</option>
        <option value="mapel">Guru Mapel</option>
        <option value="satpam">Satpam</option>
      </select>
      <label for="username">Username</label>
      <input id="username" name="username" autocomplete="username" required>
      <label for="kataSandi">Kata sandi</label>
      <input id="kataSandi" name="kataSandi" type="password" autocomplete="current-password" required>
      <button type="submit">Masuk</button>
    </form>
  </main>
</body>
</html>
