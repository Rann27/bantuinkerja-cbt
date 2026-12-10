-- Patch keamanan: jalankan SETELAH patch_skema_terbaru.sql, dan SEBELUM kode baru dipakai.

-- Satu siswa hanya boleh punya satu hasil per ujian (mencegah record ganda akibat klik ganda).
-- Jika perintah ini gagal "Duplicate entry", berarti data ganda sudah ada. Cek dengan:
--   SELECT ujian_id, mahasiswa_id, COUNT(*) FROM h_ujian
--   GROUP BY ujian_id, mahasiswa_id HAVING COUNT(*) > 1;
-- Putuskan record mana yang disimpan, hapus sisanya, lalu ulangi perintah ini.
ALTER TABLE `h_ujian`
  ADD UNIQUE KEY `ujian_mahasiswa` (`ujian_id`, `mahasiswa_id`);
