<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$receiptData = null;

// ── PLACE ORDER ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $cartJson = $_POST['cart_data'] ?? '[]';
    $cart     = json_decode($cartJson, true);

    if (is_array($cart) && !empty($cart)) {
        $items = [];
        $total = 0;

        foreach ($cart as $item) {
            $pid = (int)($item['id'] ?? 0);
            $qty = (int)($item['qty'] ?? 0);
            if ($pid <= 0 || $qty <= 0) continue;

            $row = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT * FROM products WHERE id=$pid AND status='available' LIMIT 1"));
            if (!$row) continue;

            $sub     = (float)$row['price'] * $qty;
            $total  += $sub;
            $items[] = [
                'id'    => $pid,
                'name'  => $row['name'],
                'price' => (float)$row['price'],
                'qty'   => $qty,
                'sub'   => $sub,
                'icon'  => $item['icon'] ?? '🍦',
            ];
        }

        if (!empty($items)) {
            $uid = (int)$_SESSION['user_id'];
            mysqli_query($conn,
                "INSERT INTO orders (user_id,total_amount,status) VALUES ($uid,$total,'completed')");
            $orderId = mysqli_insert_id($conn);

            foreach ($items as $it) {
                $pn  = mysqli_real_escape_string($conn, $it['name']);
                mysqli_query($conn,
                    "INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price,subtotal)
                     VALUES ($orderId,{$it['id']},'$pn',{$it['qty']},{$it['price']},{$it['sub']})");
                mysqli_query($conn,
                    "UPDATE products SET stock=GREATEST(0,stock-{$it['qty']}) WHERE id={$it['id']}");
            }

            $receiptData = [
                'order_id' => $orderId,
                'items'    => $items,
                'total'    => $total,
                'cashier'  => $_SESSION['user_name'],
                'date'     => date('F j, Y'),
                'time'     => date('g:i A'),
            ];
        }
    }
}

// ── FETCH PRODUCTS ──────────────────────────────────────
$catFilter = (int)($_GET['cat'] ?? 0);
$search    = trim($_GET['q'] ?? '');
$where = "WHERE p.status='available'";
if ($catFilter) $where .= " AND p.category_id=$catFilter";
if ($search)    $where .= " AND p.name LIKE '%" . mysqli_real_escape_string($conn,$search) . "%'";

