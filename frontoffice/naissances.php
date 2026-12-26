<?php
declare(strict_types=1);
require_once __DIR__ . '/../modules/dechets/config/bootstrap.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - Naissances animales</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/theme.js"></script>
    <script src="../js/topbar.js" defer></script>
    <script src="../js/menu-profil.js" defer></script>
</head>
<body>

<aside class="sidebar" data-actif="naissances"></aside>
    <script src="../js/menu.js"></script>

    <div class="contenu">
<?php require __DIR__ . '/_topbar.php'; ?>

<main>
    <section class="entete">
        <h1>Gestion des naissances animales</h1>
        <p>Enregistrez les naissances et suivez l'historique des animaux.</p>
    </section>

    <section class="carte">
        <h2>Enregistrer une naissance</h2>

        <form>
            <div class="form-group">
                <label>Espèce animale</label>
                <select>
                    <option>Choisir une espèce</option>
                    <option>Bovin</option>
                    <option>Ovin</option>
                    <option>Caprin</option>
                    <option>Autre</option>
                </select>
            </div>

            <div class="form-group">
                <label>Nom ou numéro de l'animal</label>
                <input type="text" placeholder="Ex : A001">
            </div>

            <div class="form-group">
                <label>Date de naissance</label>
                <input type="date">
            </div>

            <div class="form-group">
                <label>Sexe</label>
                <select>
                    <option>Choisir</option>
                    <option>Mâle</option>
                    <option>Femelle</option>
                </select>
            </div>

            <div class="form-group">
                <label>Numéro de la mère</label>
                <input type="text" placeholder="Numéro de la mère">
            </div>

            <div class="form-group">
                <label>État de santé</label>
                <select>
                    <option>Choisir un état</option>
                    <option>Bon</option>
                    <option>À surveiller</option>
                    <option>Nécessite un suivi vétérinaire</option>
                </select>
            </div>

            <div class="form-group full">
                <label>Observations</label>
                <textarea placeholder="Informations supplémentaires..."></textarea>
            </div>

            <div class="form-group full">
                <button type="button">Enregistrer la naissance</button>
            </div>
        </form>
    </section>

    <section class="carte">
        <h2>Historique des naissances</h2>

        <table>
            <tr>
                <th>Numéro</th>
                <th>Espèce</th>
                <th>Date</th>
                <th>Sexe</th>
                <th>Santé</th>
            </tr>
            <tr>
                <td>A001</td>
                <td>Bovin</td>
                <td>08/11/2026</td>
                <td>Femelle</td>
                <td><span class="tag">Bon</span></td>
            </tr>
            <tr>
                <td>B002</td>
                <td>Ovin</td>
                <td>11/11/2026</td>
                <td>Mâle</td>
                <td><span class="tag">Bon</span></td>
            </tr>
        </table>
    </section>
</main>

<footer>© 2026 TerraConnect - Agriculture durable</footer>
    </div>

</body>
</html>
