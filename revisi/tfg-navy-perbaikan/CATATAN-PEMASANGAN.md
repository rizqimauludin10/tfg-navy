# TFG Navy: paket perbaikan (31 Desember 2026)

Zip ini hanya berisi file yang berubah atau baru. Susunan foldernya sama dengan project.
File `.env` dan gambar upload tidak ada di dalam zip, jadi tidak akan tertimpa.

## Cara pasang

1. **Backup dulu**: export database, dan commit project yang sekarang ke Git.
2. **Copy semua isi folder** `tfg-navy-perbaikan` ke folder project, gabungkan (merge) dan timpa file lama.
   Di Mac, jangan drag folder `app` di Finder lalu pilih "Replace", karena bisa menghapus isi lama.
   Pakai Terminal: `cp -R tfg-navy-perbaikan/. /lokasi/tfg-navy/`
3. **Perbarui database**, dari folder project:

       php spark migrate

   Hanya menambah yang belum ada. Data lama tidak dihapus.
4. **Pasang ulang server socket**: matikan server socket lama, hapus folder `socket/node_modules`, lalu:

       cd socket
       npm install
       npm start

   Aplikasi dan server socket harus diperbarui bersamaan. Versi lama dan baru tidak bisa dicampur.
5. Refresh browser dengan Ctrl+Shift+R (Mac: Cmd+Shift+R), lalu login ulang.

## Supaya bisa dibuka dari HP/laptop lain

- Jalankan aplikasi agar menerima koneksi jaringan, misal:
  `php spark serve --host 0.0.0.0 --port 8080`
- Buka `http://IP-SERVER:8080` dari perangkat lain.
- Izinkan port **8080** dan **3000** di firewall server.

Alamat socket mengikuti alamat halaman secara otomatis (port 3000).
Kalau PHP dan Node ada di container terpisah, isi `socket.secret` yang sama di keduanya.
Contohnya ada di bagian TFG pada file `env`.

## Wajib setelah pasang

- **Ganti password** superadmin dan anggota bila masih bawaan. Password lama tertulis di repo publik.
- **Jadikan repo private** di GitHub.
- Keluarkan `node_modules` dan file SQL dari Git (filenya tetap ada di komputer):

       git rm -r --cached socket/node_modules db_new
       git add -A -- . ":!db_new"
       git commit -m "Perbaikan bug, keamanan, dan realtime"

  Isi lama masih ada di riwayat Git, jadi password tetap harus diganti.
- Kalau memakai Google Maps, batasi API key ke alamat aplikasi di Google Cloud Console.

## Yang berubah cara kerjanya

- Membuat/mengubah scenario dan mengontrol playback hanya untuk **admin** dan **superadmin**.
  **Pelaku** tetap bisa menggeser unit, dan layarnya mengikuti playback.
  Aturannya ada di `app/Config/Routes.php` dan `socket/server.js`.
- Unit terkunci selama playback terbuka. Setelah ditutup, unit kembali ke posisi aslinya.
- Playback mulai dari jam waypoint paling awal, dan berhenti di titik akhir.
- Jam waypoint yang lebih kecil dari titik sebelumnya dianggap lewat tengah malam.
- Jenis unsur yang masih dipakai unit aktif tidak bisa dihapus.
- Icon baru hanya PNG/JPG. SVG tidak diterima karena bisa berisi script.
- Login dibatasi 10 percobaan per 5 menit untuk tiap email dan perangkat.

## Kalau ada masalah

- **Status realtime OFFLINE**: pastikan `npm start` jalan dan port 3000 terbuka.
  Pastikan juga folder `writable` bisa ditulis PHP dan dibaca Node.
- **"Unknown column" atau "table doesn't exist"**: `php spark migrate` belum dijalankan.
- **"The action you requested is not allowed"**: refresh halaman, lalu ulangi.
