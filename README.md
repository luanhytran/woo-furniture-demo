# Nhà Êm: WooCommerce furniture shop demo

A real WordPress + WooCommerce store you can show to customers. It runs free on
[WordPress Playground](https://wordpress.org/playground/), with no hosting needed.
All shop names, products, prices, addresses and phone numbers are sample data.

What the demo includes:
- 13 variable products (size × colour), each colour with its own photo
- Prices in VND, shown as "Từ 12.900.000₫"
- Cash on delivery, bank transfer and free delivery
- Home page, showroom page, policy pages and 3 blog posts
- Vietnamese admin and shop, floating Zalo, Messenger and call buttons

## Open the live demo

**[Open the demo store in your browser](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/luanhytran/woo-furniture-demo/main/blueprint.json)**
It takes about a minute to build. Every visitor gets their own copy, and changes are not saved.

## Run it on this computer

```powershell
cd $HOME\Desktop\woo-furniture-demo
npx @wp-playground/cli@latest server --blueprint=./blueprint.local.json --mount=./assets:/demo-assets --port=9400
```

Open http://127.0.0.1:9400. The dashboard is at http://127.0.0.1:9400/wp-admin.
You are logged in automatically on the first visit; if a login page appears (an old
browser cookie after a restart), use Playground's demo login: user `admin`,
password `password`. Each start builds a fresh store, so the first start takes a
few minutes (it downloads WordPress and WooCommerce).

If you run the command from Git Bash instead of PowerShell, put `MSYS_NO_PATHCONV=1 `
in front of it, or Git Bash rewrites the `./assets:/demo-assets` path.

## Update the live demo

After changing anything, run `npm run images` (only if products changed), then
`npm run build`, then commit and push. The link above always uses the latest
`blueprint.json` and `assets.zip` on the `main` branch.

## Change things

| What | Where |
|---|---|
| Products, prices, colours | `gen-images.mjs`, then run `node gen-images.mjs` and `node build.mjs` |
| Store settings, payments, shipping | `src/setup-options.php` |
| Home page, pages, menu, footer | `src/setup-content.php` |
| Colours, font, top bar, Zalo / phone buttons | `src/ne-demo.php` |

For a real customer, install WordPress on hosting and rebuild the same setup there.
The blueprint shows every setting you need.
