<?php
declare(strict_types=1);

function clientOrderFields(array $input, bool $english = true): array
{
    $read = static fn(string $key) => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    $name = $read('customer_name');
    $phone = $read('customer_phone');
    $ref = $read('transaction_ref');
    $plan = $read('plan');
    $method = $read('payment_method');
    if (!in_array($plan, ['sub_1y', 'sub_lifetime'], true) || !in_array($method, ['rib', 'paypal'], true)) {
        throw new InvalidArgumentException($english ? 'Choose a plan and payment method.' : 'Choisissez une formule et un moyen de paiement.');
    }
    if (strlen($name) > 255 || !preg_match("/^\\p{L}[\\p{L}\\p{M}’'.-]*(?: +\\p{L}[\\p{L}\\p{M}’'.-]*)+$/uD", $name)) {
        throw new InvalidArgumentException($english ? 'Enter your first and last name.' : 'Saisissez votre prénom et votre nom de famille.');
    }
    $number = str_replace([' ', '-', '(', ')', '.'], '', $phone);
    if (strlen($phone) > 50 || !preg_match('/^\+?[0-9]{8,15}$/D', $number) || !preg_match('/[1-9]/', $number)) {
        throw new InvalidArgumentException($english ? 'Enter a valid WhatsApp number with 8 to 15 digits.' : 'Saisissez un numéro WhatsApp valide de 8 à 15 chiffres.');
    }
    if (strlen($ref) > 255 || !preg_match('/^[\p{L}\p{N} ._\/#:-]+$/uD', $ref)
        || preg_match_all('/[\p{L}\p{N}]/u', $ref) < 3) {
        throw new InvalidArgumentException($english ? 'Enter the transaction reference on your receipt (at least 3 letters or digits).' : 'Indiquez la référence figurant sur votre reçu de paiement (au moins 3 lettres ou chiffres).');
    }
    return ['customer_name' => $name, 'customer_phone' => $number, 'transaction_ref' => $ref,
        'plan' => $plan, 'payment_method' => $method];
}

function saveClientProof(?array $file, bool $english = true): ?string
{
    if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
    $tmp = $file['tmp_name'] ?? '';
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
        || filesize($tmp) > 10 * 1024 * 1024) {
        throw new InvalidArgumentException($english ? 'Upload failed. Choose a receipt of up to 10 MB.' : 'Échec du transfert. Sélectionnez un justificatif de 10 Mo maximum.');
    }
    $ext = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp', 'application/pdf'=>'pdf']
        [(new finfo(FILEINFO_MIME_TYPE))->file($tmp)] ?? null;
    if (!$ext || ($ext !== 'pdf' && !@getimagesize($tmp))) {
        throw new InvalidArgumentException($english ? 'Invalid receipt. Choose a JPG, PNG, WebP or PDF.' : 'Justificatif invalide. Choisissez un JPG, PNG, WebP ou PDF.');
    }
    $dir = __DIR__ . '/data/proofs';
    $path = 'data/proofs/proof_client_' . bin2hex(random_bytes(20)) . '.' . $ext;
    if ((!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir))
        || !move_uploaded_file($tmp, __DIR__ . '/' . $path)) {
        throw new InvalidArgumentException($english ? 'Unable to save your receipt. Please try again.' : 'Le justificatif n’a pas pu être enregistré. Réessayez.');
    }
    return $path;
}
