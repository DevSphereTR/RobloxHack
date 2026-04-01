# 🎮 Oyun Admin Sistemi - Kurulum Rehberi

Roblox oyunlarınız için kapsamlı bir admin yönetim sistemi. PHP API, Python yönetici paneli ve Roblox sunucu entegrasyonu ile tam kontrol.

---

## 📋 Sistem Gereksinimleri

### VDS / Hosting Sunucu
- **PHP:** 7.4 veya üzeri
- **MySQL:** 5.7 veya üzeri
- **OpenSSL:** SSL sertifikası (self-signed olabilir)

### Yerel Bilgisayar (Admin Paneli)
- **Python:** 3.8 veya üzeri
- **İşletim Sistemi:** Windows / Mac / Linux

### Roblox Oyunu
- **Roblox Studio:** Kurulu olmalı
- **HttpService:** Oyun ayarlarında etkinleştirilmiş olmalı

---

## 🚀 Kurulum Adımları

### 1️⃣ VDS'de Veritabanı Kurma

#### A) phpMyAdmin ile (Kolay)

1. **Hosting Kontrol Paneline gir**
   - cPanel, Plesk, CPANEL vb. açılır

2. **phpMyAdmin'i aç**
   - "Databases" → "phpMyAdmin"

3. **Yeni Veritabanı Oluştur**
   - Name: `backdoor`
   - Collation: `utf8mb4_unicode_ci`
   - **Create** tıkla

4. **Veritabanı İçeri Aktar**
   - İçe Aktar (Import) sekmesine git
   - [database.sql](database.sql) dosyasını seç
   - Başlat

5. **Admin Kullanıcısı Oluştur**
   - "backdoor" veritabanını seç
   - "admins" tablosuna tıkla
   - Insert (Ekle) sekmesine git
   - Şu bilgileri gir:
     ```
     username: admin
     password_hash: $2y$10$1xSjZQiywNkPrUygyS3ILeTJoHrjQK8O3mNINfyCZOYLRqnNHyxGu
     is_active: 1
     ```
   - Ekle

**Şifre:** `admin123` (hashlendi)

#### B) SSH Terminal ile

```bash
# MySQL'e bağlan
mysql -u root -p

# Veritabanı oluştur
CREATE DATABASE backdoor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# İçeri aktar
mysql -u root -p backdoor < database.sql

# Başarılı oldu mu kontrol et
mysql -u root -p -e "USE backdoor; SELECT * FROM admins;"
```

---

### 2️⃣ PHP API Dosyalarını Yükle

1. **Bilgisayarında bu klasörü aç:**
   ```
   game-admin-system/php_api/
   ```

2. **Dosyaları VDS'ye yükle:**
   - File Manager veya FTP kullan
   - Hedef klasör: `/public_html/game-admin-system/php_api/`
   
   **Yüklenecek dosyalar:**
   - `api.php`
   - `config.php`
   - `database.sql` (opsiyonel - backup için)

3. **config.php dosyasını düzenle:**
   - FTP/File Manager ile açın
   - Şu satırları ayarlarınıza göre değiştirin:
   
   ```php
   define('DB_HOST', 'localhost');  // Hosting sağlayıcısı tarafından verilir
   define('DB_USER', 'backup_user');     // cPanel kullanıcı adı
   define('DB_PASS', 'parola123');  // Veritabanı şifresi
   define('DB_NAME', 'backdoor');       // Veritabanı adı
   ```

4. **İzinleri ayarla:**
   ```bash
   chmod 644 api.php config.php
   chmod 755 logs/ temp/
   ```

5. **Test et:**
   ```
   https://alestahost.com/game-admin-system/php_api/api.php?action=get_admin_list
   ```
   
   Şu şekilde cevap verirse başarılı:
   ```json
   {
     "success": true,
     "data": {
       "admins": ["admin"],
       "count": 1
     }
   }
   ```

---

### 3️⃣ Python Admin Panelini Kur

#### Windows Kurulumu

1. **Python 3.8+ Yükle**
   - https://www.python.org/downloads/
   - "Add Python to PATH" işaretleyin

2. **Terminal aç (PowerShell)**
   ```powershell
   cd C:\Users\{KullanıcıAdı}\Desktop\backdoor\game-admin-system\python_admin_gui
   ```

3. **Kütüphaneleri Yükle**
   ```powershell
   pip install -r requirements.txt
   ```

4. **admin_gui.py dosyasını düzenle**
   - Satır 13'ü bul:
   ```python
   API_URL = "https://api.alestahost.com/game-admin-system/php_api/api.php"
   ```
   - Kendi VDS URL'nizi yazın

5. **Programı Çalıştır**
   ```powershell
   python admin_gui.py
   ```

#### Linux/Mac Kurulumu

1. **Terminal aç**
   ```bash
   cd ~/Desktop/backdoor/game-admin-system/python_admin_gui
   ```

2. **Virtual Environment Oluştur**
   ```bash
   python3 -m venv venv
   source venv/bin/activate  # Mac/Linux
   # Windows: venv\Scripts\activate
   ```

3. **Kütüphaneleri Yükle**
   ```bash
   pip install -r requirements.txt
   ```

4. **Çalıştır**
   ```bash
   python admin_gui.py
   ```

---

### 4️⃣ Roblox Sunucu Scriptini Kur

1. **Roblox Studio Aç**
   - Oyununuzu açın

2. **ServerScriptService Düzenle**
   - Explorer → ServerScriptService
   - Sağ tıkla → Insert Script

