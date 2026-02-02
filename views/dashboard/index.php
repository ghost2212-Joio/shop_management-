<?php
$pageTitle = "Tableau de bord";
$page = 'dashboard';

require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Sale.php';

$productModel = new Product();
$saleModel = new Sale();

// Statistiques
$todayStats = $saleModel->getTodayStats();
$allProducts = $productModel->getAll();
$lowStockProducts = $productModel->getLowStockProducts();
$recentSales = $saleModel->getAll(10);

$totalProducts = count($allProducts);
$totalStock = array_sum(array_column($allProducts, 'quantity_in_stock'));

include __DIR__ . '/../layouts/header.php';
?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Ventes du jour</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= $todayStats['total_sales'] ?></div>
        <div class="stat-card-footer">
            <span class="trend-up">↑ Transactions aujourd'hui</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Revenu du jour</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
        <div class="stat-card-value currency"><?= number_format($todayStats['total_revenue'], 0, ',', ' ') ?></div>
        <div class="stat-card-footer">
            <span class="trend-up">↑ FCFA aujourd'hui</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Produits en stock</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-box"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= $totalProducts ?></div>
        <div class="stat-card-footer">
            Total: <?= number_format($totalStock) ?> unités
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Alerte stock bas</span>
            <div class="stat-card-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--danger-color);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($lowStockProducts) ?></div>
        <div class="stat-card-footer">
            <span class="trend-down">⚠ Produits à réapprovisionner</span>
        </div>
    </div>
</div>

<!-- Two Columns Layout -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
    
    <!-- Recent Sales -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Ventes récentes</h3>
            <a href="<?= SITE_URL ?>/public/index.php?page=sales" class="btn btn-sm btn-primary">
                Voir tout
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Client</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentSales)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--text-light);">
                                    Aucune vente enregistrée
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentSales as $sale): ?>
                                <tr>
                                    <td><?= $sale['id'] ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td>
                                    <td><?= htmlspecialchars($sale['customer_name'] ?? 'Client anonyme') ?></td>
                                    <td class="currency"><?= number_format($sale['total_amount'], 0, ',', ' ') ?></td>
                                    <td>
                                        <?php if ($sale['status'] === 'completed'): ?>
                                            <span class="badge badge-success">Complétée</span>
                                        <?php elseif ($sale['status'] === 'pending'): ?>
                                            <span class="badge badge-warning">En attente</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Annulée</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Alertes stock faible</h3>
            <a href="<?= SITE_URL ?>/public/index.php?page=stock" class="btn btn-sm btn-primary">
                Gérer le stock
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Stock</th>
                            <th>Min</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStockProducts)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--text-light);">
                                    ✅ Tous les stocks sont bons
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($lowStockProducts, 0, 5) as $product): ?>
                                <tr>
                                    <td><?= htmlspecialchars($product['name']) ?></td>
                                    <td>
                                        <span class="badge badge-danger">
                                            <?= $product['quantity_in_stock'] ?>
                                        </span>
                                    </td>
                                    <td><?= $product['min_stock_level'] ?></td>
                                    <td>
                                        <a href="<?= SITE_URL ?>/public/index.php?page=purchases" 
                                           class="btn btn-sm btn-primary">
                                            Commander
                                        </a>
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

<!-- Quick Actions -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title">Actions rapides</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <a href="<?= SITE_URL ?>/public/index.php?page=sales-create" 
               class="btn btn-primary" style="padding: 20px;">
                <i class="fas fa-cash-register"></i><br>
                Nouvelle Vente
            </a>
            <a href="<?= SITE_URL ?>/public/index.php?page=products-create" 
               class="btn btn-secondary" style="padding: 20px;">
                <i class="fas fa-plus-circle"></i><br>
                Nouveau Produit
            </a>
            <a href="<?= SITE_URL ?>/public/index.php?page=purchases" 
               class="btn btn-primary" style="padding: 20px; background: var(--warning-color);">
                <i class="fas fa-truck"></i><br>
                Nouvel Achat
            </a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="<?= SITE_URL ?>/public/index.php?page=reports" 
               class="btn btn-secondary" style="padding: 20px; background: var(--danger-color);">
                <i class="fas fa-chart-bar"></i><br>
                Voir Rapports
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>