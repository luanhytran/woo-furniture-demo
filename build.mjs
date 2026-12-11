// Builds the WordPress Playground blueprints from src/.
//   blueprint.local.json → run on this computer (assets mounted from ./assets)
//   blueprint.json       → shareable link (assets downloaded from ASSETS_ZIP_URL)
// Usage: node build.mjs [https://raw.githubusercontent.com/<user>/<repo>/main/assets.zip]
import { readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const src = f => readFileSync(new URL(`./src/${f}`, import.meta.url), 'utf8');
const zipUrl = process.argv[2] || 'https://raw.githubusercontent.com/OWNER/REPO/main/assets.zip';

const base = assetSteps => ({
  $schema: 'https://playground.wordpress.net/blueprint-schema.json',
  meta: { title: 'Nhà Êm: WooCommerce furniture shop demo', author: 'nha-em-demo' },
  landingPage: '/',
  preferredVersions: { php: '8.3', wp: 'latest' },
  features: { networking: true },
  login: true,
  steps: [
    { step: 'installPlugin', pluginData: { resource: 'wordpress.org/plugins', slug: 'woocommerce' }, options: { activate: true } },
    { step: 'installPlugin', pluginData: { resource: 'wordpress.org/plugins', slug: 'woo-variation-swatches' }, options: { activate: true } },
    { step: 'installTheme', themeData: { resource: 'wordpress.org/themes', slug: 'twentytwentyfive' }, options: { activate: true } },
    { step: 'setSiteLanguage', language: 'vi' },
    { step: 'mkdir', path: '/wordpress/wp-content/mu-plugins' },
    { step: 'writeFile', path: '/wordpress/wp-content/mu-plugins/ne-demo.php', data: src('ne-demo.php') },
    ...assetSteps,
    { step: 'runPHP', code: src('setup-options.php') },
    { step: 'runPHP', code: src('setup-content.php') },
  ],
});

writeFileSync(new URL('./blueprint.local.json', import.meta.url), JSON.stringify(base([]), null, 1));
writeFileSync(new URL('./blueprint.json', import.meta.url), JSON.stringify(base([
  { step: 'unzip', zipFile: { resource: 'url', url: zipUrl }, extractToPath: '/demo-assets' },
]), null, 1));

// Zip the assets for the online version. Use Windows' own bsdtar: Git Bash's GNU
// tar ignores -a and silently writes a tar file named .zip.
const tar = process.platform === 'win32' ? `${process.env.SystemRoot || 'C:\\Windows'}\\System32\\tar.exe` : 'bsdtar';
const files = readdirSync(new URL('./assets/', import.meta.url));
execFileSync(tar, ['-a', '-cf', 'assets.zip', '-C', 'assets', ...files], { cwd: new URL('.', import.meta.url) });
const magic = readFileSync(new URL('./assets.zip', import.meta.url)).subarray(0, 2).toString('latin1');
if (magic !== 'PK') throw new Error('assets.zip is not a zip file (starts with ' + JSON.stringify(magic) + ')');
console.log('Built blueprint.local.json, blueprint.json and assets.zip (assets URL: ' + zipUrl + ')');
