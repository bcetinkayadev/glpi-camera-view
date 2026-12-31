# Camera View for GLPI

[English](README.md) · **Türkçe**

GLPI’deki özel kamera varlığından yetkili MediaMTX canlı yayınına geçiş sağlar.

[Kurulum ZIP’i](https://github.com/bcetinkayadev/glpi-camera-view/releases/download/v0.1.2/glpi-camera-view-0.1.2.zip) · [SHA-256](https://github.com/bcetinkayadev/glpi-camera-view/releases/download/v0.1.2/glpi-camera-view-0.1.2.zip.sha256) · [Sürüm geçmişi](CHANGELOG.md)

| Sürüm | Eklenti dizini | Yerel test ortamı |
| --- | --- | --- |
| `0.1.2` · Ön sürüm | `opscameraview` | GLPI 12.0.2 · PHP 8.4 · MariaDB 11.8 |

## GLPI ekranı

![Kamera ve yayın ayarları](docs/images/settings.png)

Özel varlık türünü, kayıt cihazını ve MediaMTX ağ geçidini seç. Ekran görüntüsünde canlı yayın kapalıdır.

<details>
<summary>Kamera ve kanal eşleştirmeleri</summary>

![Kamera ve kanal eşleştirmeleri](docs/images/channels.png)

Her kamera kaydı ayrı bir NVR kanalına ve yayın yoluna bağlanır.

</details>

*GLPI 12.0.2 · Türkçe arayüz · Örnek veriler*

## İlk kullanım

Kamera tanımını seç, kayıt cihazı adresini ve HTTPS geçidini gir. Önce tek bir test kamerasını kanalla eşleştir. Geçit üzerinde salt okunur bir hesap yapılandır. Yayını açtıktan sonra varlığı görebilen ve göremeyen iki farklı profille kontrol et.

## Kurulum

Özel kamera tanımı, HTTPS kullanan MediaMTX geçidi ve uyumlu bir NVR. Dışa aktarım Dahua kanal adresi biçimini kullanır.

1. GLPI dosyalarını ve veritabanını yedekle. Önce bir test ortamı kullan.
2. Sürüm ekindeki `glpi-camera-view-0.1.2.zip` dosyasını indir ve SHA-256 değerini yanındaki dosyayla karşılaştır.
3. ZIP’i GLPI’nin `plugins/` dizinine aç. `plugins/opscameraview/setup.php` doğrudan bu konumda olmalı.
4. GLPI eklenti yönetiminden kur ve etkinleştir. Arayüz metinleri Türkçedir.

## Yetkiler ve veriler

Yayın geçidinde ayrıca erişim denetimi uygula. GLPI yetkileri eklenti arayüzünü kapsar. MediaMTX yapılandırmasını ve parolaları medya sunucusunda sakla. Eklenti kaldırıldığında ayarlar ve kanal eşlemeleri korunur.

## Güncelleme ve geri dönüş

Aynı eklenti anahtarını kullanan kurulumda önce eklentiyi devre dışı bırak. Eski klasörü sakla ve yeni paketi temiz bir dizine aç. GLPI’nin güncelleme adımını çalıştırıp tekrar etkinleştir. Geri dönmek için birbiriyle uyumlu dosya ve veritabanı yedeğini birlikte yükle.

Önceki kurulum farklı bir anahtar kullanıyorsa tablo ve ayarları otomatik taşınmaz. Eski kurulumu kaldırmadan önce verileri test kopyasında doğrula. `archive/` etiketleri sürüm karşılaştırması içindir.

## Doğrulama

Yerel ve boş bir GLPI kurulumunda eklenti kurulumu ve etkinleştirme denendi. Gerçek cihaz, posta, dizin hizmeti ve kullanıcı oturumu gerektiren işlemleri kendi deneme ortamında doğrula.

[Değişiklikler](CHANGELOG.md) · [Güvenlik](SECURITY.md) · [Katkı](https://github.com/bcetinkayadev/glpi-camera-view/blob/main/CONTRIBUTING.md) · [Lisans](LICENSE)
