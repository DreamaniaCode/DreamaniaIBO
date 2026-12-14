<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/activations.php';
require dirname(__DIR__) . '/activation-mail.php';

class MailStub {
    public $context;
    public static array $calls = [];
    private string $body = '{"id":"test"}';
    public function stream_open($url, $mode, $options, &$path) {
        self::$calls[] = stream_context_get_options($this->context)['http'];
        return count(self::$calls) === 1;
    }
    public function stream_read($size) {
        $body = $this->body;
        $this->body = '';
        return $body;
    }
    public function stream_eof() { return $this->body === ''; }
    public function stream_stat() { return []; }
}

if (in_array('https', stream_get_wrappers(), true) && !stream_wrapper_unregister('https')) exit(1);
if (!stream_wrapper_register('https', MailStub::class)) exit(1);
putenv('ACTIVATION_EMAIL_FROM=alerts@example.org');
putenv('ACTIVATION_EMAIL_TO=admin@example.org');
putenv('RESEND_API_KEY=');
$id = DB::createOrder(['payment_method'=>'paypal', 'transaction_ref'=>'private-data'] + $data);
ActivationMail::notify($id);
checkActivation(!MailStub::$calls, 'missing configuration');
putenv('RESEND_API_KEY=re_fake');
ActivationMail::notify($id);
$message = json_decode(MailStub::$calls[0]['content'], true);
checkActivation($message['to'] === ['admin@example.org'] && str_contains($message['subject'], 'PayPal')
    && str_contains($message['text'], "order_id=$id") && !str_contains($message['text'], 'private-data'), 'PayPal notification');
DB::rejectOrder($id);
ActivationMail::notify($id);
checkActivation(count(MailStub::$calls) === 1, 'skip closed order');
$id = DB::createOrder(['payment_method'=>'rib'] + $data);
ActivationMail::notify($id);
checkActivation(str_contains(MailStub::$calls[1]['content'], 'Virement bancaire')
    && DB::getOrderById($id)['status'] === 'pending', 'bank transfer stays pending on delivery failure');
MailStub::$calls = [];
$before = DB::activationFeed();
checkActivation(ActivationMail::sendTest() && DB::activationFeed() === $before
    && str_contains(MailStub::$calls[0]['content'], '[TEST]'), 'test email without order');
