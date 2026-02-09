<?php

namespace Aftandilmmd\OderoPaymentLaravel\Facades;

use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\CheckoutInitResponse initCheckout(array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PaymentResponse retrieveCheckout(string $token)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PaymentResponse createPayment(array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\ThreeDsInitResponse init3dsPayment(array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PaymentResponse complete3dsPayment(int $paymentId)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PaymentResponse postAuthPayment(int $paymentId, float $paidPrice)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\RefundResponse refund(int $paymentId, ?string $conversationId = null, ?string $destinationType = null)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\RefundResponse retrieveRefund(int $refundId)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PartialRefundResponse partialRefund(int $paymentTransactionId, ?float $refundPrice = null, ?string $conversationId = null, ?string $destinationType = null)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PartialRefundResponse retrievePartialRefund(int $id)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PaymentReportResponse retrievePayment(int $paymentId)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\SearchPaymentsResponse searchPayments(array $filters = [])
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\SubscriptionResponse retrieveSubscription(int $id)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\OderoResponse searchSubscriptions(array $filters = [])
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\OderoResponse updateSubscriptionStatus(int $id, int $status)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PayByLinkResponse createPayByLink(array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PayByLinkResponse updatePayByLink(int $id, array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\PayByLinkResponse retrievePayByLink(int $id)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\CardStorageResponse searchStoredCards(array $filters = [])
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\OderoResponse deleteStoredCard(array $params)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\InstallmentResponse getInstallments(float $price, string $currency, ?string $binNumber = null)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\BinResponse lookupBin(string $binNumber)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\BuyerResponse createBuyer(array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\BuyerResponse updateBuyer(int $id, array $data)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\BuyerResponse retrieveBuyer(int $id)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\OderoResponse approveTransactions(array $ids, bool $isTransactional = false)
 * @method static \Aftandilmmd\OderoPayment\DTOs\Response\OderoResponse disapproveTransactions(array $ids, bool $isTransactional = false)
 *
 * @see \Aftandilmmd\OderoPayment\Services\OderoService
 */
class Odero extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return OderoServiceInterface::class;
    }
}
