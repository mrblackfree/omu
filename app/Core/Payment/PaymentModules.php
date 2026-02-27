<?php
/**
 * Payment Gateway Interface
 * 이를 구현하여 토스페이먼츠 외 다른 PG사도 쉽게 추가 가능
 */
interface PaymentGateway {
    public function requestPayment($orderData);
    public function confirmPayment($paymentKey, $orderId, $amount);
    public function cancelPayment($paymentKey, $reason);
}

/**
 * Toss Payments Implementation
 */
class TossPayment implements PaymentGateway {
    private $clientKey;
    private $secretKey;

    public function __construct() {
        $this->clientKey = getenv('TOSS_CLIENT_KEY');
        $this->secretKey = getenv('TOSS_SECRET_KEY');
    }

    public function requestPayment($orderData) {
        // 토스 프론트엔드 SDK 실행을 위한 데이터 반환
        return [
            'amount' => $orderData['amount'],
            'orderId' => $orderData['orderId'],
            'orderName' => $orderData['orderName'],
            'successUrl' => getenv('SITE_URL') . '/api/payment/success',
            'failUrl' => getenv('SITE_URL') . '/api/payment/fail',
        ];
    }

    public function confirmPayment($paymentKey, $orderId, $amount) {
        $url = 'https://api.tosspayments.com/v1/payments/confirm';
        $data = [
            'paymentKey' => $paymentKey,
            'orderId' => $orderId,
            'amount' => $amount,
        ];

        // Curl request to Toss API...
        // 실제 구현 시 curl 로직 추가
        return true; 
    }

    public function cancelPayment($paymentKey, $reason) {
        // Implementation
        return true;
    }
}
