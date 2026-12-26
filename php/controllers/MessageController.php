<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/MessageModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';

/** Messagerie (enveloppe) et notifications (cloche) : validation, droits d'accès, jeton CSRF. */
final class MessageController
{
    public const MAX_PAR_HEURE = 20;

    private MessageModel $messages;
    private NotificationModel $notifs;

    public function __construct(private PDO $db)
    {
        $this->messages = new MessageModel($db);
        $this->notifs = new NotificationModel($db);
    }

    private function csrfOk(?string $t): bool
    {
        return $t !== null && $t !== '' && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
    }

    /** @return string[] erreurs de validation du sujet et du texte */
    private function valider(string $sujet, string $corps, bool $sujetRequis): array
    {
        $e = [];
        if ($sujetRequis && (mb_strlen($sujet) < 3 || mb_strlen($sujet) > 150)) {
            $e[] = 'Le sujet doit contenir entre 3 et 150 caractères.';
        }
        if (mb_strlen($corps) < 2 || mb_strlen($corps) > 2000) {
            $e[] = 'Le message doit contenir entre 2 et 2000 caractères.';
        }
        return $e;
    }

    // ------------------------------------------------------------ lecture

    public function conversationsUser(User $u): array
    {
        return $this->messages->conversationsUser($u->getId());
    }

    public function conversationsAdmin(string $q = ''): array
    {
        return $this->messages->conversationsAdmin($q);
    }

    public function utilisateurs(): array
    {
        return $this->messages->utilisateurs();
    }

    /** Ouvre une conversation si l'utilisateur y a droit (propriétaire ou administrateur) et la marque lue. */
    public function ouvrir(User $viewer, int $rootId): ?array
    {
        $c = $this->messages->conversation($rootId);
        if ($c === null) {
            return null;
        }
        $admin = $viewer->getRole() === 'admin';
        if (!$admin && (int) $c['racine']['user_id'] !== $viewer->getId()) {
            return null;                                       // pas SA conversation
        }
        $this->messages->marquerLue($rootId, $admin);
        return $c;
    }

    // ------------------------------------------------------------ écriture : utilisateur

