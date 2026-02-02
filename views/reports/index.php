<?php
$pageTitle = "Rapports et Statistiques";
$page = 'reports';

require_once __DIR__ . '/../../models/Sale.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Database.php';

$saleModel = new Sale();
$productModel = new Product();
$db = Database::getInstance()->getConnection();

// Période par défaut : 30 derniers jours
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Stats globales
$salesStats = $saleModel->getSalesByDateRange($startDate, $endDate);
$allSales = $saleModel->getAll();
$allProducts = $productModel->getAll();

// Calculs
$totalRevenue = array_sum(array_column($allSales, 'total_amount'));
$totalSales = count($allSales);
$averageSale = $totalSales > 0 ? $totalRevenue / $totalSales : 0;

// Top produits
$topProductsQuery = "SELECT p.name, SUM(si.quantity) as total_sold, SUM(si.total_price) as revenue
                     FROM sale_items si
                     JOIN products p ON si.product_id = p.id
                     JOIN sales s ON si.sale_id = s.id
                     WHERE s.sale_date BETWEEN :start AND :end
                     GROUP BY p.id, p.name
                     ORDER BY total_sold DESC
                     LIMIT 10";
$stmt = $db->prepare($topProductsQuery);
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$topProducts = $stmt->fetchAll();

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Rapports et Analyses</h3>
        <form method="GET" style="display: flex; gap: 10px; align-items: center;">
            <input type="hidden" name="page" value="reports">
            <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>" style="width: auto;">
            <span>à</span>
            <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>" style="width: auto;">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-filter"></i> Filtrer
            </button>
        </form>
    </div>
</div>

<!-- Stats Globales -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Revenu Total</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
        <div class="stat-card-value currency"><?= number_format($totalRevenue, 0, ',', ' ') ?></div>
        <div class="stat-card-footer">Toutes ventes confondues</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Nombre de Ventes</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= $totalSales ?></div>
        <div class="stat-card-footer">Transactions totales</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Vente Moyenne</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
        <div class="stat-card-value currency"><?= number_format($averageSale, 0, ',', ' ') ?></div>
        <div class="stat-card-footer">Par transaction</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Produits en Stock</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-box"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($allProducts) ?></div>
        <div class="stat-card-footer">Produits actifs</div>
    </div>
</div>

<!-- Deux colonnes -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
    
    <!-- Ventes par jour -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Ventes par Jour (<?= date('d/m/Y', strtotime($startDate)) ?> - <?= date('d/m/Y', strtotime($endDate)) ?>)</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Ventes</th>
                            <th>Revenu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($salesStats)): ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--text-light);">
                                    Aucune vente dans cette période
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($salesStats as $stat): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($stat['date'])) ?></td>
                                    <td><strong><?= $stat['total_sales'] ?></strong></td>
                                    <td class="currency"><?= number_format($stat['revenue'], 0, ',', ' ') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Produits -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Top 10 Produits Vendus</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Quantité</th>
                            <th>Revenu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topProducts)): ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--text-light);">
                                    Aucune donnée disponible
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topProducts as $product): ?>
                                <tr>
                                    <td><?= htmlspecialchars($product['name']) ?></td>
                                    <td><strong><?= $product['total_sold'] ?></strong></td>
                                    <td class="currency"><?= number_format($product['revenue'], 0, ',', ' ') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Boutons Export -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title">Exporter les Données</h3>
    </div>
    <div class="card-body">
        <div style="display: flex; gap: 15px;">
            <button class="btn btn-secondary" onclick="alert('Fonctionnalité à implémenter : Export PDF')">
                <i class="fas fa-file-pdf"></i> Exporter en PDF
            </button>
            <button class="btn btn-secondary" onclick="alert('Fonctionnalité à implémenter : Export Excel')">
                <i class="fas fa-file-excel"></i> Exporter en Excel
            </button>
            <button class="btn btn-secondary" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimer
            </button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>