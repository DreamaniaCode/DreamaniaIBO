<?php
declare(strict_types=1);
require_once __DIR__ . '/public-language.php';

function clientOrderFields(array $input, string $lang = 'en'): array
{
    $t = publicTranslator($lang);
    $read = static fn(string $key) => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    $name = $read('customer_name');
    $phone = strtr($read('customer_phone'), [
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
    ]);
    $ref = $read('transaction_ref');
    $plan = $read('plan');
    $method = $read('payment_method');
    if (!in_array($plan, ['sub_1y', 'sub_lifetime'], true) || !in_array($method, ['rib', 'paypal'], true)) {
        throw new InvalidArgumentException($t('Choisissez une formule et un moyen de paiement.', 'Choose a plan and payment method.', 'اختر الباقة وطريقة الدفع.'));
    }
    if (strlen($name) > 255 || !preg_match("/^\\p{L}[\\p{L}\\p{M}’'.-]*(?: +\\p{L}[\\p{L}\\p{M}’'.-]*)+$/uD", $name)) {
        throw new InvalidArgumentException($t('Saisissez votre prénom et votre nom de famille.', 'Enter your first and last name.', 'أدخل اسمك الشخصي والعائلي.'));
    }
    $number = str_replace([' ', '-', '(', ')', '.'], '', $phone);
    if (strlen($phone) > 50 || !preg_match('/^\+?[0-9]{8,15}$/D', $number) || !preg_match('/[1-9]/', $number)) {
        throw new InvalidArgumentException($t('Saisissez un numéro WhatsApp valide de 8 à 15 chiffres.', 'Enter a valid WhatsApp number with 8 to 15 digits.', 'أدخل رقم واتساب صالحًا من 8 إلى 15 رقمًا.'));
    }
    if (strlen($ref) > 255 || !preg_match('/^[\p{L}\p{N} ._\/#:-]+$/uD', $ref)
        || preg_match_all('/[\p{L}\p{N}]/u', $ref) < 3) {
        throw new InvalidArgumentException($t('Indiquez la référence figurant sur votre reçu de paiement (au moins 3 lettres ou chiffres).', 'Enter the transaction reference on your receipt (at least 3 letters or digits).', 'أدخل مرجع الدفع كما يظهر على الإيصال (ثلاثة أحرف أو أرقام على الأقل).'));
    }
    return ['customer_name' => $name, 'customer_phone' => $number, 'transaction_ref' => $ref,
        'plan' => $plan, 'payment_method' => $method];
}

function saveClientProof(?array $file, string $lang = 'en'): ?string
{
    $t = publicTranslator($lang);
    if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
    $tmp = $file['tmp_name'] ?? '';
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
        || filesize($tmp) > 10 * 1024 * 1024) {
        throw new InvalidArgumentException($t('Échec du transfert. Sélectionnez un justificatif de 10 Mo maximum.', 'Upload failed. Choose a receipt of up to 10 MB.', 'فشل الرفع. اختر إيصالًا بحجم لا يتجاوز 10 ميغابايت.'));
    }
    $ext = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp', 'application/pdf'=>'pdf']
        [(new finfo(FILEINFO_MIME_TYPE))->file($tmp)] ?? null;
    if (!$ext || ($ext !== 'pdf' && !@getimagesize($tmp))) {
        throw new InvalidArgumentException($t('Justificatif invalide. Choisissez un JPG, PNG, WebP ou PDF.', 'Invalid receipt. Choose a JPG, PNG, WebP or PDF.', 'اختر إيصالًا بصيغة JPG أو PNG أو WebP أو PDF.'));
    }
    $dir = __DIR__ . '/data/proofs';
    $path = 'data/proofs/proof_client_' . bin2hex(random_bytes(20)) . '.' . $ext;
    if ((!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir))
        || !move_uploaded_file($tmp, __DIR__ . '/' . $path)) {
        throw new InvalidArgumentException($t('Le justificatif n’a pas pu être enregistré. Réessayez.', 'Unable to save your receipt. Please try again.', 'تعذّر حفظ الإيصال. حاول مجددًا.'));
    }
    return $path;
}
