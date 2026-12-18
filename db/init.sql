CREATE TABLE IF NOT EXISTS menu_items (
    id              SERIAL PRIMARY KEY,
    name            VARCHAR(100)  NOT NULL,
    category        VARCHAR(50)   NOT NULL,
    description     TEXT,
    price_cents     INTEGER       NOT NULL CHECK (price_cents >= 0),
    available       BOOLEAN       NOT NULL DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS orders (
    id              SERIAL PRIMARY KEY,
    customer_name   VARCHAR(100)  NOT NULL,
    total_cents     INTEGER       NOT NULL CHECK (total_cents >= 0),
    status          VARCHAR(20)   NOT NULL DEFAULT 'pending',
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS order_items (
    id                  SERIAL PRIMARY KEY,
    order_id            INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
    menu_item_id        INTEGER NOT NULL REFERENCES menu_items (id),
    quantity            INTEGER NOT NULL CHECK (quantity > 0),
    unit_price_cents    INTEGER NOT NULL CHECK (unit_price_cents >= 0)
);

ALTER TABLE menu_items ADD COLUMN IF NOT EXISTS image_url VARCHAR(255);

INSERT INTO menu_items (name, category, description, price_cents) VALUES
    ('Espresso',          'Coffee',  'Double shot, rich and bold',       250),
    ('Cappuccino',        'Coffee',  'Espresso with steamed milk foam',  350),
    ('Latte',             'Coffee',  'Smooth espresso with steamed milk', 380),
    ('Cold Brew',         'Coffee',  'Slow-steeped for 18 hours',        400),
    ('Masala Chai',       'Tea',     'Spiced milk tea',                  150),
    ('Green Tea',         'Tea',     'Light and refreshing',             200),
    ('Croissant',         'Bakery',  'Butter croissant, baked fresh',    220),
    ('Chocolate Muffin',  'Bakery',  'Dark chocolate chunks',            260),
    ('Veg Sandwich',      'Snacks',  'Grilled sandwich with veggies',    320),
    ('Cheesecake Slice',  'Dessert', 'New York style',                   420);

-- Point each seeded item at its picture (also runs on existing databases)
UPDATE menu_items SET image_url = '/images/menu/espresso.jpg'        WHERE name = 'Espresso';
UPDATE menu_items SET image_url = '/images/menu/cappuccino.jpg'      WHERE name = 'Cappuccino';
UPDATE menu_items SET image_url = '/images/menu/latte.jpg'           WHERE name = 'Latte';
UPDATE menu_items SET image_url = '/images/menu/cold-brew.jpg'       WHERE name = 'Cold Brew';
UPDATE menu_items SET image_url = '/images/menu/masala-chai.jpg'     WHERE name = 'Masala Chai';
UPDATE menu_items SET image_url = '/images/menu/green-tea.jpg'       WHERE name = 'Green Tea';
UPDATE menu_items SET image_url = '/images/menu/croissant.jpg'       WHERE name = 'Croissant';
UPDATE menu_items SET image_url = '/images/menu/chocolate-muffin.jpg' WHERE name = 'Chocolate Muffin';
UPDATE menu_items SET image_url = '/images/menu/veg-sandwich.jpg'    WHERE name = 'Veg Sandwich';
UPDATE menu_items SET image_url = '/images/menu/cheesecake-slice.jpg' WHERE name = 'Cheesecake Slice';
