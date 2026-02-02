<?php
$pageTitle = "Nouvel Achat";
$page = 'purchases';

require_once __DIR__ . '/../../models/Purchase.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Database.php';

$purchaseModel = new Purchase();
$productModel = new Product();
$db = Database::getInstance()->getConnection();

// Récupérer fournisseurs et produits
$suppliersQuery = "SELECT * FROM suppliers ORDER BY name";
$suppliers = $db->query($suppliersQuery)->fetchAll();

$products = $productModel->getAll();

// Traiter le formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {
    try {
        $cartData = json_decode($_POST['cart_data'], true);
        
        if (empty($cartData)) {
            throw new Exception("Aucun produit sélectionné");
        }

        $subtotal = 0;
        $items = [];

        foreach ($cartData as $item) {
            $totalPrice = $item['price'] * $item['quantity'];
            $subtotal += $totalPrice;

            $items[] = [
                'product_id' => $item['id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
                'total_price' => $totalPrice
            ];
        }

        $purchaseData = [
            'user_id' => $_SESSION['user_id'],
            'supplier_id' => $_POST['supplier_id'] ?: null,
            'purchase_date' => $_POST['purchase_date'],
            'total_amount' => $subtotal,
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? null
        ];

        $purchaseId = $purchaseModel->create($purchaseData, $items);

        $_SESSION['success'] = "Achat enregistré avec succès! (ID: #$purchaseId)";
        header('Location: ' . SITE_URL . '/public/index.php?page=purchases');
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur: " . $e->getMessage();
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px;">
    
    <!-- Products List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Sélectionner les Produits</h3>
        </div>
        <div class="card-body">
            <div class="search-bar" style="margin-bottom: 20px;">
                <i class="fas fa-search"></i>
                <input type="text" 
                       id="productSearch" 
                       class="form-control" 
                       placeholder="Rechercher un produit...">
            </div>

            <div id="productsGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; max-height: 500px; overflow-y: auto;">
                <?php foreach ($products as $product): ?>
                    <div class="product-card" 
                         data-name="<?= strtolower($product['name']) ?>"
                         data-sku="<?= strtolower($product['sku'] ?? '') ?>"
                         style="background: var(--card-bg); padding: 15px; border-radius: 10px; border: 2px solid var(--border-color); cursor: pointer; transition: all 0.3s ease; text-align: center;"
                         onclick="addToCart('<?= $product['id'] ?>', '<?= addslashes($product['name']) ?>', <?= $product['purchase_price'] ?>)">
                        <div style="font-size: 32px; margin-bottom: 10px;">📦</div>
                        <div style="font-weight: 600; font-size: 13px; margin-bottom: 5px; color: var(--text-dark);">
                            <?= htmlspecialchars($product['name']) ?>
                        </div>
                        <div style="color: var(--primary-color); font-weight: 700; font-size: 16px;">
                            <?= number_format($product['purchase_price'], 0, ',', ' ') ?> F
                        </div>
                        <div style="font-size: 11px; color: var(--text-light); margin-top: 5px;">
                            Stock: <?= $product['quantity_in_stock'] ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Purchase Form -->
    <div class="card" style="position: sticky; top: 90px;">
        <div class="card-header">
            <h3 class="card-title">Détails de l'Achat</h3>
            <button onclick="clearCart()" class="btn btn-sm btn-danger">
                <i class="fas fa-trash"></i> Vider
            </button>
        </div>
        <div class="card-body">
            <form method="POST" id="purchaseForm">
                
                <div class="form-group">
                    <label for="supplier_id">Fournisseur</label>
                    <select id="supplier_id" name="supplier_id" class="form-control">
                        <option value="">-- Sélectionner un fournisseur --</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= $supplier['id'] ?>">
                                <?= htmlspecialchars($supplier['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="purchase_date">Date d'achat *</label>
                    <input type="date" 
                           id="purchase_date" 
                           name="purchase_date" 
                           class="form-control" 
                           value="<?= date('Y-m-d') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="status">Statut *</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="pending">En attente</option>
                        <option value="completed" selected>Complété (Stock mis à jour)</option>
                        <option value="cancelled">Annulé</option>
                    </select>
                </div>

                <!-- Cart Items -->
                <div style="max-height: 250px; overflow-y: auto; margin: 20px 0;">
                    <table style="width: 100%; font-size: 13px;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--border-color);">
                                <th style="padding: 8px;">Produit</th>
                                <th style="padding: 8px;">Qté</th>
                                <th style="padding: 8px;">Prix</th>
                                <th style="padding: 8px;">Total</th>
                                <th style="padding: 8px;"></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody">
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-light);">
                                    <i class="fas fa-shopping-cart" style="font-size: 48px; display: block; margin-bottom: 10px;"></i>
                                    Panier vide
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" 
                              name="notes" 
                              class="form-control" 
                              rows="2"
                              placeholder="Notes sur l'achat..."></textarea>
                </div>

                <div style="background: var(--light-bg); padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                    <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 600;">
                        <span>TOTAL:</span>
                        <strong id="cartTotal" style="color: var(--primary-color);">0 FCFA</strong>
                    </div>
                </div>

                <input type="hidden" id="cartData" name="cart_data" value="">

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 16px;">
                    <i class="fas fa-check-circle"></i> Enregistrer l'Achat
                </button>
            </form>
        </div>
    </div>
</div>

<style>
.product-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
}
</style>

<script>
document.getElementById('productSearch').addEventListener('input', function(e) {
    const search = e.target.value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    
    cards.forEach(card => {
        const name = card.dataset.name;
        const sku = card.dataset.sku;
        
        if (name.includes(search) || sku.includes(search)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>