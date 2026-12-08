<?php
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Suivi du traitement (Back Office)';
$active = 'suivi';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/admin_top.php';
$badgeEtat = ['aggrave' => 'badge oui', 'stable' => 'badge at', 'ameliore' => 'badge non', 'guerie' => 'badge non'];
$maxEtat = max(1, max($stats['etats']));
$chips = ['' => 'Toutes', 'cours' => 'En cours', 'alertes' => 'Alertes', 'gueries' => 'Guéries', 'sans' => 'Sans suivi'];
?>
<div class="sante">
<section class="s-hero">
    <div>
        <h1>Suivi du traitement</h1>
        <p>Contrôle l'évolution jour par jour des plantes en traitement, repère celles qui s'aggravent ou qui ne sont plus suivies.</p>
    </div>
    <div class="hero-actions"><a class="btn clair" href="index.php?action=admin_suivi_csv"><i class="fa-solid fa-file-csv"></i> Exporter (CSV)</a></div>
</section>

<?php if ($flash): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

<div class="s-kpis">
    <div class="s-kpi"><div class="ic"><i class="fa-solid fa-list-check"></i></div><div><b><?= (int) $stats['total'] ?></b><small>Suivis enregistrés</small></div></div>
    <div class="s-kpi orange"><div class="ic"><i class="fa-solid fa-syringe"></i></div><div><b><?= (int) $stats['actifs'] ?></b><small>Plantes en suivi actif</small></div></div>
    <div class="s-kpi rouge"><div class="ic"><i class="fa-solid fa-arrow-trend-down"></i></div><div><b><?= (int) $stats['aggrave'] ?></b><small>S'aggravent</small></div></div>
    <div class="s-kpi orange"><div class="ic"><i class="fa-solid fa-clock"></i></div><div><b><?= (int) $stats['retard'] ?></b><small>En retard (+<?= ReglesMetier::RETARD_JOURS ?> j)</small></div></div>
    <div class="s-kpi vert"><div class="ic"><i class="fa-solid fa-heart-pulse"></i></div><div><b><?= (int) $stats['gueries'] ?></b><small>Plantes guéries</small></div></div>
</div>

<div class="duo-s">
    <section class="carte">
        <h2>État actuel des plantes suivies</h2>
        <div class="barres-s">
        <?php foreach (ReglesMetier::ETATS as $k => $lib): ?>
            <div class="ligne <?= $h($k) ?>"><span><?= $h($lib) ?></span><span class="t-barre"><i style="width:<?= (int) round($stats['etats'][$k] * 100 / $maxEtat) ?>%"></i></span><b><?= (int) $stats['etats'][$k] ?></b></div>
        <?php endforeach; ?>
        </div>
    </section>
    <section class="carte">
        <h2>Alertes à traiter</h2>
        <?php if (!$alertes): ?>
            <div class="msg msg-ok"><i class="fa-solid fa-circle-check"></i> Aucune alerte : tous les suivis sont à jour.</div>
        <?php else: ?>
            <ul class="alertes-s">
            <?php foreach ($alertes as $r): ?>
                <li>
                    <span class="al-ic"><i class="fa-solid fa-triangle-exclamation"></i></span>
                    <div>
                        <a href="index.php?action=admin_suivi&amp;id=<?= (int) $r['id'] ?>#detail"><b><?= $h((string) $r['plante']) ?> / <?= $h((string) ($r['maladie'] ?? '—')) ?></b></a>
                        <small><?= $h((string) $r['username']) ?> · <?= $r['alerte']['aggrave'] ? "s'aggrave" : '' ?><?= $r['alerte']['aggrave'] && $r['alerte']['retard'] !== null ? ' et ' : '' ?><?= $r['alerte']['retard'] !== null ? 'sans suivi depuis ' . (int) $r['alerte']['retard'] . ' jours' : '' ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php if ($detail): ?>
