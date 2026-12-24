<?php
declare(strict_types=1);
namespace AirFly\Services;
use PDO;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;
use RuntimeException;
final class StripePaymentService {
    public function __construct(private PDO $db) {
        $key=getenv('STRIPE_SECRET_KEY') ?: '';
        if (!str_starts_with($key,'sk_test_') && !str_starts_with($key,'sk_live_')) throw new RuntimeException('Stripe n’est pas configuré.');
        Stripe::setApiKey($key);
    }
    public function createCheckout(array $hold,string $baseUrl,string $email): string {
        $bookingId=(int)$hold['booking_id'];
        $currency=strtolower(getenv('STRIPE_CURRENCY') ?: 'mad');
        if (!filter_var($baseUrl,FILTER_VALIDATE_URL) || !in_array(parse_url($baseUrl,PHP_URL_SCHEME),['https','http'],true)) throw new RuntimeException('APP_URL doit être une URL absolue.');
        if (parse_url($baseUrl,PHP_URL_SCHEME)==='http' && !in_array(parse_url($baseUrl,PHP_URL_HOST),['localhost','127.0.0.1'],true)) throw new RuntimeException('HTTPS obligatoire hors localhost.');
        if (!preg_match('/^[a-z]{3}$/',$currency)) throw new RuntimeException('Devise Stripe invalide.');
        $session=CheckoutSession::create([
            'mode'=>'payment','currency'=>$currency,
            'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>$currency,'unit_amount'=>(int)$hold['amount_minor'],'product_data'=>['name'=>'Billet AirFly '.$hold['reference'],'description'=>$hold['flight']['origin'].' → '.$hold['flight']['destination']]]]],
            'customer_email'=>$email,'client_reference_id'=>(string)$bookingId,
            'metadata'=>['booking_id'=>(string)$bookingId,'payment_id'=>(string)$hold['payment_id'],'booking_reference'=>$hold['reference']],
            'payment_intent_data'=>['metadata'=>['booking_id'=>(string)$bookingId,'booking_reference'=>$hold['reference']]],
            'success_url'=>$baseUrl.'/payment-success.php?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'=>$baseUrl.'/payment-cancel.php?booking_id='.$bookingId,
            'expires_at'=>time()+2100,
        ],['idempotency_key'=>'airfly-checkout-booking-'.$bookingId]);
        $stmt=$this->db->prepare("UPDATE payments SET status='pending',stripe_session_id=?,checkout_url=?,idempotency_key=? WHERE id=?");
        $stmt->execute([$session->id,$session->url,'airfly-checkout-booking-'.$bookingId,$hold['payment_id']]);
        return $session->url;
    }
}
