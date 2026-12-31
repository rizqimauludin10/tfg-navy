# TFG Navy: skenario per fase dan tampilan baru

Paket ini sudah termasuk semua perbaikan dari paket sebelumnya.
File `.env` dan gambar upload tidak ada di dalamnya, jadi tidak tertimpa.

## Cara pasang

1. **Backup**: export database, lalu commit project ke Git.
2. **Copy semua isi folder ini** ke folder project, gabungkan dan timpa file lama.
   Di Mac pakai Terminal, jangan "Replace" folder di Finder:
   `cp -R tfg-navy-skenario-fase/. /lokasi/tfg-navy/`
   File yang pernah kamu ubah sendiri akan tertimpa. Bandingkan dulu lewat `git diff` setelah copy.
3. **Perbarui database**: `php spark migrate`
   Hanya menambah kolom. Data dan skenario lama tidak dihapus.
4. **Mulai ulang server socket** (wajib, perintah paparannya berubah): matikan, lalu di folder `socket`
   jalankan `npm install` dan `npm start`.
5. Semua perangkat refresh dengan Ctrl+Shift+R (Mac: Cmd+Shift+R).

`app/Views/scenario/detail.php` tidak dipakai lagi dan boleh dihapus.

## Membuat skenario

1. Menu **Skenario**, klik **Buat skenario**. Fase pertama mengambil posisi unit di Live Map.
2. Klik **Simpan sebagai fase baru**, lalu geser unit. Tersimpan otomatis.
3. Isi nama, jam, dan catatan. "Hari ke-" memakai hari H = 0, jadi H-1 ditulis -1.
4. Tekan **Putar** untuk melihat hasilnya.

Alat di kanan atas peta:

- **Rute**: pilih unit, lalu klik titik belok. Klik titiknya lagi untuk menghapus.
- **Rekam**: tekan Mulai, geser unit, lalu Selesai. Jalurnya jadi fase baru.
- **Gambar**: panah, garis, area, dan teks. Gambar hanya tampil di fase tempat dibuat.
- **Ukur**: tarik garis untuk melihat jarak dan waktu tempuh.

**Atur skala dulu (sekali per peta gambar)** supaya jarak dan knot muncul: pilih Ukur, tarik garis di atas
skala peta atau jarak yang sudah diketahui, lalu klik **Atur skala**. Google Maps tidak perlu ini.

## Paparan

- **Buka paparan** langsung memindahkan layar peserta yang sedang membuka Live Map di peta aktif.
  Setelah **Tutup**, mereka kembali ke Live Map.
- Tombol panah, spasi, dan remote presentasi bisa dipakai untuk pindah fase.
- Admin atau superadmin yang membuka Paparan menjadi pemimpin bila belum ada paparan yang berjalan.
- Tombol **Gelap** meredupkan peta untuk ruangan yang diredupkan. Pilihan ini diingat per perangkat.

## Perlu diketahui

- Skenario lama (daftar waypoint) otomatis diubah jadi fase saat dibuka.
- "Import history" dari versi lama diganti oleh alat Rekam.
- Bila dua operator mengubah skenario yang sama, yang terlambat diminta memilih versi.
- Unit lama semuanya tercatat sebagai Kawan. Ubah pihaknya lewat Edit di Live Map atau panel kiri halaman Susun.
