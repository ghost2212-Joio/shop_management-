<?php
$pageTitle = "Historique des Ventes";
$page = 'sales';

require_once __DIR__ . '/../../models/Sale.php';

$saleModel = new Sale();

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Toutes les Ventes</h3>
        <a href="<?= SITE_URL ?>/public/index.php?page=sales-create" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nouvelle Vente
        </a>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" 
                       id="searchInput" 
                       class="form-control" 
                       placeholder="Rechercher...">
            </div>
            
            <select id="statusFilter" class="form-control" onchange="filterSales()">
                <option value="">Tous les statuts</option>
                <option value="completed">Complétées</option>
                <option value="pending">En attente</option>
                <option value="cancelled">Annulées</option>
            </select>

            <select id="paymentFilter" class="form-control" onchange="filterSales()">
                <option value="">Tous les paiements</option>
                <option value="cash">Espèces</option>
                <option value="card">Carte</option>
                <option value="mobile">Mobile Money</option>
                <option value="check">Chèque</option>
            </select>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table id="salesTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Vendeur</th>
                        <th>Sous-total</th>
                        <th>Remise</th>
                        <th>TVA</th>
                        <th>Total</th>
                        <th>Paiement</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 40px; color: var(--text-light);">
                                <i class="fas fa-shopping-cart" style="font-size: 48px; display: block; margin-bottom: 10px;"></i>
                                Aucune vente enregistrée
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr data-status="<?= $sale['status'] ?>" data-payment="<?= $sale['payment_method'] ?>">
                                <td><strong>#<?= $sale['id'] ?></strong></td>
                                <td><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td>
                                <td><?= htmlspecialchars($sale['customer_name'] ?? 'Client anonyme') ?></td>
                                <td><?= htmlspecialchars($sale['seller_name']) ?></td>
                                <td class="currency"><?= number_format($sale['subtotal'], 0, ',', ' ') ?></td>
                                <td class="currency"><?= number_format($sale['discount'], 0, ',', ' ') ?></td>
                                <td class="currency"><?= number_format($sale['tax'], 0, ',', ' ') ?></td>
                                <td class="currency"><strong><?= number_format($sale['total_amount'], 0, ',', ' ') ?></strong></td>
                                <td>
                                    <?php
                                    $paymentIcons = [
                                        'cash' => '💵 Espèces',
                                        'card' => '💳 Carte',
                                        'mobile' => '📱 Mobile',
                                        'check' => '📝 Chèque'
                                    ];
                                    echo $paymentIcons[$sale['payment_method']] ?? $sale['payment_method'];
                                    ?>
                                </td>
                                <td>
                                    <?php if ($sale['status'] === 'completed'): ?>
                                        <span class="badge badge-success">✓ Complétée</span>
                                    <?php elseif ($sale['status'] === 'pending'): ?>
                                        <span class="badge badge-warning">⏳ En attente</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">✗ Annulée</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button onclick="viewSaleDetails(<?= $sale['id'] ?>)" 
                                            class="btn btn-sm btn-secondary">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="printInvoice(<?= $sale['id'] ?>)" 
                                            class="btn btn-sm btn-primary">
                                        <i class="fas fa-print"></i>
                                    </button>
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
            <span class="stat-card-title">Total Ventes</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($sales) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Revenu Total</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
        <div class="stat-card-value currency">
            <?= number_format(array_sum(array_column($sales, 'total_amount')), 0, ',', ' ') ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Vente Moyenne</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
        <div class="stat-card-value currency">
            <?php 
            $avg = count($sales) > 0 ? array_sum(array_column($sales, 'total_amount')) / count($sales) : 0;
            echo number_format($avg, 0, ',', ' ');
            ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Ventes Complétées</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?php 
            $completed = array_filter($sales, fn($s) => $s['status'] === 'completed');
            echo count($completed);
            ?>
        </div>
    </div>
</div>

<!-- Sale Details Modal -->
<div id="saleDetailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Détails de la Vente</h2>
            <span class="close-modal" onclick="closeModal('saleDetailsModal')">&times;</span>
        </div>
        <div id="saleDetailsContent">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>
</div>

<script>
function filterSales() {
    const statusFilter = document.getElementById('statusFilter').value;
    const paymentFilter = document.getElementById('paymentFilter').value;
    const rows = document.querySelectorAll('#salesTable tbody tr');
    
    rows.forEach(row => {
        const status = row.dataset.status;
        const payment = row.dataset.payment;
        
        const statusMatch = !statusFilter || status === statusFilter;
        const paymentMatch = !paymentFilter || payment === paymentFilter;
        
        row.style.display = (statusMatch && paymentMatch) ? '' : 'none';
    });
}

function viewSaleDetails(saleId) {
    // In a real app, this would fetch data via AJAX
    const content = `
        <div style="padding: 20px;">
            <p>Chargement des détails de la vente #${saleId}...</p>
            <p style="color: var(--text-light); font-size: 14px;">
                Cette fonctionnalité nécessiterait une requête AJAX pour charger les détails complets.
            </p>
        </div>
    `;
    
    document.getElementById('saleDetailsContent').innerHTML = content;
    openModal('saleDetailsModal');
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>