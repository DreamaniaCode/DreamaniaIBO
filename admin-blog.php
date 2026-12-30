<?php
if (($role ?? '') !== 'admin' || empty($isLogged)) {http_response_code(403);exit;}
require_once __DIR__.'/articles.php';
$h = static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$edit = isset($_GET['edit']) ? articleBySlug((string)$_GET['edit'],true) : null;
$retry = ($_POST['form_type'] ?? '') === 'article';
$data = $retry ? $_POST : ($edit ?? []);
?>
<section class="card editor">
<h1>Blog</h1>
<div><a href="?tab=blog">Articles</a> · <a href="?tab=blog&amp;edit=">Nouvel article</a> · <a href="/blog">Voir le blog</a> · <a href="/sitemap.xml">Sitemap XML</a></div>
<?php if (isset($_GET['saved'])): ?><p role="status">Article enregistré.</p><?php endif ?>
<?php if (isset($_GET['edit']) || $retry): ?>
<form method="post" class="editor">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<input type="hidden" name="form_type" value="article">
<input type="hidden" name="original" value="<?= $h($edit['slug'] ?? '') ?>">
<label>Titre<input required name="title" maxlength="180" value="<?= $h($data['title'] ?? '') ?>"></label>
<label>Adresse après /blog/ · préfixe en- pour anglais, ar- pour arabe, français par défaut<input name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="100" <?= $edit?'readonly':'' ?> value="<?= $h($data['slug'] ?? '') ?>"></label>
<label>Résumé<textarea required name="summary" rows="3" maxlength="400"><?= $h($data['summary'] ?? '') ?></textarea></label>
<label>Article · commencez un intertitre par ## suivi d’un espace<textarea required name="body" rows="14" maxlength="60000"><?= $h($data['body'] ?? '') ?></textarea></label>
<div><button class="btn btn-secondary" name="state" value="draft"><?= !empty($edit['published'])?'Retirer du site et garder en brouillon':'Enregistrer en brouillon' ?></button>
<button class="btn btn-primary" name="state" value="public">Publier sur le site</button></div>
</form>
<?php else: foreach (articleList(true) as $item): ?>
<article><small><?= strtoupper(articleLocale($item['slug'])) ?> · <?= $item['published']?'Publié':'Brouillon' ?></small><h3><?= $h($item['title']) ?></h3>
<a href="?tab=blog&amp;edit=<?= $h($item['slug']) ?>">Modifier</a>
<?php if ($item['published']): ?> · <a href="/blog/<?= $h($item['slug']) ?>">Lire</a><?php endif ?></article>
<?php endforeach; endif ?>
</section>
