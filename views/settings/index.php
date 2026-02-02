<?php
$pageTitle = "Paramètres";
$page = 'settings';

require_once __DIR__ . '/../../models/Database.php';

$db = Database::getInstance()->getConnection();

// Traiter la mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach ($_POST as $key => $value) {
            if ($key !== 'action') {
                $query = "UPDATE settings SET setting_value = :value WHERE setting_key = :key";
                $stmt = $db->prepare($query);
                $stmt->execute([':value' => $value, ':key' => $key]);
            }
        }
        $_SESSION['success'] = "Paramètres mis à jour avec succès!";
        header('Location: ' . SITE_URL . '/public/index.php?page=settings');
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur: " . $e->getMessage();
    }
}

// Récupérer les paramètres
$query = "SELECT * FROM settings ORDER BY id";
$settings = $db->query($query)->fetchAll();

// Convertir en tableau associatif
$settingsArray = [];
foreach ($settings as $setting) {
    $settingsArray[$setting['setting_key']] = $setting['setting_value'];
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Paramètres de l'Application</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="update">

            <h4 style="color: var(--primary-color); margin-bottom: 20px;">
                <i class="fas fa-store"></i> Informations de la Boutique
            </h4>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="form-group">
                    <label for="shop_name">Nom de la Boutique</label>
                    <input type="text" 
                           id="shop_name" 
                           name="shop_name" 
                           class="form-control" 
                           value="<?= htmlspecialchars($settingsArray['shop_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="shop_phone">Téléphone</label>
                    <input type="tel" 
                           id="shop_phone" 
                           name="shop_phone" 
                           class="form-control" 
                           value="<?= htmlspecialchars($settingsArray['shop_phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="shop_email">Email</label>
                    <input type="email" 
                           id="shop_email" 
                           name="shop_email" 
                           class="form-control" 
                           value="<?= htmlspecialchars($settingsArray['shop_email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="shop_address">Adresse</label>
                    <textarea id="shop_address" 
                              name="shop_address" 
                              class="form-control" 
                              rows="2"><?= htmlspecialchars($settingsArray['shop_address'] ?? '') ?></textarea>
                </div>
            </div>

            <h4 style="color: var(--primary-color); margin-bottom: 20px;">
                <i class="fas fa-cogs"></i> Paramètres Commerciaux
            </h4>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="form-group">
                    <label for="currency">Devise</label>
                    <input type="text" 
                           id="currency" 
                           name="currency" 
                           class="form-control" 
                           value="<?= htmlspecialchars($settingsArray['currency'] ?? 'FCFA') ?>">
                </div>

                <div class="form-group">
                    <label for="currency_symbol">Symbole de la Devise</label>
                    <input type="text" 
                           id="currency_symbol" 
                           name="currency_symbol" 
                           class="form-control" 
                           value="<?= htmlspecialchars($settingsArray['currency_symbol'] ?? 'F') ?>">
                </div>

                <div class="form-group">
                    <label for="tax_rate">Taux de TVA (%)</label>
                    <input type="number" 
                           id="tax_rate" 
                           name="tax_rate" 
                           class="form-control" 
                           value="<?= htmlspecialchars($settingsArray['tax_rate'] ?? '18') ?>"
                           step="0.01"
                           min="0"
                           max="100">
                </div>

                <div class="form-group">
                    <label for="low_stock_alert">Alertes Stock Bas</label>
                    <select id="low_stock_alert" name="low_stock_alert" class="form-control">
                        <option value="1" <?= ($settingsArray['low_stock_alert'] ?? '1') == '1' ? 'selected' : '' ?>>Activé</option>
                        <option value="0" <?= ($settingsArray['low_stock_alert'] ?? '1') == '0' ? 'selected' : '' ?>>Désactivé</option>
                    </select>
                </div>
            </div>

            <div style="padding-top: 20px; border-top: 1px solid var(--border-color);">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer les Modifications
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Informations Système -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title">Informations Système</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <strong>Version PHP:</strong><br>
                <?= phpversion() ?>
            </div>
            <div>
                <strong>Serveur Web:</strong><br>
                <?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?>
            </div>
            <div>
                <strong>Base de Données:</strong><br>
                MySQL/MariaDB
            </div>
            <div>
                <strong>Version Application:</strong><br>
                1.0.0
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>