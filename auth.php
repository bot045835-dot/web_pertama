<?php
require_once __DIR__ . "/riwayat_izin.php";
include_once "koneksi.php";

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
include "fungsi_izin.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function tokenCsrf()
{
    if (!isset($_SESSION["tokenCsrf"])) {
        $_SESSION["tokenCsrf"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["tokenCsrf"];
}

function tokenCsrfSesuai($token)
{
    return isset($_SESSION["tokenCsrf"]) &&
        is_string($token) &&
        hash_equals($_SESSION["tokenCsrf"], $token);
}

function halamanUntukPeran($peran)
{
    if ($peran === "mapel") {
        return "guru_mapel.php";
    }

    if ($peran === "satpam") {
        return "satpam.php";
    }

    return "guru_piket.php";
}

function wajibLogin($peran)
{
    if (!isset($_SESSION["akun"]) || !isset($_SESSION["akun"]["id"])) {
        header("Location: login.php");
        exit;
    }

    if (!isset($_SESSION["akun"]["peran"]) ||
        $_SESSION["akun"]["peran"] !== $peran) {
        if (isset($_SESSION["akun"]["peran"])) {
            header("Location: " . halamanUntukPeran($_SESSION["akun"]["peran"]));
        } else {
            header("Location: login.php");
        }
        exit;
    }
}