$products   = mysqli_query($conn,
    "SELECT p.*, c.name AS cat_name, c.icon AS cat_icon
     FROM products p JOIN categories c ON c.id=p.category_id
     $where ORDER BY c.name,p.name");

$catList    = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
$cats = [];
while ($c = mysqli_fetch_assoc($catList)) $cats[] = $c;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Point of Sale — ScoopDelight</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .pos-grid { display:grid; grid-template-columns:1fr 310px; gap:20px; align-items:start; }
    @media(max-width:920px){ .pos-grid{grid-template-columns:1fr} }
  </style>
</head>
<body>
<div class="app-layout">
  <?php require_once '../includes/nav.php'; ?>
  <main class="main-content fade-in">

    <div class="page-header">
      <div class="page-header-left">
        <button class="hamburger" onclick="openSidebar()">☰</button>
        <div>
          <h1 class="page-title">Point of Sale</h1>
          <p class="page-subtitle" id="clockDisplay">Loading…</p>
        </div>
      </div>
    </div>

    <!-- FILTER -->
    <div class="filter-bar">
      <input type="text" id="posSearch" class="form-control"
             placeholder="Search products…" oninput="filterProducts()">
      <button class="chip active" id="chip-0" onclick="filterCat(0)">All</button>
      <?php foreach ($cats as $c): ?>
      <button class="chip" id="chip-<?= $c['id'] ?>" onclick="filterCat(<?= $c['id'] ?>)">
        <?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?>
      </button>
      <?php endforeach; ?>
    </div>

    <div class="pos-grid">
      <!-- PRODUCTS -->
      <div>
        <div class="product-grid" id="posGrid">
          <?php while ($p = mysqli_fetch_assoc($products)):
            $hasImg = $p['image'] !== 'default.png' && file_exists('../assets/images/products/'.$p['image']);
            $imgSrc = $hasImg ? '../assets/images/products/'.$p['image'] : null;
            $outOfStock = (int)$p['stock'] <= 0;
          ?>
          <div class="product-card <?= $outOfStock ? 'unavailable' : '' ?>"
               data-id="<?= $p['id'] ?>"
               data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>"
               data-label="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>"
               data-price="<?= $p['price'] ?>"
               data-cat="<?= $p['category_id'] ?>"
               data-icon="<?= $p['cat_icon'] ?>"
               onclick="addToCart(this)">
            <div class="product-img-wrap">
              <?php if ($imgSrc): ?>
                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
              <?php else: ?>
                <span class="product-emoji"><?= $p['cat_icon'] ?></span>
              <?php endif; ?>
            </div>
            <div class="product-info">
              <div class="product-cat-tag"><?= htmlspecialchars($p['cat_name']) ?></div>
              <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
              <div class="product-price">₱<?= number_format($p['price'],2) ?></div>
              <?php if ($outOfStock): ?>
              <div class="product-out">Out of stock</div>
              <?php endif; ?>
            </div>
          </div>
          <?php endwhile; ?>
        </div>
        <div id="posEmpty" style="display:none;text-align:center;padding:48px;color:var(--text-3)">
          <div style="font-size:2.8rem;opacity:.3">🔍</div>
          <p style="margin-top:10px;font-weight:600">No products found</p>
        </div>
      </div>

      <!-- CART -->
      <div class="cart-container">
        <div class="cart-header">
          <div class="cart-title">
            Cart <span class="cart-badge" id="cartBadge">0</span>
          </div>
          <div class="cart-subtitle" id="cartSubtitle">No items yet</div>
        </div>

        <div class="cart-items" id="cartItems">
          <div class="cart-empty">
            <div class="cart-empty-icon">🛒</div>
            <span style="font-weight:700;font-size:.875rem">Cart is empty</span>
            <span style="font-size:.8rem">Tap a product to add it</span>
          </div>
        </div>

        <div class="cart-footer">
          <div class="cart-total-row">
            <span class="cart-total-label">Total</span>
            <span class="cart-total-value" id="cartTotal">₱0.00</span>
          </div>
          <button class="checkout-btn" id="checkoutBtn" onclick="openCheckout()" disabled>
            Place Order →
          </button>
          <button class="clear-btn" onclick="clearCart()">Clear cart</button>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- ══ CHECKOUT CONFIRM ════════════════════════════ -->
<div class="modal-backdrop" id="checkoutModal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <h2 class="modal-title">Confirm Order</h2>
      <button class="modal-close" onclick="closeModal('checkoutModal')">✕</button>
    </div>
    <div id="checkoutItems" style="max-height:280px;overflow-y:auto;margin-bottom:16px"></div>
    <div style="background:var(--surface-2);border-radius:var(--r-sm);padding:14px;display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border:1px solid var(--border-2)">
      <span style="font-weight:700">Total Amount</span>
      <span id="checkoutTotal" style="font-family:'Syne',sans-serif;font-size:1.6rem;color:var(--rose);font-weight:800"></span>
    </div>
    <form method="POST" id="orderForm">
      <input type="hidden" name="place_order" value="1">
      <input type="hidden" name="cart_data" id="cartDataField">
      <div style="display:flex;gap:10px">
        <button type="button" class="btn btn-secondary w-full" onclick="closeModal('checkoutModal')">Cancel</button>
        <button type="submit" class="btn btn-primary w-full">✓ Confirm &amp; Place</button>
      </div>
    </form>
  </div>
</div>

<!-- ══ CONFIRM DELETE (shared) ════════════════════ -->
<div class="modal-backdrop" id="confirmModal">
  <div class="modal" style="max-width:360px;text-align:center">
    <div style="font-size:2.5rem;margin-bottom:12px">⚠️</div>
    <h3 style="margin-bottom:10px">Are you sure?</h3>
    <p id="confirmMsg" style="color:var(--text-2);margin-bottom:24px;font-size:.875rem"></p>
    <div style="display:flex;gap:10px;justify-content:center">
      <button class="btn btn-secondary" onclick="closeModal('confirmModal')">Cancel</button>
      <button id="confirmOkBtn" class="btn btn-danger">Confirm</button>
    </div>
  </div>
</div>

<?php if ($receiptData): ?>
<!-- ══ RECEIPT MODAL ═══════════════════════════════ -->
<div class="modal-backdrop show" id="receiptModal">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <h2 class="modal-title">🧾 Receipt</h2>
      <button class="modal-close" onclick="closeModal('receiptModal')">✕</button>
    </div>
    <div class="receipt" id="receiptPrint">
      <div class="receipt-logo">
        <span class="r-emoji">🍦</span>
        <div class="r-name">ScoopDelight</div>
        <div style="font-size:.7rem;color:#999;font-family:'Plus Jakarta Sans',sans-serif">Ice Cream Shop</div>
      </div>
      <hr class="receipt-hr">
      <div class="receipt-meta">
        <span>Order #</span><strong><?= str_pad($receiptData['order_id'],4,'0',STR_PAD_LEFT) ?></strong><br>
        <span><?= $receiptData['date'] ?> · <?= $receiptData['time'] ?></span><br>
        <span>Cashier: <?= htmlspecialchars($receiptData['cashier']) ?></span>
      </div>
      <hr class="receipt-hr">
      <?php foreach ($receiptData['items'] as $it): ?>
      <div class="receipt-row">
        <span><?= htmlspecialchars($it['name']) ?> × <?= $it['qty'] ?></span>
        <span>₱<?= number_format($it['sub'],2) ?></span>
      </div>
      <div style="font-size:.72rem;color:#aaa;padding:0 0 5px;font-family:'Courier New',monospace">@ ₱<?= number_format($it['price'],2) ?> each</div>
      <?php endforeach; ?>
      <div class="receipt-row total">
        <span>TOTAL</span>
        <span>₱<?= number_format($receiptData['total'],2) ?></span>
      </div>
      <div class="receipt-foot">
        <p>Thank you for visiting ScoopDelight! 🍦</p>
        <p>Come back for another scoop soon!</p>
      </div>
    </div>
    <div style="display:flex;gap:10px;margin-top:20px">
      <button class="btn btn-secondary w-full" onclick="closeModal('receiptModal')">Done</button>
      <button class="btn btn-primary w-full" onclick="printReceipt()">🖨️ Print</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="../assets/js/main.js"></script>
<script>
// ── CART STATE ──────────────────────────────────────────
const cart = {};

function addToCart(card) {
  const id    = card.dataset.id;
  const label = card.dataset.label;
  const price = parseFloat(card.dataset.price);
  const icon  = card.dataset.icon;
  const cat   = card.dataset.cat;

  if (cart[id]) {
    cart[id].qty++;
  } else {
    cart[id] = { id, label, price, icon, cat, qty: 1 };
  }

  card.classList.remove('pop');
  void card.offsetWidth;
  card.classList.add('pop');

  renderCart();
}

function changeQty(id, delta) {
  if (!cart[id]) return;
  cart[id].qty += delta;
  if (cart[id].qty <= 0) delete cart[id];
  renderCart();
}

function removeItem(id) { delete cart[id]; renderCart(); }
function clearCart()    { Object.keys(cart).forEach(k => delete cart[k]); renderCart(); }

function renderCart() {
  const keys = Object.keys(cart);
  const el   = document.getElementById('cartItems');

  if (keys.length === 0) {
    el.innerHTML = `
      <div class="cart-empty">
        <div class="cart-empty-icon">🛒</div>
        <span style="font-weight:700;font-size:.875rem">Cart is empty</span>
        <span style="font-size:.8rem">Tap a product to add it</span>
      </div>`;
    document.getElementById('cartBadge').textContent    = '0';
    document.getElementById('cartSubtitle').textContent = 'No items yet';
    document.getElementById('cartTotal').textContent    = '₱0.00';
    document.getElementById('checkoutBtn').disabled     = true;
    return;
  }

  let html = ''; let total = 0; let count = 0;
  keys.forEach(id => {
    const it = cart[id];
    const sub = it.price * it.qty;
    total += sub; count += it.qty;
    html += `
      <div class="cart-item">
        <span class="cart-item-emoji">${it.icon}</span>
        <div class="cart-item-info">
          <div class="cart-item-name">${it.label}</div>
          <div class="cart-item-price">₱${sub.toFixed(2)}</div>
        </div>
        <div class="qty-control">
          <button class="qty-btn" onclick="changeQty('${id}',-1)">−</button>
          <span class="qty-num">${it.qty}</span>
          <button class="qty-btn" onclick="changeQty('${id}',1)">+</button>
        </div>
        <button class="cart-remove" onclick="removeItem('${id}')" title="Remove">✕</button>
      </div>`;
  });

  el.innerHTML = html;
  document.getElementById('cartBadge').textContent    = keys.length;
  document.getElementById('cartSubtitle').textContent = `${count} item${count !== 1 ? 's' : ''}`;
  document.getElementById('cartTotal').textContent    = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,',');
  document.getElementById('checkoutBtn').disabled     = false;
}

