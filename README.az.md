[English](README.md) | [Türkçe](README.tr.md) | **Azərbaycanca**

# Laravel üçün OderoPay

[OderoPay](https://developer.oderopay.com.tr/az) ödəniş şlüzü üçün Laravel wrapper. Azərbaycan (`odero.az`) və Türkiyə (`oderopay.com.tr`) regionlarını sandbox və canlı mühitlərdə dəstəkləyir.

Bu paket, [odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php) üzərində qurulmuş nazik bir wrapper-dır. Laravel-ə xas xüsusiyyətlər əlavə edir: ServiceProvider avtomatik kəşfetmə, `Odero` facade, env dəyişən dəstəkli `config/odero.php` və avtomatik Laravel Log kanal inteqrasiyası.

> **Laravel istifadə etmirsiniz?** [odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php) paketinə baxın -- PHP 8.2+ ilə işləyən framework-dən asılı olmayan əsas paket. Bütün DTO, Enum, Exception və API məntiqı oradadır.

## Tələblər

- PHP 8.2+
- Laravel 11 və ya 12

## Quraşdırma

```bash
composer require aftandilmmd/odero-payment-for-laravel
```

Service provider və facade avtomatik olaraq kəşf edilir.

Konfiqurasiya faylını dərc etmək üçün:

```bash
php artisan vendor:publish --tag=odero-config
```

## Konfiqurasiya

`.env` faylınıza aşağıdakıları əlavə edin:

```env
ODERO_API_KEY=api-açarınız
ODERO_SECRET_KEY=gizli-açarınız
ODERO_SANDBOX=true
ODERO_REGION=az
```

Opsional log yazma:

```env
ODERO_LOG_ENABLED=true
ODERO_LOG_CHANNEL=stack
```

`config/odero.php` içindəki bütün konfiqurasiya seçimləri:

| Açar | Açıqlama | Defolt |
|------|----------|--------|
| `api_key` | Tacir API açarı | `''` |
| `secret_key` | Tacir gizli açarı | `''` |
| `sandbox` | Sandbox mühitini istifadə et | `true` |
| `region` | Region: `az` və ya `tr` | `az` |
| `auth_version` | API auth versiyası | `V1` |
| `timeout` | HTTP vaxt aşımı (saniyə) | `30` |
| `retry.times` | Yenidən cəhd sayı | `3` |
| `retry.sleep` | Yenidən cəhd gecikməsi (ms) | `100` |
| `logging.enabled` | Sorğu/cavab log yazmağı aktivləşdir | `false` |
| `logging.channel` | Log kanalı | `stack` |

## İstifadə

`Odero` facade və ya `OderoServiceInterface`-i inject edin:

```php
use Aftandilmmd\OderoPaymentLaravel\Facades\Odero;
use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;

// Facade
Odero::initCheckout([...]);

// Asılılıq injeksiyası
public function __construct(private OderoServiceInterface $odero) {}
$this->odero->initCheckout([...]);
```

---

## Checkout Ödənişləri

Checkout sessiyası başladın və istifadəçini OderoPay-in barındırdığı ödəniş səhifəsinə yönləndirin.

```php
$response = Odero::initCheckout([
    'price' => 100.0,
    'paidPrice' => 100.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'conversationId' => 'sifariş-123',
    'callbackUrl' => 'https://example.com/payment/callback',
    'items' => [
        ['name' => 'Aylıq abunəlik', 'price' => 100.0],
    ],
]);

$response->token;          // "ckm-token-abc"
$response->pageUrl;        // "https://payment.odero.az/ckm-token-abc"
$response->tokenExpireDate; // "2026-03-01T12:00:00"

return redirect($response->pageUrl);
```

Callback sonrası ödəniş nəticəsini alın:

```php
$payment = Odero::retrieveCheckout($token);

$payment->id;             // 12345
$payment->paymentStatus;  // "SUCCESS"
$payment->price;          // 100.0
$payment->cardType;       // "CREDIT_CARD"
```

---

## Kart Ödənişləri (3DS-siz)

3D Secure olmadan birbaşa kartla ödəniş alın:

```php
$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'conversationId' => 'sifariş-456',
    'card' => [
        'cardHolderName' => 'John Doe',
        'cardNumber' => '4508034508034509',
        'expireYear' => '2030',
        'expireMonth' => '12',
        'cvc' => '000',
    ],
    'items' => [
        ['name' => 'Məhsul A', 'price' => 30.0],
        ['name' => 'Məhsul B', 'price' => 20.0],
    ],
]);

if ($payment->paymentStatus === 'SUCCESS') {
    // Ödəniş tamamlandı
    $payment->id;              // Ödəniş ID
    $payment->binNumber;       // "450803"
    $payment->lastFourDigits;  // "4509"
    $payment->cardAssociation; // "VISA"
}
```

### Card DTO İstifadəsi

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
    new PaymentItem(name: 'Məhsul A', price: 30.0),
    new PaymentItem(name: 'Məhsul B', price: 20.0, externalId: 'SKU-001'),
];

