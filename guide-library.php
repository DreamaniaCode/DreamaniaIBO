<?php
declare(strict_types=1);
return json_decode(<<<'GUIDES'
{
  "fr-m3u-ou-m3u8": {
    "lang": "fr",
    "topic": "m3u-m3u8",
    "title": "M3U ou M3U8 sur PC, pourquoi une seule chaîne apparaît-elle ?",
    "summary": "Un lien qui se lance immédiatement peut être parfaitement valide. Le contenu de la liste explique ce que le lecteur affiche.",
    "body": "## Deux liens qui se terminent pareil\nDans la bibliothèque Windows, une adresse M3U8 peut ouvrir un match en direct alors qu’une autre affiche cent chaînes. Regardez ce que votre fournisseur vous a envoyé. S’il parle de « flux de la chaîne », utilisez Lire un flux. S’il parle de « bouquet », ajoutez l’adresse dans Mes playlists.\n\n## Un indice dans le fichier\nDans une copie locale que vous êtes autorisé à consulter, plusieurs lignes #EXTINF avec des noms de chaînes différents suggèrent un catalogue. Des lignes #EXT-X-STREAM-INF indiquent plutôt des variantes HLS, par exemple plusieurs qualités du même programme. Dreamania les présente comme une seule lecture. Renommer le fichier en .m3u ne créera aucune chaîne supplémentaire. Demandez l’adresse du catalogue si vous attendiez un bouquet."
  },
  "en-m3u-vs-m3u8": {
    "lang": "en",
    "topic": "m3u-m3u8",
    "title": "Why does my M3U8 link open just one channel on Windows?",
    "summary": "Learn how to tell a channel catalog from an HLS stream before importing the same link again.",
    "body": "## Start with the name of the link\nA provider may give you two URLs ending in .m3u8. A link attached to a particular event often points straight to the player. A playlist export is the one to look for if you want to browse a lineup. In Dreamania for Windows, use Lire un flux for the event and Mes playlists for the catalog.\n\n## What the lines mean\nIf you have a local copy, open it privately in a text editor. Repeated #EXT-X-STREAM-INF lines can describe different qualities of the same program. A lineup typically includes #EXTINF entries with distinct channel names. Changing the extension will not turn quality options into stations. Ask for the catalog URL if all you have is a stream."
  },
  "ar-m3u-m3u8": {
    "lang": "ar",
    "topic": "m3u-m3u8",
    "title": "لماذا يظهر بث واحد فقط عند فتح رابط M3U8 على الكمبيوتر؟",
    "summary": "قد يفتح الرابط مباراة مباشرة بينما كنت تنتظر لائحة القنوات كاملة. كيف تعرف نوع الرابط الذي وصلك؟",
    "body": "## اقرأ وصف الرابط أولاً\nإذا وجدت الرابط بجوار اسم مباراة أو قناة، جرّبه في خيار «Lire un flux» في نسخة ويندوز. أما إذا أرسل لك المزوّد رابط الباقة الكاملة، فأضفه من «Mes playlists». قد ينتهي الرابطان بالامتداد نفسه رغم اختلاف وظيفتهما.\n\n## ماذا يوجد داخل الملف؟\nإذا كانت لديك نسخة محلية من القائمة، افتحها في محرر نصوص على جهازك. تكرار ‎#EXT-X-STREAM-INF قد يعني أن الملف يعرض درجات جودة مختلفة للبرنامج نفسه. أما أسماء القنوات المختلفة بجانب ‎#EXTINF فتشير عادةً إلى قائمة قنوات. تغيير اسم الملف لن يضيف قنوات جديدة. اطلب رابط الباقة من المزوّد ولا تنشر الرابط الشخصي في مجموعات الدعم."
  },
  "fr-iptv-image-sans-son": {
    "lang": "fr",
    "topic": "sound",
    "title": "IPTV sans son sur certaines chaînes, que tester sur Windows ?",
    "summary": "Une image nette et un silence total sur une seule chaîne donnent un indice utile. Voici comment isoler la panne.",
    "body": "## Gardez le même volume\nLancez une chaîne où quelqu’un parle, puis une seconde qui fonctionne habituellement. Si les deux restent muettes, vérifiez la sortie audio du PC, surtout après avoir branché un câble HDMI. Si une seule chaîne pose problème, revenez dessus et ouvrez le bouton Audio du lecteur. Essayez une autre piste si elle existe.\n\n## Le piège du nom HEVC\nPendant notre essai de Dreamania 1.3.4, une chaîne étiquetée HEVC HD a produit un enregistrement vidéo H.264 avec une piste AAC. Le libellé seul n’identifie donc pas le format audio. Comparez la déclinaison HD et la déclinaison SD de cette chaîne. Pour le support, notez laquelle fonctionne, la piste choisie et l’heure du test."
  },
  "en-iptv-no-sound": {
    "lang": "en",
    "topic": "sound",
    "title": "IPTV picture but no sound on Windows? Try this two-channel test",
    "summary": "A short comparison helps separate a Windows output issue from a missing or incompatible audio track.",
    "body": "## Keep the output unchanged\nPick a live news channel with a presenter speaking. Switch to another station that usually has sound. If neither is audible, check the output selected in Windows, especially if you just connected a monitor over HDMI. If only one station is silent, go back and open Audio in the player. Try another track when available.\n\n## Why the HEVC label can mislead\nIn our Windows 1.3.4 test, a station labeled HEVC HD produced a recording with H.264 video and AAC audio. The channel name alone was a poor guide to the audio format. Compare HD and SD versions of the same program and report which worked, along with the selected track and test time."
  },
  "ar-iptv-no-sound": {
    "lang": "ar",
    "topic": "sound",
    "title": "الصورة موجودة والصوت غائب في بعض قنوات IPTV على ويندوز",
    "summary": "قبل تغيير إعدادات الجهاز كلها، قارن بين قناتين بنفس مستوى الصوت.",
    "body": "## هل المشكلة في قناة واحدة؟\nاختر نشرة أخبار يظهر فيها المذيع وهو يتكلم، ثم انتقل إلى قناة تعرف أن صوتها يعمل. إذا سكتت القناتان، راجع مخرج الصوت المحدد في ويندوز، خصوصاً إذا ربطت الكمبيوتر بالتلفاز عبر HDMI. إذا انحصرت المشكلة في قناة واحدة، افتح زر Audio وجرّب مساراً صوتياً آخر إن وُجد.\n\n## ماذا تعني كلمة HEVC بجانب الاسم؟\nفي تجربتنا على الإصدار 1.3.4 سجلنا قناة تحمل اسم HEVC HD، لكن الملف الناتج احتوى على فيديو H.264 وصوت AAC. اسم القناة وحده لا يحدد نوع الصوت. جرّب نسخة SD من البرنامج نفسه ودوّن النتيجة ووقت الاختبار لتسهيل تحديد الخلل."
  },
  "fr-xtream-codes-ou-m3u": {
    "lang": "fr",
    "topic": "xtream",
    "title": "Xtream Codes ou lien M3U, que saisir dans Dreamania Player ?",
    "summary": "Un message du fournisseur peut contenir une adresse longue ou trois champs séparés. Voici comment choisir le bon formulaire.",
    "body": "## Vous avez reçu trois lignes\nSi le message contient un serveur, un identifiant et un mot de passe, ouvrez l’ajout Xtream. Recopiez l’adresse du serveur avec son préfixe et son éventuel numéro de port. Le nom que vous donnez à la playlist sert à la reconnaître dans votre bibliothèque. Il peut être différent de l’identifiant.\n\n## Vous avez reçu une seule URL\nUne adresse qui contient déjà des paramètres comme username et password peut être un lien de liste complet. Utilisez le champ URL M3U et conservez toute la partie après le point d’interrogation. Si vous avez aussi reçu une adresse de portail destinée à un navigateur, gardez-la à part. En cas de doute, demandez le type de connexion au fournisseur sans publier vos accès."
  },
  "en-xtream-codes-or-m3u": {
    "lang": "en",
    "topic": "xtream",
    "title": "Xtream Codes or M3U URL in an IPTV player on PC?",
    "summary": "Choose the right form for your provider details and avoid pasting a full playlist into the server field.",
    "body": "## Three separate details\nIf you have a server address, username and password, choose Xtream in Dreamania. Keep the protocol and any port number that follows the host. Give the profile a short display name such as Living room. That name is only a label, so your account username still belongs in its own field.\n\n## One long address\nA playlist URL may already contain username and password parameters. Paste the full link in the M3U URL field, including everything after the question mark. A login page you use to renew a subscription is a different address. If you received both, ask the provider which is the player URL. Keep screenshots of these forms private."
  },
  "ar-xtream-codes-m3u": {
    "lang": "ar",
    "topic": "xtream",
    "title": "طريقة إدخال بيانات Xtream Codes أو رابط M3U في مشغل IPTV",
    "summary": "اختيار الخانة الصحيحة يبدأ من شكل الرسالة التي أرسلها لك المزوّد.",
    "body": "## إذا وصلتك ثلاثة بيانات منفصلة\nعندما تستلم عنوان الخادم واسم المستخدم وكلمة المرور، اختر Xtream. انسخ عنوان الخادم مع بداية الرابط ورقم المنفذ إن وُجد. يمكنك تسمية القائمة «تلفاز الصالون» مثلاً. هذا الاسم يظهر لك في المكتبة ولا يعوّض اسم المستخدم الذي استلمته.\n\n## إذا وصلك رابط طويل\nقد يتضمن رابط القائمة اسم المستخدم وكلمة المرور ضمن العنوان. ضعه كاملاً في خانة رابط M3U واحتفظ بما يأتي بعد علامة الاستفهام. انتبه إلى أن صفحة تجديد الاشتراك قد تختلف عن عنوان الخادم الخاص بالتشغيل. إذا وجدت الاثنين في الرسالة، اسأل المزوّد عن الرابط المخصص للمشغل وتجنب نشر صورة تظهر بيانات حسابك."
  },
  "fr-impossible-lire-liste-m3u": {
    "lang": "fr",
    "topic": "errors",
    "title": "Impossible de lire la liste M3U sur PC, par où commencer ?",
    "summary": "Distinguez un lien tronqué, une page de connexion et un problème de lecture vidéo sans supprimer votre liste.",
    "body": "## À quel moment le chargement échoue-t-il ?\nSi les noms de chaînes apparaissent, la liste a déjà été lue. Essayez deux chaînes de catégories différentes et notez si le problème concerne une seule URL vidéo. Si aucun nom ne s’affiche, ouvrez Modifier la playlist et comparez les derniers caractères du lien avec le message d’origine. Un retour à la ligne ou un point final copié par erreur suffit parfois à changer l’adresse.\n\n## Quand le serveur répond\nUne réponse HTML peut correspondre à un portail de connexion. Un code 403 signifie que le serveur refuse la demande. Vérifiez auprès du fournisseur que le lien d’export est actif pour votre compte. Conservez le nom de l’erreur et l’heure, sans transmettre l’URL complète."
  },
  "en-m3u-playlist-not-loading": {
    "lang": "en",
    "topic": "errors",
    "title": "M3U playlist not loading on PC? Find where it fails",
    "summary": "A blank library and a channel that will not play need different checks. Keep your saved list while you investigate.",
    "body": "## Look for channel names\nIf names and categories appear, the player has read at least part of the list. Try two unrelated stations before editing the source. When no names appear, use Modifier la playlist and compare the end of the saved URL with the original message. A missing final parameter or a pasted full stop can change the request.\n\n## Read the server response\nAn HTML response might be a sign-in page. A 403 message means the server refused the request. Check whether you received a playlist export or the address of a customer portal. Ask the provider to confirm access at the time of the error. Send the error text without the private URL."
  },
  "ar-m3u-list-error": {
    "lang": "ar",
    "topic": "errors",
    "title": "حل مشكلة تعذر قراءة قائمة M3U على الكمبيوتر",
    "summary": "هل القائمة فارغة تماماً أم تظهر أسماء القنوات ويتوقف التشغيل عند اختيار إحداها؟",
    "body": "## ابدأ بما يظهر أمامك\nوجود أسماء القنوات يعني أن المشغل قرأ جزءاً من القائمة على الأقل. جرّب قناتين من قسمين مختلفين قبل تعديل الإعدادات. أما إذا ظلت المكتبة فارغة فافتح «Modifier la playlist» وقارن آخر أحرف الرابط المحفوظ بالرسالة الأصلية. تحقق من عدم إضافة نقطة في النهاية أو ضياع جزء من الرابط عند النسخ.\n\n## افهم رسالة الخادم\nقد تعني استجابة HTML أنك أدخلت صفحة تسجيل الدخول. ويعني الرمز 403 أن الخادم رفض الطلب. تأكد من أن الرابط مخصص لتصدير القنوات وأن الحساب ما زال مفعّلاً. عند طلب المساعدة أرسل نص الخطأ ووقت حدوثه فقط، لأن الرابط الكامل قد يتضمن كلمة المرور."
  },
  "fr-logos-chaines-m3u": {
    "lang": "fr",
    "topic": "logos",
    "title": "Logos IPTV absents dans une liste M3U sur Windows",
    "summary": "Des initiales à côté du nom d’une chaîne indiquent que son image manque ou n’a pas pu être chargée.",
    "body": "## Comparez deux lignes voisines\nDans une copie de votre propre fichier, trouvez une chaîne avec logo et une autre sans image. Sur la ligne #EXTINF, Dreamania lit le champ tvg-logo. Vérifiez les guillemets et la présence d’une adresse complète. Une image enregistrée sur votre ancien ordinateur ne devient pas accessible sur le nouveau simplement en déplaçant la liste.\n\n## Testez une seule correction\nDans une copie de travail, remplacez uniquement le lien manquant par l’adresse HTTPS d’un petit PNG que vous contrôlez. Réimportez la copie et recherchez la chaîne. Si le logo apparaît, vous savez quel champ corriger. Une image absente peut coexister avec une vidéo parfaitement lisible, car les deux adresses sont distinctes."
  },
  "en-m3u-channel-logos": {
    "lang": "en",
    "topic": "logos",
    "title": "Missing IPTV channel logos in a Windows M3U playlist",
    "summary": "When initials replace a channel badge, compare the image field with a station whose logo loads correctly.",
    "body": "## Check the artwork address\nOpen a copy of a playlist you manage. On the #EXTINF line, look for tvg-logo and check the quotation marks around its value. The image address is independent of the stream URL on the next line. A path pointing to an old laptop will not automatically work on a second PC.\n\n## Run a one-channel experiment\nUse a small PNG you own at an accessible HTTPS address. Change only the artwork field on one test entry, import the copy under a different name and search for that station. If the image appears, the entry format works. Ask the list maintainer to refresh broken image links before editing hundreds of rows."
  },
  "ar-m3u-channel-logos": {
    "lang": "ar",
    "topic": "logos",
    "title": "لماذا تختفي شعارات قنوات IPTV وتظهر حروف مكانها؟",
    "summary": "قد تعمل القناة بشكل طبيعي ويبقى شعارها غائباً. للصورة عنوان منفصل يمكن فحصه في القائمة.",
    "body": "## قارن بين قناتين\nافتح نسخة من ملف M3U الذي تديره وابحث عن قناة يظهر شعارها وأخرى تظهر مكانها حروف. في سطر ‎#EXTINF ابحث عن الحقل tvg-logo وتحقق من وجود رابط الصورة بين علامتي اقتباس. إذا كان المسار يشير إلى صورة محفوظة على جهاز قديم فلن تنتقل الصورة مع القائمة تلقائياً.\n\n## جرّب شعاراً واحداً\nاستخدم صورة PNG صغيرة تملكها ومتاحة عبر رابط HTTPS. غيّر حقل الشعار فقط في نسخة الاختبار وأضفها باسم مختلف. ابحث عن القناة مجدداً. إذا ظهر الشعار فاطلب من المسؤول عن القائمة تحديث روابط الصور المعطلة قبل أن تبدأ في تعديل عدد كبير من القنوات."
  },
  "fr-recherche-chaine-iptv": {
    "lang": "fr",
    "topic": "search",
    "title": "Retrouver une chaîne IPTV quand la liste contient des milliers de titres",
    "summary": "Avec une liste de 353 889 éléments, notre recherche de France 24 a donné 27 résultats. Voici comment réduire le choix.",
    "body": "## Enlever le filtre oublié\nSur PC, sélectionnez la bonne playlist puis Tous les flux et Toutes les catégories. Tapez une partie distinctive du nom. Dans notre essai, « france 24 » suffisait pour afficher plusieurs versions. Une recherche trop précise incluant un préfixe de pays, une flèche ou la mention FHD peut masquer la bonne entrée.\n\n## Reconnaître la bonne version\nLisez le nom de la catégorie sous le résultat. Une fois le bon groupe identifié, sélectionnez-le pour éliminer les doublons des autres régions. Lancez deux versions successivement dans la fenêtre principale. Gardez en favori celle qui offre une image stable et du son sur votre appareil. Si la recherche suivante ne donne rien, effacez aussi le filtre de catégorie."
  },
  "en-find-iptv-channels": {
    "lang": "en",
    "topic": "search",
    "title": "Finding one IPTV channel in a huge Windows playlist",
    "summary": "Our test library had 353,889 entries. Searching for France 24 brought the list down to 27 results before we chose a category.",
    "body": "## Clear the previous category\nSelect the correct playlist, open Tous les flux and reset the category to Toutes les catégories. Enter the distinctive part of the station name. Our search for “france 24” worked without the country prefix or the quality label. Punctuation and extra spaces can change which titles match.\n\n## Choose between similar results\nRead the group name under each station. Select the matching group to remove regional duplicates, then try two versions in the same player. Check speech and motion before saving one as a favorite. The next time a known station seems to disappear, clear the search and category together before assuming your provider removed it."
  },
  "ar-search-iptv": {
    "lang": "ar",
    "topic": "search",
    "title": "كيف تجد قناة بسرعة وسط آلاف القنوات على الكمبيوتر؟",
    "summary": "جرّبنا البحث عن France 24 في مكتبة تضم 353 ألف عنصر تقريباً، فظهرت 27 نتيجة قبل اختيار القسم.",
    "body": "## ألغِ الفلاتر السابقة\nاختر القائمة المناسبة ثم افتح «Tous les flux» واختر «Toutes les catégories». اكتب الجزء المميز من اسم القناة فقط. في تجربتنا كتبنا france 24 من دون رمز البلد ولا عبارة HD. إذا لم تجد القناة بالعربية فراجع اللغة التي يستعملها المزوّد في تسمية القنوات واكتب جزءاً من الاسم كما يظهر في القائمة.\n\n## اختر النسخة المناسبة\nاقرأ اسم القسم تحت كل نتيجة ثم اختر القسم الذي يناسبك. شغّل نسختين بالتتابع في النافذة نفسها وتأكد من وضوح الكلام وثبات الصورة. احفظ النسخة الأفضل في المفضلة. عند الانتقال إلى البحث عن قناة أخرى تذكّر أن القسم المحدد قد يخفي بعض النتائج."
  },
  "fr-categories-fichier-m3u": {
    "lang": "fr",
    "topic": "groups",
    "title": "Créer des catégories dans un fichier M3U avec group-title",
    "summary": "Comment séparer les chaînes d’information et de sport dans une liste que vous gérez vous-même.",
    "body": "## Un exemple à reproduire\nDans une copie du fichier, écrivez la ligne suivante avant l’adresse de votre chaîne.\\n#EXTINF:-1 group-title=\"Infos\",Journal local\\nPlacez ensuite l’URL HTTP ou HTTPS autorisée sur une ligne séparée. Donnez la même valeur Infos à une seconde chaîne et Sport à une troisième. Importez la copie sous un nouveau nom.\n\n## Vérifiez le résultat dans le lecteur\nDans Tous les flux, choisissez Infos. Vous devriez voir les deux premières chaînes. Si vous obtenez deux catégories presque identiques, comparez les majuscules et les espaces dans les valeurs. Dreamania reconnaît également #EXTGRP. Si vous utilisez les deux méthodes dans le même fichier, évitez les indications contradictoires pour une même entrée."
  },
  "en-m3u-group-title": {
    "lang": "en",
    "topic": "groups",
    "title": "How to group M3U channels by category with group-title",
    "summary": "Build a small test playlist with two news stations and one sports channel before reorganizing your full library.",
    "body": "## Write one entry\nOn a copy of a list you control, put this line above an authorized stream address.\\n#EXTINF:-1 group-title=\"News\",Local bulletin\\nThe next line should be the complete HTTP or HTTPS stream URL. Assign News to a second station and Sports to a third. Import this small file under a separate name.\n\n## Check the group count\nChoose News under Tous les flux in Dreamania for Windows. Two stations should remain. If you see both NEWS and News, standardize the spelling throughout your source file. Dreamania also understands #EXTGRP lines. When both formats occur, check that they agree before making a bulk change."
  },
  "ar-group-title-m3u": {
    "lang": "ar",
    "topic": "groups",
    "title": "ترتيب قنوات ملف M3U في مجموعات باستخدام group-title",
    "summary": "أنشئ قسماً للأخبار وآخر للرياضة في نسخة صغيرة من قائمتك قبل تعديل الملف الكامل.",
    "body": "## أضف اسم المجموعة\nفي نسخة تملك صلاحية تعديلها، ضع السطر التالي قبل رابط البث.\\n#EXTINF:-1 group-title=\"أخبار\",النشرة المحلية\\nضع عنوان البث الكامل في السطر التالي. أعطِ قناة ثانية اسم المجموعة «أخبار» واستخدم «رياضة» للقناة الثالثة. احفظ الملف بترميز UTF-8 حتى تبقى الأسماء العربية واضحة ثم أضفه إلى المشغل باسم جديد.\n\n## راجع عدد النتائج\nافتح «Tous les flux» واختر قسم الأخبار. يفترض أن تظهر قناتان فقط. إذا ظهر قسمان باسمين متشابهين مثل «أخبار» و«الأخبار»، وحّد الكتابة في المصدر. يدعم المشغل أيضاً ‎#EXTGRP، لذا انتبه إذا وجدت تسميتين مختلفتين للقناة نفسها."
  },
  "fr-fichier-m3u-local": {
    "lang": "fr",
    "topic": "local",
    "title": "Importer un fichier M3U local sur Windows quand les liens sont relatifs",
    "summary": "Une liste peut fonctionner en ligne puis devenir vide après son téléchargement. Le dossier d’origine du fichier explique souvent la différence.",
    "body": "## Comparez les adresses\nOuvrez la copie dans un éditeur de texte. Si une ligne vidéo commence par « direct/chaine.m3u8 », elle dépend de l’adresse de la liste hébergée. Lors de l’import depuis une URL, le lecteur peut résoudre ce chemin à partir du serveur. Le fichier posé sur votre Bureau ne contient plus forcément cette information.\n\n## Choisissez la bonne source\nPour une liste hébergée, ajoutez son adresse d’origine dans Mes playlists. Pour une liste personnelle transportée sur clé USB, utilisez des liens HTTP ou HTTPS complets. Si le fichier contient #EXT-X-TARGETDURATION, il peut s’agir du manifeste d’un seul programme. Dans ce cas, récupérez son lien en ligne pour que le lecteur retrouve les segments."
  },
  "en-local-m3u-file": {
    "lang": "en",
    "topic": "local",
    "title": "Why a downloaded M3U file can look empty on a Windows PC",
    "summary": "A playlist saved to the desktop may lose the base address that made its channel links work online.",
    "body": "## Inspect one stream line\nLook at a copy in a text editor. An entry such as live/channel.m3u8 is a relative path. When Dreamania loads the original playlist from a web address, it can combine the two. When you import a local copy, the player cannot infer the original server from that line alone.\n\n## Choose a portable format\nFor a hosted lineup, add the original playlist URL in Mes playlists. For a personal list you move on a USB drive, use full HTTP or HTTPS addresses. If you see #EXT-X-TARGETDURATION followed by a sequence of short files, you may have saved a single program’s HLS manifest. Use its online address to keep the segments reachable."
  },
  "ar-local-m3u": {
    "lang": "ar",
    "topic": "local",
    "title": "ملف M3U يعمل بالرابط ويظهر فارغاً بعد حفظه، ما السبب؟",
    "summary": "عند نقل القائمة إلى سطح المكتب أو مفتاح USB قد تفقد بعض الروابط عنوان الخادم الذي تعتمد عليه.",
    "body": "## افحص سطر بث واحداً\nافتح نسخة من الملف في محرر نصوص. إذا وجدت عنواناً مثل live/channel.m3u8 فهو مسار نسبي. عند قراءة القائمة من الإنترنت يستطيع المشغل تحديد الخادم انطلاقاً من عنوان القائمة الأصلي. بعد حفظ النسخة على الكمبيوتر لا يظهر اسم الخادم في ذلك المسار القصير.\n\n## اختر طريقة الإضافة\nإذا كانت القائمة تتحدث عبر الإنترنت، أضف رابطها الأصلي في «Mes playlists». وإذا كنت تعد قائمة شخصية لنقلها بين الأجهزة، استعمل روابط كاملة تبدأ بـ HTTP أو HTTPS. وجود ‎#EXT-X-TARGETDURATION ومقاطع قصيرة متتالية قد يعني أنك حفظت وصف بث واحد. استعمل عنوانه المباشر للوصول إلى المقاطع."
  },
  "fr-fire-tv-downloader": {
    "lang": "fr",
    "topic": "fire",
    "title": "Installer Dreamania Player sur Fire TV avec Downloader",
    "summary": "Le code Downloader et le lien court permettent de récupérer la version Android sur un Fire TV Stick compatible.",
    "body": "## Utiliser la télécommande\nSur l’accueil, le bouton Amazon Fire TV ouvre la fiche Amazon Appstore. Pour utiliser Downloader, repérez le code sous les boutons de téléchargement. Dans Downloader sur le téléviseur, tapez uniquement les chiffres. Lors de la rédaction, le code affiché est 7454701. Si le site affiche une valeur plus récente, utilisez celle du site.\n\n## Si le code ouvre une page\nSaisissez directement https://dm.lumineasy.com/download dans Downloader. Attendez la fin du transfert et vérifiez que vous recevez un fichier APK. Le fichier EXE proposé à côté sur le site est destiné aux ordinateurs Windows. Si votre appareil refuse l’installation, relevez le message exact avant de poursuivre. Après ouverture, préparez les références de votre propre playlist."
  },
  "en-fire-tv-downloader": {
    "lang": "en",
    "topic": "fire",
    "title": "Dreamania Player on Fire TV Stick with Downloader",
    "summary": "Use the Android APK link or the numeric code to get the player on a compatible Fire TV device.",
    "body": "## Enter the short code\nOn the Dreamania homepage, Amazon Fire TV opens the Amazon Appstore listing. To use Downloader, find the code below the download buttons. On the TV, enter just those digits in Downloader. The code at the time of writing is 7454701. Always use the current number on the homepage if it changes.\n\n## When the code opens a webpage\nEnter https://dm.lumineasy.com/download directly in Downloader. Check that the resulting download is an APK before opening it. The EXE beside it on the website is for Windows computers. If installation is refused, take note of the exact message and device model. Once Dreamania opens, you will need your own authorized playlist to populate the library."
  },
  "ar-fire-tv-downloader": {
    "lang": "ar",
    "topic": "fire",
    "title": "تحميل Dreamania Player على Fire TV Stick باستعمال كود Downloader",
    "summary": "طريقة إدخال الكود بالريموت والوصول إلى ملف APK إذا لم يفتح الرابط المختصر.",
    "body": "## أين تجد الكود؟\nيفتح زر Amazon Fire TV في الموقع الرسمي صفحة التطبيق في متجر أمازون. لاستعمال Downloader ابحث عن الكود أسفل أزرار التحميل. افتح تطبيق Downloader على جهاز التلفاز المتوافق وأدخل الأرقام فقط. الكود وقت كتابة الدليل هو 7454701. إذا تغيّر الرقم فاعتمد الكود الظاهر في الصفحة الرسمية.\n\n## إذا ظهرت صفحة بدل الملف\nاكتب https://dm.lumineasy.com/download مباشرة في خانة العنوان داخل Downloader. انتظر انتهاء التحميل وتأكد من أن الملف بصيغة APK. ملف EXE المجاور له في الموقع مخصص لويندوز. إذا رفض الجهاز التثبيت دوّن الرسالة وطراز الجهاز. بعد فتح المشغل ستحتاج إلى إضافة قائمتك الخاصة لعرض القنوات."
  },
  "fr-modifier-playlist-iptv": {
    "lang": "fr",
    "topic": "rename",
    "title": "Changer le nom ou le lien d’une playlist IPTV sans la recréer",
    "summary": "Votre fournisseur a renouvelé une adresse ou vous avez deux listes au nom identique. Corrigez la bonne source sur PC.",
    "body": "## Identifiez la liste avant de la modifier\nSélectionnez la playlist dans Ma bibliothèque et repérez une chaîne facilement reconnaissable. Ouvrez Modifier la playlist. Pour un simple changement de nom, utilisez un libellé descriptif comme « Salon · direct » et laissez les champs de connexion intacts.\n\n## Quand l’adresse change aussi\nRemplacez uniquement le champ concerné. Une URL de liste se remplace en entier. Pour un compte Xtream, vérifiez si le fournisseur a changé le serveur ou uniquement le mot de passe. Enregistrez puis recherchez la chaîne repère. Si le fournisseur a changé tous les identifiants des chaînes, vérifiez aussi vos favoris avant de considérer la migration terminée."
  },
  "en-edit-iptv-playlist": {
    "lang": "en",
    "topic": "rename",
    "title": "How to rename or update an IPTV playlist in Dreamania for Windows",
    "summary": "A renewed playlist URL does not require starting another library. Edit the saved source and check one familiar channel.",
    "body": "## Identify the correct profile\nIf two lists have similar names, select one under Ma bibliothèque and note a station unique to it. Open Modifier la playlist. To change only the label, use a descriptive name such as Living room live and leave the connection details untouched.\n\n## Replace a renewed address\nFor an M3U source, copy the full replacement URL. For Xtream, check whether the server, password or both changed. Save your edits and search for the station you noted earlier. Open a favorite as a second check. If the provider assigned new channel identifiers, an older favorite may need to be selected again from the updated catalog."
  },
  "ar-edit-playlist": {
    "lang": "ar",
    "topic": "rename",
    "title": "تعديل اسم قائمة IPTV أو تجديد رابطها في ويندوز",
    "summary": "إذا تغير الرابط بعد تجديد الاشتراك يمكنك تعديل المصدر المحفوظ وتفادي تكرار القائمة في المكتبة.",
    "body": "## ميّز القائمة الصحيحة\nعندما تكون لديك قائمتان متشابهتان في الاسم، اختر إحداهما من «Ma bibliothèque» وابحث عن قناة تميزها. افتح «Modifier la playlist». لتغيير الاسم فقط، اختر اسماً واضحاً مثل «قنوات الصالون» واترك بيانات الاتصال كما هي.\n\n## عند تغيير بيانات الاشتراك\nإذا كانت القائمة من نوع M3U فانسخ العنوان الجديد كاملاً. أما في حساب Xtream فتحقق هل غيّر المزوّد الخادم أم كلمة المرور فقط. احفظ التعديل وابحث عن القناة التي حددتها في البداية. افتح إحدى قنوات المفضلة أيضاً. إذا تغيّرت معرّفات القنوات عند المزوّد فقد تحتاج إلى اختيار القناة من الفهرس الجديد وإضافتها إلى المفضلة مجدداً."
  },
  "fr-radio-m3u": {
    "lang": "fr",
    "topic": "radio",
    "title": "Ajouter des stations de radio à une playlist M3U sur PC",
    "summary": "Une radio peut se retrouver parmi les chaînes TV lorsque son adresse ne précise pas le format audio.",
    "body": "## Marquer une entrée audio\nPour une station dont vous gérez l’entrée, ajoutez radio=\"true\" sur la ligne de description. Par exemple, écrivez cette ligne suivie de l’adresse autorisée du flux sur la ligne suivante.\\n#EXTINF:-1 radio=\"true\" group-title=\"Radio locale\",Matinale\\nUn lien vers la page d’accueil de la station peut ouvrir une page web. Utilisez le lien de diffusion fourni par la radio.\n\n## Où chercher la station\nImportez la liste et ouvrez Radio. Sur Windows, Dreamania reconnaît aussi les chemins terminés par .mp3 ou .aac et les groupes qui contiennent « radio ». Si toutes vos chaînes de télévision se retrouvent ici, regardez si leur groupe s’appelle « TV et Radio ». Séparez les deux groupes puis réimportez une copie."
  },
  "en-radio-m3u": {
    "lang": "en",
    "topic": "radio",
    "title": "How to put internet radio stations in the Radio tab on PC",
    "summary": "Give an audio stream a clear M3U label when its URL does not end in a familiar file extension.",
    "body": "## Mark a station as audio\nIn a list you maintain, put this description on one line and the station’s authorized stream address on the next.\\n#EXTINF:-1 radio=\"true\" group-title=\"Local Radio\",Morning Show\\nUse the stream link provided by the station. Its public homepage may return an entire website instead of audio.\n\n## Check the result\nAfter importing the list, open Radio. Dreamania for Windows also recognizes .mp3 and .aac paths and group names containing “radio”. That last rule explains an unexpected result. A combined group called TV and Radio can move television entries into the audio section. Split the group names and test a small copy first."
  },
  "ar-radio-m3u": {
    "lang": "ar",
    "topic": "radio",
    "title": "إضافة إذاعات الإنترنت إلى قسم الراديو في ملف M3U",
    "summary": "إذا ظهرت إذاعتك ضمن قنوات التلفاز، راجع سطر وصف البث حتى يتعرف المشغل على نوعه.",
    "body": "## تحديد نوع المحطة\nفي قائمة تديرها، اكتب السطر التالي ثم ضع رابط البث المصرح به في سطر مستقل بعده.\\n#EXTINF:-1 radio=\"true\" group-title=\"Radio\",إذاعة محلية\\nاستعمل عنوان البث الذي توفره الإذاعة. رابط الصفحة الرئيسية للمحطة قد يعرض الموقع كاملاً بدل تشغيل الصوت.\n\n## أين تظهر الإذاعة؟\nبعد إضافة الملف افتح قسم Radio. تتعرف نسخة ويندوز أيضاً على المسارات المنتهية بـ ‎.mp3 أو ‎.aac وعلى المجموعات التي تتضمن كلمة Radio. إذا وجدت قنوات التلفاز داخل قسم الإذاعات فراجع اسم المجموعة. تسمية مثل TV et Radio قد تجمع النوعين في قسم الصوت. افصل الاسمين وجرّب نسخة صغيرة أولاً."
  },
  "fr-series-vod-m3u": {
    "lang": "fr",
    "topic": "vod",
    "title": "Films et séries M3U mal classés dans le lecteur Windows",
    "summary": "Le nom d’un épisode, le groupe et le chemin de la vidéo influencent son classement dans Dreamania.",
    "body": "## Pourquoi un épisode apparaît dans Films\nImaginez une vidéo nommée « Rivages 4 » dont l’adresse se termine en .mp4. Le chiffre seul ne permet pas de déduire la saison. Dans une liste personnelle, nommez l’épisode « Rivages S01E04 » pour préciser la saison et le numéro. Gardez la même orthographe pour les autres épisodes.\n\n## Corriger une rubrique entière\nLe lecteur Windows utilise aussi les groupes Films, VOD et Séries ainsi que certains chemins du serveur. Essayez d’abord deux épisodes et un film dans une copie de liste. Parcourez les rubriques puis recherchez chaque titre dans Tous les flux. Si vous utilisez le catalogue Xtream du fournisseur, privilégiez ses rubriques et signalez-lui l’entrée mal classée."
  },
  "en-m3u-movies-series": {
    "lang": "en",
    "topic": "vod",
    "title": "Why do TV episodes appear under Movies in my M3U player?",
    "summary": "A file extension tells the player less about a show than a consistent season and episode label.",
    "body": "## Compare two names\nImagine an MP4 entry named Coast 4. That last digit could be a sequel or an episode. In your own M3U, try Coast S01E04 for season one, episode four. Keep the show name consistent in the next entry. Dreamania for Windows looks for the season and episode pattern when sorting a text playlist.\n\n## Test a small sample\nGroup labels such as Movies, VOD and Series and paths such as /series/ can also influence the result. Import a copy with two episodes and a film. Look in each section, then search under Tous les flux to check whether a missing title was simply sorted elsewhere. For an Xtream catalog, report incorrect provider metadata with the exact title."
  },
  "ar-m3u-series": {
    "lang": "ar",
    "topic": "vod",
    "title": "لماذا تظهر حلقات المسلسلات في قسم الأفلام داخل مشغل M3U؟",
    "summary": "رقم واحد بعد العنوان قد يعني جزءاً من فيلم أو حلقة من مسلسل. صيغة الاسم تساعد المشغل على التمييز.",
    "body": "## جرّب تغيير اسم حلقة واحدة\nلنفترض أن لديك ملفاً ينتهي بـ ‎.mp4 واسمه «الساحل 4». في قائمة شخصية يمكنك كتابة «الساحل S01E04» لتحديد الموسم الأول والحلقة الرابعة. حافظ على اسم المسلسل نفسه عند تسمية بقية الحلقات. يبحث مشغل ويندوز عن هذا النمط عند قراءة الملف.\n\n## تحقق من التصنيف\nتؤثر أسماء المجموعات مثل Series وVOD ومسارات الخادم مثل ‎/series/ في مكان ظهور المحتوى. جرّب ملفاً صغيراً يضم حلقتين وفيلماً، ثم راجع الأقسام وابحث في «Tous les flux». إذا كان المصدر حساب Xtream، أرسل العنوان الدقيق للمزوّد ليصحح بيانات الفهرس."
  },
  "fr-raccourcis-lecteur-windows": {
    "lang": "fr",
    "topic": "keyboard",
    "title": "Utiliser Dreamania Player au clavier sur un PC relié à la TV",
    "summary": "Le raccourci Échap a deux effets selon la fenêtre. Voici comment garder la lecture en passant du plein écran à la liste.",
    "body": "## Depuis le canapé\nCliquez dans le lecteur pour lui donner le focus. Appuyez sur F ou F11 pour passer en plein écran. Une pression sur Échap réaffiche le panneau des chaînes. Une seconde peut quitter la lecture. Si vous souhaitez simplement changer de chaîne, sélectionnez-la dans le panneau après la première pression.\n\n## Pour une vidéo à la demande\nLa barre d’espace commande la pause. Les flèches gauche et droite demandent un déplacement de dix secondes lorsque le flux le permet. Sur un direct sans possibilité de retour, ce saut peut rester sans effet. Si les touches écrivent dans la recherche ou déplacent le curseur, cliquez dans la zone vidéo avant de recommencer."
  },
  "en-windows-player-shortcuts": {
    "lang": "en",
    "topic": "keyboard",
    "title": "Dreamania Player keyboard shortcuts for a PC connected to a TV",
    "summary": "Switch between full screen and the channel panel without accidentally closing the current program.",
    "body": "## One press of Escape\nGive the video area keyboard focus. Press F or F11 to enter full screen. Escape brings the channel panel back. Pressing Escape again in windowed mode can close playback. To switch stations, use the list immediately after the first press. This is handy when a laptop is connected to a television and the mouse is out of reach.\n\n## Skipping through a film\nSpace toggles pause. The left and right arrows request a ten-second skip when the source supports seeking. A live stream without a rewind buffer may ignore that command. If the keys move a text cursor instead, the search field still has focus. Click inside the player and try the shortcut again."
  },
  "ar-windows-shortcuts": {
    "lang": "ar",
    "topic": "keyboard",
    "title": "اختصارات لوحة المفاتيح لمشغل Dreamania على ويندوز",
    "summary": "كيف تعود من ملء الشاشة إلى لائحة القنوات من دون إغلاق البث بالخطأ؟",
    "body": "## اضغط على Escape مرة واحدة\nانقر داخل منطقة الفيديو ثم اضغط F أو F11 لعرض الصورة على كامل الشاشة. عندما تريد تغيير القناة اضغط Escape مرة واحدة لإظهار القائمة الجانبية. اختر القناة التالية من هناك. الضغط مرة ثانية أثناء العرض العادي قد ينهي التشغيل ويعيدك إلى المكتبة.\n\n## أثناء مشاهدة فيلم\nاستخدم زر المسافة للإيقاف المؤقت والمتابعة. يطلب السهم الأيسر الرجوع عشر ثوانٍ والسهم الأيمن التقدم عشر ثوانٍ عندما يدعم المصدر التنقل. قد لا تستجيب قناة مباشرة لا توفر الرجوع إلى الخلف. إذا وجدت الحروف تظهر في مربع البحث، انقر داخل المشغل أولاً حتى تنتقل إليه أوامر لوحة المفاتيح."
  },
  "fr-iptv-coupures": {
    "lang": "fr",
    "topic": "buffer",
    "title": "IPTV qui coupe le soir, comment comparer deux flux sur PC ?",
    "summary": "Un essai court et reproductible permet de décrire les coupures sans changer tous les réglages du routeur.",
    "body": "## Préparez un test de six minutes\nChoisissez un programme disponible en HD et en SD. Regardez chaque version deux minutes sur le même PC, puis passez deux minutes sur une chaîne sans rapport. Fermez la première lecture avant la suivante afin de ne pas multiplier les connexions. Notez le nombre d’arrêts et si le son continue pendant que l’image se fige.\n\n## Interprétez avec prudence\nSi seule la HD coupe, le débit, le décodage ou le flux HD lui-même restent des pistes. Refaites l’essai avec un câble réseau si possible. Si les trois versions se figent uniquement le soir, répétez le test le matin. Transmettez ces observations au fournisseur avec le fuseau horaire et le modèle du PC. Une seule comparaison ne suffit pas à désigner le responsable."
  },
  "en-iptv-buffering": {
    "lang": "en",
    "topic": "buffer",
    "title": "IPTV buffering at night? Run a six-minute playback test",
    "summary": "Compare three streams under the same conditions before changing your home network settings.",
    "body": "## Two minutes per stream\nChoose a program offered in both HD and SD. Watch each version for two minutes on the same computer. Then try an unrelated channel for another two minutes. Close each stream before opening the next so you stay within the provider’s connection allowance. Count the pauses and note whether speech continues while the picture freezes.\n\n## Read the pattern\nWhen only HD stalls, bandwidth, decoding load and the HD source are all plausible explanations. Repeat the test over Ethernet if available. When all three stall only in the evening, repeat the same sequence in the morning. Share the time zone, device and results with support. The comparison narrows down the next check without claiming to identify the cause from one viewing."
  },
  "ar-iptv-buffering": {
    "lang": "ar",
    "topic": "buffer",
    "title": "تقطيع قنوات IPTV في المساء، اختبار بسيط في ست دقائق",
    "summary": "هل يتوقف الصوت أيضاً أم تتجمد الصورة وحدها؟ سجّل الفرق قبل تغيير إعدادات الشبكة.",
    "body": "## دقيقتان لكل بث\nاختر برنامجاً يتوفر بجودتي HD وSD. شاهد كل نسخة لمدة دقيقتين على الكمبيوتر نفسه ثم انتقل إلى قناة مختلفة لمدة دقيقتين. أغلق البث الأول قبل فتح الثاني حتى لا تتجاوز عدد الاتصالات المسموح به. اكتب عدد التوقفات وهل استمر كلام المذيع وقت تجمد الصورة.\n\n## كيف تقرأ النتيجة؟\nإذا تقطعت نسخة HD وحدها فقد يتعلق الأمر بسرعة الاتصال أو قدرة الجهاز على فك الفيديو أو مصدر القناة نفسه. أعد التجربة بكابل الشبكة إن أمكن. إذا توقفت القنوات الثلاث مساءً فجرّب الترتيب نفسه صباحاً. أعطِ الدعم الفني التوقيت المحلي وطراز الجهاز ونتيجة المقارنة، فاختبار واحد لا يكفي لتحديد السبب بدقة."
  },
  "fr-partager-erreur-iptv": {
    "lang": "fr",
    "topic": "privacy",
    "title": "Demander de l’aide sur WhatsApp sans dévoiler son lien IPTV",
    "summary": "Une capture de playlist peut contenir votre mot de passe alors qu’aucun champ « Mot de passe » n’est visible.",
    "body": "## Ce qu’il faut retirer de la capture\nUn lien M3U peut inclure des identifiants dans le chemin ou après le point d’interrogation. Masquez toute l’adresse, la clé de l’appareil, l’adresse MAC et les codes QR. Le plus simple est souvent de choisir uniquement la zone qui contient le message d’erreur. Vérifiez l’image finale avant de l’envoyer.\n\n## Un exemple de message utile\n« Windows 11, Dreamania 1.3.4. La liste s’affiche. Sur la chaîne HD, l’image reste fluide mais le son disparaît après deux minutes. La version SD fonctionne. Essai à 21 h, heure du Maroc. » Ce message décrit l’appareil, le résultat attendu et un point de comparaison. Si vos accès ont déjà été publiés, demandez leur renouvellement au fournisseur."
  },
  "en-iptv-support-privacy": {
    "lang": "en",
    "topic": "privacy",
    "title": "What to send IPTV support without exposing your playlist password",
    "summary": "A playlist URL can contain a working sign-in even when there is no visible password box on the screen.",
    "body": "## Crop before sending\nCredentials may be embedded in the path or query of an M3U address. Keep the entire URL, device key, MAC address and QR codes out of shared screenshots. Often a crop showing only the error is enough. Open the cropped image once to check what others will actually see.\n\n## A useful support message\n“Windows 11, Dreamania 1.3.4. The channel list loads. On HD the picture continues but sound drops after two minutes. SD works. Tested at 9 pm Morocco time.” This gives support a device, version, symptom and comparison without exposing the account. If a working playlist link has already been posted in a group, ask the provider to replace the exposed credentials."
  },
  "ar-iptv-support-privacy": {
    "lang": "ar",
    "topic": "privacy",
    "title": "كيف تطلب مساعدة بخصوص IPTV على واتساب من دون كشف حسابك؟",
    "summary": "قد تحتوي صورة رابط القائمة على بيانات الدخول حتى إن لم تظهر خانة كلمة المرور.",
    "body": "## ما الذي تخفيه قبل الإرسال؟\nقد يوجد اسم المستخدم والرقم السري في وسط رابط M3U أو بعد علامة الاستفهام. أخفِ العنوان كاملاً ومفتاح الجهاز وعنوان MAC وأي رمز QR. في أغلب الحالات يكفي قص الصورة بحيث تظهر رسالة الخطأ وحدها. افتح الصورة بعد القص وتحقق مما سيراه أعضاء المجموعة.\n\n## مثال لرسالة مفيدة\n«جهازي ويندوز 11 وإصدار المشغل 1.3.4. تظهر القنوات بشكل عادي لكن صوت نسخة HD ينقطع بعد دقيقتين بينما تستمر الصورة. نسخة SD تعمل. جرّبت الساعة التاسعة مساءً بتوقيت المغرب». بهذه الطريقة يعرف فريق الدعم ظروف المشكلة من دون الاطلاع على بياناتك. إذا سبق أن نشرت الرابط كاملاً فاطلب من المزوّد تغيير بيانات الدخول."
  }
}
GUIDES, true, 512, JSON_THROW_ON_ERROR);
