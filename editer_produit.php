<?php

declare(strict_types=1);

// --- Sécurité : vérifier l'ID ---
if (!isset($_GET["id_produit"])) {
    die("Aucun produit sélectionné.");
}
$id_produit = (int) $_GET["id_produit"];

// --- Connexion BDD ---
$host = "localhost";
$db_name = "base_test";
$user = "root";
$password = "";
$upload_dir = 'assets/images/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

try {
    $bdd = new PDO(
        "mysql:host=$host;dbname=$db_name;charset=UTF8",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

// --- Récupérer catégories ---
$categories = $bdd->query("SELECT * FROM categories ORDER BY categorie_nom")->fetchAll(PDO::FETCH_ASSOC);

// --- Récupérer le produit ---
$sql_prod = "SELECT p.*, r.reference_nom
             FROM produits p
             LEFT JOIN produit_references r ON r.reference_id = p.produit_reference
             WHERE p.id_produit = ?";
$stmt = $bdd->prepare($sql_prod);
$stmt->execute([$id_produit]);
$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) die("Produit introuvable !");

// --- Récupérer ses images ---
$sql_img = "SELECT images.image_id, images.images_nom
            FROM images
            INNER JOIN produits_images pi ON pi.image_id = images.image_id
            WHERE pi.produits_id = ?";
$images = $bdd->prepare($sql_img);
$images->execute([$id_produit]);
$images = $images->fetchAll(PDO::FETCH_ASSOC);

// ----------------------------------------------
// ----------- TRAITEMENT DU FORMULAIRE ---------
// ----------------------------------------------

if (isset($_POST["bouton_editer"])) {

    $bdd->beginTransaction();

    try {
        // Nettoyage champs
        $nom = trim($_POST["nom_produit"]);
        $desc = trim($_POST["description_produit"]);
        $prix = floatval($_POST["prix_produit"]);
        $cat = intval($_POST["produit_categorie"]);
        $reference = trim($_POST["reference_nom"]);

        // 1️⃣ Vérifier ou créer la référence
        $stmt = $bdd->prepare("SELECT reference_id FROM produit_references WHERE reference_nom=?");
        $stmt->execute([$reference]);
        $ref = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ref) {
            $ref_id = $ref["reference_id"];
        } else {
            $insert = $bdd->prepare("INSERT INTO produit_references(reference_nom) VALUES (?)");
            $insert->execute([$reference]);
            $ref_id = $bdd->lastInsertId();
        }

        // 2️⃣ Mise à jour du produit
        $update = $bdd->prepare("UPDATE produits 
            SET nom_produit=?, description_produit=?, prix_produit=?, produit_categorie=?, produit_reference=?
            WHERE id_produit=?");

        $update->execute([
            $nom,
            $desc,
            $prix,
            $cat,
            $ref_id,
            $id_produit
        ]);

        // 3️⃣ Suppression des images cochées
        if (!empty($_POST["delete_images"])) {
            foreach ($_POST["delete_images"] as $img_id) {

                // Récupérer chemin de l'image
                $stmt = $bdd->prepare("SELECT images_nom FROM images WHERE image_id=?");
                $stmt->execute([$img_id]);
                $file = $stmt->fetchColumn();

                if ($file && file_exists($file)) unlink($file);

                // Supprimer lien N:M
                $bdd->prepare("DELETE FROM produits_images WHERE image_id=?")->execute([$img_id]);

                // Supprimer image table
                $bdd->prepare("DELETE FROM images WHERE image_id=?")->execute([$img_id]);
            }
        }

        // 4️⃣ Ajout de nouvelles images
        if (!empty($_FILES["product_images"]["name"][0])) {
            $files = $_FILES["product_images"];

            for ($i = 0; $i < count($files["name"]); $i++) {

                if ($files["error"][$i] === 0) {

                    $ext = pathinfo($files["name"][$i], PATHINFO_EXTENSION);
                    $new_name = uniqid("img_", true) . "." . $ext;
                    $dest = $upload_dir . $new_name;

                    if (move_uploaded_file($files["tmp_name"][$i], $dest)) {

                        $bdd->prepare("INSERT INTO images(images_nom) VALUES (?)")
                            ->execute([$dest]);
                        $image_id = $bdd->lastInsertId();

                        $bdd->prepare("INSERT INTO produits_images(produits_id, image_id) VALUES (?, ?)")
                            ->execute([$id_produit, $image_id]);
                    }
                }
            }
        }

        $bdd->commit();
        header("Location: details_produit.php?id_produit=$id_produit&success=edit");
        exit();
    } catch (Exception $e) {
        $bdd->rollBack();
        echo "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/bootstrap.css">
    <title>Modifier le produit</title>
</head>

<body>
    <div class="container w-50 mt-4 p-4 shadow">

        <h1 class="text-primary">Éditer un produit</h1>

        <form method="POST" enctype="multipart/form-data">

            <label>Nom</label>
            <input type="text" name="nom_produit" class="form-control" value="<?= htmlspecialchars($produit["nom_produit"]) ?>" required>

            <label>Description</label>
            <textarea name="description_produit" class="form-control" rows="4" required><?= htmlspecialchars($produit["description_produit"]) ?></textarea>

            <label>Prix</label>
            <input type="number" step="0.01" name="prix_produit" value="<?= $produit["prix_produit"] ?>" class="form-control" required>

            <label>Référence</label>
            <input type="text" name="reference_nom" value="<?= htmlspecialchars($produit["reference_nom"]) ?>" class="form-control" required>

            <label>Catégorie</label>
            <select name="produit_categorie" class="form-control" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['categorie_id'] ?>"
                        <?= $cat['categorie_id'] == $produit["produit_categorie"] ? "selected" : "" ?>>
                        <?= htmlspecialchars($cat['categorie_nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <h3 class="mt-4">Images actuelles</h3>

            <?php foreach ($images as $img): ?>
                <div class="mb-2">
                    <img src="<?= $img["images_nom"] ?>" width="100">
                    <label>
                        <input type="checkbox" name="delete_images[]" value="<?= $img["image_id"] ?>"> Supprimer
                    </label>
                </div>
            <?php endforeach; ?>

            <label class="mt-3">Ajouter de nouvelles images</label>
            <input type="file" name="product_images[]" class="form-control" multiple accept="image/*">

            <button type="submit" name="bouton_editer" class="btn btn-success mt-4">Mettre à jour</button>
            <a href="details_produit.php?id_produit=<?= $id_produit ?>" class="btn btn-danger mt-4">Annuler</a>

        </form>

    </div>
</body>

</html>