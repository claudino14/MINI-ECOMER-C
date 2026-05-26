// ============================================================
//  frontend/js/modules/cart.js
//  Módulo do carrinho — guarda os itens no localStorage
//  O carrinho é local (browser). Só vai ao servidor no checkout.
// ============================================================

const CART_KEY = 'techshop_cart';

/** Retorna o carrinho actual (array de itens) */
function cartGet() {
  try {
    return JSON.parse(localStorage.getItem(CART_KEY) || '[]');
  } catch {
    return [];
  }
}

/** Guarda o carrinho */
function cartSave(items) {
  localStorage.setItem(CART_KEY, JSON.stringify(items));
  cartUpdateBadge();
}

/** Adiciona um produto ao carrinho ou aumenta a quantidade */
function cartAdd(product) {
  const items = cartGet();
  const idx   = items.findIndex(i => i.product_id === product.id);

  if (idx >= 0) {
    items[idx].quantity += 1;
  } else {
    items.push({
      product_id: product.id,
      name:       product.name,
      price:      parseFloat(product.price),
      image_url:  product.image_url,
      quantity:   1,
    });
  }

  cartSave(items);
}

/** Remove um produto do carrinho */
function cartRemove(productId) {
  cartSave(cartGet().filter(i => i.product_id !== productId));
}

/** Altera a quantidade de um item */
function cartSetQty(productId, qty) {
  const items = cartGet();
  const idx   = items.findIndex(i => i.product_id === productId);
  if (idx < 0) return;

  if (qty <= 0) {
    cartRemove(productId);
  } else {
    items[idx].quantity = qty;
    cartSave(items);
  }
}

/** Esvazia o carrinho */
function cartClear() {
  localStorage.removeItem(CART_KEY);
  cartUpdateBadge();
}

/** Calcula o total */
function cartTotal() {
  return cartGet().reduce((sum, i) => sum + i.price * i.quantity, 0);
}

/** Conta o número total de itens */
function cartCount() {
  return cartGet().reduce((sum, i) => sum + i.quantity, 0);
}

/** Actualiza o badge do ícone do carrinho na navbar */
function cartUpdateBadge() {
  const count = cartCount();
  document.querySelectorAll('.cart-badge').forEach(el => {
    el.textContent = count > 0 ? count : '';
    el.style.display = count > 0 ? 'inline' : 'none';
  });
}

// Actualiza o badge quando a página carrega
document.addEventListener('DOMContentLoaded', cartUpdateBadge);
