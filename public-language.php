<?php
declare(strict_types=1);

function publicLanguage(mixed $value): string
{
    return in_array($value, ['ar', 'fr'], true) ? $value : 'en';
}

function publicTranslator(string $language): Closure
{
    return static fn(string $fr, string $en, string $ar): string => match ($language) {
        'ar' => $ar,
        'fr' => $fr,
        default => $en,
    };
}

function languageLinks(string $language, bool $device = false, int $receipt = 0): void
{
    $label = publicTranslator($language)('Langue', 'Language', 'اللغة');
    ?>
    <div class="language-links" role="group" aria-label="<?= $label ?>" dir="ltr">
    <?php foreach (['en'=>'EN', 'fr'=>'FR', 'ar'=>'العربية'] as $code=>$name):
        $href = $device ? 'device.php?lang='.$code : ($code === 'en' ? '/' : '/?lang='.$code);
        if ($device && $receipt > 0) $href .= '&receipt='.$receipt.'#receipt';
    ?>
        <a lang="<?= $code ?>" hreflang="<?= $code ?>" href="<?= htmlspecialchars($href) ?>"
           <?= $code === $language ? 'aria-current="page"' : '' ?>><?= $name ?></a>
    <?php endforeach; ?>
    </div>
    <?php
}