    /** Nouvelle conversation d'un agriculteur vers l'administration. @return array{0:string[],1:int} */
    public function nouveauUser(User $u, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return [['Jeton de sécurité invalide. Réessaie.'], 0];
        }
        $sujet = trim((string) ($post['sujet'] ?? ''));
        $corps = trim((string) ($post['corps'] ?? ''));
        $e = $this->valider($sujet, $corps, true);
        if (!$e && $this->messages->envoyesRecemment($u->getId()) >= self::MAX_PAR_HEURE) {
            $e[] = 'Trop de messages envoyés en peu de temps. Réessaie dans une heure.';
        }
        if ($e) {
            return [$e, 0];
        }
        return [[], $this->messages->creer($u->getId(), null, false, null, $sujet, $corps)];
    }

    /** Réponse d'un agriculteur dans SA conversation. @return string[] */
    public function repondreUser(User $u, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Réessaie.'];
        }
        $racine = (int) ($post['racine'] ?? 0);
        $c = $this->messages->conversation($racine);
        if ($c === null || (int) $c['racine']['user_id'] !== $u->getId()) {
            return ['Conversation introuvable.'];
        }
        $corps = trim((string) ($post['corps'] ?? ''));
        $e = $this->valider('', $corps, false);
        if (!$e && $this->messages->envoyesRecemment($u->getId()) >= self::MAX_PAR_HEURE) {
            $e[] = 'Trop de messages envoyés en peu de temps. Réessaie dans une heure.';
        }
        if ($e) {
            return $e;
        }
        $this->messages->creer($u->getId(), null, false, $racine, (string) $c['racine']['sujet'], $corps);
        return [];
    }

    // ------------------------------------------------------------ écriture : administration

    /** Message de l'administration à un utilisateur ou à tous. @return array{0:string[],1:int,2:int} [erreurs, nb envoyés, racine si 1 seul] */
    public function nouveauAdmin(User $admin, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return [['Jeton de sécurité invalide. Réessaie.'], 0, 0];
        }
        $dest = (string) ($post['destinataire'] ?? '');
        $sujet = trim((string) ($post['sujet'] ?? ''));
        $corps = trim((string) ($post['corps'] ?? ''));
        $e = $this->valider($sujet, $corps, true);
        $cibles = [];
        if ($dest === 'tous') {
            $cibles = array_map(fn(array $r): int => (int) $r['id'], $this->messages->utilisateurs());
            if (!$cibles) {
                $e[] = 'Aucun utilisateur à contacter.';
            }
        } elseif (ctype_digit($dest) && $this->messages->utilisateurExiste((int) $dest)) {
            $cibles = [(int) $dest];
        } else {
            $e[] = 'Choisis un destinataire valide.';
        }
        if ($e) {
            return [$e, 0, 0];
        }
        $racine = 0;
        foreach ($cibles as $uid) {
            $racine = $this->messages->creer($uid, $admin->getId(), true, null, $sujet, $corps);
        }
        return [[], count($cibles), count($cibles) === 1 ? $racine : 0];
    }

    /** Réponse de l'administration dans une conversation. @return string[] */
    public function repondreAdmin(User $admin, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Réessaie.'];
        }
        $racine = (int) ($post['racine'] ?? 0);
        $c = $this->messages->conversation($racine);
        if ($c === null) {
            return ['Conversation introuvable.'];
        }
        $corps = trim((string) ($post['corps'] ?? ''));
        $e = $this->valider('', $corps, false);
        if ($e) {
            return $e;
        }
        $this->messages->creer((int) $c['racine']['user_id'], $admin->getId(), true, $racine, (string) $c['racine']['sujet'], $corps);
        return [];
    }

    // ------------------------------------------------------------ API JSON (cloche + enveloppe)

    /** Données des deux menus de la barre du haut. */
    public function barre(User $u): array
    {
        $admin = $u->getRole() === 'admin';
        $items = $this->notifs->liste($u->getId());
        $recents = [];
        foreach ($this->messages->recents($u->getId(), $admin) as $m) {
            $corps = trim(preg_replace('/\s+/', ' ', (string) $m['corps']) ?? '');
            $recents[] = [
                'id' => (int) $m['racine'],
                'de' => (string) $m['de'],
                'sujet' => (string) $m['sujet'],
                'extrait' => mb_strlen($corps) > 70 ? mb_substr($corps, 0, 70) . '…' : $corps,
                'date' => (string) $m['created_at'],
                'lu' => (bool) $m['lu'],
                'lien' => $admin ? 'index.php?action=admin_messages&id=' . (int) $m['racine']
                                 : 'index.php?action=messages&id=' . (int) $m['racine'],
            ];
        }
        // Canal « Par e-mail » : envoi (une seule fois par notification) des nouvelles notifications
        $this->notifs->envoyerEmails($u->getId(), $u->getEmail(), $u->getUsername(), $items);
        // « Messages de l'administrateur » désactivé : pas de pastille sur l'enveloppe (messages toujours lisibles)
        $nonLus = $this->messages->nbNonLus($u->getId(), $admin);
        if (!$admin && !$this->notifs->reglages($u->getId())['notif_admin']) {
            $nonLus = 0;
        }
        return [
            'csrf' => $_SESSION['csrf_token'] ?? '',
            'notifications' => ['non_lues' => $this->notifs->nonLues($items), 'items' => $items],
            'messages' => [
                'non_lus' => $nonLus,
                'items' => $recents,
                'lien_tous' => $admin ? 'index.php?action=admin_messages' : 'index.php?action=messages',
            ],
        ];
    }

    public function marquerNotifsLues(User $u, array $post): bool
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return false;
        }
        $cle = isset($post['cle']) && $post['cle'] !== '' ? (string) $post['cle'] : null;
        $this->notifs->marquerLues($u->getId(), $cle);
        return true;
    }
}
