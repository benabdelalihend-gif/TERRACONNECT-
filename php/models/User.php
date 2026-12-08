<?php
declare(strict_types=1);

final class User
{
    public function __construct(
        private int $id,
        private string $username,
        private string $email,
        private string $passwordHash,
        private string $role,
        private string $createdAt = '',
        private ?string $photo = null
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['username'],
            (string) $row['email'],
            (string) $row['password'],
            (string) $row['role'],
            (string) ($row['created_at'] ?? ''),
            isset($row['photo']) && $row['photo'] !== '' ? (string) $row['photo'] : null
        );
    }

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getRole(): string { return $this->role; }
    public function getCreatedAt(): string { return $this->createdAt; }
    /** Attribut style de l'avatar : la photo en fond (le nom est validé), sinon rien (initiales). */
    public static function avatarStyle(?string $photo): string
    {
        if ($photo === null || !preg_match('/^u_[a-f0-9]{32}\.(jpg|png|webp)$/', $photo)) {
            return '';
        }
        return ' style="background:url(\'uploads/' . $photo . '\') center/cover no-repeat;color:transparent"';
    }

    /** Nom du fichier de la photo de profil (dans php/uploads/), ou null. */
    public function getPhoto(): ?string { return $this->photo; }
}
