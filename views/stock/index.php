<?php
$pageTitle = "Gestion du Stock";
$page = 'stock';

require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Database.php';

$productModel = new Product();
$db = Database::getInstance()->getConnection();
// Traiter les ajustements de stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'adjust_stock') {
        try {
            $productId = $_POST['product_id'];
            $newQuantity = $_POST['new_quantity'];
            $notes = $_POST['notes'] ?? '';
            
            $product = $productModel->findById($productId);
            $oldQuantity = $product['quantity_in_stock'];
            $difference = $newQuantity - $oldQuantity;
            
            // Mettre à jour le stock
            $productModel->updateStock($productId, $newQuantity);
            
            // Enregistrer le mouvement
            $movementQuery = "INSERT INTO stock_movements 
                              (product_id, movement_type, quantity, reference_type, user_id, notes) 
                              VALUES (:product_id, :type, :quantity, 'adjustment', :user_id, :notes)";
            $stmt = $db->prepare($movementQuery);
            $stmt->execute([
                ':product_id' => $productId,
                ':type' => $difference > 0 ? 'in' : 'out',
                ':quantity' => abs($difference),
                ':user_id' => $_SESSION['user_id'],
                ':notes' => $notes
            ]);
            
            $_SESSION['success'] = "Stock ajusté avec succès!";
            header('Location: ' . SITE_URL . '/public/index.php?page=stock');
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur: " . $e->getMessage();
        }
    }
}

$products = $productModel->getAll();
$lowStockProducts = $productModel->getLowStockProducts();

// Récupérer les mouvements récents
$movementsQuery = "SELECT sm.*, p.name as product_name, u.full_name as user_name 
                   FROM stock_movements sm 
                   JOIN products p ON sm.product_id = p.id 
                   LEFT JOIN users u ON sm.user_id = u.id 
                   ORDER BY sm.created_at DESC 
                   LIMIT 50";
$recentMovements = $db->query($movementsQuery)->fetchAll();

include __DIR__ . '/../layouts/header.php';
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Produits Suivis</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-box"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($products) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Unités Totales</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-warehouse"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= number_format(array_sum(array_column($products, 'quantity_in_stock'))) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Alertes Stock Bas</span>
            <div class="stat-card-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--danger-color);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($lowStockProducts) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Valeur Stock</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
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
</div>

<!-- Two Column Layout -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
    
    <!-- Current Stock Levels -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Niveaux de Stock</h3>
        </div>
        <div class="card-body">
            <div class="search-bar" style="margin-bottom: 15px;">
                <i class="fas fa-search"></i>
                <input type="text" 
                       id="stockSearch" 
                       class="form-control" 
                       placeholder="Rechercher un produit...">
            </div>

            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table>
                    <thead style="position: sticky; top: 0; background: var(--card-bg); z-index: 1;">
                        <tr>
                            <th>Produit</th>
                            <th>Stock</th>
                            <th>Min</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="stockTableBody">
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($product['name']) ?></strong><br>
                                    <small style="color: var(--text-light);">
                                        <?= htmlspecialchars($product['sku'] ?? 'N/A') ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($product['quantity_in_stock'] <= $product['min_stock_level']): ?>
                                        <span class="badge badge-danger" style="font-size: 14px;">
                                            <?= $product['quantity_in_stock'] ?> ⚠
                                        </span>
                                    <?php elseif ($product['quantity_in_stock'] <= $product['min_stock_level'] * 2): ?>
                                        <span class="badge badge-warning" style="font-size: 14px;">
                                            <?= $product['quantity_in_stock'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-success" style="font-size: 14px;">
                                            <?= $product['quantity_in_stock'] ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $product['min_stock_level'] ?></td>
                                <td>
                                    <?php 
                                    $percentage = $product['min_stock_level'] > 0 
                                        ? ($product['quantity_in_stock'] / $product['min_stock_level']) * 100 
                                        : 100;
                                    ?>
                                    <?php if ($percentage <= 100): ?>
                                        <span style="color: var(--danger-color);">🔴 Critique</span>
                                    <?php elseif ($percentage <= 200): ?>
                                        <span style="color: var(--warning-color);">🟡 Attention</span>
                                    <?php else: ?>
                                        <span style="color: var(--secondary-color);">🟢 OK</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button onclick="openAdjustModal(<?= $product['id'] ?>, '<?= addslashes($product['name']) ?>', <?= $product['quantity_in_stock'] ?>)" 
                                            class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Ajuster
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Movements -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Mouvements Récents</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table>
                    <thead style="position: sticky; top: 0; background: var(--card-bg); z-index: 1;">
                        <tr>
                            <th>Date</th>
                            <th>Produit</th>
                            <th>Type</th>
                            <th>Qté</th>
                            <th>Par</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentMovements)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-light);">
                                    Aucun mouvement enregistré
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentMovements as $movement): ?>
                                <tr>
                                    <td>
                                        <?= date('d/m H:i', strtotime($movement['created_at'])) ?>
                                    </td>
                                    <td>
                                        <small><?= htmlspecialchars($movement['product_name']) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($movement['movement_type'] === 'in'): ?>
                                            <span class="badge badge-success">↑ Entrée</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">↓ Sortie</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= $movement['quantity'] ?></strong></td>
                                    <td>
                                        <small><?= htmlspecialchars($movement['user_name'] ?? 'Système') ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div id="adjustStockModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Ajuster le Stock</h2>
            <span class="close-modal" onclick="closeModal('adjustStockModal')">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="adjust_stock">
            <input type="hidden" name="product_id" id="adjust_product_id">
            
            <div class="form-group">
                <label>Produit</label>
                <input type="text" id="adjust_product_name" class="form-control" readonly>
            </div>

            <div class="form-group">
                <label>Stock Actuel</label>
                <input type="number" id="adjust_current_stock" class="form-control" readonly>
            </div>

            <div class="form-group">
                <label for="new_quantity">Nouveau Stock *</label>
                <input type="number" 
                       id="new_quantity" 
                       name="new_quantity" 
                       class="form-control" 
                       required
                       min="0">
            </div>

            <div class="form-group">
                <label for="notes">Raison de l'ajustement</label>
                <textarea id="notes" 
                          name="notes" 
                          class="form-control" 
                          rows="3"
                          placeholder="Ex: Inventaire, correction d'erreur, produits endommagés..."></textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('adjustStockModal')">
                    Annuler
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Search functionality
document.getElementById('stockSearch').addEventListener('input', function(e) {
    const search = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#stockTableBody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(search) ? '' : 'none';
    });
});

// Open adjust modal
function openAdjustModal(productId, productName, currentStock) {
    document.getElementById('adjust_product_id').value = productId;
    document.getElementById('adjust_product_name').value = productName;
    document.getElementById('adjust_current_stock').value = currentStock;
    document.getElementById('new_quantity').value = currentStock;
    openModal('adjustStockModal');
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>