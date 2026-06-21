# Order API

Sipariş ve ödeme akışını yöneten RESTful API servisi.

## Kurulum

### Gereksinimler
- Docker Desktop

### Adımlar

1. Repoyu klonla
```bash
git clone 
cd order-api
```

2. Environment dosyasını oluştur
```bash
cp .env.example .env
```

3. Servisleri başlat
```bash
./vendor/bin/sail up -d
```

4. Tabloları oluştur
```bash
./vendor/bin/sail artisan migrate
```

5. Uygulama hazır
http://localhost:8080

## API Endpoints

### Sipariş Oluştur
POST /api/orders

Header: Idempotency-Key: <unique-key>
{

"customer_id": "customer_1",

"items": [

{

"product_id": "product_1",

"quantity": 2,

"price": 50.00

}

]

}

### Sipariş Detay
GET /api/orders/{id}

### Ödeme Yap
POST /api/orders/{id}/payment

Header: Idempotency-Key: <unique-key>

### Sipariş İptal
POST /api/orders/{id}/cancel

## Testleri Çalıştır
```bash
./vendor/bin/sail artisan test
```

## Varsayımlar

- Ürün kataloğu ve stok miktarı harici bir serviste tutulmaktadır.
  Stok rezervasyonu bu servise gerçek bir sorgu yapılmadan simüle edilmektedir.
- Ödeme sağlayıcısı olarak mock adapter kullanılmaktadır.
  Gerçek bir ödeme entegrasyonu yapılmamıştır.
- Müşteri kimlik doğrulaması kapsam dışında tutulmuştur.
- Mock ödeme adapter'ı %70 başarı, %20 başarısızlık, %10 timeout senaryosu döner.

## Yapılmayanlar

- Gerçek ödeme sağlayıcısı entegrasyonu
- Müşteri kimlik doğrulama (auth)
- Kargo ve bildirim entegrasyonu
- Queue ile asenkron ödeme işleme