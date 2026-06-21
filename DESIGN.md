# Design Decisions

## Mimari Yaklaşım

Proje, sorumlulukları net biçimde ayrılmış katmanlı bir mimari üzerine inşa edilmiştir.

- **Controller**: HTTP isteğini alır, validate eder, cevap döner. İş mantığı içermez.
- **Service**: İş kurallarını uygular. Controller ve Model arasında köprü görevi görür.
- **Model**: Veritabanı ilişkilerini ve kendi durum kontrollerini bilir.
- **State**: Sipariş durum geçişlerini yönetir.
- **Adapter**: Dış servislerle iletişimi soyutlar.

## State Machine

Sipariş yaşam döngüsünü yönetmek için State Machine pattern'ı tercih edildi.

Her sipariş durumu kendi class'ında tanımlanmıştır:
`PendingState`, `StockReservedState`, `PayingState`, `CompletedState`, `CancelledState`, `PaymentFailedState`

Her state hangi aksiyonları kabul ettiğini bilir, geçersiz geçişlerde exception fırlatır.
Bu sayede `$order->cancel()` çağrısı her koşulda tutarlı davranır.

**Alternatif:** Enum veya sabit string karşılaştırmaları ile durum yönetimi yapılabilirdi.
Ancak bu yaklaşım iş kurallarının her yere dağılmasına yol açar ve yeni durum eklemek zorlaşır.

## Idempotency

POST isteklerinde `Idempotency-Key` header zorunlu tutulmuştur.
Aynı key ile gelen tekrar istekler işleme alınmaz, önceki cevap Redis'ten döner.
Bu sayede müşterinin aynı siparişi veya ödemeyi birden fazla kez oluşturması engellenir.

## Payment Adapter

Ödeme sağlayıcısı `PaymentAdapterInterface` üzerinden soyutlanmıştır.
`MockPaymentAdapter` başarı, başarısızlık ve timeout senaryolarını simüle eder.

Gerçek bir ödeme sağlayıcısına geçmek için sadece yeni bir adapter yazılması yeterlidir,
başka hiçbir koda dokunulmaz.

## Askıda Kalan Ödemelerin Toparlanması

Ödeme sağlayıcısından zamanında cevap alınamaması durumunda siparişin
sonsuza dek "paying" durumunda kalmaması için `payments:check-stale`
adında bir Artisan komutu yazıldı.

Bu komut, 5 dakikadır güncellenmeyen "pending" durumdaki ödemeleri
askıda kalmış olarak kabul eder, ödemeyi ve siparişi "failed" durumuna
çeker, rezerve edilen stoğu serbest bırakır ve sebebi log'a yazar.

Üretim ortamında bu komut Laravel'in scheduled task özelliği ile
her dakika otomatik çalıştırılabilir:

```php
Schedule::command('payments:check-stale')->everyMinute();
```

Bu basit bir polling çözümüdür. Daha büyük ölçekte gerçek bir ödeme
sağlayıcısının webhook/callback mekanizması ile entegre edilip, queue
tabanlı bir retry sistemi kurulması daha sağlıklı olur.

## Compensating Transaction

Ödeme başarısız olduğunda stok rezervasyonu otomatik olarak serbest bırakılır.
Bu işlem `PaymentService::handleFailure()` içinde gerçekleşir.
Her adımın bir geri alma adımı vardır, bu yaklaşım Saga pattern'ından esinlenilmiştir.

## Gözlemlenebilirlik

Her durum geçişi `order_state_logs` tablosuna yazılır.
Tüm kritik işlemler Laravel'in Log facade'ı ile loglanır.
Bu sayede üretim ortamında bir sorun oluştuğunda tam akış takip edilebilir.

## Güvenlik

Ödeme sağlayıcısından gelen cevap `provider_response` kolonunda saklanır.
Bu kolon `$hidden` ile API response'larından gizlenmiştir.
Loglarda hassas veri bulunmamaktadır.

## Yapılabilecek İyileştirmeler

- Ödeme işlemi Queue job'a taşınarak asenkron hale getirilebilir
- Circuit Breaker pattern'ı ile ödeme sağlayıcısı izole edilebilir
- Timeout olan ödemeler için scheduled job eklenebilir
- Gerçek stok servisi entegrasyonu yapılabilir