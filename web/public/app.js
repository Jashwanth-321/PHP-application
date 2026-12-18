const API = '/api';
const menuEl = document.getElementById('menu');
const cartEl = document.getElementById('cart-items');
const totalEl = document.getElementById('cart-total');
const form = document.getElementById('order-form');
const placeBtn = document.getElementById('place-order');
const messageEl = document.getElementById('message');

const menuById = new Map();
const cart = new Map(); // menu id -> quantity

const formatPrice = (cents) => `₹${(cents / 100).toFixed(2)}`;

function renderMenu(items) {
  menuEl.innerHTML = '';
  items.forEach((item) => {
    menuById.set(item.id, item);

    const card = document.createElement('div');
    card.className = 'menu-card';
    card.innerHTML = `
      <img class="menu-img" alt="">
      <span class="category"></span>
      <strong></strong>
      <span class="description"></span>
      <span class="price"></span>
      <button type="button">Add</button>`;
    const img = card.querySelector('.menu-img');
    img.src = item.image_url;
    img.alt = item.name;
    card.querySelector('.category').textContent = item.category;
    card.querySelector('strong').textContent = item.name;
    card.querySelector('.description').textContent = item.description || '';
    card.querySelector('.price').textContent = formatPrice(item.price_cents);
    card.querySelector('button').addEventListener('click', () => changeQty(item.id, 1));
    menuEl.appendChild(card);
  });
}

function changeQty(id, delta) {
  const next = (cart.get(id) || 0) + delta;
  if (next <= 0) cart.delete(id);
  else cart.set(id, Math.min(next, 99));
  renderCart();
}

function renderCart() {
  cartEl.innerHTML = '';
  let total = 0;

  cart.forEach((qty, id) => {
    const item = menuById.get(id);
    total += item.price_cents * qty;

    const li = document.createElement('li');
    const name = document.createElement('span');
    name.textContent = `${item.name} × ${qty}`;

    const controls = document.createElement('div');
    controls.className = 'qty-controls';
    const minus = document.createElement('button');
    minus.type = 'button';
    minus.textContent = '−';
    minus.addEventListener('click', () => changeQty(id, -1));
    const plus = document.createElement('button');
    plus.type = 'button';
    plus.textContent = '+';
    plus.addEventListener('click', () => changeQty(id, 1));
    controls.append(minus, plus);

    li.append(name, controls);
    cartEl.appendChild(li);
  });

  totalEl.textContent = formatPrice(total);
  placeBtn.disabled = cart.size === 0;
}

function showMessage(text, type) {
  messageEl.textContent = text;
  messageEl.className = type;
}

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  placeBtn.disabled = true;

  const payload = {
    customer_name: document.getElementById('customer').value.trim(),
    items: [...cart.entries()].map(([id, qty]) => ({ id, qty })),
  };

  try {
    const res = await fetch(`${API}/orders`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Order failed');

    cart.clear();
    form.reset();
    renderCart();
    showMessage(`Order #${data.id} placed! Total ${formatPrice(data.total_cents)}`, 'success');
  } catch (err) {
    showMessage(err.message, 'error');
    placeBtn.disabled = cart.size === 0;
  }
});

async function loadMenu() {
  try {
    const res = await fetch(`${API}/menu`);
    if (!res.ok) throw new Error('Could not load menu');
    renderMenu(await res.json());
  } catch (err) {
    menuEl.textContent = err.message;
  }
}

loadMenu();
