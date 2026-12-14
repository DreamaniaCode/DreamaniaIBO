<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/client-order.php';
$valid = ['plan'=>'sub_1y', 'payment_method'=>'paypal', 'customer_name'=>'أمل كريم',
    'customer_phone'=>'+212 612-345-678', 'transaction_ref'=>'PAY-2026/7'];
if (clientOrderFields($valid)['customer_phone'] !== '+212612345678' || saveClientProof(null) !== null) {
    throw new RuntimeException('Invalid normalization or optional proof handling');
}
foreach (['customer_name'=>'Amal', 'customer_phone'=>'123', 'transaction_ref'=>'  ',
          'payment_method'=>'unknown', 'plan'=>'toggle_status'] as $field=>$value) {
    try {
        clientOrderFields([$field=>$value] + $valid);
        throw new RuntimeException("Accepted invalid $field");
    } catch (InvalidArgumentException $e) {}
}
try {
    saveClientProof(['error'=>UPLOAD_ERR_PARTIAL]);
    throw new RuntimeException('Ignored a partial file upload');
} catch (InvalidArgumentException $e) {}
echo "OK client order validation\n";
