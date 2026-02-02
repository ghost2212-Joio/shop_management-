<?php
$pageTitle = "Point de Vente";
$page = 'sales-create';

require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Sale.php';
$productModel = new Product();
$saleModel = new Sale();

// Traiter la vente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {
    try {
        $cartData = json_decode($_POST['cart_data'], true);
        
        if (empty($cartData)) {
            throw new Exception("Le panier est vide");
        }

        $subtotal = 0;
        $items = [];

        foreach ($cartData as $item) {
            $product = $productModel->findById($item['id']);
            
            if (!$product) {
                throw new Exception("Produit non trouvé");
            }

            if ($product['quantity_in_stock'] < $item['quantity']) {
                throw new Exception("Stock insuffisant pour " . $product['name']);
            }

            $totalPrice = $item['price'] * $item['quantity'];
            $subtotal += $totalPrice;

            $items[] = [
                'product_id' => $item['id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
                'total_price' => $totalPrice
            ];
        }

        $discount = floatval($_POST['discount'] ?? 0);
        $taxRate = floatval($_POST['tax_rate'] ?? 0);
        
        $tax = ($subtotal - $discount) * ($taxRate / 100);
        $total = $subtotal - $discount + $tax;

        $saleData = [
            'user_id' => $_SESSION['user_id'],
            'customer_id' => null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total_amount' => $total,
            'payment_method' => $_POST['payment_method'],
            'status' => 'completed',
            'notes' => $_POST['notes'] ?? null
        ];

        $saleId = $saleModel->create($saleData, $items);

        $_SESSION['success'] = "Vente enregistrée avec succès! (ID: #$saleId)";
        header('Location: ' . SITE_URL . '/public/index.php?page=sales-create');
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur: " . $e->getMessage();
    }
}

$products = $productModel->getAll();

include __DIR__ . '/../layouts/header.php';
?>

<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px;">
    
    <!-- Products List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Sélectionner les Produits</h3>
        </div>
        <div class="card-body">
            <!-- Search -->
            <div class="search-bar" style="margin-bottom: 20px;">
                <i class="fas fa-search"></i>
                <input type="text" 
                       id="productSearch" 
                       class="form-control" 
                       placeholder="Rechercher par nom, SKU ou code-barres...">
            </div>

            <!-- Products Grid -->
            <div id="productsGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; max-height: 500px; overflow-y: auto;">
                <?php foreach ($products as $product): ?>
                    <?php if ($product['quantity_in_stock'] > 0): ?>
                        <div class="product-card" 
                             data-name="<?= strtolower($product['name']) ?>"
                             data-sku="<?= strtolower($product['sku'] ?? '') ?>"
                             style="background: var(--card-bg); padding: 15px; border-radius: 10px; border: 2px solid var(--border-color); cursor: pointer; transition: all 0.3s ease; text-align: center;"
                             onclick="addToCart('<?= $product['id'] ?>', '<?= addslashes($product['name']) ?>', <?= $product['selling_price'] ?>)">
                            <div style="font-size: 32px; margin-bottom: 10px;">📦</div>
                            <div style="font-weight: 600; font-size: 13px; margin-bottom: 5px; color: var(--text-dark);">
                                <?= htmlspecialchars($product['name']) ?>
                            </div>
                            <div style="color: var(--primary-color); font-weight: 700; font-size: 16px;">
                                <?= number_format($product['selling_price'], 0, ',', ' ') ?> F
                            </div>
                            <div style="font-size: 11px; color: var(--text-light); margin-top: 5px;">
                                Stock: <?= $product['quantity_in_stock'] ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Cart -->
    <div class="card" style="position: sticky; top: 90px;">
        <div class="card-header">
            <h3 class="card-title">Panier</h3>
            <button onclick="clearCart()" class="btn btn-sm btn-danger">
                <i class="fas fa-trash"></i> Vider
            </button>
        </div>
        <div class="card-body">
            <form method="POST" id="saleForm">
                <!-- Cart Items -->
                <div style="max-height: 300px; overflow-y: auto; margin-bottom: 20px;">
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

                <!-- Summary -->
                <div style="border-top: 2px solid var(--border-color); padding-top: 15px;">
                    <div class="form-group">
                        <label for="discount" style="font-size: 13px;">Remise (FCFA)</label>
                        <input type="number" 
                               id="discount" 
                               name="discount" 
                               class="form-control" 
                               value="0"
                               min="0"
                               step="100">
                    </div>

                    <div class="form-group">
                        <label for="tax_rate" style="font-size: 13px;">TVA (%)</label>
                        <input type="number" 
                               id="tax_rate" 
                               name="tax_rate" 
                               class="form-control" 
                               value="18"
                               min="0"
                               max="100"
                               step="0.1">
                    </div>

                    <div class="form-group">
                        <label for="payment_method" style="font-size: 13px;">Mode de paiement *</label>
                        <select id="payment_method" name="payment_method" class="form-control" required>
                            <option value="cash">Espèces</option>
                            <option value="card">Carte bancaire</option>
                            <option value="mobile">Mobile Money</option>
                            <option value="check">Chèque</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes" style="font-size: 13px;">Notes</label>
                        <textarea id="notes" 
                                  name="notes" 
                                  class="form-control" 
                                  rows="2"
                                  placeholder="Notes sur la vente..."></textarea>
                    </div>

                    <div style="background: var(--light-bg); padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Sous-total:</span>
                            <strong id="cartSubtotal">0 FCFA</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Remise:</span>
                            <strong id="displayDiscount">0 FCFA</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>TVA:</span>
                            <strong id="displayTax">0 FCFA</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 8px; border-top: 2px solid var(--border-color); font-size: 18px;">
                            <span style="font-weight: 600;">TOTAL:</span>
                            <strong id="cartTotal" style="color: var(--primary-color);">0 FCFA</strong>
                        </div>
                    </div>

                    <input type="hidden" id="cartData" name="cart_data" value="">

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 16px;">
                        <i class="fas fa-check-circle"></i> Finaliser la Vente
                    </button>
                </div>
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
// Product Search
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

// Update total when discount or tax changes
document.getElementById('discount').addEventListener('input', updateCartTotals);
document.getElementById('tax_rate').addEventListener('input', updateCartTotals);

function updateCartTotals() {
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const taxRate = parseFloat(document.getElementById('tax_rate').value) || 0;
    
    const tax = (subtotal - discount) * (taxRate / 100);
    const total = subtotal - discount + tax;
    
    document.getElementById('displayDiscount').textContent = formatCurrency(discount);
    document.getElementById('displayTax').textContent = formatCurrency(tax);
    document.getElementById('cartSubtotal').textContent = formatCurrency(subtotal);
    document.getElementById('cartTotal').textContent = formatCurrency(total);
}

// Override updateCart to include totals
const originalUpdateCart = updateCart;
updateCart = function() {
    originalUpdateCart();
    updateCartTotals();
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>