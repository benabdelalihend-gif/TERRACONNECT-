<?php
/** Fiche de traitement alimentée par la table `maladies`. Variables : $user, $csrfToken, $d (déclaration), $m (maladie), $emojis. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Traitement recommandé';
$active = 'plantes';
$q = '';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/front_top.php';

$aProduit = trim((string) $m['dose']) !== '' || trim((string) $m['frequence']) !== '';   // sinon : « aucun médicament »
$contagieuse = in_array($m['type'], ['Champignon', 'Bactérie', 'Virus'], true);
$etapes = array_values(array_filter(array_map('trim', explode("\n", (string) $m['etapes'])), fn($l) => $l !== ''));
$categorie = !$aProduit ? 'Pas de médicament'
    : (stripos((string) $m['traitement'], 'cuivre') !== false || stripos((string) $m['traitement'], 'fongicide') !== false ? 'Fongicide' : 'Traitement naturel');
$image = (string) ($m['image'] ?? '');
$imageOk = $image !== '' && is_file(dirname(__DIR__) . '/../images/' . basename($image));
$emoji = $emojis[(string) $d['plante_slug']] ?? '🌱';
$did = (int) $d['id'];
?>
<div class="sante">

<?php if (!empty($flash)): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

<section class="s-hero">
    <div>
        <a class="retour-lien" href="index.php?action=plantes#liste"><i class="fa-solid fa-arrow-left"></i> Mes plantes</a>
        <h1><?= $h((string) $m['nom']) ?></h1>
        <p>Traitement adapté pour ta plante : <?= $h($emoji) ?> <b><?= $h((string) $d['plante']) ?></b>.</p>
        <div class="badges-ligne">
            <span class="pastille-s"><i class="fa-solid fa-bug"></i> <?= $h((string) $m['type']) ?></span>
            <span class="pastille-s"><i class="fa-solid fa-flask"></i> <?= $h($categorie) ?></span>
            <span class="pastille-s"><i class="fa-solid fa-calendar-days"></i> Suivi sur <?= (int) $m['duree_suivi_jours'] ?> jours</span>
            <?php if ($contagieuse): ?><span class="pastille-s alerte"><i class="fa-solid fa-virus"></i> Contagieuse</span><?php endif; ?>
        </div>
    </div>
    <?php if ($imageOk): ?><img class="s-hero-img" src="../images/<?= $h(rawurlencode(basename($image))) ?>" alt="<?= $h((string) $m['nom']) ?>"><?php else: ?><div class="s-hero-emoji"><?= $h($emoji) ?></div><?php endif; ?>
</section>

<ol class="parcours" aria-label="Étapes du parcours">
    <li class="fait"><a href="index.php?action=plantes#liste">Déclarer</a></li>
    <li class="fait"><a href="index.php?action=diagnostic&amp;id=<?= $did ?>">Diagnostic</a></li>
    <li class="on">Traitement</li>
    <li><a href="index.php?action=suivi&amp;id=<?= $did ?>">Suivi</a></li>
</ol>

<div class="ordo">
    <!-- ===== Colonne gauche : que faire ===== -->
    <div>
        <section class="carte">
            <h2><?= $aProduit ? "Comment l'utiliser" : 'Que faire ?' ?></h2>
            <?php if ($m['description'] !== ''): ?><p class="sous"><?= $h((string) $m['description']) ?></p><?php endif; ?>

            <?php if ($etapes): ?>
                <ol class="chrono"><?php foreach ($etapes as $e): ?><li><?= $h($e) ?></li><?php endforeach; ?></ol>
            <?php else: ?>
                <p class="sous">Aucune étape détaillée pour cette maladie. Suis les conseils ci-dessous.</p>
            <?php endif; ?>

            <?php if ($m['conseil'] !== ''): ?>
                <div class="astuce"><i class="fa-solid fa-lightbulb"></i><div><b>Conseil</b><?= $h((string) $m['conseil']) ?></div></div>
            <?php endif; ?>
            <?php if ($contagieuse): ?>
                <div class="astuce danger"><i class="fa-solid fa-virus"></i><div><b>Maladie contagieuse</b>Isole la plante et surveille les plantes voisines.</div></div>
            <?php endif; ?>
        </section>

        <?php if ($aProduit): ?>
        <details class="replie" open>
            <summary><i class="fa-solid fa-prescription-bottle-medical"></i> Conseils d'utilisation du médicament</summary>
            <div class="corps"><ul>
                <li>Lis l'étiquette avant d'utiliser le produit et respecte la dose indiquée : plus n'est pas mieux.</li>
                <li>Mets des gants, un masque et des lunettes. Ne mange pas, ne bois pas et ne fume pas pendant le traitement.</li>
                <li>Traite tôt le matin ou en fin de journée, sans vent, sans grand soleil et sans pluie prévue dans les heures qui suivent.</li>
                <li>Prépare seulement la quantité nécessaire et ne mélange pas deux produits sans avis d'un technicien.</li>
                <li>Respecte le nombre de traitements et le délai avant récolte avant de manger les fruits ou légumes.</li>
                <li>Rince le pulvérisateur et lave-toi les mains et le visage après usage.</li>
                <li>Garde le produit dans son emballage d'origine, loin des enfants, des animaux et des aliments. Ne jette pas les restes dans l'eau.</li>
            </ul></div>
        </details>
        <?php else: ?>
        <details class="replie" open>
            <summary><i class="fa-solid fa-shield-heart"></i> Conseils pratiques (aucun médicament à utiliser)</summary>
            <div class="corps"><ul>
                <li>Désinfecte tes outils (alcool ou eau de Javel diluée) après chaque coupe.</li>
                <li>Brûle ou jette les parties malades : ne les mets pas au compost.</li>
                <li>Lave-toi les mains et change de vêtements avant de toucher d'autres plantes.</li>
                <li>Arrose au pied, le matin, sans mouiller les feuilles, et aère les plantes.</li>
                <li>Surveille chaque semaine les plantes voisines et garde la plante malade à l'écart.</li>
                <li>Si l'état s'aggrave, demande conseil à un technicien agricole avant d'acheter un produit.</li>
            </ul></div>
        </details>
        <?php endif; ?>
    </div>

    <!-- ===== Colonne droite : le produit ===== -->
    <aside>
        <section class="carte">
            <h2>Produit recommandé</h2>
            <div class="produit">
                <div class="p-ico"><i class="fa-solid <?= $aProduit ? 'fa-flask' : 'fa-hand-holding-heart' ?>"></i></div>
                <div><b><?= $h((string) $m['traitement']) ?></b><span><?= $h($categorie) ?></span></div>
            </div>
            <?php if ($aProduit): ?>
            <div class="dose-grille">
                <div class="dose"><i class="fa-solid fa-droplet"></i><b><?= $h($m['dose'] !== '' ? (string) $m['dose'] : "Selon l'emballage") ?></b><small>Dose</small></div>
                <div class="dose"><i class="fa-solid fa-clock"></i><b><?= $h($m['frequence'] !== '' ? (string) $m['frequence'] : "Selon l'emballage") ?></b><small>Fréquence</small></div>
                <div class="dose"><i class="fa-solid fa-calendar-days"></i><b><?= (int) $m['duree_suivi_jours'] ?> jours</b><small>Durée du suivi</small></div>
            </div>
            <div class="astuce danger"><i class="fa-solid fa-triangle-exclamation"></i><div><b>Précautions</b><ul>
                <li>Porte des gants et évite de respirer le produit.</li>
                <li>Ne traite pas en plein soleil ni avant la pluie.</li>
                <li>Respecte le délai avant récolte indiqué sur l'emballage.</li>
            </ul></div></div>
            <?php else: ?>
            <p class="sous" style="margin:0">Cette maladie se soigne sans produit : suis les étapes à gauche et surveille l'évolution chaque jour.</p>
            <?php endif; ?>
        </section>
    </aside>
</div>

<div class="cta-barre">
    <span>Prêt ? <b>Note l'évolution chaque jour</b> pour voir ta plante guérir.</span>
    <div class="cta-liens">
        <a class="btn btn-sec" data-confirm="Changer de maladie ? Le suivi actuel sera effacé et recommencera au jour 1, comme une nouvelle déclaration." href="index.php?action=diagnostic&amp;id=<?= $did ?>"><i class="fa-solid fa-arrow-left"></i> Changer de maladie</a>
        <a class="btn" href="index.php?action=suivi&amp;id=<?= $did ?>"><i class="fa-solid fa-calendar-check"></i> Commencer le suivi</a>
    </div>
</div>

</div>
<?php require __DIR__ . '/partials/front_bottom.php'; ?>
