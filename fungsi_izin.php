<?php
function ambilDataIzin($conn)
{
    $dataIzin = array();
    $hasilIzin = mysqli_query(
        $conn,
        "SELECT id, kelas, alasan, jenis, tanggal, jam_keluar, jam_kembali, status, disetujui_oleh
         FROM izin
         ORDER BY id"
    );

    while ($izin = mysqli_fetch_assoc($hasilIzin)) {
        $id = (int) $izin["id"];
        $dataIzin[$id] = array(
            "id" => $id,
            "nama" => "",
            "namaMurid" => array(),
            "nisMurid" => array(),
            "kelas" => $izin["kelas"],
            "alasan" => $izin["alasan"],
            "jenis" => $izin["jenis"],
            "tanggal" => $izin["tanggal"],
            "jamKeluar" => substr($izin["jam_keluar"], 0, 5),
            "jamKembali" => $izin["jam_kembali"] === null
                ? ""
                : substr($izin["jam_kembali"], 0, 5),
            "status" => $izin["status"],
            "disetujui_mapel" => $izin["disetujui_oleh"] !== null
        );
    }

    $hasilSiswa = mysqli_query(
        $conn,
        "SELECT izin_id, nis, nama_siswa
         FROM izin_siswa
         ORDER BY izin_id, urutan"
    );

    while ($siswa = mysqli_fetch_assoc($hasilSiswa)) {
        $idIzin = (int) $siswa["izin_id"];
        if (!isset($dataIzin[$idIzin])) {
            continue;
        }

        $dataIzin[$idIzin]["namaMurid"][] = $siswa["nama_siswa"];
        $dataIzin[$idIzin]["nisMurid"][] = $siswa["nis"];
    }

    foreach ($dataIzin as &$izin) {
        $izin["nama"] = count($izin["namaMurid"]) > 0
            ? implode(" dan ", $izin["namaMurid"])
            : "Data murid tidak tersedia";
    }
    unset($izin);

    return $dataIzin;
}

