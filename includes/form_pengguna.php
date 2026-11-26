<?php
/*
 * form_pengguna.php - form yang sama dipakai halaman tambah & edit pengguna.
 * Variabel dari halaman pemanggil: $mode ('tambah'/'edit'), $nilai, $idPengguna
 */
?>
        <form action="pengguna-proses.php" method="POST" autocomplete="off">
          <?= csrfField() ?>
          <?php if ($mode === 'edit'): ?><input type="hidden" name="id" value="<?= (int)$idPengguna ?>"><?php endif; ?>

          <div class="form-row">
            <div class="form-group">
              <label for="nama">Nama Lengkap</label>
              <input type="text" id="nama" name="nama" class="form-control" maxlength="150" value="<?= e($nilai['nama']) ?>" required>
            </div>
            <div class="form-group">
              <label for="username">Username</label>
              <input type="text" id="username" name="username" class="form-control" maxlength="100" value="<?= e($nilai['username']) ?>" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= e($nilai['email']) ?>" required>
            </div>
            <div class="form-group">
              <label for="password"><?= $mode === 'edit' ? 'Kata Sandi Baru (kosongkan jika tidak diubah)' : 'Kata Sandi' ?></label>
              <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 6 karakter" <?= $mode === 'edit' ? '' : 'required' ?>>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="role">Peran</label>
              <select id="role" name="role" class="form-control">
                <?php foreach (OPSI_ROLE as $r): ?><option value="<?= e($r) ?>" <?= $nilai['role'] === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="status">Status Akun</label>
              <select id="status" name="status" class="form-control">
                <?php foreach (OPSI_STATUS as $s): ?><option value="<?= e($s) ?>" <?= $nilai['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="no_telepon">Nomor Telepon</label>
              <input type="text" id="no_telepon" name="no_telepon" class="form-control" maxlength="20" value="<?= e($nilai['no_telepon']) ?>">
            </div>
            <div class="form-group">
              <label for="jabatan">Jabatan</label>
              <input type="text" id="jabatan" name="jabatan" class="form-control" maxlength="100" value="<?= e($nilai['jabatan']) ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="bio">Bio Singkat</label>
            <textarea id="bio" name="bio" class="form-control" rows="3" maxlength="1000"><?= e($nilai['bio']) ?></textarea>
          </div>

          <div class="form-actions">
            <a href="admin-pengguna.php" class="btn btn-outline">Batal</a>
            <?php if ($mode === 'edit'): ?>
            <button type="submit" name="edit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
            <?php else: ?>
            <button type="submit" name="simpan" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengguna</button>
            <?php endif; ?>
          </div>
        </form>
