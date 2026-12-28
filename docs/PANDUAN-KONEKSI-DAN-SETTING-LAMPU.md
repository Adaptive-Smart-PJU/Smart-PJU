# Panduan Koneksi Lampu & Pengaturan Smart-PJU

Dokumen ini menjelaskan cara kerja koneksi antara node lampu **ESP32-C3 SuperMini** dengan website **Smart-PJU** (`https://smartpjukeld.hbii.my.id`), langkah *pairing*, lokasi seluruh pengaturan lampu di website maupun firmware, serta panduan *troubleshooting*.

---

## 1. Status & Alur Koneksi Lampu ↔ Website

> **Penting:** Firmware produksi yang terhubung ke website adalah [`firmware/smart_pju_node/smart_pju_node.ino`](../firmware/smart_pju_node/smart_pju_node.ino).  
> File [`firmware/smart_pju_prototype/smart_pju_prototype.ino`](../firmware/smart_pju_prototype/smart_pju_prototype.ino) adalah *tester* lokal awal yang **tidak** mengirim data ke website.

### Alur Sinkronisasi Dua Arah (`Mode AUTO` — WebSocket WSS + HTTP Fallback)
Node ESP32-C3 memulai *handshake* WebSocket keluar ke **`wss://smartpjukeld.hbii.my.id/ws?device_id=<Controller_Device_ID>`** (dengan *heartbeat* tiap 20 detik dan *auto-reconnect*). Jika WebSocket sedang terputus, firmware otomatis melakukan *fallback* ke `POST /api/telemetry`.

1. **ESP32 → Website (Frame WebSocket `type: "telemetry"` atau `POST /api/telemetry`)**  
   Mengirim payload JSON tiap `syncIntervalSec` (default **3 detik**):
   - `controller_device_id`: identitas node (harus persis sama dengan yang terdaftar di website, mis. `Prototype-001` atau `CTRL-MESH-001`).
   - `gateway_id`: ID gateway pengirim (default `GW-ESP32-01`).
   - `lux_value`: pembacaan sensor LDR analog KY-018 (`GPIO1`).
   - `lamp_lux_value`: pembacaan sensor digital **GY-302 BH1750** I2C (`GPIO6` SDA / `GPIO7` SCL). Website (`SmartLightingService`) memprioritaskan nilai BH1750 ini untuk evaluasi ambang cahaya (KAN-44).
   - `activity_detected`: pembacaan sensor gerak **HC-SR501 PIR** (`GPIO3`) dengan *retriggerable hold timer* (default **15 detik**) agar lampu tidak berkedip saat ada aktivitas.
   - `voltage_volt` (`220.00`), `current_ampere`, dan `power_watt` dari sensor arus **SCT-013-000** (`GPIO0`, resistor *burden* 56 Ω).

2. **Website → ESP32 (Push Instan via WebSocket `type: "command"`)**  
   - Setiap telemetri langsung dibalas dengan `power_status` (`ON`/`OFF`), `intensity_percent` (`0–100`), serta `fault_detected` (otomatis buka tiket gangguan jika lampu ON namun arus `< 0.05 A`).
   - **Kendali Instan dari Web:** Saat Pengelola menekan tombol *Kendali Cepat*, menonaktifkan lampu, atau mengubah parameter di Dashboard, Laravel langsung menembak Node.js WebSocket Gateway (`127.0.0.1:8081/push`) sehingga perintah langsung terkirim ke ESP32 tanpa menunggu siklus 3 detik.
   - **Deteksi `OFFLINE` Seketika (KAN-47):** Jika koneksi WebSocket ESP32 terputus, Gateway langsung memanggil `POST /api/devices/offline` sehingga status lampu di Dashboard seketika berubah menjadi `OFFLINE`.

3. **Eksekusi Dimmer di Lampu**  
   Jika ESP32 berada di **Mode AUTO**, nilai `power_status` dan `intensity_percent` dari response server langsung diterapkan ke modul **RobotDyn AC Dimmer** (`GPIO4` Zero-Cross / `GPIO5` PSM) menggunakan *hardware timer* 50 µs.

### Contoh Perangkat Aktif di Server
Pada server produksi saat ini sudah terdaftar perangkat uji aktif:
- **Kode Lampu:** `PJU-Prototipe`
- **ID Perangkat Pengendali (`controller_device_id`):** `Prototype-001`

---

## 2. Langkah Pairing ESP32 ke WiFi & Website

1. **Hubungkan ke Access Point ESP32**  
   Saat belum tersambung ke WiFi lokal, ESP32 memancarkan WiFi:
   - **SSID:** `SmartPJU`
   - **Password:** `12345678`
2. **Buka Wizard Konfigurasi**  
   Akses `http://192.168.4.1/wizard` (atau otomatis diarahkan oleh *captive portal*).
3. **Isi Parameter Koneksi**
   - **SSID & Password WiFi lokal** yang memiliki akses internet.
   - **URL Website Smart-PJU:** `https://smartpjukeld.hbii.my.id`
   - **Controller Device ID:** masukkan ID yang **persis sama** dengan kolom *ID Perangkat Pengendali* di Dashboard website (contoh: `Prototype-001`).
   - **Interval Kirim (detik):** default `3` detik (`1`–`60`).
4. **Pastikan Mode AUTO Aktif**  
   Setelah ESP32 terhubung ke WiFi lokal, buka Web UI lokal ESP32 di alamat IP-nya (`http://<IP-ESP32>`) dan pastikan status berada pada **Mode AUTO (Ikuti Website)** serta indikator sinkronisasi menunjukkan `HTTP 201 OK`.

---