function simpanIzin($conn, $data, $userId)
{
    mysqli_begin_transaction($conn);

    try {
        $idIzin = simpanIzinDalamTransaksi($conn, $data, $userId);
        mysqli_commit($conn);

        return $idIzin;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function simpanIzinDalamTransaksi($conn, $data, $userId)
{
    $status = isset($data["status"]) ? $data["status"] : "Menunggu";
    $perintah = mysqli_prepare(
        $conn,
        "INSERT INTO izin
            (diajukan_oleh, kelas, alasan, jenis, tanggal, jam_keluar, jam_kembali, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $perintah,
        "isssssss",
        $userId,
        $data["kelas"],
        $data["alasan"],
        $data["jenis"],
        $data["tanggal"],
        $data["jamKeluar"],
        $data["jamKembali"],
        $status
    );
    mysqli_stmt_execute($perintah);
    $idIzin = mysqli_insert_id($conn);
    mysqli_stmt_close($perintah);

    $perintahSiswa = mysqli_prepare(
        $conn,
        "INSERT INTO izin_siswa (izin_id, nis, nama_siswa, urutan)
         VALUES (?, ?, ?, ?)"
    );

    foreach ($data["namaMurid"] as $urutan => $nama) {
        $nis = isset($data["nisMurid"][$urutan]) ? $data["nisMurid"][$urutan] : "-";
        $urutanSiswa = $urutan + 1;
        mysqli_stmt_bind_param(
            $perintahSiswa,
            "issi",
            $idIzin,
            $nis,
            $nama,
            $urutanSiswa
        );
        mysqli_stmt_execute($perintahSiswa);
    }
    mysqli_stmt_close($perintahSiswa);

    catatRiwayatStatusIzin(
        $conn,
        $idIzin,
        $userId,
        $status,
        isset($data["catatan"]) ? $data["catatan"] : "Izin diajukan"
    );

    return $idIzin;
}

function migrasikanIzinSession($conn, $userId)
{
    if (isset($_SESSION["dataIzinMigrasiSelesai"]) ||
        empty($_SESSION["dataIzin"]) ||
        !is_array($_SESSION["dataIzin"])) {
        return;
    }

    mysqli_begin_transaction($conn);

    try {
        foreach ($_SESSION["dataIzin"] as $izinLama) {
            $namaMurid = namaMuridDalamIzin($izinLama);
            $nisMurid = isset($izinLama["nisMurid"]) && is_array($izinLama["nisMurid"])
                ? $izinLama["nisMurid"]
                : array();

            if (count($namaMurid) > 2) {
                $namaMurid = array_slice($namaMurid, 0, 2);
            }

            $statusYangDiizinkan = array(
                "Menunggu",
                "Disetujui Guru Mapel",
                "Ditolak Guru Mapel",
                "Disetujui",
                "Sudah Keluar",
                "Selesai"
            );
            $status = isset($izinLama["status"]) &&
                in_array($izinLama["status"], $statusYangDiizinkan, true)
                ? $izinLama["status"]
                : "Menunggu";
            $alasanYangDiizinkan = array(
                "Urusan keluarga",
                "Sakit",
                "Keperluan sekolah",
                "Lainnya"
            );
            $alasan = isset($izinLama["alasan"]) &&
                in_array($izinLama["alasan"], $alasanYangDiizinkan, true)
                ? $izinLama["alasan"]
                : "Lainnya";

            simpanIzinDalamTransaksi(
                $conn,
                array(
                    "kelas" => isset($izinLama["kelas"]) ? $izinLama["kelas"] : "Tidak diketahui",
                    "alasan" => $alasan,
                    "jenis" => isset($izinLama["jenis"]) && $izinLama["jenis"] === "Pulang"
                        ? "Pulang"
                        : "Sementara",
                    "tanggal" => isset($izinLama["tanggal"]) ? $izinLama["tanggal"] : tanggalHariIni(),
                    "jamKeluar" => isset($izinLama["jamKeluar"]) && $izinLama["jamKeluar"] !== ""
                        ? $izinLama["jamKeluar"]
                        : "00:00",
                    "jamKembali" => isset($izinLama["jamKembali"]) && $izinLama["jamKembali"] !== ""
                        ? $izinLama["jamKembali"]
                        : null,
                    "namaMurid" => $namaMurid,
                    "nisMurid" => $nisMurid,
                    "status" => $status,
                    "catatan" => "Data izin lama dipindahkan dari session"
                ),
                $userId
            );
        }

        mysqli_commit($conn);
        $_SESSION["dataIzinMigrasiSelesai"] = true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function ubahIzin($conn, $idIzin, $data, $userId)
{
    mysqli_begin_transaction($conn);

    try {
        $perintah = mysqli_prepare(
            $conn,
            "UPDATE izin
             SET kelas = ?, alasan = ?, jenis = ?, jam_keluar = ?, jam_kembali = ?
             WHERE id = ? AND status = 'Menunggu'"
        );
        $jamKembali = $data["jamKembali"] === "" ? null : $data["jamKembali"];
        mysqli_stmt_bind_param(
            $perintah,
            "sssssi",
            $data["kelas"],
            $data["alasan"],
            $data["jenis"],
            $data["jamKeluar"],
            $jamKembali,
            $idIzin
        );
        mysqli_stmt_execute($perintah);
        $berhasilDiubah = mysqli_stmt_affected_rows($perintah) === 1;
        mysqli_stmt_close($perintah);

        if (!$berhasilDiubah) {
            mysqli_rollback($conn);
            return false;
        }

        mysqli_query($conn, "DELETE FROM izin_siswa WHERE izin_id = " . (int) $idIzin);

        $perintahSiswa = mysqli_prepare(
            $conn,
            "INSERT INTO izin_siswa (izin_id, nis, nama_siswa, urutan)
             VALUES (?, ?, ?, ?)"
        );
        foreach ($data["namaMurid"] as $urutan => $nama) {
            $nis = isset($data["nisMurid"][$urutan]) ? $data["nisMurid"][$urutan] : "-";
            $urutanSiswa = $urutan + 1;
            mysqli_stmt_bind_param($perintahSiswa, "issi", $idIzin, $nis, $nama, $urutanSiswa);
            mysqli_stmt_execute($perintahSiswa);
        }
        mysqli_stmt_close($perintahSiswa);

        catatRiwayatStatusIzin($conn, $idIzin, $userId, "Menunggu", "Izin diperbarui oleh Guru Piket");
        mysqli_commit($conn);
        return true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function hapusIzin($conn, $idIzin, $userId)
{
    mysqli_begin_transaction($conn);

    try {
        $perintah = mysqli_prepare(
            $conn,
            "DELETE FROM izin WHERE id = ? AND status = 'Menunggu'"
        );
        mysqli_stmt_bind_param($perintah, "i", $idIzin);
        mysqli_stmt_execute($perintah);
        $berhasilDihapus = mysqli_stmt_affected_rows($perintah) === 1;
        mysqli_stmt_close($perintah);

        if ($berhasilDihapus) {
            mysqli_commit($conn);
            return true;
        }

        mysqli_rollback($conn);
        return false;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function ubahStatusIzin($conn, $idIzin, $statusLama, $statusBaru, $userId, $catatan)
{
    mysqli_begin_transaction($conn);

    try {
        $perintah = mysqli_prepare(
            $conn,
            "UPDATE izin SET status = ? WHERE id = ? AND status = ?"
        );
        mysqli_stmt_bind_param($perintah, "sis", $statusBaru, $idIzin, $statusLama);
        mysqli_stmt_execute($perintah);
        $berhasilDiubah = mysqli_stmt_affected_rows($perintah) === 1;
        mysqli_stmt_close($perintah);

        if (!$berhasilDiubah) {
            mysqli_rollback($conn);
            return false;
        }

        if ($statusLama === "Menunggu") {
            $perintah = mysqli_prepare(
                $conn,
                "UPDATE izin SET disetujui_oleh = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($perintah, "ii", $userId, $idIzin);
            mysqli_stmt_execute($perintah);
            mysqli_stmt_close($perintah);
        } elseif ($statusLama === "Disetujui") {
            $perintah = mysqli_prepare(
                $conn,
                "UPDATE izin
                 SET divalidasi_keluar_oleh = ?, waktu_keluar = NOW()
                 WHERE id = ?"
            );
            mysqli_stmt_bind_param($perintah, "ii", $userId, $idIzin);
            mysqli_stmt_execute($perintah);
            mysqli_stmt_close($perintah);
        } elseif ($statusLama === "Sudah Keluar") {
            $perintah = mysqli_prepare(
                $conn,
                "UPDATE izin
                 SET divalidasi_kembali_oleh = ?, waktu_kembali = NOW()
                 WHERE id = ?"
            );
            mysqli_stmt_bind_param($perintah, "ii", $userId, $idIzin);
            mysqli_stmt_execute($perintah);
            mysqli_stmt_close($perintah);
        }

        catatRiwayatStatusIzin($conn, $idIzin, $userId, $statusBaru, $catatan);
        mysqli_commit($conn);

        return true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function catatRiwayatStatusIzin($conn, $idIzin, $userId, $status, $catatan)
{
    $perintah = mysqli_prepare(
        $conn,
        "INSERT INTO riwayat_status_izin (izin_id, diubah_oleh, status, catatan)
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($perintah, "iiss", $idIzin, $userId, $status, $catatan);
    mysqli_stmt_execute($perintah);
    mysqli_stmt_close($perintah);
}
