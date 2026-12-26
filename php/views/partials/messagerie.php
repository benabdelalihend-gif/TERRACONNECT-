<?php
/**
 * Messagerie partagée (agriculteur et administration).
 * Variables : $admin (bool), $base (URL de la page), $conversations, $ouverte (conversation ou null),
 *             $csrfToken, $errors, $old, $flash, $destinataires (admin seulement), $q (admin, recherche), $h.
 */
$fmt = fn(string $d): string => date('d/m/Y H:i', (int) strtotime($d));
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="mg">
    <section class="mg-hero">
        <div class="mg-ico"><i class="fa-regular fa-envelope"></i></div>
        <div>
            <h1><?= $admin ? 'Messagerie' : 'Mes messages' ?></h1>
            <p><?= $admin ? 'Réponds aux agriculteurs ou envoie une annonce à tous les utilisateurs.' : 'Écris à l\'administration de TerraConnect et retrouve ses réponses ici.' ?></p>
        </div>
    </section>

    <?php if (!empty($flash)): ?><div class="mg-msg <?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h((string) $flash[1]) ?></div><?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="mg-msg err"><?= $h((string) $e) ?></div><?php endforeach; ?>

    <div class="mg-layout">
        <aside class="mg-liste">
            <div class="mg-liste-tete">
                <a class="mg-nouveau" href="<?= $h($base) ?>"><i class="fa-solid fa-pen"></i> <?= $admin ? 'Nouveau message / annonce' : 'Nouveau message' ?></a>
                <?php if ($admin): ?>
                <form method="get" action="index.php" class="mg-recherche">
                    <input type="hidden" name="action" value="admin_messages">
                    <input type="search" name="q" value="<?= $h((string) ($q ?? '')) ?>" placeholder="Chercher un utilisateur ou un sujet" aria-label="Rechercher">
                </form>
                <?php endif; ?>
            </div>
            <?php if (!$conversations): ?>
                <p class="mg-vide">Aucune conversation pour le moment.</p>
            <?php endif; ?>
            <?php foreach ($conversations as $c): $actif = $ouverte && (int) $ouverte['racine']['id'] === (int) $c['id']; ?>
                <a class="mg-conv<?= $actif ? ' actif' : '' ?><?= (int) $c['non_lus'] > 0 ? ' non-lu' : '' ?>" href="<?= $h($base) ?>&amp;id=<?= (int) $c['id'] ?>">
                    <span class="mg-conv-haut">
                        <b><?= $h((string) $c['sujet']) ?></b>
                        <?php if ((int) $c['non_lus'] > 0): ?><span class="mg-pastille"><?= (int) $c['non_lus'] ?></span><?php endif; ?>
                    </span>
                    <small><?= $admin ? $h((string) $c['username']) . ' · ' : '' ?><?= $fmt((string) $c['derniere']) ?></small>
                    <span class="mg-extrait"><?= (int) $c['dernier_admin'] === 1 ? ($admin ? 'Vous : ' : 'Administration : ') : '' ?><?= $h(mb_substr(trim((string) preg_replace('/\s+/', ' ', (string) $c['extrait'])), 0, 80)) ?></span>
                </a>
            <?php endforeach; ?>
        </aside>

        <section class="mg-detail">
            <?php if ($ouverte): $r = $ouverte['racine']; ?>
                <header class="mg-detail-tete">
                    <h2><?= $h((string) $r['sujet']) ?></h2>
                    <small><?= $admin ? 'Conversation avec <b>' . $h((string) $r['auteur_user']) . '</b>' : 'Conversation avec l\'administration' ?></small>
                </header>
                <div class="mg-fil">
                    <?php foreach ($ouverte['messages'] as $m): $deAdmin = (int) $m['de_admin'] === 1; $moi = $admin ? $deAdmin : !$deAdmin; ?>
                        <article class="mg-bulle <?= $moi ? 'moi' : 'autre' ?>">
                            <div class="mg-bulle-tete">
                                <b><?= $deAdmin ? 'Administration' . ($admin && $m['auteur_admin'] ? ' (' . $h((string) $m['auteur_admin']) . ')' : '') : $h((string) $m['auteur_user']) ?></b>
                                <small><?= $fmt((string) $m['created_at']) ?></small>
                            </div>
                            <p><?= nl2br($h((string) $m['corps'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
                <form method="post" action="<?= $h($base) ?>" class="mg-form">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <input type="hidden" name="form" value="repondre">
                    <input type="hidden" name="racine" value="<?= (int) $r['id'] ?>">
                    <label for="mg-rep">Répondre</label>
                    <textarea id="mg-rep" name="corps" rows="4" maxlength="2000" required placeholder="Écris ta réponse..."></textarea>
                    <button type="submit"><i class="fa-solid fa-paper-plane"></i> Envoyer</button>
                </form>
            <?php else: ?>
                <header class="mg-detail-tete">
                    <h2><?= $admin ? 'Nouveau message' : 'Écrire à l\'administration' ?></h2>
                    <small><?= $admin ? 'Message à un utilisateur, ou annonce à tous.' : 'Question sur une plante, un traitement, ton compte...' ?></small>
                </header>
                <form method="post" action="<?= $h($base) ?>" class="mg-form">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <input type="hidden" name="form" value="nouveau">
                    <?php if ($admin): ?>
                        <label for="mg-dest">Destinataire</label>
                        <select id="mg-dest" name="destinataire" required>
                            <option value="">Choisir...</option>
                            <option value="tous"<?= ($old['destinataire'] ?? '') === 'tous' ? ' selected' : '' ?>>Tous les utilisateurs (annonce)</option>
                            <?php foreach ($destinataires as $d): ?>
                                <option value="<?= (int) $d['id'] ?>"<?= (string) ($old['destinataire'] ?? '') === (string) $d['id'] ? ' selected' : '' ?>><?= $h((string) $d['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <label for="mg-sujet">Sujet</label>
                    <input id="mg-sujet" type="text" name="sujet" maxlength="150" required value="<?= $h((string) ($old['sujet'] ?? '')) ?>" placeholder="Ex. : Mes tomates ont des taches brunes">
                    <label for="mg-corps">Message</label>
                    <textarea id="mg-corps" name="corps" rows="7" maxlength="2000" required placeholder="Écris ton message..."><?= $h((string) ($old['corps'] ?? '')) ?></textarea>
                    <button type="submit"><i class="fa-solid fa-paper-plane"></i> Envoyer</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
