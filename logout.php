<?php
include "auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Metode tidak diizinkan.");
}

$token = isset($_POST["tokenCsrf"]) ? $_POST["tokenCsrf"] : "";
if (!tokenCsrfSesuai($token)) {
    http_response_code(403);
    exit("Permintaan logout tidak valid.");
}

unset($_SESSION["akun"]);
unset($_SESSION["tokenCsrf"]);
session_regenerate_id(true);
$_SESSION["tokenCsrf"] = bin2hex(random_bytes(32));
header("Location: login.php");
exit;
