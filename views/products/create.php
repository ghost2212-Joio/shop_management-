<?php
$pageTitle = "Nouveau Produit";
$page = 'products';

require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Database.php';

$productModel = new Product();
$db = Database::getInstance()->getConnection();

// Récupérer les catégories
$categoriesQuery = "SELECT * FROM categories ORDER BY name";
$categories = $db->query($categoriesQuery)->fetchAll();

// Traiter le formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = [
            'name' => $_POST['name'],
            'description' => $_POST['description'],
            'category_id' => $_POST['category_id'] ?: null,
            'sku' => $_POST['sku'],
            'barcode' => $_POST['barcode'],
            'purchase_price' => $_POST['purchase_price'],
            'selling_price' => $_POST['selling_price'],
            'quantity' => $_POST['quantity'],
            'min_stock_level' => $_POST['min_stock_level']
        ];

        $productId = $productModel->create($data);
        
        if ($productId) {
            $_SESSION['success'] = "Produit créé avec succès!";
            header('Location: ' . SITE_URL . '/public/index.php?page=products');
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur: " . $e->getMessage();
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Ajouter un Nouveau Produit</h3>
        <a href="<?= SITE_URL ?>/public/index.php?page=products" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" id="productForm">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                
                <!-- Informations de base -->
                <div>
                    <h4 style="margin-bottom: 15px; color: var(--primary-color);">
                        <i class="fas fa-info-circle"></i> Informations de base
                    </h4>
                    
                    <div class="form-group">
                        <label for="name">Nom du produit *</label>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               class="form-control" 
                               required
                               placeholder="Ex: Smartphone XY Pro">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-control" 
                                  rows="3"
                                  placeholder="Description détaillée du produit..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Catégorie</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">-- Sélectionner une catégorie --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>">
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Codes et identifiants -->
                <div>
                    <h4 style="margin-bottom: 15px; color: var(--primary-color);">
                        <i class="fas fa-barcode"></i> Codes et Identifiants
                    </h4>
                    
                    <div class="form-group">
                        <label for="sku">Code SKU *</label>
                        <input type="text" 
                               id="sku" 
                               name="sku" 
                               class="form-control" 
                               required
                               placeholder="Ex: PROD-001">
                    </div>

                    <div class="form-group">
                        <label for="barcode">Code-barres</label>
                        <input type="text" 
                               id="barcode" 
                               name="barcode" 
                               class="form-control"
                               placeholder="Code-barres du produit">
                    </div>
                </div>

                <!-- Prix -->
                <div>
                    <h4 style="margin-bottom: 15px; color: var(--primary-color);">
                        <i class="fas fa-dollar-sign"></i> Prix
                    </h4>
                    
                    <div class="form-group">
                        <label for="purchase_price">Prix d'achat (FCFA) *</label>
                        <input type="number" 
                               id="purchase_price" 
                               name="purchase_price" 
                               class="form-control" 
                               required
                               min="0"
                               step="0.01"
                               placeholder="0">
                    </div>

                    <div class="form-group">
                        <label for="selling_price">Prix de vente (FCFA) *</label>
                        <input type="number" 
                               id="selling_price" 
                               name="selling_price" 
                               class="form-control" 
                               required
                               min="0"
                               step="0.01"
                               placeholder="0">
                    </div>

                    <div id="profitMargin" style="padding: 10px; background: var(--light-bg); border-radius: 8px; margin-top: 10px;">
                        <small style="color: var(--text-light);">
                            Marge bénéficiaire: <strong style="color: var(--secondary-color);">0%</strong>
                        </small>
                    </div>
                </div>

                <!-- Stock -->
                <div>
                    <h4 style="margin-bottom: 15px; color: var(--primary-color);">
                        <i class="fas fa-warehouse"></i> Gestion du Stock
                    </h4>
                    
                    <div class="form-group">
                        <label for="quantity">Quantité initiale *</label>
                        <input type="number" 
                               id="quantity" 
                               name="quantity" 
                               class="form-control" 
                               required
                               min="0"
                               value="0"
                               placeholder="0">
                    </div>

                    <div class="form-group">
                        <label for="min_stock_level">Stock minimum *</label>
                        <input type="number" 
                               id="min_stock_level" 
                               name="min_stock_level" 
                               class="form-control" 
                               required
                               min="0"
                               value="10"
                               placeholder="10">
                        <small style="color: var(--text-light);">
                            Niveau de stock minimum avant alerte
                        </small>
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer le Produit
                </button>
                <a href="<?= SITE_URL ?>/public/index.php?page=products" class="btn btn-secondary">
                    Annuler
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Calculer la marge bénéficiaire
const purchaseInput = document.getElementById('purchase_price');
const sellingInput = document.getElementById('selling_price');
const profitMargin = document.getElementById('profitMargin');

function calculateMargin() {
    const purchase = parseFloat(purchaseInput.value) || 0;
    const selling = parseFloat(sellingInput.value) || 0;
    
    if (purchase > 0) {
        const margin = ((selling - purchase) / purchase * 100).toFixed(2);
        const color = margin > 0 ? 'var(--secondary-color)' : 'var(--danger-color)';
        profitMargin.innerHTML = `<small style="color: var(--text-light);">Marge bénéficiaire: <strong style="color: ${color};">${margin}%</strong></small>`;
    }
}

purchaseInput.addEventListener('input', calculateMargin);
sellingInput.addEventListener('input', calculateMargin);
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>