<?php
$pageTitle = "Gestion des Utilisateurs";
$page = 'users';

require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Database.php';

$userModel = new User();

// Traiter les actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            try {
                $data = [
                    'username' => $_POST['username'],
                    'email' => $_POST['email'],
                    'password' => $_POST['password'],
                    'role' => $_POST['role'],
                    'full_name' => $_POST['full_name'],
                    'phone' => $_POST['phone'] ?? null
                ];
                
                $userModel->create($data);
                $_SESSION['success'] = "Utilisateur créé avec succès!";
                header('Location: ' . SITE_URL . '/public/index.php?page=users');
                exit;
            } catch (Exception $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $userModel->delete($_POST['user_id']);
                $_SESSION['success'] = "Utilisateur désactivé avec succès!";
                header('Location: ' . SITE_URL . '/public/index.php?page=users');
                exit;
            } catch (Exception $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
}

$users = $userModel->getAll();

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Liste des Utilisateurs</h3>
        <button onclick="openModal('addUserModal')" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Nouvel Utilisateur
        </button>
    </div>
    <div class="card-body">
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" 
                   id="searchInput" 
                   class="form-control" 
                   placeholder="Rechercher un utilisateur...">
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom Complet</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Date Création</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--text-light);">
                                Aucun utilisateur trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>#<?= $user['id'] ?></td>
                                <td><strong><?= htmlspecialchars($user['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars($user['phone'] ?? '-') ?></td>
                                <td>
                                    <?php 
                                    $roles = [
                                        'admin' => '<span class="badge badge-danger">👑 Admin</span>',
                                        'manager' => '<span class="badge badge-warning">👔 Manager</span>',
                                        'cashier' => '<span class="badge badge-success">💰 Caissier</span>'
                                    ];
                                    echo $roles[$user['role']] ?? $user['role'];
                                    ?>
                                </td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge badge-success">✓ Actif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">✗ Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Désactiver cet utilisateur ?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: var(--text-light); font-size: 12px;">Vous</span>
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

<!-- Stats -->
<div class="stats-grid" style="margin-top: 20px;">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Utilisateurs</span>
            <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="stat-card-value"><?= count($users) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Administrateurs</span>
            <div class="stat-card-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--danger-color);">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= count(array_filter($users, fn($u) => $u['role'] === 'admin')) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Managers</span>
            <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
                <i class="fas fa-user-tie"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= count(array_filter($users, fn($u) => $u['role'] === 'manager')) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Caissiers</span>
            <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color);">
                <i class="fas fa-cash-register"></i>
            </div>
        </div>
        <div class="stat-card-value">
            <?= count(array_filter($users, fn($u) => $u['role'] === 'cashier')) ?>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Nouvel Utilisateur</h2>
            <span class="close-modal" onclick="closeModal('addUserModal')">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            
            <div class="form-group">
                <label for="full_name">Nom Complet *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="username">Nom d'utilisateur *</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe *</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="6">
            </div>

            <div class="form-group">
                <label for="phone">Téléphone</label>
                <input type="tel" id="phone" name="phone" class="form-control" placeholder="+228 90 00 00 00">
            </div>

            <div class="form-group">
                <label for="role">Rôle *</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="cashier">Caissier</option>
                    <option value="manager">Manager</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Créer
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">
                    Annuler
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>