<section class="carte" id="detail">
    <h2><?= $h((string) $detail['plante']) ?> : <?= $h((string) ($detail['maladie'] ?? 'à diagnostiquer')) ?></h2>
    <p class="sous"><?= $h((string) $detail['username']) ?> · déclarée le <?= $h(date('d/m/Y', strtotime((string) $detail['date_declaration']))) ?> · statut : <b><?= $h(ReglesMetier::STATUTS[$detail['statut']]) ?></b></p>
    <?php if (!$historique): ?>
        <div class="vide"><i class="fa-solid fa-clipboard-list"></i><b>Aucun suivi enregistré</b>Cette plante n'a pas encore de suivi.</div>
    <?php else: ?>
    <div class="tw tbl-s"><table>
        <thead><tr><th>Jour</th><th>Date</th><th>État</th><th>Traité</th><th>Note</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($historique as $s): ?>
            <tr><td><b><?= (int) $s['jour'] ?></b></td>
                <td class="mute"><?= $h(date('d/m/Y', strtotime((string) $s['date_suivi']))) ?></td>
                <td><span class="<?= $h($badgeEtat[$s['etat']]) ?>"><?= $h(ReglesMetier::ETATS[$s['etat']]) ?></span></td>
                <td><?= (int) $s['traite'] === 1 ? 'Oui' : 'Non' ?></td>
                <td class="mute"><?= $h((string) $s['note']) ?></td>
                <td>
                    <form action="index.php?action=admin_suivi" method="post" data-confirm="Supprimer ce suivi ?">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="suivi_id" value="<?= (int) $s['id'] ?>">
                        <button type="submit" class="ib del" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
    <p class="lien-bas"><a href="index.php?action=admin_suivi"><i class="fa-solid fa-xmark"></i> Fermer le détail</a></p>
</section>
<?php endif; ?>

<section class="carte">
    <h2>Suivi par plante déclarée</h2>
    <div class="filtres">
        <?php foreach ($chips as $k => $lib): ?>
            <a class="<?= $filtre === $k ? 'on' : '' ?>" href="index.php?action=admin_suivi<?= $k !== '' ? '&amp;filtre=' . $k : '' ?><?= $q !== '' ? '&amp;q=' . rawurlencode($q) : '' ?>"><?= $h($lib) ?></a>
        <?php endforeach; ?>
    </div>
    <form class="toolbar" action="index.php" method="get">
        <input type="hidden" name="action" value="admin_suivi">
        <input type="hidden" name="filtre" value="<?= $h($filtre) ?>">
        <div class="champ-s"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= $h($q) ?>" placeholder="Plante, maladie ou agriculteur..." maxlength="60" aria-label="Rechercher"></div>
        <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
    </form>
    <?php if (!$lignes): ?>
        <div class="vide"><i class="fa-solid fa-seedling"></i><b>Aucune plante ne correspond</b>Essaie un autre filtre.</div>
    <?php else: ?>
    <div class="tw tbl-s"><table>
        <thead><tr><th>Plante</th><th>Agriculteur</th><th>Avancement</th><th>État actuel</th><th>Dernier suivi</th><th>Alerte</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $r): ?>
            <?php $duree = (int) ($r['duree'] ?? 0); $nb = (int) $r['nb']; ?>
            <tr>
                <td><b><?= $h((string) $r['plante']) ?></b><br><small><?= $h((string) ($r['maladie'] ?? 'à diagnostiquer')) ?> · <?= $h(ReglesMetier::STATUTS[$r['statut']]) ?></small></td>
                <td><span class="qui"><span class="av-s"><?= $h(strtoupper(substr((string) $r['username'], 0, 2))) ?></span><?= $h((string) $r['username']) ?></span></td>
                <td><?php if ($nb > 0 && $duree > 0): ?><span class="progress"><i style="width:<?= min(100, (int) round($nb * 100 / $duree)) ?>%"></i></span><span class="mute">Jour <?= $nb ?>/<?= $duree ?></span><?php else: ?>—<?php endif; ?></td>
                <td><?= $r['dernier_etat'] ? '<span class="' . $h($badgeEtat[$r['dernier_etat']]) . '">' . $h(ReglesMetier::ETATS[$r['dernier_etat']]) . '</span>' : '<span class="badge">Pas de suivi</span>' ?></td>
                <td class="mute"><?= $r['dernier_date'] ? $h(date('d/m/Y', strtotime((string) $r['dernier_date']))) : '—' ?></td>
                <td>
                    <?php if ($r['alerte']['aggrave']): ?><span class="badge oui">S'aggrave</span> <?php endif; ?>
                    <?php if ($r['alerte']['retard'] !== null): ?><span class="badge at">Retard <?= (int) $r['alerte']['retard'] ?> j</span><?php endif; ?>
                    <?php if (!$r['alertee']): ?>—<?php endif; ?>
                </td>
                <td><a class="ib" href="index.php?action=admin_suivi&amp;id=<?= (int) $r['id'] ?>#detail" title="Historique du suivi" aria-label="Historique du suivi"><i class="fa-solid fa-clock-rotate-left"></i></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="total-s">Total affiché : <?= count($lignes) ?> plante(s).</p>
    <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
