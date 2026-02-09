[English](README.md) | **Türkçe** | [Azərbaycanca](README.az.md)

# Laravel için OderoPay

[OderoPay](https://developer.oderopay.com.tr/az) ödeme geçidi için Laravel wrapper. Azerbaycan (`odero.az`) ve Türkiye (`oderopay.com.tr`) bölgelerini sandbox ve canlı ortamlarda destekler.

Bu paket, [odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php) üzerine kurulu ince bir wrapper'dır. Laravel'e özel özellikler ekler: ServiceProvider otomatik keşfetme, `Odero` facade'ı, env değişken destekli `config/odero.php` ve otomatik Laravel Log kanal entegrasyonu.

> **Laravel kullanmıyor musunuz?** [odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php) paketine bakın -- PHP 8.2+ ile çalışan framework-bağımsız çekirdek paket. Tüm DTO, Enum, Exception ve API mantığı orada bulunur.

## Gereksinimler

- PHP 8.2+
- Laravel 11 veya 12

## Kurulum

```bash
composer require aftandilmmd/odero-payment-for-laravel
```

Service provider ve facade otomatik olarak keşfedilir.

Yapılandırma dosyasını yayınlamak için:

```bash
php artisan vendor:publish --tag=odero-config
```

## Yapılandırma

`.env` dosyanıza aşağıdakileri ekleyin:

```env
ODERO_API_KEY=api-anahtarınız
ODERO_SECRET_KEY=gizli-anahtarınız
ODERO_SANDBOX=true
ODERO_REGION=az
```

Opsiyonel loglama:

```env
ODERO_LOG_ENABLED=true
ODERO_LOG_CHANNEL=stack
```

`config/odero.php` içindeki tüm yapılandırma seçenekleri:

| Anahtar | Açıklama | Varsayılan |
|---------|----------|------------|
| `api_key` | Üye işyeri API anahtarı | `''` |
| `secret_key` | Üye işyeri gizli anahtarı | `''` |
| `sandbox` | Sandbox ortamı kullan | `true` |
| `region` | Bölge: `az` veya `tr` | `az` |
| `auth_version` | API auth sürümü | `V1` |
| `timeout` | HTTP zaman aşımı (saniye) | `30` |
| `retry.times` | Yeniden deneme sayısı | `3` |
| `retry.sleep` | Yeniden deneme gecikmesi (ms) | `100` |
| `logging.enabled` | İstek/yanıt loglamayı etkinleştir | `false` |
| `logging.channel` | Log kanalı | `stack` |

## Kullanım

`Odero` facade'ını veya `OderoServiceInterface`'i enjekte edin:

```php
use Aftandilmmd\OderoPaymentLaravel\Facades\Odero;
use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;

// Facade
Odero::initCheckout([...]);

// Bağımlılık enjeksiyonu
public function __construct(private OderoServiceInterface $odero) {}
$this->odero->initCheckout([...]);
```

---

## Checkout Ödemeleri

Bir checkout oturumu başlatıp kullanıcıyı OderoPay'in barındırdığı ödeme sayfasına yönlendirin.

```php
$response = Odero::initCheckout([
    'price' => 100.0,
    'paidPrice' => 100.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'conversationId' => 'sipariş-123',
    'callbackUrl' => 'https://example.com/payment/callback',
    'items' => [
        ['name' => 'Aylık abonelik', 'price' => 100.0],
    ],
]);

$response->token;          // "ckm-token-abc"
$response->pageUrl;        // "https://payment.odero.az/ckm-token-abc"
$response->tokenExpireDate; // "2026-03-01T12:00:00"

return redirect($response->pageUrl);
```

Callback sonrası ödeme sonucunu alın:

```php
$payment = Odero::retrieveCheckout($token);

$payment->id;             // 12345
$payment->paymentStatus;  // "SUCCESS"
$payment->price;          // 100.0
$payment->cardType;       // "CREDIT_CARD"
```

---

## Kart Ödemeleri (3DS'siz)

3D Secure olmadan doğrudan kart ile ödeme alın:

```php
$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'conversationId' => 'sipariş-456',
    'card' => [
        'cardHolderName' => 'John Doe',
        'cardNumber' => '4508034508034509',
        'expireYear' => '2030',
        'expireMonth' => '12',
        'cvc' => '000',
    ],
    'items' => [
        ['name' => 'Ürün A', 'price' => 30.0],
        ['name' => 'Ürün B', 'price' => 20.0],
    ],
]);

if ($payment->paymentStatus === 'SUCCESS') {
    // Ödeme tamamlandı
    $payment->id;              // Ödeme ID
    $payment->binNumber;       // "450803"
    $payment->lastFourDigits;  // "4509"
    $payment->cardAssociation; // "VISA"
}
```

### Card DTO Kullanımı

```php
use Aftandilmmd\OderoPayment\DTOs\Card;
use Aftandilmmd\OderoPayment\DTOs\PaymentItem;

$card = new Card(
    cardHolderName: 'John Doe',
    cardNumber: '4508034508034509',
    expireYear: '2030',
    expireMonth: '12',
    cvc: '000',
    storeCardAfterSuccessPayment: true,
    cardAlias: 'Visa Kartım',
);

$items = [
    new PaymentItem(name: 'Ürün A', price: 30.0),
    new PaymentItem(name: 'Ürün B', price: 20.0, externalId: 'SKU-001'),
];

$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'card' => $card->toArray(),
    'items' => array_map(fn ($item) => $item->toArray(), $items),
]);
```

### Kartı Saklama

Kartı gelecek ödemeler için kaydetmek üzere, kart verilerinde `storeCardAfterSuccessPayment`'ı `true` olarak ayarlayın. Yanıtta sonraki ödemeler için `cardUserKey` ve `cardToken` döner:

```php
$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'card' => [
        'cardHolderName' => 'John Doe',
        'cardNumber' => '4508034508034509',
        'expireYear' => '2030',
        'expireMonth' => '12',
        'cvc' => '000',
        'storeCardAfterSuccessPayment' => true,
        'cardAlias' => 'Visa Kartım',
    ],
    'items' => [['name' => 'Ürün', 'price' => 50.0]],
]);

// Gelecek ödemeler için bunları kaydedin
$cardUserKey = $payment->cardUserKey;
$cardToken = $payment->cardToken;
```

### Kaydedilmiş Kart ile Ödeme

```php
$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'card' => [
        'cardUserKey' => $savedCardUserKey,
        'cardToken' => $savedCardToken,
    ],
    'items' => [['name' => 'Ürün', 'price' => 50.0]],
]);
```

---

## 3D Secure Ödemeler

### Adım 1: Başlat

```php
$response = Odero::init3dsPayment([
    'price' => 100.0,
    'paidPrice' => 100.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'conversationId' => 'sipariş-789',
    'callbackUrl' => 'https://example.com/payment/3ds-callback',
    'card' => [
        'cardHolderName' => 'John Doe',
        'cardNumber' => '4508034508034509',
        'expireYear' => '2030',
        'expireMonth' => '12',
        'cvc' => '000',
    ],
    'items' => [['name' => 'Ürün', 'price' => 100.0]],
]);

// 3DS formunu tarayıcıda gösterin
return response($response->decodedHtml());
```

### Adım 2: Tamamla (callback işleyicisinde)

```php
$payment = Odero::complete3dsPayment($paymentId);

if ($payment->paymentStatus === 'SUCCESS') {
    // 3DS ödeme tamamlandı
}
```

---

## Ön Yetkilendirme

Ön yetkilendirilmiş bir ödeme oluşturun (fonları tutun) ve daha sonra tahsil edin:

```php
// PRE_AUTH fazıyla ödeme oluştur
$payment = Odero::createPayment([
    'price' => 200.0,
    'paidPrice' => 200.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'paymentPhase' => 'PRE_AUTH',
    'card' => [...],
    'items' => [['name' => 'Otel rezervasyonu', 'price' => 200.0]],
]);

// Daha sonra fonları tahsil edin (tam veya kısmi tutar)
$captured = Odero::postAuthPayment($payment->id, 200.0);
```

---

## İadeler

### Tam İade

```php
$refund = Odero::refund(paymentId: 12345);

$refund->id;                    // İade ID
$refund->status;                // "SUCCESS"
$refund->refundPrice;           // 100.0
$refund->refundType;            // "REFUND"
$refund->refundDestinationType; // "CARD"
```

Opsiyonel parametrelerle:

```php
$refund = Odero::refund(
    paymentId: 12345,
    conversationId: 'iade-001',
    destinationType: 'CARD',  // veya 'WALLET'
);
```

### Kısmi İade

Bir ödeme içindeki belirli bir işlemin iadesini yapın:

```php
$refund = Odero::partialRefund(
    paymentTransactionId: 99,
    refundPrice: 30.0,
    conversationId: 'kısmi-iade-001',
);

$refund->id;                   // Kısmi iade ID
$refund->refundPrice;          // 30.0
$refund->isAfterSettlement;    // false
$refund->paymentTransactionId; // 99
```

### İade Durumunu Sorgula

```php
$refund = Odero::retrieveRefund(refundId: 5001);
$partialRefund = Odero::retrievePartialRefund(id: 7001);
```

---

## Ödeme Raporlama

### Tek Ödeme Sorgulama

```php
$report = Odero::retrievePayment(paymentId: 12345);

$report->id;
$report->orderId;
$report->paymentStatus;
$report->paymentCard;         // Kart detayları dizisi
$report->paymentRefunds;      // İadeler dizisi
$report->paymentTransactions; // İşlemler dizisi
```

### Ödeme Arama

```php
$results = Odero::searchPayments([
    'paymentStatus' => 'SUCCESS',
    'currency' => 'AZN',
    'minPrice' => 10.0,
    'maxPrice' => 500.0,
    'page' => 0,
    'size' => 20,
]);

$results->items;     // Ödemeler dizisi
$results->totalSize; // Toplam eşleşen ödeme sayısı
$results->size;      // Sayfa boyutu

foreach ($results->items as $payment) {
    echo "{$payment['orderId']}: {$payment['price']} AZN";
}
```

---

## Abonelikler

### Abonelik Sorgulama

```php
$sub = Odero::retrieveSubscription(8001);

$sub->id;              // 8001
$sub->price;           // "29.99"
$sub->periodType;      // "30" (gün)
$sub->status;          // 0 (Aktif)
$sub->nextPaymentDate; // "2026-02-15"
$sub->retryCount;      // 0
```

### Abonelik Arama

```php
$results = Odero::searchSubscriptions([
    'page' => 0,
    'size' => 10,
]);
```

### Abonelik Durumunu Güncelle

```php
use Aftandilmmd\OderoPayment\Enums\SubscriptionStatus;

// Deaktif et
Odero::updateSubscriptionStatus(8001, SubscriptionStatus::Passive->value);

// Yeniden aktif et
Odero::updateSubscriptionStatus(8001, SubscriptionStatus::Active->value);
```

### Abonelik Planı DTO

```php
use Aftandilmmd\OderoPayment\DTOs\SubscriptionPlan;

$plan = new SubscriptionPlan(
    price: 29.99,
    periodType: 30,       // 7 = haftalık, 30 = aylık, 360 = yıllık
    nochargeDayCount: 7,  // Ücretsiz deneme günleri
    description: 'Aylık Plan',
);

// Abonelik oluştururken $plan->toArray() kullanın
```

---

## Linkle Öde

Opsiyonel QR kodlu paylaşılabilir ödeme linkleri oluşturun.

### Oluştur

```php
$link = Odero::createPayByLink([
    'name' => 'Premium abonelik',
    'price' => 49.99,
    'currency' => 'AZN',
    'stock' => 100,
    'enabledInstallments' => '1,2,3,6',
    'expireDate' => '2026-12-31T23:59:59',
]);

$link->id;        // 9001
$link->status;    // "ACTIVE"
$link->token;     // "pbl-token-abc"
$link->url;       // Ödeme URL'i
$link->qrCodeUrl; // QR kod resim URL'i
$link->soldCount; // 0
```

### Güncelle

```php
$link = Odero::updatePayByLink(9001, [
    'name' => 'Güncellenmiş ürün adı',
    'price' => 59.99,
    'stock' => 50,
]);
```

### Sorgula

```php
$link = Odero::retrievePayByLink(9001);
```

---

## Kart Saklama

### Kaydedilmiş Kartları Ara

```php
$cards = Odero::searchStoredCards([
    'cardUserKey' => 'card-user-key-abc',
]);

foreach ($cards->items as $card) {
    echo "{$card['cardAlias']}: {$card['binNumber']}****{$card['lastFourDigits']}";
    // "Visa Kartım: 450803****4509"
}
```

### Kaydedilmiş Kartı Sil

```php
Odero::deleteStoredCard([
    'cardUserKey' => 'card-user-key-abc',
    'cardToken' => 'card-token-xyz',
]);
```

---

## BIN Sorgulama ve Taksitler

### BIN Sorgulama

İlk 6 rakamdan kart ve banka bilgisi alın:

```php
$bin = Odero::lookupBin('450803');

$bin->binNumber;       // "450803"
$bin->cardType;        // "CREDIT_CARD"
$bin->cardAssociation; // "VISA"
$bin->cardBrand;       // "Bonus"
$bin->bankName;        // "Kapital Bank"
$bin->bankCode;        // 101
$bin->commercial;      // false
```

### Taksit Seçenekleri

```php
// Tüm bankalar
$installments = Odero::getInstallments(100.0, 'AZN');

// Belirli banka (BIN ile)
$installments = Odero::getInstallments(100.0, 'AZN', '450803');

$installments->binNumber;       // "450803"
$installments->bankName;        // "Kapital Bank"
$installments->installmentPrices; // Taksit seçenekleri dizisi

foreach ($installments->installmentPrices as $option) {
    $count = $option['installmentNumber'];
    $total = $option['totalPrice'];
    $monthly = $option['installmentPrice'];
    echo "{$count}x {$monthly} AZN (toplam: {$total} AZN)";
}
// "1x 100.0 AZN (toplam: 100.0 AZN)"
// "3x 34.5 AZN (toplam: 103.5 AZN)"
```

---

## Alıcılar

Kaydedilmiş müşteri verileri için alıcı kayıtlarını yönetin.

### Oluştur

```php
$buyer = Odero::createBuyer([
    'name' => 'John',
    'surname' => 'Doe',
    'email' => 'john@example.com',
    'gsmNumber' => '+994501234567',
    'identityNumber' => 'ABC123',
    'registrationAddress' => 'Bakü, Azerbaycan',
    'city' => 'Bakü',
    'country' => 'Azerbaycan',
]);

$buyer->id;     // 2001
$buyer->status; // "ACTIVE"
```

### Güncelle

```php
$buyer = Odero::updateBuyer(2001, [
    'name' => 'Jane',
    'email' => 'jane@example.com',
]);
```

### Sorgula

```php
$buyer = Odero::retrieveBuyer(2001);
```

---

## Ödeme İşlemleri

Ödeme işlemlerini onaylayın veya reddedin.

### Onayla

```php
Odero::approveTransactions([99, 100, 101]);

// İşlemsel mod: ya hep ya hiç
Odero::approveTransactions([99, 100], isTransactional: true);
```

### Reddet

```php
Odero::disapproveTransactions([99, 100]);
```

---

## Hata Yönetimi

Tüm API hataları tipli istisna fırlatır:

```php
use Aftandilmmd\OderoPayment\Exceptions\OderoException;
use Aftandilmmd\OderoPayment\Exceptions\OderoAuthenticationException;

try {
    $payment = Odero::createPayment([...]);
} catch (OderoAuthenticationException $e) {
    // 401 - Geçersiz API kimlik bilgileri
    // $e->getMessage()  => "OderoPay authentication failed."
    // $e->getCode()     => 401
} catch (OderoException $e) {
    // 4xx/5xx - API hatası
    // $e->getMessage()  => "Invalid card number"
    // $e->getCode()     => 400
    // $e->errors        => ['errorCode' => '10051', 'errorDescription' => '...', 'errorGroup' => 'VALIDATION']
}
```

### Yanıt Yardımcı Metodları

Tüm yanıt DTO'ları `OderoResponse`'u genişletir ve içerir:

```php
$response->isSuccessful(); // Hata yoksa true
$response->hasErrors();    // Hata varsa true
$response->rawData;        // Tam ham API yanıt dizisi
$response->errors;         // Hatalar dizisi (varsa)
```

---

## Enum'lar

Paket tüm API sabitleri için tipli enum'lar sağlar:

```php
use Aftandilmmd\OderoPayment\Enums\Currency;
use Aftandilmmd\OderoPayment\Enums\PaymentStatus;
use Aftandilmmd\OderoPayment\Enums\SubscriptionStatus;

// Değerler
Currency::Azn->value;              // "AZN"
PaymentStatus::Success->value;     // "SUCCESS"
SubscriptionStatus::Active->value; // 0

// Etiketler
Currency::Azn->label();            // "Azerbaycan Manatı"
PaymentStatus::Success->label();   // "Başarılı"

// Seçim seçenekleri (değer => etiket)
Currency::options();
// ["AZN" => "Azerbaycan Manatı", "TRY" => "Türk Lirası", ...]
```

Mevcut enum'lar: `Currency`, `PaymentGroup`, `PaymentPhase`, `PaymentStatus`, `CardType`, `CardAssociation`, `RefundType`, `RefundDestinationType`, `SubscriptionStatus`, `TransactionStatus`.

---

## Mimari

Bu paket, [odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php) üzerine kurulu ince bir wrapper'dır. Yalnızca şunları içerir:

- **`OderoServiceProvider`** -- `OderoFactory::create()` kullanarak `OderoServiceInterface`'i singleton olarak bağlar, yapılandırmayı birleştirir ve Laravel'in Log kanalını PSR-3 logger olarak köprüler.
- **`Odero` Facade** -- Statik metod çağrıları için `OderoServiceInterface`'e proxy yapar.
- **`config/odero.php`** -- Env değişken destekli Laravel yapılandırma dosyası.

Tüm DTO, Enum, Exception, Contract, Service ve iş mantığı çekirdek PHP paketinden gelir.

---

## Test

```bash
php artisan test --testsuite=Odero
```

22 test, 76 doğrulama. `fakeOdero()` test yardımcısı ile JSON fixture'lar üzerinden Guzzle `MockHandler` kullanır.

## İlgili Paketler

- **[odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php)** -- Framework-bağımsız çekirdek paket. Tüm DTO, Enum, Exception, Service ve API mantığını içerir. Laravel dışındaki PHP uygulamalarında veya HTTP istemcisi ve logger üzerinde tam kontrol istediğinizde doğrudan kullanın.

## Lisans

MIT