$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'card' => $card->toArray(),
    'items' => array_map(fn ($item) => $item->toArray(), $items),
]);
```

### Kartı Saxlama

Kartı gələcək ödənişlər üçün saxlamaq üçün, kart məlumatlarında `storeCardAfterSuccessPayment`-ı `true` olaraq təyin edin. Cavabda sonrakı ödənişlər üçün `cardUserKey` və `cardToken` qayıdacaq:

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
    'items' => [['name' => 'Məhsul', 'price' => 50.0]],
]);

// Gələcək ödənişlər üçün bunları saxlayın
$cardUserKey = $payment->cardUserKey;
$cardToken = $payment->cardToken;
```

### Saxlanmış Kartla Ödəniş

```php
$payment = Odero::createPayment([
    'price' => 50.0,
    'paidPrice' => 50.0,
    'currency' => 'AZN',
    'card' => [
        'cardUserKey' => $savedCardUserKey,
        'cardToken' => $savedCardToken,
    ],
    'items' => [['name' => 'Məhsul', 'price' => 50.0]],
]);
```

---

## 3D Secure Ödənişlər

### Addım 1: Başlat

```php
$response = Odero::init3dsPayment([
    'price' => 100.0,
    'paidPrice' => 100.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'conversationId' => 'sifariş-789',
    'callbackUrl' => 'https://example.com/payment/3ds-callback',
    'card' => [
        'cardHolderName' => 'John Doe',
        'cardNumber' => '4508034508034509',
        'expireYear' => '2030',
        'expireMonth' => '12',
        'cvc' => '000',
    ],
    'items' => [['name' => 'Məhsul', 'price' => 100.0]],
]);

// 3DS formanı brauzerdə göstərin
return response($response->decodedHtml());
```

### Addım 2: Tamamla (callback işləyicisində)

```php
$payment = Odero::complete3dsPayment($paymentId);

if ($payment->paymentStatus === 'SUCCESS') {
    // 3DS ödəniş tamamlandı
}
```

---

## Ön İcazələndirmə

Ön icazələndirilmiş ödəniş yaradın (vəsaitləri saxlayın) və sonra tahsil edin:

```php
// PRE_AUTH fazası ilə ödəniş yarat
$payment = Odero::createPayment([
    'price' => 200.0,
    'paidPrice' => 200.0,
    'currency' => 'AZN',
    'paymentGroup' => 'PRODUCT',
    'paymentPhase' => 'PRE_AUTH',
    'card' => [...],
    'items' => [['name' => 'Otel rezervasiyası', 'price' => 200.0]],
]);

// Sonra vəsaitləri tahsil edin (tam və ya qismən məbləğ)
$captured = Odero::postAuthPayment($payment->id, 200.0);
```

---

## Geri Ödəmələr

### Tam Geri Ödəmə

```php
$refund = Odero::refund(paymentId: 12345);

$refund->id;                    // Geri ödəmə ID
$refund->status;                // "SUCCESS"
$refund->refundPrice;           // 100.0
$refund->refundType;            // "REFUND"
$refund->refundDestinationType; // "CARD"
```

Opsional parametrlərlə:

```php
$refund = Odero::refund(
    paymentId: 12345,
    conversationId: 'geri-odeme-001',
    destinationType: 'CARD',  // və ya 'WALLET'
);
```

### Qismən Geri Ödəmə

Ödəniş daxilindəki müəyyən bir əməliyyatın geri ödəməsini edin:

```php
$refund = Odero::partialRefund(
    paymentTransactionId: 99,
    refundPrice: 30.0,
    conversationId: 'qismen-geri-odeme-001',
);

$refund->id;                   // Qismən geri ödəmə ID
$refund->refundPrice;          // 30.0
$refund->isAfterSettlement;    // false
$refund->paymentTransactionId; // 99
```

### Geri Ödəmə Statusunu Sorğula

```php
$refund = Odero::retrieveRefund(refundId: 5001);
$partialRefund = Odero::retrievePartialRefund(id: 7001);
```

---

## Ödəniş Hesabatı

### Tək Ödəniş Sorğusu

```php
$report = Odero::retrievePayment(paymentId: 12345);

$report->id;
$report->orderId;
$report->paymentStatus;
$report->paymentCard;         // Kart detalları massivi
$report->paymentRefunds;      // Geri ödəmələr massivi
$report->paymentTransactions; // Əməliyyatlar massivi
```

