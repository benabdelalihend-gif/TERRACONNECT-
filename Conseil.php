<?php
declare(strict_types=1);

// Classe modèle : toutes les requêtes SQL des conseils
final class Conseil
{
    public function __construct(private PDO $db) {}

    public function categories(): array
    {
        return $this->db->query('SELECT id, nom FROM categories_conseils ORDER BY nom')->fetchAll();
    }

    // Liste avec JOINTURE entre les deux tables
    public function lister(): array
    {
        return $this->db->query(
            'SELECT c.id, c.titre, c.contenu, c.categorie_id, k.nom AS categorie
             FROM conseils c
             INNER JOIN categories_conseils k ON k.id = c.categorie_id
             ORDER BY c.id DESC'
        )->fetchAll();
    }

    public function ajouter(int $categorie, string $titre, string $contenu): void
    {
        $this->db->prepare('INSERT INTO conseils (categorie_id, titre, contenu) VALUES (?, ?, ?)')
                 ->execute([$categorie, $titre, $contenu]);
    }

    public function modifier(int $id, int $categorie, string $titre, string $contenu): void
    {
        $this->db->prepare('UPDATE conseils SET categorie_id = ?, titre = ?, contenu = ? WHERE id = ?')
                 ->execute([$categorie, $titre, $contenu, $id]);
    }

    public function supprimer(int $id): void
    {
        $this->db->prepare('DELETE FROM conseils WHERE id = ?')->execute([$id]);
    }
}
