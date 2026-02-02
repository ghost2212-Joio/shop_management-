<?php
$pageTitle = "Gestion des Clients";
$page = 'customers';

require_once __DIR__ . '/../../models/Database.php';

$db = Database::getInstance()->getConnection();
// Traiter les actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        try {
            $query = "INSERT INTO customers (name, email, phone, address) 
                      VALUES (:name, :email, :phone, :address)";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':name' => $_POST['name'],
                ':email' => $_POST['email'] ?: null,
                ':phone' => $_POST['phone'] ?: null,
                ':address' => $_POST['address'] ?: null
            ]);
            
            $_SESSION['success'] = "Client ajouté avec succès!";
            header('Location: ' . SITE_URL . '/public/index.php?page=customers');
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur: " . $e->getMessage();
        }
    }
}

// Récupérer tous les clients
$customersQuery = "SELECT c.*, 
                   COUNT(DISTINCT s.id) as total_purchases,
                   COALESCE(SUM(s.total_amount), 0) as total_spent
                   FROM customers c
                   LEFT JOIN sales s ON c.id = s.customer_id
                   GROUP BY c.id
                   ORDER BY c.created_at DESC";
$customers = $db->query($customersQuery)->fetchAll();

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Liste des Clients</h3>
        <button onclick="openModal('addClientModal')" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Nouveau Client
        </button>
    </div>
    <div class="card-body">
        <!-- Search -->
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" 
                   id="searchInput" 
                   class="form-control" 
                   placeholder="Rechercher un client...">
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Achats</th>
                        <th>Total Dépensé</th>
                        <th>Points Fidélité</th>
                        <th>Membre Depuis</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--text-light);">
                                <i class="fas fa-users" style="font-size: 48px; display: block; margin-bottom: 10px;"></i>
                                Aucun client enregistré
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td>#<?= $customer['id'] ?></td>
                                <td><strong><?= htmlspecialchars($customer['name']) ?></strong></td>
                                <td><?= htmlspecialchars($customer['email'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($customer['phone'] ?? '-') ?></td>
                                <td>
                                    <span class="badge badge-success">
                                        <?= $customer['total_purchases'] ?> vente(s)
                                    </span>
                                </td>
                                <td class="currency"><?= number_format($customer['total_spent'], 0, ',', ' ') ?></td>
                                <td>
                                    <span class="badge" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                                        ⭐ <?= $customer['loyalty_points'] ?> pts
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($customer['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-secondary" 
                                            onclick="viewCustomerDetails(<?= $customer['id'] ?>)">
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

<!-- Statistics -->
<div class="stats-grid" style="margin-top: 20px;">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Clients</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($customers) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Clients Actifs</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-user-check"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= count(array_filter($customers, fn($c) => $c['total_purchases'] > 0)) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Dépenses Moyennes</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
        <div class="stat-card-value currency">
            <?php 
            $activeCustomers = array_filter($customers, fn($c) => $c['total_purchases'] > 0);
            $avgSpent = count($activeCustomers) > 0 
                ? array_sum(array_column($activeCustomers, 'total_spent')) / count($activeCustomers)
                : 0;
            echo number_format($avgSpent, 0, ',', ' ');
            ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Points Fidélité</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-star"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= number_format(array_sum(array_column($customers, 'loyalty_points'))) ?>
        </div>
    </div>
</div>

<!-- Add Client Modal -->
<div id="addClientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Nouveau Client</h2>
            <span class="close-modal" onclick="closeModal('addClientModal')">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            
            <div class="form-group">
                <label for="name">Nom complet *</label>
                <input type="text" 
                       id="name" 
                       name="name" 
                       class="form-control" 
                       required
                       placeholder="Ex: Jean Dupont">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       class="form-control"
                       placeholder="client@example.com">
            </div>

            <div class="form-group">
                <label for="phone">Téléphone</label>
                <input type="tel" 
                       id="phone" 
                       name="phone" 
                       class="form-control"
                       placeholder="+228 90 00 00 00">
            </div>

            <div class="form-group">
                <label for="address">Adresse</label>
                <textarea id="address" 
                          name="address" 
                          class="form-control" 
                          rows="2"
                          placeholder="Adresse complète du client"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('addClientModal')">
                    Annuler
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function viewCustomerDetails(customerId) {
    alert('Affichage des détails du client #' + customerId + '\nCette fonctionnalité sera implémentée prochainement.');
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>