// ── CHECKOUT ────────────────────────────────────────────
function openCheckout() {
  const keys = Object.keys(cart);
  if (!keys.length) return;

  let html = ''; let total = 0;
  keys.forEach(id => {
    const it  = cart[id];
    const sub = it.price * it.qty;
    total += sub;
    html += `
      <div style="display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border-2);font-size:.875rem">
        <span>${it.icon} ${it.label} <span style="color:var(--text-3)">×${it.qty}</span></span>
        <span style="font-weight:700">₱${sub.toFixed(2)}</span>
      </div>`;
  });

  document.getElementById('checkoutItems').innerHTML = html;
  document.getElementById('checkoutTotal').textContent = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,',');
  document.getElementById('cartDataField').value = JSON.stringify(
    keys.map(id => ({ id, qty: cart[id].qty, icon: cart[id].icon }))
  );
  openModal('checkoutModal');
}

// ── FILTERS ─────────────────────────────────────────────
let activeCat = 0;

function filterCat(id) {
  activeCat = id;
  document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
  document.getElementById('chip-'+id)?.classList.add('active');
  filterProducts();
}

function filterProducts() {
  const q   = document.getElementById('posSearch').value.toLowerCase();
  const cards = document.querySelectorAll('#posGrid .product-card');
  let visible = 0;
  cards.forEach(c => {
    const nameOk = c.dataset.name.includes(q);
    const catOk  = activeCat === 0 || parseInt(c.dataset.cat) === activeCat;
    c.style.display = (nameOk && catOk) ? '' : 'none';
    if (nameOk && catOk) visible++;
  });
  document.getElementById('posEmpty').style.display = visible === 0 ? 'block' : 'none';
}

// ── CLOCK ────────────────────────────────────────────────
(function tick() {
  const d = new Date();
  document.getElementById('clockDisplay').textContent =
    d.toLocaleDateString('en-PH',{weekday:'long',month:'long',day:'numeric'}) + ' · ' +
    d.toLocaleTimeString('en-PH',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
  setTimeout(tick, 1000);
})();
</script>
</body>
</html>