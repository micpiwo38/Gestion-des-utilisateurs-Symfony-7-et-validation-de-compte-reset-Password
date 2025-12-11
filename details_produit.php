<?php

declare(strict_types=1);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/bootstrap.css">
    <title>Détail du produit <?= $_GET["id_produit"] ?></title>
</head>

<body>
    <header>
        <nav>
            <?php require_once "navbar.php" ?>
        </nav>
    </header>
    <div class="container">
        <h1 class="text-info">Détails du produit</h1>
    </div>
    <?php
    $host = "localhost";
    $db_name = "base_test";
    $user = "root";
    $password = "";
    try {
        //Instance de la classe PDO + hote + nom de la base de données + encodage des caractères EUROPE
        // +  utilisateur PhpMyAdmin + Mot de passe PhpMyAdmin
        $bdd_connexion = new PDO(
            'mysql:host=' . $host . ';dbname=' . $db_name . ';charset=UTF8',
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION] //Debug en cas d'erreur
        );
        //echo "Connexion à la base de données base_test : SUCCES !";
    } catch (PDOException $e) {
        // Erreur de connexion à PDO MySQL
        die("Erreur de connexion a PDO MySQL !" . $e->getMessage());
    }
    //Ecrire la requète SQL avec le prediquat WHERE + cle de l'url soit : 
    /*
        <a href="details_produit.php?id_produit=<?= $row["id_produit"] ?>" class="btn btn-info">Détails du produit</a>
    */
    $sql = "SELECT 
                p.id_produit,
                p.nom_produit,
                p.description_produit,
                p.prix_produit,

                c.categorie_nom,
                r.reference_nom,

                i.images_nom AS image

            FROM produits p

            LEFT JOIN categories c 
                ON p.produit_categorie = c.categorie_id

            LEFT JOIN produit_references r 
                ON p.produit_reference = r.reference_id

            LEFT JOIN produits_images pi 
                ON p.id_produit = pi.produits_id

            LEFT JOIN images i 
                ON pi.image_id = i.image_id
            WHERE p.id_produit = ?
            ORDER BY p.id_produit DESC LIMIT 1";
    //Creer une requète préparée pour eviter les injections SQL
    $query = $bdd_connexion->prepare($sql);
    //Si id n'existe pas
    if (!isset($_GET['id_produit'])) {
        die("L'id du produit est introuvable !");
    }
    //Récuperer l'id_produit dans l'url et caste en entier => integer
    $id_produit = (int)$_GET["id_produit"];
    //Debug de l'id_produit concerné
    //var_dump($id_produit);
    //Lié l'id de l'URL a la requète = Bind Params
    $query->bindParam(1, $id_produit);
    //Executer la requète
    $query->execute();
    //Parcourir le resultat avec la fonction fetch() PHP
    $produit = $query->fetch();
    //Afficher les champs de la table
    ?>
    <div class="container">
        <ul class="list-group">
            <li class="list-group-item">ID du produit : <?= $produit["id_produit"] ?></li>
            <li class="list-group-item">Nom du produit : <?= $produit["nom_produit"] ?></li>
            <li class="list-group-item">Description : <?= $produit["description_produit"] ?></li>
            <li class="list-group-item">Prix : <?= $produit["prix_produit"] ?> €</li>
            <?php if (!empty($produit["image"])) : ?>
                <li class="list-group-item">
                    <img src="<?= $produit["image"] ?>" width="200">
                </li>
            <?php endif; ?>
            <li class="list-group-item">
                <a class="btn btn-info" href="editer_produit.php?id_produit=<?= $produit["id_produit"] ?>">Éditer</a>
            </li>
            <li class="list-group-item">
                <a class="btn btn-warning" href="supprimer_produit.php?id_produit=<?= $produit["id_produit"] ?>">Supprimer</a>
            </li>
            <li class="list-group-item">
                <a class="btn btn-danger" href="index.php">Retour</a>
            </li>
        </ul>
    </div>
    <?php
    ?>
</body>

</html>