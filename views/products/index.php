<?php
$pageTitle = "Gestion des Produits";
$page = 'products';

require_once __DIR__ . '/../../models/Product.php';

$productModel = new Product();

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['product_id'])) {
        if ($productModel->delete($_POST['product_id'])) {
            $_SESSION['success'] = "Produit supprimé avec succès";
        } else {
            $_SESSION['error'] = "Erreur lors de la suppression";
        }
        header('Location: ' . SITE_URL . '/public/index.php?page=products');
        exit;
    }
}

$products = $productModel->getAll();

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Liste des Produits</h3>
        <a href="<?= SITE_URL ?>/public/index.php?page=products-create" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nouveau Produit
        </a>
    </div>
    <div class="card-body">
        <!-- Search Bar -->
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" 
                   id="searchInput" 
                   class="form-control" 
                   placeholder="Rechercher un produit...">
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Prix d'achat</th>
                        <th>Prix de vente</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--text-light); padding: 40px;">
                                <i class="fas fa-box" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                                Aucun produit enregistré. Commencez par ajouter votre premier produit!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($product['sku'] ?? 'N/A') ?></strong></td>
                                <td><?= htmlspecialchars($product['name']) ?></td>
                                <td><?= htmlspecialchars($product['category_name'] ?? 'Sans catégorie') ?></td>
                                <td class="currency"><?= number_format($product['purchase_price'], 0, ',', ' ') ?></td>
                                <td class="currency"><?= number_format($product['selling_price'], 0, ',', ' ') ?></td>
                                <td>
                                    <?php if ($product['quantity_in_stock'] <= $product['min_stock_level']): ?>
                                        <span class="badge badge-danger">
                                            <?= $product['quantity_in_stock'] ?> ⚠
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-success">
                                            <?= $product['quantity_in_stock'] ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($product['is_active']): ?>
                                        <span class="badge badge-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= SITE_URL ?>/public/index.php?page=products-edit&id=<?= $product['id'] ?>" 
                                       class="btn btn-sm btn-secondary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirmDelete('Voulez-vous vraiment supprimer ce produit ?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="stats-grid" style="margin-top: 20px;">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Produits</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-box"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($products) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Valeur du Stock</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
        <div class="stat-card-value currency">
            <?php 
            $totalValue = 0;
            foreach ($products as $p) {
                $totalValue += $p['purchase_price'] * $p['quantity_in_stock'];
            }
            echo number_format($totalValue, 0, ',', ' ');
            ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Unités en Stock</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-warehouse"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= number_format(array_sum(array_column($products, 'quantity_in_stock'))) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Stock Faible</span>
            <div class="stat-card-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--danger-color);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?php 
            $lowStock = 0;
            foreach ($products as $p) {
                if ($p['quantity_in_stock'] <= $p['min_stock_level']) {
                    $lowStock++;
                }
            }
            echo $lowStock;
            ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>