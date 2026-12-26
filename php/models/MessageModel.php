<?php
declare(strict_types=1);

/**
 * Messagerie agriculteur <-> administration.
 * Une conversation = un message racine (parent_id NULL) et ses réponses, toutes rattachées
 * à un utilisateur (user_id). de_admin = 1 pour les messages écrits par l'administration.
 * Toutes les requêtes sont préparées (anti-injection SQL).
 */
final class MessageModel
{
    public function __construct(private PDO $db)
    {
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        if (!empty($_SESSION['messages_schema_ok'])) {
            return;
        }
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS messages (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                admin_id INT UNSIGNED NULL,
                de_admin TINYINT(1) NOT NULL DEFAULT 0,
                parent_id INT UNSIGNED NULL,
                sujet VARCHAR(150) NOT NULL,
                corps TEXT NOT NULL,
                lu_user TINYINT(1) NOT NULL DEFAULT 0,
                lu_admin TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_msg_user (user_id, created_at),
                INDEX idx_msg_parent (parent_id),
                CONSTRAINT fk_msg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_msg_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT fk_msg_parent FOREIGN KEY (parent_id) REFERENCES messages(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );
        $_SESSION['messages_schema_ok'] = true;
    }

    private const SELECT_CONV = "
        SELECT r.id, r.sujet, r.user_id, u.username,
               (SELECT MAX(m.created_at) FROM messages m WHERE m.id = r.id OR m.parent_id = r.id) AS derniere,
               (SELECT COUNT(*) FROM messages m WHERE (m.id = r.id OR m.parent_id = r.id) AND %s) AS non_lus,
               (SELECT m.corps FROM messages m WHERE m.id = r.id OR m.parent_id = r.id
                ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS extrait,
               (SELECT m.de_admin FROM messages m WHERE m.id = r.id OR m.parent_id = r.id
                ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS dernier_admin
        FROM messages r
        INNER JOIN users u ON u.id = r.user_id
        WHERE r.parent_id IS NULL %s
        ORDER BY derniere DESC, r.id DESC";

    /** Conversations d'un utilisateur. */
    public function conversationsUser(int $userId): array
    {
        $st = $this->db->prepare(sprintf(self::SELECT_CONV, 'm.de_admin = 1 AND m.lu_user = 0', 'AND r.user_id = :u'));
        $st->execute(['u' => $userId]);
        return $st->fetchAll();
    }

    /** Toutes les conversations (administration), filtre optionnel sur le nom d'utilisateur ou le sujet. */
    public function conversationsAdmin(string $q = ''): array
    {
        if ($q === '') {
            $st = $this->db->query(sprintf(self::SELECT_CONV, 'm.de_admin = 0 AND m.lu_admin = 0', ''));
            return $st->fetchAll();
        }
        $st = $this->db->prepare(sprintf(self::SELECT_CONV, 'm.de_admin = 0 AND m.lu_admin = 0', 'AND (u.username LIKE :q1 OR r.sujet LIKE :q2)'));
        $st->execute(['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%']);
        return $st->fetchAll();
    }

    /** Conversation complète (racine + réponses), ou null si l'identifiant n'est pas une racine. */
    public function conversation(int $rootId): ?array
    {
        $st = $this->db->prepare(
            "SELECT m.*, u.username AS auteur_user, a.username AS auteur_admin
             FROM messages m
             INNER JOIN users u ON u.id = m.user_id
             LEFT JOIN users a ON a.id = m.admin_id
             WHERE m.id = :id1 OR m.parent_id = :id2
             ORDER BY m.created_at ASC, m.id ASC"
        );
        $st->execute(['id1' => $rootId, 'id2' => $rootId]);
        $msgs = $st->fetchAll();
        if (!$msgs || $msgs[0]['parent_id'] !== null || (int) $msgs[0]['id'] !== $rootId) {
            return null;
        }
        return ['racine' => $msgs[0], 'messages' => $msgs];
    }

    /** Marque la conversation comme lue pour l'utilisateur ou pour l'administration. */
    public function marquerLue(int $rootId, bool $admin): void
    {
        $sql = $admin
            ? 'UPDATE messages SET lu_admin = 1 WHERE (id = ? OR parent_id = ?) AND de_admin = 0'
            : 'UPDATE messages SET lu_user = 1 WHERE (id = ? OR parent_id = ?) AND de_admin = 1';
        $this->db->prepare($sql)->execute([$rootId, $rootId]);
    }

    public function creer(int $userId, ?int $adminId, bool $deAdmin, ?int $parentId, string $sujet, string $corps): int
    {
        $st = $this->db->prepare(
            'INSERT INTO messages (user_id, admin_id, de_admin, parent_id, sujet, corps, lu_user, lu_admin)
             VALUES (:u, :a, :d, :p, :s, :c, :lu, :la)'
        );
        $st->execute([
            'u' => $userId, 'a' => $adminId, 'd' => $deAdmin ? 1 : 0, 'p' => $parentId,
            's' => $sujet, 'c' => $corps,
            'lu' => $deAdmin ? 0 : 1,       // l'expéditeur a déjà « lu » son propre message
            'la' => $deAdmin ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Nombre de messages écrits par cet utilisateur depuis une heure (anti-spam). */
    public function envoyesRecemment(int $userId): int
    {
        $st = $this->db->prepare(
            'SELECT COUNT(*) FROM messages WHERE user_id = ? AND de_admin = 0 AND created_at > (NOW() - INTERVAL 1 HOUR)'
        );
        $st->execute([$userId]);
        return (int) $st->fetchColumn();
    }

    public function utilisateurs(): array
    {
        return $this->db->query("SELECT id, username FROM users WHERE role = 'user' ORDER BY username")->fetchAll();
    }

    public function utilisateurExiste(int $id): bool
    {
        $st = $this->db->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'user'");
        $st->execute([$id]);
        return (int) $st->fetchColumn() > 0;
    }

    // ---------------------------------------------------------------- pastille (enveloppe)

    public function nbNonLus(int $userId, bool $admin): int
    {
        if ($admin) {
            return (int) $this->db->query('SELECT COUNT(*) FROM messages WHERE de_admin = 0 AND lu_admin = 0')->fetchColumn();
        }
        $st = $this->db->prepare('SELECT COUNT(*) FROM messages WHERE user_id = ? AND de_admin = 1 AND lu_user = 0');
        $st->execute([$userId]);
        return (int) $st->fetchColumn();
    }

    /** Derniers messages reçus (non lus d'abord) pour le menu de l'enveloppe. */
    public function recents(int $userId, bool $admin, int $max = 5): array
    {
        $max = max(1, min(10, $max));
        if ($admin) {
            $sql = "SELECT m.id, COALESCE(m.parent_id, m.id) AS racine, m.sujet, m.corps, m.created_at,
                           m.lu_admin AS lu, u.username AS de
                    FROM messages m INNER JOIN users u ON u.id = m.user_id
                    WHERE m.de_admin = 0 ORDER BY m.lu_admin ASC, m.created_at DESC, m.id DESC LIMIT $max";
            return $this->db->query($sql)->fetchAll();
        }
        $st = $this->db->prepare(
            "SELECT m.id, COALESCE(m.parent_id, m.id) AS racine, m.sujet, m.corps, m.created_at,
                    m.lu_user AS lu, 'Administration' AS de
             FROM messages m
             WHERE m.user_id = :u AND m.de_admin = 1
             ORDER BY m.lu_user ASC, m.created_at DESC, m.id DESC LIMIT $max"
        );
        $st->execute(['u' => $userId]);
        return $st->fetchAll();
    }
}
