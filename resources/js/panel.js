// Yönetim paneli betik girişi: modüller ayrı dosyalardadır.
import './panel/shortcuts';
import './panel/pwa';

// `panel/modules/` altına eklenen her dosya (gerçek zamanlı akış, komut paleti vb.) otomatik yüklenir;
// böylece alanlar bu giriş dosyasını değiştirmeden kendi betiklerini ekler.
import.meta.glob('./panel/modules/*.js', { eager: true });
