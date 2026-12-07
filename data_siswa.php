<section class="data-siswa-menu">
  <details class="buka-data-siswa">
    <summary>👥 Data Siswa</summary>
    <div class="panel-data-siswa">
      <h2>Data Siswa per Kelas</h2>
      <p>Data contoh/fiktif: 4 jurusan, masing-masing berisi 15 siswa.</p>
      <div class="kotak-pencarian-siswa">
        <input type="search" id="pencarianSiswa" placeholder="Cari nama, NIS, kelas, atau jurusan..." autocomplete="off">
      </div>
      <p id="hasilPencarianSiswa" class="hasil-pencarian-siswa" aria-live="polite"></p>
    <?php
    $daftarKelas = array(
        array(
            "kelas" => "XI RPL 1",
            "jurusan" => "RPL",
            "nisAwal" => 11000,
            "siswa" => array(
                array("Aditya Pratama", "L"),
                array("Alya Putri", "P"),
                array("Andi Saputra", "L"),
                array("Annisa Rahma", "P"),
                array("Bagas Maulana", "L"),
                array("Citra Lestari", "P"),
                array("Dimas Ramadhan", "L"),
                array("Fajar Nugraha", "L"),
                array("Intan Permata", "P"),
                array("Maya Anggraini", "P"),
                array("Rafi Kurniawan", "L"),
                array("Rani Oktavia", "P"),
                array("Rizky Firmansyah", "L"),
                array("Siti Nurhaliza", "P"),
                array("Yoga Pratama", "L")
            )
        ),
        array(
            "kelas" => "XI TKJ 1",
            "jurusan" => "TKJ",
            "nisAwal" => 12000,
            "siswa" => array(
                array("Akbar Maulana", "L"),
                array("Bella Safitri", "P"),
                array("Cahyo Setiawan", "L"),
                array("Dewi Kartika", "P"),
                array("Eko Firmansyah", "L"),
                array("Fitri Amelia", "P"),
                array("Gilang Ramadhan", "L"),
                array("Hana Aprilia", "P"),
                array("Ilham Fauzi", "L"),
                array("Jihan Aulia", "P"),
                array("Kevin Saputra", "L"),
                array("Laila Zahra", "P"),
                array("Miko Prasetyo", "L"),
                array("Nadia Putri", "P"),
                array("Rangga Wijaya", "L")
            )
        ),
        array(
            "kelas" => "XI DKV 1",
            "jurusan" => "DKV",
            "nisAwal" => 13000,
            "siswa" => array(
                array("Aldi Setiawan", "L"),
                array("Anisa Fitri", "P"),
                array("Bayu Pamungkas", "L"),
                array("Clara Maharani", "P"),
                array("Daffa Alfarizi", "L"),
                array("Elsa Novita", "P"),
                array("Farhan Akmal", "L"),
                array("Gita Puspita", "P"),
                array("Hafiz Rahman", "L"),
                array("Indah Wulandari", "P"),
                array("Joko Santoso", "L"),
                array("Kirana Dewi", "P"),
                array("Lutfi Hakim", "L"),
                array("Mila Apriliani", "P"),
                array("Naufal Hidayat", "L")
            )
        ),
        array(
            "kelas" => "XI AKL 1",
            "jurusan" => "AKL",
            "nisAwal" => 14000,
            "siswa" => array(
                array("Arif Nugroho", "L"),
                array("Ayu Lestari", "P"),
                array("Bima Prakoso", "L"),
                array("Dina Marlina", "P"),
                array("Fikri Ramadhan", "L"),
                array("Gina Aprilia", "P"),
                array("Hendra Saputra", "L"),
                array("Intan Pertiwi", "P"),
                array("Kiki Amelia", "P"),
                array("Leo Kurniawan", "L"),
                array("Mira Anggraini", "P"),
                array("Nanda Putra", "L"),
                array("Putri Handayani", "P"),
                array("Reza Firmansyah", "L"),
                array("Salsa Oktaviani", "P")
            )
        )
    );

    foreach ($daftarKelas as $kelasSiswa) {
        ?>
        <section class="kelas-siswa">
          <h4><?= aman($kelasSiswa["kelas"]) ?></h4>
          <div class="bungkus-tabel-siswa">
            <table class="tabel-siswa">
              <thead>
                <tr>
                  <th>NIS</th>
                  <th>Nama</th>
                  <th>Kelas</th>
                  <th>JK</th>
                  <th>Jurusan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($kelasSiswa["siswa"] as $nomorSiswa => $siswa) { ?>
                  <tr>
                    <td><?= $kelasSiswa["nisAwal"] + $nomorSiswa + 1 ?></td>
                    <td><?= aman($siswa[0]) ?></td>
                    <td><?= aman($kelasSiswa["kelas"]) ?></td>
                    <td><?= aman($siswa[1]) ?></td>
                    <td><?= aman($kelasSiswa["jurusan"]) ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </section>
        <?php
    }
    ?>
    </div>
  </details>
</section>
<script>
(function () {
  const inputPencarian = document.getElementById("pencarianSiswa");
  if (!inputPencarian) return;

  const keteranganHasil = document.getElementById("hasilPencarianSiswa");

  inputPencarian.addEventListener("input", function () {
    const kataKunci = this.value.trim().toLowerCase();
    let jumlahDitemukan = 0;

    document.querySelectorAll(".kelas-siswa").forEach(function (kelas) {
      let jumlahDiKelas = 0;

      kelas.querySelectorAll("tbody tr").forEach(function (baris) {
        const cocok = kataKunci === "" || baris.textContent.toLowerCase().includes(kataKunci);
        baris.hidden = !cocok;
        if (cocok) {
          jumlahDiKelas++;
          jumlahDitemukan++;
        }
      });

      kelas.hidden = jumlahDiKelas === 0;
    });

    keteranganHasil.textContent = kataKunci === ""
      ? ""
      : (jumlahDitemukan > 0
          ? jumlahDitemukan + " siswa ditemukan"
          : "Siswa tidak ditemukan");
  });
})();
</script>