### Ödəniş Axtarışı

```php
$results = Odero::searchPayments([
    'paymentStatus' => 'SUCCESS',
    'currency' => 'AZN',
    'minPrice' => 10.0,
    'maxPrice' => 500.0,
    'page' => 0,
    'size' => 20,
]);

$results->items;     // Ödənişlər massivi
$results->totalSize; // Ümumi uyğun gələn ödəniş sayı
$results->size;      // Səhifə ölçüsü

foreach ($results->items as $payment) {
    echo "{$payment['orderId']}: {$payment['price']} AZN";
}
```

---

## Abunəliklər

### Abunəlik Sorğusu

```php
$sub = Odero::retrieveSubscription(8001);

$sub->id;              // 8001
$sub->price;           // "29.99"
$sub->periodType;      // "30" (gün)
$sub->status;          // 0 (Aktiv)
$sub->nextPaymentDate; // "2026-02-15"
$sub->retryCount;      // 0
```

### Abunəlik Axtarışı

```php
$results = Odero::searchSubscriptions([
    'page' => 0,
    'size' => 10,
]);
```

### Abunəlik Statusunu Yenilə

```php
use Aftandilmmd\OderoPayment\Enums\SubscriptionStatus;

// Deaktiv et
Odero::updateSubscriptionStatus(8001, SubscriptionStatus::Passive->value);

// Yenidən aktiv et
Odero::updateSubscriptionStatus(8001, SubscriptionStatus::Active->value);
```

### Abunəlik Planı DTO

```php
use Aftandilmmd\OderoPayment\DTOs\SubscriptionPlan;

$plan = new SubscriptionPlan(
    price: 29.99,
    periodType: 30,       // 7 = həftəlik, 30 = aylıq, 360 = illik
    nochargeDayCount: 7,  // Pulsuz sınaq günləri
    description: 'Aylıq Plan',
);

// Abunəlik yaradarkən $plan->toArray() istifadə edin
```

---

## Linklə Ödə

Opsional QR kodlu paylaşıla bilən ödəniş linkləri yaradın.

### Yarat

```php
$link = Odero::createPayByLink([
    'name' => 'Premium abunəlik',
    'price' => 49.99,
    'currency' => 'AZN',
    'stock' => 100,
    'enabledInstallments' => '1,2,3,6',
    'expireDate' => '2026-12-31T23:59:59',
]);

$link->id;        // 9001
$link->status;    // "ACTIVE"
$link->token;     // "pbl-token-abc"
$link->url;       // Ödəniş URL-i
$link->qrCodeUrl; // QR kod şəkil URL-i
$link->soldCount; // 0
```

### Yenilə

```php
$link = Odero::updatePayByLink(9001, [
    'name' => 'Yenilənmiş məhsul adı',
    'price' => 59.99,
    'stock' => 50,
]);
```

### Sorğula

```php
$link = Odero::retrievePayByLink(9001);
```

---

## Kart Saxlama

### Saxlanmış Kartları Axtar

```php
$cards = Odero::searchStoredCards([
    'cardUserKey' => 'card-user-key-abc',
]);

foreach ($cards->items as $card) {
    echo "{$card['cardAlias']}: {$card['binNumber']}****{$card['lastFourDigits']}";
    // "Visa Kartım: 450803****4509"
}
```

### Saxlanmış Kartı Sil

```php
Odero::deleteStoredCard([
    'cardUserKey' => 'card-user-key-abc',
    'cardToken' => 'card-token-xyz',
]);
```

---

## BIN Sorğulama və Taksitlər

### BIN Sorğulama

İlk 6 rəqəmdən kart və bank məlumatı alın:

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

### Taksit Seçimləri

```php
// Bütün banklar
$installments = Odero::getInstallments(100.0, 'AZN');

// Müəyyən bank (BIN ilə)
$installments = Odero::getInstallments(100.0, 'AZN', '450803');

$installments->binNumber;       // "450803"
$installments->bankName;        // "Kapital Bank"
$installments->installmentPrices; // Taksit seçimləri massivi

foreach ($installments->installmentPrices as $option) {
    $count = $option['installmentNumber'];
    $total = $option['totalPrice'];
    $monthly = $option['installmentPrice'];
    echo "{$count}x {$monthly} AZN (cəmi: {$total} AZN)";
}
// "1x 100.0 AZN (cəmi: 100.0 AZN)"
// "3x 34.5 AZN (cəmi: 103.5 AZN)"
```

---

## Alıcılar

Saxlanmış müştəri məlumatları üçün alıcı qeydlərini idarə edin.

### Yarat

