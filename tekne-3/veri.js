// Sitedeki bütün içerik burada. Müşteriden bilgiler gelince yalnızca bu dosya değişir.
// ÖRNEK VERİ: tekne adları, kapasiteler, fiyatlar ve dolu günler gerçek değildir.
const VERI = {
  marka: 'Lodos',            // geçici isim
  whatsapp: '',              // örn. '905xxxxxxxxx'; boşken WhatsApp kişi seçtirir
  telefon: '0555 555 55 55',
  fiyatGoster: true,         // false: her yerde "Teklif isteyin" yazar
  // foto: ilki kapakta, hepsi galeride görünür. Şu anki fotoğraflar temsilidir.
  kapak: 'foto/kapak.jpg',
  iskele: 'Kalkış iskelesi, onaydan sonra yazılır',  // misafir sayfasında görünür
  // Davetiye kartı tasarımları. foto:true olan, seçilen teknenin fotoğrafını kullanır.
  temalar: [
    { id:'pudra', ad:'Pudra', zemin:'#fbe3da', yazi:'#4a0e20', soluk:'#7a4650' },
    { id:'gece', ad:'Gece', zemin:'#33070f', yazi:'#ffd9c2', soluk:'#e0aaa0' },
    { id:'mandalina', ad:'Mandalina', zemin:'#ff8f52', yazi:'#33070f', soluk:'#5a1c1c' },
    { id:'tekneli', ad:'Tekneli', zemin:'#ffffff', yazi:'#4a0e20', soluk:'#7a4650', foto:true }
  ],
  // dolu: bugünden kaç gün sonrası dolu (canlıda takvimden gelecek)
  tekneler: [
    { id:'dalga', ad:'Dalga', tur:'Motoryat', kisi:12, boy:18, saat:9000, foto:['foto/dalga.jpg','foto/dalga-2.jpg','foto/dalga-3.jpg'], dolu:[2,3,9,10,16,24],
      ozet:'Küçük ve özel kutlamalar için, üst güvertesi açık.',
      ozellik:['Üst güvertede oturma alanı','Klimalı salon','2 kabin, 2 banyo','Bluetooth ses sistemi','Yüzme platformu'] },
    { id:'mercan', ad:'Mercan', tur:'Ahşap gulet', kisi:30, boy:26, saat:12000, foto:['foto/mercan.jpg','foto/mercan-2.jpg'], dolu:[4,5,11,12,13,26],
      ozet:'Uzun sofralar ve gün boyu turlar için geniş güverte.',
      ozellik:['30 kişilik yemek masası','Mutfak ve aşçı','Ön güvertede minderler','4 kabin','Gölgelik'] },
    { id:'sahne', ad:'Sahne', tur:'Davet teknesi', kisi:120, boy:32, saat:22000, foto:['foto/sahne.jpg','foto/sahne-2.jpg','foto/sahne-3.jpg'], dolu:[3,4,10,17,18,25],
      ozet:'Düğün, mezuniyet ve şirket davetleri için iki kapalı kat ve teras.',
      ozellik:['İki kapalı salon, açık teras','DJ kabini ve dans pisti','Projeksiyon ve mikrofon','Catering mutfağı','4 tuvalet'] },
    { id:'poyraz', ad:'Poyraz', tur:'Yelkenli katamaran', kisi:18, boy:14, saat:10500, foto:['foto/poyraz.jpg','foto/poyraz-2.jpg','foto/poyraz-3.jpg'], dolu:[1,8,15,16,22],
      ozet:'Sallantısı az; çocuklu gruplar ve yüzme molaları için.',
      ozellik:['Ön filede güneşlenme','Şnorkel takımı','Geniş arka güverte','2 kabin','Mangal'] }
  ],

  // kim: davetiyedeki örnek isim, davet: ismin altındaki cümle
  organizasyonlar: [
    { id:'teklif', kim:'Elif', davet:'için bir sürpriz var, sır tutun', foto:'foto/teklif.jpg', ad:'Evlilik teklifi', sure:2, kisi:2, paket:14000, ozet:'Güverte siz binmeden hazırlanır, sürpriz bozulmaz.',
      dahil:['Işıklı kalp ve gül süsleme','Mum ışığında masa','Teklif anında müzik','Fotoğraf çekimi'] },
    { id:'dogum', kim:'Deniz', davet:'yeni yaşını denizde kutluyor', foto:'foto/dogum.jpg', ad:'Doğum günü', sure:3, kisi:12, paket:9500, ozet:'Pasta, balon ve müzik hazır; siz yalnızca misafirinizi getirin.',
      dahil:['Renk seçimli balon süsleme','Yaş pasta','İkram masası','Ses sistemi'] },
    { id:'dugun', kim:'Elif ve Mert', davet:'denizde evleniyor', foto:'foto/dugun.jpg', ad:'Düğün ve after party', sure:5, kisi:80, paket:48000, ozet:'Nikâhtan son şarkıya kadar tek ekip.',
      dahil:['Çiçekli nikâh köşesi','Karşılama kokteyli','DJ ve ışık','Organizasyon sorumlusu'] },
    { id:'kurumsal', kim:'Ekibimiz', davet:'sizi teknede ağırlıyor', foto:'foto/kurumsal.jpg', ad:'Kurumsal davet', sure:4, kisi:60, paket:32000, ozet:'Lansman, ekip yemeği ve misafir ağırlama.',
      dahil:['Logolu bayrak ve karşılama','Projeksiyon ve mikrofon','Servis ekibi','Faturalı teklif'] },
    { id:'yemek', kim:'Ayşe ve Can', davet:'sizi gün batımında sofraya çağırıyor', foto:'foto/yemek.jpg', ad:'Gün batımı yemeği', sure:3, kisi:6, paket:7500, ozet:'Denizde uzun bir akşam sofrası.',
      dahil:['Fener ve mum süsleme','Meze ve ana yemek','Canlı müzik seçeneği','Alkolsüz içecekler'] }
  ],

  ekler: [
    { id:'foto', ad:'Fotoğrafçı', fiyat:6000 },
    { id:'drone', ad:'Drone çekimi', fiyat:5000 },
    { id:'muzik', ad:'Canlı müzik', fiyat:9000 },
    { id:'transfer', ad:'Karadan transfer', fiyat:4000 }
  ],

  sorular: [
    ['Hava bozarsa ne oluyor?','Kaptan denize çıkışı uygun bulmazsa tarihi ücretsiz değiştiriyoruz.'],
    ['Kendi yiyeceğimizi getirebilir miyiz?','Evet. İsterseniz menüyü biz hazırlıyoruz, isterseniz yalnızca servis ekibi veriyoruz.'],
    ['Süslemeyi kendimiz seçebilir miyiz?','Renk, çiçek ve yazıyı birlikte belirliyoruz. Hazırlık siz gelmeden biter.'],
    ['Tarih nasıl kesinleşiyor?','Rezervasyon isteğinizi alınca uygunluğu onaylıyoruz; kapora ile tarih size ayrılıyor.']
  ]
};
