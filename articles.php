<?php
declare(strict_types=1);
require_once __DIR__.'/db.php';

function articleDefaults(): array {
    static $library;
    if ($library !== null) return $library;
    return $library = (require __DIR__.'/guides-expanded.php') + (require __DIR__.'/guide-library.php') + [
        'installer-windows'=>[
            'topic'=>'install','lang'=>'fr',
            'title'=>'Installer Dreamania Player sur Windows',
            'summary'=>'De l’installation sur PC à votre première chaîne, sans code d’activation.',
            'body'=>'Depuis l’accueil, choisissez Télécharger pour Windows. Le fichier EXE est prévu pour Windows 10 et 11 en 64 bits. La version 1.3.4 est gratuite et son installateur ne porte pas de signature numérique.

Ouvrez le fichier puis choisissez Installer et Ouvrir Dreamania. Si le lecteur demande WebView2, installez le composant Microsoft Edge WebView2 Runtime depuis le site de Microsoft.

Ouvrez Mes playlists et ajoutez une liste M3U ou un compte Xtream. Les chaînes sont fournies par votre opérateur. Dreamania Player ne propose aucun abonnement aux chaînes.

Choisissez une catégorie ou recherchez une chaîne par son nom. Cliquez sur son logo pour démarrer la lecture dans la fenêtre principale.'],
        'enregistrement-et-capture'=>[
            'topic'=>'record','lang'=>'fr',
            'title'=>'Enregistrer une émission ou capturer une image sur PC',
            'summary'=>'Les raccourcis du lecteur Windows et le dossier où retrouver vos fichiers.',
            'body'=>'Lancez une chaîne et attendez que la vidéo apparaisse. Pour les programmes que vous êtes autorisé à enregistrer, cliquez sur Enregistrer ou utilisez Ctrl + R dans le lecteur. Le compteur REC indique la durée en cours.

Cliquez sur Arrêter pour terminer. Le lecteur peut recharger brièvement le flux. Changer de chaîne termine également l’enregistrement.

Pour garder une image, utilisez Capture ou Ctrl + S. Cliquez sur Dossier pour retrouver les images PNG et les vidéos TS dans Vidéos › Dreamania Player.'],
        'playlist-sur-tv'=>[
            'topic'=>'pair','lang'=>'fr',
            'title'=>'Associer une playlist à votre télévision',
            'summary'=>'Utilisez votre téléphone pour saisir une adresse M3U ou un compte Xtream.',
            'body'=>'Ouvrez Dreamania Player sur votre téléviseur. Repérez l’adresse MAC et la clé de l’appareil.

Sur votre téléphone, ouvrez dm.lumineasy.com et choisissez Mon appareil. Saisissez les deux valeurs affichées sur le téléviseur. Gardez ces informations confidentielles.

Choisissez M3U pour une adresse de liste ou Xtream pour un serveur avec identifiant et mot de passe. Donnez un nom à la liste, enregistrez puis choisissez Actualiser sur le téléviseur.']
    ];
}

function articleLocale(string $slug): string {
    return articleDefaults()[$slug]['lang'] ?? (preg_match('/^(ar|en)-/',$slug,$m) ? $m[1] : 'fr');
}

function articleIndex(string $lang): string {
    return '/blog'.($lang==='fr' ? '' : '?lang='.$lang);
}

function articleList(bool $admin=false, int $limit=0, ?string $lang=null): array {
    $rows = [];
    $defaults = articleDefaults();
    $sql = 'SELECT slug,title,summary,published,updated_at FROM player_articles ORDER BY updated_at DESC,slug';
    foreach (DB::getConnection()->query($sql) as $row) {
        unset($defaults[$row['slug']]);
        if ($admin || $row['published']) $rows[] = $row;
    }
    foreach ($defaults as $slug=>$item) $rows[] = $item + ['slug'=>$slug,'published'=>1,'updated_at'=>''];
    if ($lang!==null) $rows=array_values(array_filter($rows,static fn($r)=>articleLocale($r['slug'])===$lang));
    return $limit ? array_slice($rows,0,$limit) : $rows;
}

function articleBySlug(string $slug, bool $admin=false): ?array {
    $stmt = DB::getConnection()->prepare('SELECT * FROM player_articles WHERE slug=?');
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) return ($admin || $row['published']) ? $row : null;
    $item = articleDefaults()[$slug] ?? null;
    return $item ? $item + ['slug'=>$slug,'published'=>1,'updated_at'=>''] : null;
}

function saveArticle(array $input): void {
    $values = [];
    foreach (['slug'=>100,'title'=>180,'summary'=>400,'body'=>60000] as $key=>$max) {
        $text = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        if ($text === '' || preg_match('/^.{1,'.$max.'}$/usD',$text)!==1) throw new Exception('Champ vide ou trop long.');
        $values[] = $text;
    }
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$values[0])) throw new Exception('Adresse invalide.');
    $existing = articleBySlug($values[0],true);
    if ($existing && ($input['original'] ?? '') !== $values[0]) throw new Exception('Adresse déjà utilisée. Choisissez une autre adresse.');
    $values[] = ($input['state'] ?? '') === 'public' ? 1 : 0;
    $values[] = gmdate('c');
    DB::getConnection()->prepare('INSERT INTO player_articles (slug,title,summary,body,published,updated_at)
        VALUES (?,?,?,?,?,?) ON CONFLICT(slug) DO UPDATE SET title=excluded.title,summary=excluded.summary,
        body=excluded.body,published=excluded.published,updated_at=excluded.updated_at')->execute($values);
}

function guideMeta(string $slug): array {
    static $meta;
    $meta ??= require __DIR__.'/guide-topics.php';
    return $meta[articleDefaults()[$slug]['topic']??''] ?? ['cat'=>'other','image'=>'pc.webp'];
}

function guideAlt(string $file,string $language): string {
    $labels=[
        'pc.webp'=>['Ordinateur portable affichant un paysage de montagne','Laptop playing a mountain scene','حاسوب محمول يعرض مشهداً جبلياً'],
        'tv.webp'=>['Télécommande devant un téléviseur dans un salon marocain','Remote facing a TV in a Moroccan living room','جهاز تحكم أمام تلفاز في صالون مغربي'],
        'record.webp'=>['Disque externe à côté d’un lecteur vidéo','External drive next to a video player','قرص خارجي بجوار مشغل فيديو'],
        'network.webp'=>['Routeur Wi-Fi avec câble Ethernet près du téléviseur','Wi-Fi router with an Ethernet cable near the TV','راوتر واي فاي وكابل شبكة قرب التلفاز'],
        'sound.webp'=>['Casque audio devant une vidéo sur ordinateur','Headphones beside a laptop playing a video','سماعات بجانب حاسوب يعرض فيديو'],
        'list.webp'=>['Clé USB et ordinateur portable','USB drive beside a laptop','ذاكرة USB بجانب حاسوب محمول'],
        'direct.jpg'=>['Formulaire de lecture directe','Direct stream form','نموذج فتح بث مباشر'],
        'm3u.jpg'=>['Ajout d’une URL M3U','Adding an M3U address','إضافة رابط M3U'],
        'xt.jpg'=>['Champs de connexion Xtream','Xtream connection fields','خانات حساب Xtream'],
        'file.jpg'=>['Import de fichier local','Local file import','استيراد ملف محلي'],
        'library.jpg'=>['Chaînes classées par catégorie','Stations grouped by category','القنوات حسب المجموعة'],
        'favorites.jpg'=>['Sélection de favoris','Favorite stations','القنوات المفضلة'],
        'search.jpg'=>['Résultats de recherche HD','HD search results','نتائج البحث عن HD'],
        'series.jpg'=>['Rubrique Séries','Series section','قسم المسلسلات'],
        'movies.jpg'=>['Rubrique Films','Movies section','قسم الأفلام'],
        'radio.jpg'=>['Stations de radio','Radio stations','محطات الراديو'],
        'manage.jpg'=>['Gestion des playlists','Playlist manager','إدارة القوائم']
    ];
    return $labels[$file][match($language){'en'=>1,'ar'=>2,default=>0}];
}