## 3. Lokasi Pengaturan Lampu

### A. Di Website Smart-PJU (`https://smartpjukeld.hbii.my.id`)
> Untuk mengubah data lampu dan parameter operasi, login menggunakan akun dengan role **Pengelola**.

1. **Dashboard (`/dashboard`) → Panel "Setel Parameter Operasi (KAN-40)"** *(kolom kanan bawah)*  
   Digunakan untuk membuat atau menimpa profil parameter operasi pada lampu tertentu:
   - `Target Lampu PJU`
   - `Nama Profil Operasi`
   - `Ambang Gelap (Lux)` & `Histeresis (+Lux)`
   - `Redup (%)` & `Terang (%)`
   - `Mulai Hemat` & `Akhir Hemat`

2. **Dashboard (`/dashboard`) → Tabel "Profil Parameter Operasi Aktif"** *(kolom kiri bawah)*
   - Klik **Ubah (KAN-42)** untuk mengedit nilai parameter pada profil aktif dan langsung menyinkronkan timestamp ke Gateway (`synced_to_gateway_at`).
   - Klik **Reset Default (KAN-43)** untuk mengembalikan profil kustom ke nilai bawaan yang aman (`25 Lux`, histeresis `+15 Lux`, redup `30%`, terang `100%`, hemat `22:00–05:00`).

3. **Dashboard (`/dashboard`) → Tabel "Manajemen Data Lampu & Kondisi Terkini"**
   - **+ Tambah Lampu (KAN-34)** & **Edit (KAN-36):** mengatur `Kode Lampu`, `ID Perangkat Pengendali` (kunci pairing ESP32), `Nama Tiang`, `Lokasi`, serta koordinat `Latitude` / `Longitude` untuk peta GIS.
   - **Nonaktifkan / Hapus (KAN-37):** menonaktifkan atau menghapus perangkat lampu dari sistem.
   - **Kendali Cepat** (`Set Gelap (ON)`, `Set Terang (OFF)`, `Terangkan (Aktif)`, `Redupkan (Sepi)`): mengubah status lampu secara instan di server untuk simulasi.  
     *Catatan:* Jika ESP32 fisik sedang aktif dalam **Mode AUTO**, dalam ≤ 3 detik berikutnya ESP32 akan mengirim telemetri sensor aktual sehingga status kembali mengikuti sensor BH1750, PIR, dan Parameter Operasi.

4. **Halaman Detail Lampu (`/lamps/{id}`)**  
   Menampilkan identitas lengkap perangkat, profil parameter operasi aktif (**KAN-41**), 20 riwayat telemetri sensor terakhir, log notifikasi gangguan, dan form lapor gangguan manual (**KAN-48**).

### B. Di Web UI Lokal ESP32 (`http://<IP-ESP32>`)
Digunakan untuk pengaturan sisi perangkat keras:
- **URL Server**, **Controller Device ID**, **Interval Kirim (`1–60` detik)**, dan **PIR Hold Delay (`3–120` detik)**.
- **Switch Mode:**
  - **Mode AUTO (Ikuti Website):** kecerahan lampu mengikuti keputusan server Smart-PJU.
  - **Mode MANUAL (Test Lokal):** mengunci kecerahan sesuai *slider* lokal `0%–100%` pada halaman ESP32.

---

## 4. Penjelasan Parameter Operasi (KAN-40 – KAN-45)

| Parameter | Nilai Default | Fungsi & Cara Kerja |
| :--- | :---: | :--- |
| `lux_threshold` | `25 Lux` | Ambang gelap: lampu menyala (`ON`) otomatis ketika nilai cahaya (`BH1750`) `< lux_threshold`. |
| `hysteresis_lux` | `15 Lux` | Penahan transisi: lampu baru mati (`OFF`) ketika nilai cahaya `> lux_threshold + hysteresis_lux` (default `> 40 Lux`) untuk mencegah lampu berkedip di batas senja/fajar. |
| `dim_intensity_percent` | `30%` | Persentase kecerahan PWM saat lampu `ON` dan sensor PIR tidak mendeteksi aktivitas (`Sepi`). |
| `bright_intensity_percent` | `100%` | Persentase kecerahan PWM saat lampu `ON` dan sensor PIR mendeteksi aktivitas (`Aktif`). |
| `energy_saving_start_time` & `energy_saving_end_time` | `22:00` – `05:00` | Jadwal periode hemat energi yang tersimpan di profil & log konfigurasi (`configuration_logs`). *Catatan:* Pada `SmartLightingService` saat ini, logika dimming adaptif aktif sepanjang lampu berstatus `ON` saat gelap tanpa pembatasan jam tertentu. |

---

## 5. Troubleshooting Singkat

- **`HTTP 201 OK` di ESP32:** Koneksi normal. Data masuk ke database dan perintah `ON/OFF` + `intensity_percent` diterima.
- **`HTTP 404` atau `HTTP 422`:** `Controller Device ID` di ESP32 belum terdaftar atau berbeda penulisan dengan kolom *ID Perangkat Pengendali* di Dashboard website.
- **Lampu tidak ikut perintah website:** Cek di Web UI lokal ESP32 apakah mode masih berada di `MANUAL`; ubah kembali ke **Mode AUTO**.
- **Reset WiFi ESP32:** Tahan tombol **`BOOT` (`GPIO9`) selama 5 detik** hingga ESP32 restart ke mode AP `SmartPJU` (`12345678`).
- **Sensor cahaya tidak terbaca / `N/A`:** Periksa kabel I2C **GY-302 BH1750** pada `GPIO6` (SDA) dan `GPIO7` (SCL) serta suplai `3.3V`.
