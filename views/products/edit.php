<?php
$pageTitle = "Modifier Produit";
$page = 'products';

require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Database.php';

$productModel = new Product();
$db = Database::getInstance()->getConnection();
// Vérifier l'ID du produit
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Produit non spécifié";
    header('Location: ' . SITE_URL . '/public/index.php?page=products');
    exit;
}

$productId = $_GET['id'];
$product = $productModel->findById($productId);

if (!$product) {
    $_SESSION['error'] = "Produit introuvable";
    header('Location: ' . SITE_URL . '/public/index.php?page=products');
    exit;
}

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
            'min_stock_level' => $_POST['min_stock_level']
        ];

        if ($productModel->update($productId, $data)) {
            $_SESSION['success'] = "Produit modifié avec succès!";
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
        <h3 class="card-title">Modifier le Produit</h3>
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
                               value="<?= htmlspecialchars($product['name']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-control" 
                                  rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Catégorie</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">-- Sélectionner une catégorie --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" 
                                        <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>>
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
                               value="<?= htmlspecialchars($product['sku'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="barcode">Code-barres</label>
                        <input type="text" 
                               id="barcode" 
                               name="barcode" 
                               class="form-control"
                               value="<?= htmlspecialchars($product['barcode'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Stock Actuel</label>
                        <div style="padding: 12px; background: var(--light-bg); border-radius: 8px; border: 2px solid var(--border-color);">
                            <strong style="font-size: 18px; color: var(--primary-color);">
                                <?= $product['quantity_in_stock'] ?> unités
                            </strong>
                            <br>
                            <small style="color: var(--text-light);">
                                Pour modifier le stock, utilisez la page "Stock"
                            </small>
                        </div>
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
                               value="<?= $product['purchase_price'] ?>">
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
                               value="<?= $product['selling_price'] ?>">
                    </div>

                    <div id="profitMargin" style="padding: 10px; background: var(--light-bg); border-radius: 8px;">
                        <!-- Calculated by JavaScript -->
                    </div>
                </div>

                <!-- Stock Settings -->
                <div>
                    <h4 style="margin-bottom: 15px; color: var(--primary-color);">
                        <i class="fas fa-warehouse"></i> Paramètres du Stock
                    </h4>
                    
                    <div class="form-group">
                        <label for="min_stock_level">Stock minimum *</label>
                        <input type="number" 
                               id="min_stock_level" 
                               name="min_stock_level" 
                               class="form-control" 
                               required
                               min="0"
                               value="<?= $product['min_stock_level'] ?>">
                        <small style="color: var(--text-light);">
                            Niveau de stock minimum avant alerte
                        </small>
                    </div>

                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px; margin-top: 15px;">
                        <strong>Informations supplémentaires :</strong>
                        <ul style="margin: 10px 0; padding-left: 20px; color: var(--text-light); font-size: 14px;">
                            <li>Date de création : <?= date('d/m/Y', strtotime($product['created_at'])) ?></li>
                            <li>Dernière modification : <?= date('d/m/Y', strtotime($product['updated_at'])) ?></li>
                            <li>Statut : 
                                <?= $product['is_active'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer les Modifications
                </button>
                <a href="<?= SITE_URL ?>/public/index.php?page=products" class="btn btn-secondary">
                    Annuler
                </a>
                <div style="flex: 1;"></div>
                <button type="button" 
                        class="btn btn-danger" 
                        onclick="if(confirmDelete('Voulez-vous vraiment supprimer ce produit ?')) { 
                            const form = document.createElement('form'); 
                            form.method = 'POST'; 
                            form.action = '<?= SITE_URL ?>/public/index.php?page=products'; 
                            form.innerHTML = '<input type=\'hidden\' name=\'action\' value=\'delete\'><input type=\'hidden\' name=\'product_id\' value=\'<?= $product['id'] ?>\'>'; 
                            document.body.appendChild(form); 
                            form.submit(); 
                        }">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Historique des mouvements de stock -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title">Historique des Mouvements de Stock</h3>
    </div>
    <div class="card-body">
        <?php
        $movementsQuery = "SELECT sm.*, u.full_name as user_name 
                          FROM stock_movements sm 
                          LEFT JOIN users u ON sm.user_id = u.id 
                          WHERE sm.product_id = :product_id 
                          ORDER BY sm.created_at DESC 
                          LIMIT 20";
        $stmt = $db->prepare($movementsQuery);
        $stmt->execute([':product_id' => $productId]);
        $movements = $stmt->fetchAll();
        ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Quantité</th>
                        <th>Référence</th>
                        <th>Par</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-light);">
                                Aucun mouvement enregistré pour ce produit
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movements as $movement): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($movement['created_at'])) ?></td>
                                <td>
                                    <?php if ($movement['movement_type'] === 'in'): ?>
                                        <span class="badge badge-success">↑ Entrée</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">↓ Sortie</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= $movement['quantity'] ?></strong></td>
                                <td>
                                    <?php
                                    $refTypes = [
                                        'purchase' => '🛒 Achat',
                                        'sale' => '💰 Vente',
                                        'adjustment' => '⚙️ Ajustement'
                                    ];
                                    echo $refTypes[$movement['reference_type']] ?? $movement['reference_type'];
                                    if ($movement['reference_id']) {
                                        echo " #" . $movement['reference_id'];
                                    }
                                    ?>
                                </td>
                                <td><?= htmlspecialchars($movement['user_name'] ?? 'Système') ?></td>
                                <td>
                                    <small><?= htmlspecialchars($movement['notes'] ?? '-') ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
        const profit = selling - purchase;
        const color = margin > 0 ? 'var(--secondary-color)' : 'var(--danger-color)';
        
        profitMargin.innerHTML = `
            <small style="color: var(--text-light);">
                Marge bénéficiaire: <strong style="color: ${color};">${margin}%</strong><br>
                Profit par unité: <strong style="color: ${color};">${formatCurrency(profit)}</strong>
            </small>
        `;
    }
}

purchaseInput.addEventListener('input', calculateMargin);
sellingInput.addEventListener('input', calculateMargin);

// Calculer au chargement
calculateMargin();
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>