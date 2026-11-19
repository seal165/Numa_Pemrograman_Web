<?php
/*
 * form_kursus.php - form yang sama dipakai halaman tambah & edit kursus.
 * Variabel dari halaman pemanggil: $mode ('tambah'/'edit'), $nilai (isi form), $idKursus, $thumbLama
 * Form dikirim ke kursus-proses.php (tombol "simpan" atau "edit").
 */
$tingkatList = OPSI_TINGKAT;
if ($nilai['tingkat'] !== '' && !in_array($nilai['tingkat'], $tingkatList, true)) {
    $tingkatList[] = $nilai['tingkat'];            // nilai lama yang bukan bawaan tetap bisa dipilih
}
$kategoriList = OPSI_KATEGORI;
if ($nilai['kategori'] !== '' && !in_array($nilai['kategori'], $kategoriList, true)) {
    $kategoriList[] = $nilai['kategori'];
}
?>
        <form action="kursus-proses.php" method="POST" enctype="multipart/form-data">
          <?= csrfField() ?>
          <?php if ($mode === 'edit'): ?><input type="hidden" name="id" value="<?= (int)$idKursus ?>"><?php endif; ?>

          <div class="form-group">
            <label for="nama-kursus">Nama Kursus</label>
            <input type="text" id="nama-kursus" name="nama" class="form-control" placeholder="Contoh: Aljabar Linear Dasar" maxlength="150" value="<?= e($nilai['nama']) ?>" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="kategori">Kategori</label>
              <select id="kategori" name="kategori" class="form-control" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($kategoriList as $v): ?>
                <option value="<?= e($v) ?>" <?= $nilai['kategori'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="tingkat">Tingkat Kelas</label>
              <select id="tingkat" name="tingkat" class="form-control" required>
                <option value="">Pilih tingkat</option>
                <?php foreach ($tingkatList as $v): ?>
                <option value="<?= e($v) ?>" <?= $nilai['tingkat'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="deskripsi">Deskripsi Kursus</label>
            <textarea id="deskripsi" name="deskripsi" class="form-control" rows="4" maxlength="1000" placeholder="Tulis deskripsi singkat kursus..."><?= e($nilai['deskripsi']) ?></textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="ikon">Ikon Kursus</label>
              <select id="ikon" name="ikon" class="form-control">
                <?php foreach (OPSI_IKON as $kelas => $label): ?>
                <option value="<?= e($kelas) ?>" <?= $nilai['ikon'] === $kelas ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="warna">Warna Kursus</label>
              <input type="color" id="warna" name="warna" class="form-control" style="height: 46px; padding: 4px;" value="<?= e($nilai['warna']) ?>">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="status">Status Kursus</label>
              <select id="status" name="status" class="form-control">
                <option value="Draft" <?= $nilai['status'] === 'Draft' ? 'selected' : '' ?>>Draft (belum tampil ke siswa)</option>
                <option value="Publish" <?= $nilai['status'] === 'Publish' ? 'selected' : '' ?>>Publish (langsung tampil ke siswa)</option>
              </select>
            </div>
            <div class="form-group">
              <label for="thumbnail">Thumbnail Kursus <span style="font-weight: 500; color: #64748b;">(jpg/png/webp, maks 2 MB)</span></label>
              <input type="file" id="thumbnail" name="thumbnail" class="form-control" accept="image/png,image/jpeg,image/webp" style="padding: 9px 16px;">
              <?php if ($mode === 'edit' && !empty($thumbLama)): ?>
              <div style="margin-top: 10px; display: flex; align-items: center; gap: 12px;">
                <img src="../<?= e(KURSUS_UPLOAD_URL . $thumbLama) ?>" alt="Thumbnail saat ini" style="width: 120px; height: 72px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0;">
                <label style="font-size: 13px; font-weight: 600;"><input type="checkbox" name="hapus_thumbnail" value="1"> Hapus gambar ini</label>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="form-actions">
            <a href="admin-kursus.php" class="btn btn-outline">Batal</a>
            <?php if ($mode === 'edit'): ?>
            <button type="submit" name="edit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
            <?php else: ?>
            <button type="submit" name="simpan" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Kursus</button>
            <?php endif; ?>
          </div>
        </form>
