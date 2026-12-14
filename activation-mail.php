<?php
declare(strict_types=1);

final class ActivationMail {
    public static function configured(): bool {
        return filter_var(getenv('ACTIVATION_EMAIL_TO'), FILTER_VALIDATE_EMAIL)
            && filter_var(getenv('ACTIVATION_EMAIL_FROM'), FILTER_VALIDATE_EMAIL)
            && preg_match('/^[a-zA-Z0-9_-]+$/D', (string)getenv('RESEND_API_KEY'))
            && ini_get('allow_url_fopen') && in_array('https', stream_get_wrappers(), true);
    }

    public static function message(array $order): array {
        $id = (int)$order['id'];
        $method = $order['payment_method'] === 'paypal' ? 'PayPal' : 'Virement bancaire';
        $amount = number_format((float)$order['amount_dh'], 2, ',', ' ');
        $plan = $order['plan'] === 'sub_lifetime' ? 'À vie' : '1 an';
        $url = "https://dm.lumineasy.com/index.php?panel=1&tab=orders&order_id=$id";
        return [
            'from' => getenv('ACTIVATION_EMAIL_FROM'),
            'to' => [getenv('ACTIVATION_EMAIL_TO')],
            'subject' => "Dreamania #$id · Paiement à vérifier · $amount DH · $method",
            'text' => "Demande d’activation #$id — $plan\nMontant attendu : $amount DH\nMoyen déclaré : $method\n\n"
                . "Le paiement n’est pas confirmé. Vérifiez la réception des fonds et la référence dans votre compte PayPal ou bancaire avant de valider. Un justificatif seul ne suffit pas.\n\n"
                . "Consulter la commande dans le panneau administrateur :\n$url"
        ];
    }

    public static function notify(int $id): void {
        if (!self::configured()) return;
        try {
            $order = DB::getOrderById($id);
            if (!$order || $order['order_type'] !== 'client' || $order['status'] !== 'pending') return;
            if (self::send(self::message($order), "dreamania-request-$id")) return;
        } catch (Throwable $e) {
            // The order is already committed. Never retry the purchase.
        }
        error_log("Dreamania: activation email failed for order #$id");
    }

    public static function sendTest(): bool {
        if (!self::configured()) return false;
        return self::send([
            'from' => getenv('ACTIVATION_EMAIL_FROM'),
            'to' => [getenv('ACTIVATION_EMAIL_TO')],
            'subject' => '[TEST] Dreamania Player — Alertes d’activation',
            'text' => "Ceci est un test des notifications de Dreamania Player. Aucune commande n’a été créée et aucun compte n’a été activé.\n\nLors d’une vraie demande, vérifiez la réception des fonds avant de confirmer le paiement."
        ], 'dreamania-test-' . bin2hex(random_bytes(12)));
    }

    private static function send(array $message, string $key): bool {
        try {
            $context = stream_context_create(['http' => [
                'method' => 'POST', 'timeout' => 5, 'follow_location' => 0,
                'header' => [
                    'Content-Type: application/json',
                    'User-Agent: Dreamania/1.0',
                    'Authorization: Bearer ' . getenv('RESEND_API_KEY'),
                    "Idempotency-Key: $key"
                ],
                'content' => json_encode($message, JSON_THROW_ON_ERROR)
            ]]);
            $response = @file_get_contents('https://api.resend.com/emails', false, $context);
            return $response !== false && !empty(json_decode($response, true)['id']);
        } catch (Throwable $e) {
            // Never expose transport errors or credentials to the client.
        }
        return false;
    }
}
