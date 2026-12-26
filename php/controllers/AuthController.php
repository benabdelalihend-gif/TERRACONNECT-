<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private PDO $db)
    {
    }

    // ==============================================================
    // CSRF (7.4)
    // ==============================================================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ==============================================================
    // Inscription
    // ==============================================================
    /** @return string[] liste d'erreurs (vide = compte créé) */
    public function register(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $username  = trim((string) ($post['username'] ?? ''));
        $email     = trim((string) ($post['email'] ?? ''));
        $password  = (string) ($post['password'] ?? '');
        $password2 = (string) ($post['password_confirm'] ?? '');

        // 1re barrière XSS : validation des entrées
        if (!preg_match('/^[A-Za-z0-9_-]{3,50}$/', $username)) {
            $errors[] = "Username must be 3 to 50 characters (letters, digits, _ or -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = "Invalid email address.";
        }
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters.";
        }
        if ($password !== $password2) {
            $errors[] = "Passwords do not match.";
        }
        if ($errors) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'username' => $username]);
        if ($stmt->fetch()) {
            return ["This email or username is already used."];
        }

        // 7.1 : toute création de compte passe par password_hash()
        // 7.6 : le rôle est FORCÉ à 'user' (jamais lu depuis $post)
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (username, email, password, role)
                 VALUES (:username, :email, :password, :role)'
            );
            $stmt->execute([
                'username' => $username,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => 'user',
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // doublon (deux inscriptions simultanées)
                return ["This email or username is already used."];
            }
            throw $e;
        }

        return [];
    }

    // ==============================================================
    // Connexion
    // ==============================================================
    /** @return string[] liste d'erreurs (vide = connecté) */
    public function login(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $email    = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');

        // Requête préparée : ' OR '1'='1 est traité comme une simple donnée (7.2)
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password'])) {
            return ["Incorrect email or password."];
        }

        $user = User::fromRow($row);

        // Anti fixation de session
        session_regenerate_id(true);
        $_SESSION['user_id']       = $user->getId();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf_token']); // nouveau token après connexion

        return [];
    }

    // ==============================================================
    // Déconnexion (POST + CSRF : un simple lien ne peut pas déconnecter)
    // ==============================================================
    public function logout(array $post): void
    {
        if ($this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
        }
    }

    // ==============================================================
    // Accès / rôles
    // ==============================================================
    public function currentUser(): ?User
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $row = $stmt->fetch();

        return $row ? User::fromRow($row) : null;
    }

    public function requireLogin(): User
    {
        $user = $this->currentUser();
        if ($user === null) {
            header('Location: index.php?action=login');
            exit;
        }
        return $user;
    }

    /** Bloque la page si l'utilisateur n'a pas le rôle demandé. */
    public function requireRole(string $role): User
    {
        $user = $this->requireLogin();
        if ($user->getRole() !== $role) {
            http_response_code(403);
            echo '403 - Access denied.';
            exit;
        }
        return $user;
    }

    /**
     * Communauté : tous les inscrits, du plus récent au plus ancien, avec leur nombre de déclarations.
     * Lu en direct dans la base : un nouveau compte apparaît donc automatiquement.
     * @return array<int, array{id:int,username:string,role:string,created_at:string,nb:int}>
     */
    public function communaute(string $role = '', string $q = '', ?User $viewer = null, bool $adminVoitTout = true): array
    {
        $sql = 'SELECT u.id, u.username, u.email, u.role, u.created_at, u.photo, s.region, s.exploitation, s.cultures,
                       (SELECT COUNT(*) FROM declarations d WHERE d.user_id = u.id) AS nb
                FROM users u
                LEFT JOIN user_settings s ON s.user_id = u.id WHERE 1=1';
        $p = [];
        if ($viewer !== null && ($viewer->getRole() !== 'admin' || !$adminVoitTout)) {
            // Paramètres > Confidentialité : un profil privé n'apparaît pas dans la communauté (sauf pour son propriétaire)
            // (propriétaire : il voit son propre profil, sauf sur la page Communauté où $adminVoitTout = false)
            $sql .= ' AND (s.profil_public IS NULL OR s.profil_public = 1' . ($adminVoitTout ? ' OR u.id = :moi' : '') . ')';
            if ($adminVoitTout) {
                $p['moi'] = $viewer->getId();
            }
        }
        if (in_array($role, ['admin', 'user'], true)) {
            $sql .= ' AND u.role = :r';
            $p['r'] = $role;
        }
        if ($q !== '') {
            $sql .= ' AND u.username LIKE :q';
            $p['q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $st = $this->db->prepare($sql . ' ORDER BY u.created_at DESC, u.id DESC');
        $st->execute($p);
        return $st->fetchAll();
    }

    /** @return User[] */
    public function getAllUsers(): array
    {
        $rows = $this->db->query('SELECT * FROM users ORDER BY id')->fetchAll();
        return array_map([User::class, 'fromRow'], $rows);
    }

    // ==============================================================
    // Ajout d'un utilisateur par un administrateur (back-office)
    // ==============================================================
    /** @return string[] liste d'erreurs (vide = utilisateur créé) */
    public function createUserByAdmin(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }

        $username = trim((string) ($post['username'] ?? ''));
        $email    = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');
        $role     = (string) ($post['role'] ?? 'user');

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_-]{3,50}$/', $username)) {
            $errors[] = "Username must be 3 to 50 characters (letters, digits, _ or -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = "Invalid email address.";
        }
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters.";
        }
        if (!in_array($role, ['user', 'admin'], true)) {
            $errors[] = "Invalid role.";
        }
        if ($errors) {
            return $errors;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (username, email, password, role)
                 VALUES (:username, :email, :password, :role)'
            );
            $stmt->execute([
                'username' => $username,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => $role,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ["This email or username is already used."];
            }
            throw $e;
        }
        return [];
    }

    // ==============================================================
    // Back-office : changement de rôle et suppression d'un utilisateur
    // ==============================================================
    private function countAdmins(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    /** Règles : pas sur soi-même, et il doit toujours rester un administrateur. @return ?string erreur */
    public function adminSetRole(User $admin, array $post): ?string
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        $id = (int) ($post['id'] ?? 0);
        $role = (string) ($post['role'] ?? '');
        if (!in_array($role, ['user', 'admin'], true)) {
            return "Rôle invalide.";
        }
        if ($id === $admin->getId()) {
            return "Tu ne peux pas modifier ton propre rôle.";
        }
        $st = $this->db->prepare('SELECT role FROM users WHERE id = :id');
        $st->execute(['id' => $id]);
        $actuel = $st->fetchColumn();
        if ($actuel === false) {
            return "Utilisateur introuvable.";
        }
        if ($actuel === 'admin' && $role !== 'admin' && $this->countAdmins() <= 1) {
            return "Il doit rester au moins un administrateur.";
        }
        $this->db->prepare('UPDATE users SET role = :r WHERE id = :id')->execute(['r' => $role, 'id' => $id]);
        return null;
    }

    /** Back-office : l'admin modifie le nom d'utilisateur et l'e-mail d'un utilisateur (table users). @return ?string erreur */
    public function adminUpdateUser(User $admin, array $post): ?string
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        $id = (int) ($post['id'] ?? 0);
        $username = trim((string) ($post['username'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{3,50}$/', $username)) {
            return "Nom d'utilisateur : 3 à 50 caractères (lettres, chiffres, _ ou -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            return "Adresse e-mail invalide.";
        }
        $st = $this->db->prepare('SELECT id FROM users WHERE id = :id');
        $st->execute(['id' => $id]);
        if ($st->fetchColumn() === false) {
            return "Utilisateur introuvable.";
        }
        $st = $this->db->prepare('SELECT id FROM users WHERE (email = :e OR username = :u) AND id <> :id LIMIT 1');
        $st->execute(['e' => $email, 'u' => $username, 'id' => $id]);
        if ($st->fetch()) {
            return "Ce nom d'utilisateur ou cet e-mail est déjà utilisé.";
        }
        $this->db->prepare('UPDATE users SET username = :u, email = :e WHERE id = :id')
            ->execute(['u' => $username, 'e' => $email, 'id' => $id]);
        return null;
    }

    /** Supprime l'utilisateur ; ses déclarations et leurs suivis partent avec lui (ON DELETE CASCADE). @return ?string erreur */
    public function adminDeleteUser(User $admin, array $post): ?string
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        $id = (int) ($post['id'] ?? 0);
        if ($id === $admin->getId()) {
            return "Tu ne peux pas supprimer ton propre compte ici.";
        }
        $st = $this->db->prepare('SELECT role FROM users WHERE id = :id');
        $st->execute(['id' => $id]);
        $role = $st->fetchColumn();
        if ($role === false) {
            return "Utilisateur introuvable.";
        }
        if ($role === 'admin' && $this->countAdmins() <= 1) {
            return "Il doit rester au moins un administrateur.";
        }
        $ph = $this->db->prepare('SELECT photo FROM declarations WHERE user_id = :id AND photo IS NOT NULL');
        $ph->execute(['id' => $id]);
        $photos = $ph->fetchAll(PDO::FETCH_COLUMN);
        $pp = $this->db->prepare('SELECT photo FROM users WHERE id = :id');
        $pp->execute(['id' => $id]);
        $this->supprimerFichierPhoto($pp->fetchColumn() ?: null);
        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
        foreach ($photos as $nom) {
            @unlink(dirname(__DIR__) . '/uploads/' . basename((string) $nom));
        }
        return null;
    }

    /** Supprime son propre compte (mot de passe exigé). Déclarations, suivis et préférences partent en cascade. @return ?string erreur */
    public function deleteOwnAccount(User $user, array $post): ?string
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        if (!password_verify((string) ($post['password'] ?? ''), $user->getPasswordHash())) {
            return "Mot de passe incorrect : le compte n'a pas été supprimé.";
        }
        if ($user->getRole() === 'admin' && $this->countAdmins() <= 1) {
            return "Tu es le seul administrateur : nomme-en un autre avant de supprimer ton compte.";
        }
        $ph = $this->db->prepare('SELECT photo FROM declarations WHERE user_id = :id AND photo IS NOT NULL');
        $ph->execute(['id' => $user->getId()]);
        $photos = $ph->fetchAll(PDO::FETCH_COLUMN);
        $this->supprimerFichierPhoto($user->getPhoto());
        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $user->getId()]);
        foreach ($photos as $nom) {
            @unlink(dirname(__DIR__) . '/uploads/' . basename((string) $nom));
        }
        return null;
    }

    // ==============================================================
    // Profil : modification du nom d'utilisateur et de l'email (en base)
    // ==============================================================
    /** @return string[] liste d'erreurs (vide = profil mis à jour) */
    public function updateProfile(User $user, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $username = trim((string) ($post['username'] ?? ''));
        $email    = trim((string) ($post['email'] ?? ''));

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_-]{3,50}$/', $username)) {
            $errors[] = "Username must be 3 to 50 characters (letters, digits, _ or -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = "Invalid email address.";
        }
        if ($errors) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'SELECT id FROM users WHERE (email = :email OR username = :username) AND id <> :id LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'username' => $username, 'id' => $user->getId()]);
        if ($stmt->fetch()) {
            return ["This email or username is already used."];
        }

        $stmt = $this->db->prepare('UPDATE users SET username = :username, email = :email WHERE id = :id');
        $stmt->execute(['username' => $username, 'email' => $email, 'id' => $user->getId()]);
        return [];
    }

    /** @return string[] liste d'erreurs (vide = mot de passe changé) */
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const PHOTO_MAX = 2 * 1024 * 1024;   // 2 Mo

    /** Supprime un ancien fichier de photo de profil (le nom doit avoir la forme générée par l'application). */
    private function supprimerFichierPhoto(?string $nom): void
    {
        if ($nom !== null && preg_match('/^u_[a-f0-9]{32}\.(jpg|png|webp)$/', $nom)) {
            @unlink(dirname(__DIR__) . '/uploads/' . $nom);
        }
    }

    /** Enregistre la photo de profil envoyée (PNG, JPG ou WEBP, 2 Mo max). @return string[] erreurs */
    public function updatePhoto(User $user, array $post, array $files): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $f = $files['photo'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ["Choisis une image à envoyer."];
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > self::PHOTO_MAX) {
            return ["La photo dépasse 2 Mo."];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return ["La photo n'a pas pu être envoyée."];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
            return ["La photo doit être une image JPG, PNG ou WEBP."];
        }
        $dir = dirname(__DIR__) . '/uploads';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nom = 'u_' . bin2hex(random_bytes(16)) . '.' . self::PHOTO_TYPES[$mime];   // jamais le nom envoyé
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nom)) {
            return ["Impossible d'enregistrer la photo."];
        }
        try {
            $this->db->prepare('UPDATE users SET photo = :p WHERE id = :id')->execute(['p' => $nom, 'id' => $user->getId()]);
        } catch (PDOException $e) {
            @unlink($dir . '/' . $nom);
            return ["La colonne photo manque : réimporte php/sql/schema.sql dans phpMyAdmin."];
        }
        $this->supprimerFichierPhoto($user->getPhoto());
        return [];
    }

    /** Retire la photo de profil. @return string[] erreurs */
    public function removePhoto(User $user, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $this->db->prepare('UPDATE users SET photo = NULL WHERE id = :id')->execute(['id' => $user->getId()]);
        $this->supprimerFichierPhoto($user->getPhoto());
        return [];
    }

    public function changePassword(User $user, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $current = (string) ($post['current_password'] ?? '');
        $new     = (string) ($post['new_password'] ?? '');
        $confirm = (string) ($post['new_password_confirm'] ?? '');

        if (!password_verify($current, $user->getPasswordHash())) {
            return ["Current password is incorrect."];
        }
        if (strlen($new) < 8) {
            return ["Password must be at least 8 characters."];
        }
        if ($new !== $confirm) {
            return ["Passwords do not match."];
        }
        $stmt = $this->db->prepare('UPDATE users SET password = :p WHERE id = :id');
        $stmt->execute(['p' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user->getId()]);
        return [];
    }
}
