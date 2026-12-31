# Data demo TFG Navy

Semua nama, tempat, dan kejadian di data ini fiktif.
Butuh paket `tfg-navy-skenario-fase` yang sudah terpasang.

## Pasang

1. Copy folder `app` dan `public` ke folder project, gabungkan dengan yang ada.
   Di Mac: `cp -R tfg-navy-data-demo/. /lokasi/tfg-navy/`
2. Dari folder project:

       php spark db:seed DemoSeeder

3. Refresh aplikasi di semua perangkat.

Peta aktif otomatis pindah ke **Demo: Selat Arung**. Unit asli kamu tidak hilang, hanya ada di peta lain.
Untuk kembali, buka **Map Settings** dan klik **Set Aktif** pada peta aslimu.

## Hapus

    php spark db:seed HapusDemoSeeder

Yang dihapus: peta demo beserta **semua** unit dan skenario di dalamnya, termasuk yang kamu buat sendiri di peta itu.
Peta lain tidak disentuh. Sesudahnya, cek peta aktif di Map Settings.
Untuk mengulang demo dari awal, jalankan Hapus lalu pasang lagi.

## Ikuti alurnya

### 1. Live Map: keadaan sekarang
- Geser salah satu kapal. Layar lain ikut berubah.
- Klik kapal untuk melihat keterangannya.
- Garis putus-putus di belakang Patroli Golf adalah jejak gerakannya.

### 2. Lihat skenario jadi
- Menu **Skenario**, pilih **1. Operasi amfibi Pulau Sela**, klik **Susun**.
- Klik kartu fase di bawah satu per satu, lalu tekan **Putar**.
- Klik **Fregat Alfa** di fase kedua. Jarak dan kecepatannya muncul di kiri bawah.

### 3. Tampilkan ke TV
- Login di TV dengan akun **pelaku** dan biarkan di Live Map.
- Di laptop, klik **Buka paparan**. TV otomatis ikut.
- Tekan **Lanjut**, panah kanan, atau remote presentasi. Selesai, klik **Tutup**.

### 4. Buat sendiri
Buka **4. Latihan: coba sendiri**, klik **Susun**, lalu:

1. Klik **Simpan sebagai fase baru** dan geser beberapa kapal.
2. Alat **Rute**: klik satu kapal yang sudah digeser, lalu klik titik belok di peta.
3. Alat **Gambar**: tarik sebuah panah.
4. Alat **Rekam**: Mulai, geser kapal, Selesai.
5. Isi nama, jam, dan catatan fase, lalu tekan **Putar**.

## Isi skenario

| Skenario | Fase | Yang dicontohkan |
|---|---|---|
| 1. Operasi amfibi Pulau Sela | 5 | Alur lengkap, panah, daerah pendaratan |
| 2. Penghalauan kapal pelanggar batas | 4 | Garis batas, kawan, lawan, dan netral dalam satu kejadian |
| 3. SAR Kapal Niaga Mawar | 5 | Rute berbelok (pola pencarian heli), kejadian nonperang |
| 4. Latihan: coba sendiri | 1 | Kosong, untuk berlatih |