```php
$buyer = Odero::createBuyer([
    'name' => 'John',
    'surname' => 'Doe',
    'email' => 'john@example.com',
    'gsmNumber' => '+994501234567',
    'identityNumber' => 'ABC123',
    'registrationAddress' => 'Bakı, Azərbaycan',
    'city' => 'Bakı',
    'country' => 'Azərbaycan',
]);

$buyer->id;     // 2001
$buyer->status; // "ACTIVE"
```

### Yenilə

```php
$buyer = Odero::updateBuyer(2001, [
    'name' => 'Jane',
    'email' => 'jane@example.com',
]);
```

### Sorğula

```php
$buyer = Odero::retrieveBuyer(2001);
```

---

## Ödəniş Əməliyyatları

Ödəniş əməliyyatlarını təsdiqləyin və ya rədd edin.

### Təsdiq Et

```php
Odero::approveTransactions([99, 100, 101]);

// Əməliyyat rejimi: ya hamısı ya heç biri
Odero::approveTransactions([99, 100], isTransactional: true);
```

### Rədd Et

```php
Odero::disapproveTransactions([99, 100]);
```

---

## Xəta İdarəetməsi

Bütün API xətaları tipli istisna atır:

```php
use Aftandilmmd\OderoPayment\Exceptions\OderoException;
use Aftandilmmd\OderoPayment\Exceptions\OderoAuthenticationException;

try {
    $payment = Odero::createPayment([...]);
} catch (OderoAuthenticationException $e) {
    // 401 - Yanlış API kimlik məlumatları
    // $e->getMessage()  => "OderoPay authentication failed."
    // $e->getCode()     => 401
} catch (OderoException $e) {
    // 4xx/5xx - API xətası
    // $e->getMessage()  => "Invalid card number"
    // $e->getCode()     => 400
    // $e->errors        => ['errorCode' => '10051', 'errorDescription' => '...', 'errorGroup' => 'VALIDATION']
}
```

### Cavab Köməkçi Metodları

Bütün cavab DTO-ları `OderoResponse`-u genişləndirir və daxildir:

```php
$response->isSuccessful(); // Xəta yoxdursa true
$response->hasErrors();    // Xəta varsa true
$response->rawData;        // Tam xam API cavab massivi
$response->errors;         // Xətalar massivi (varsa)
```

---

## Enum-lar

Paket bütün API sabitləri üçün tipli enum-lar təmin edir:

```php
use Aftandilmmd\OderoPayment\Enums\Currency;
use Aftandilmmd\OderoPayment\Enums\PaymentStatus;
use Aftandilmmd\OderoPayment\Enums\SubscriptionStatus;

// Dəyərlər
Currency::Azn->value;              // "AZN"
PaymentStatus::Success->value;     // "SUCCESS"
SubscriptionStatus::Active->value; // 0

// Etiketlər
Currency::Azn->label();            // "Azərbaycan Manatı"
PaymentStatus::Success->label();   // "Uğurlu"

// Seçim variantları (dəyər => etiket)
Currency::options();
// ["AZN" => "Azərbaycan Manatı", "TRY" => "Türk Lirəsi", ...]
```

Mövcud enum-lar: `Currency`, `PaymentGroup`, `PaymentPhase`, `PaymentStatus`, `CardType`, `CardAssociation`, `RefundType`, `RefundDestinationType`, `SubscriptionStatus`, `TransactionStatus`.

---

## Memarlıq

Bu paket, [odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php) üzərində qurulmuş nazik bir wrapper-dır. Yalnız bunları ehtiva edir:

- **`OderoServiceProvider`** -- `OderoFactory::create()` istifadə edərək `OderoServiceInterface`-i singleton olaraq bağlayır, konfiqurasiyanı birləşdirir və Laravel-in Log kanalını PSR-3 logger olaraq körpüləyir.
- **`Odero` Facade** -- Statik metod çağırışları üçün `OderoServiceInterface`-ə proxy edir.
- **`config/odero.php`** -- Env dəyişən dəstəkli Laravel konfiqurasiya faylı.

Bütün DTO, Enum, Exception, Contract, Service və iş məntiqi əsas PHP paketindən gəlir.

---

## Test

```bash
php artisan test --testsuite=Odero
```

22 test, 76 doğrulama. `fakeOdero()` test köməkçisi ilə JSON fixture-lar üzərindən Guzzle `MockHandler` istifadə edir.

## Əlaqəli Paketlər

- **[odero-payment-for-php](https://github.com/aftandilmmd/odero-payment-for-php)** -- Framework-dən asılı olmayan əsas paket. Bütün DTO, Enum, Exception, Service və API məntiqini ehtiva edir. Laravel xaricindəki PHP tətbiqlərində və ya HTTP klienti və logger üzərində tam nəzarət istədikdə birbaşa istifadə edin.

## Lisenziya

MIT