3. **Kod Yapıştır**
   - [RobloxServerScript.lua](roblox_server_script/RobloxServerScript.lua) dosyasının tamamını kopyala
   - Yeni script'e yapıştır

4. **API URL'sini Değiştir**
   - Satır 18'i bul:
   ```lua
   local API_URL = "https://api.alestahost.com/game-admin-system/php_api/api.php"
   ```
   - Kendi VDS URL'nizi yazın

5. **HttpService Etkinleştir**
   - Game Settings → Security
   - "Allow HTTP Requests" → ON

6. **Test Et**
   - Play tıkla
   - Console'unda şunları görmelisin:
   ```
   [INFO] === Game Admin System Initialized ===
   [INFO] Heartbeat sent - 0 players
   [INFO] Fetched 1 admin(s)
   ```

---

## 🔑 Giriş Bilgileri

### Python Admin Paneli
- **Kullanıcı Adı:** `admin`
- **Şifre:** `admin123`

### Veritabanı (phpMyAdmin)
- **Kullanıcı Adı:** `root` veya cPanel kullanıcısı
- **Şifre:** Hosting sağlayıcısı tarafından verilir

---

## 📊 Komutlar

### Kullanılabilir Roblox Komutları

| Komut | Argüman | Açıklama |
|-------|---------|----------|
| `kick_player` | Oyuncu Adı | Oyuncuyu kick et |
| `ban_player` | Oyuncu Adı | Oyuncuyu yasakla |
| `heal_all` | - | Tüm oyuncuları iyileştir |
| `change_time` | 0-24 | Oyun saatini değiştir |
| `announce_message` | Mesaj | Herkese duyuru gönder |
| `play_song` | Song ID | Müzik çal |
| `shutdown_server` | - | Sunucuyu kapat |
| `require_module` | Module ID | Modül yükle |

**Örnekler:**
```
Komut: announce_message
Argüman: Sunucu 10 dakika sonra kapanacak!
Hedef: All (Tüm sunucular)
```

---

## 🐛 Sorun Giderme

### "Invalid credentials" Hatası
- ✅ Veritabanında `admin` kullanıcısı var mı kontrol et
- ✅ Şifre hash'i doğru mu: `$2y$10$1xSjZQiywNkPrUygyS3ILeTJoHrjQK8O3mNINfyCZOYLRqnNHyxGu`
- ✅ phpMyAdmin'de satırı düzenle ve kaydet

### "Failed to decode JSON response"
- ✅ config.php'de DB bilgileri doğru mu?
- ✅ PHP hatası var mı? PHP error_log'unu kontrol et
- ✅ API endpoint'i erişilebilir mi? HTTPS://... ?

### Roblox "Heartbeat failed"
- ✅ API_URL'si doğru mu?
- ✅ VDS PHP API dosyaları yüklendi mi?
- ✅ CORS ayarları doğru mu? (api.php'de `*` var)

### Python GUI Boş Sunucu Listesi
- ✅ Roblox sunucusu çalışıyor mı?
- ✅ Roblox console'da "Heartbeat sent" mesajı var mı?
- ✅ Veritabanında `servers` tablosunda kayıt var mı?

---

## 📁 Klasör Yapısı

```
game-admin-system/
├── php_api/
│   ├── api.php          ← VDS'ye yükle
│   ├── config.php       ← VDS'ye yükle (düzenle!)
│   ├── database.sql     ← VDS'ye (veritabanı kurulumunda)
│   └── logs/            ← PHP hata logları
│
├── python_admin_gui/
│   ├── admin_gui.py     ← Lokalda çalıştır
│   ├── requirements.txt  ← pip install ile
│   └── logs/
│
├── roblox_server_script/
│   └── RobloxServerScript.lua  ← Roblox'a yapıştır
│
└── KURULUM.md          ← Bu dosya!
```

---

## ✅ Kontrol Listesi

- [ ] Veritabanı VDS'de oluşturuldu
- [ ] Admin kullanıcısı tablosunda var
- [ ] PHP dosyaları VDS'ye yüklendi
- [ ] config.php düzenlendi
- [ ] Python kütüphaneleri yüklendi
- [ ] Python GUI API_URL düzenlendi
- [ ] Roblox Script oluşturuldu
- [ ] Roblox Script API_URL düzenlendi
- [ ] HttpService etkinleştirildi
- [ ] Play → Heartbeat başarılı
- [ ] Python GUI → Sunucu görüntülendiği
- [ ] Komut yollanabildi

---

## 🆘 Hızlı Yardım

**VDS Hostname nedir?**
- Hosting sağlayıcısına sor veya cPanel'den bak

**Database şifresini unuttum**
- cPanel → MySQL Databases → Reset Password

**Python "requests" modülü yok?**
```bash
pip install requests urllib3
```

**Roblox HttpService izni yok?**
- Game → Game Settings → Security → Allow HTTP Requests: ON

**VDS'ye dosya nasıl yüklerim?**
- cPanel File Manager (kolay) veya
- FTP/SFTP (FileZilla) veya
- SSH Terminal (scp komutu)

---

## 📞 İletişim & Destek

Herhangi bir sorun olursa:
1. VDS error_log'unu kontrol et: `/var/log/` veya cPanel Errors
2. Roblox console'unda hata mesajını ara
3. Python console çıktısını oku
4. phpMyAdmin'de veritabanı yapısını kontrol et

---

**Başarıyla kurulduysa, Python admin panelinden giriş yap ve komut göndermeye başla!** 🚀
