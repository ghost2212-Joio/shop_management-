<?php
$pageTitle = "Gestion des Achats";
$page = 'purchases';

require_once __DIR__ . '/../../models/Purchase.php';
require_once __DIR__ . '/../../models/Database.php';

$purchaseModel = new Purchase();
$purchases = $purchaseModel->getAll();

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Liste des Achats / Approvisionnements</h3>
        <a href="<?= SITE_URL ?>/public/index.php?page=purchases-create" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nouvel Achat
        </a>
    </div>
    <div class="card-body">
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" 
                   id="searchInput" 
                   class="form-control" 
                   placeholder="Rechercher un achat...">
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Fournisseur</th>
                        <th>Acheteur</th>
                        <th>Montant Total</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($purchases)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-light);">
                                <i class="fas fa-truck" style="font-size: 48px; display: block; margin-bottom: 10px;"></i>
                                Aucun achat enregistré
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($purchases as $purchase): ?>
                            <tr>
                                <td><strong>#<?= $purchase['id'] ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($purchase['purchase_date'])) ?></td>
                                <td><?= htmlspecialchars($purchase['supplier_name'] ?? 'Non spécifié') ?></td>
                                <td><?= htmlspecialchars($purchase['buyer_name']) ?></td>
                                <td class="currency"><?= number_format($purchase['total_amount'], 0, ',', ' ') ?></td>
                                <td>
                                    <?php if ($purchase['status'] === 'completed'): ?>
                                        <span class="badge badge-success">✓ Complété</span>
                                    <?php elseif ($purchase['status'] === 'pending'): ?>
                                        <span class="badge badge-warning">⏳ En attente</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">✗ Annulé</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-secondary">
                                        <i class="fas fa-eye"></i>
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

<div class="stats-grid" style="margin-top: 20px;">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Achats</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-truck"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($purchases) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Montant Total</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
        <div class="stat-card-value currency">
            <?= number_format(array_sum(array_column($purchases, 'total_amount')), 0, ',', ' ') ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">En Attente</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= count(array_filter($purchases, fn($p) => $p['status'] === 'pending')) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Complétés</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= count(array_filter($purchases, fn($p) => $p['status'] === 'completed')) ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>