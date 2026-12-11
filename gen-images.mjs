// Renders the furniture illustrations to PNG product photos and writes the
// catalogue (products.json) that setup.php imports into WooCommerce.
// Run: node gen-images.mjs   → fills ./assets/
import { Resvg } from '@resvg/resvg-js';
import { mkdirSync, writeFileSync } from 'node:fs';

const OUT = new URL('./assets/', import.meta.url);
mkdirSync(OUT, { recursive: true });

// Fabric / wood colours: slug → [Vietnamese name, hex]
const F = {
  reu: ['Xám rêu', '#8b978a'], cat: ['Be cát', '#cdb999'], dem: ['Xanh đêm', '#34465e'],
  gach: ['Cam gạch', '#b8673f'], kem: ['Kem', '#e4dac8'], oc: ['Nâu óc chó', '#6b4a33'],
  soi: ['Gỗ sồi', '#c49a6c'], trang: ['Trắng sữa', '#efebe4'], den: ['Đen nhám', '#2e2e2e'],
};

// Categories: slug, name, drawing, colour for the category picture
const CATS = [
  ['sofa', 'Sofa', 'sofa', 'reu'], ['armchair', 'Armchair', 'armchair', 'gach'],
  ['don', 'Đôn', 'ottoman', 'cat'], ['giuong', 'Giường', 'bed', 'soi'],
  ['tu-quan-ao', 'Tủ quần áo', 'wardrobe', 'soi'], ['ke-sach', 'Kệ sách', 'shelf', 'oc'],
  ['ban', 'Bàn', 'table', 'soi'], ['den', 'Đèn', 'lamp', 'kem'],
];

// Sample catalogue (prices in VND). s = sizes [label, price], f = colours.
const P = [
  { id: 'sofa-bang-may', n: 'Sofa băng Mây', c: 'sofa', k: 'sofa', s: [['1m8', 12900000], ['2m1', 14900000], ['2m4', 16900000]], f: ['reu', 'cat', 'dem'], feat: 1,
    d: 'Sofa băng tựa lưng thấp, nệm mút D40 bọc vải dệt chống bám lông. Khung gỗ dầu sấy, chân gỗ sồi.' },
  { id: 'sofa-goc-doi', n: 'Sofa góc Đồi', c: 'sofa', k: 'corner', s: [['2m4 × 1m6', 21900000], ['2m8 × 1m8', 25900000]], f: ['cat', 'dem', 'gach'], feat: 1,
    d: 'Sofa góc chữ L cho phòng khách rộng, đổi được chiều góc trái hoặc phải khi đặt hàng.' },
  { id: 'sofa-bed-gap-gon', n: 'Sofa bed Gấp Gọn', c: 'sofa', k: 'sofa', s: [['1m6', 9490000], ['1m9', 10990000]], f: ['kem', 'reu'],  feat: 1,
    d: 'Ban ngày là sofa, ban đêm kéo ra thành giường cho khách. Hợp căn hộ một phòng ngủ.' },
  { id: 'armchair-o-meo', n: 'Armchair Ổ Mèo', c: 'armchair', k: 'armchair', s: [['Tiêu chuẩn', 5990000]], f: ['gach', 'cat', 'reu'], feat: 1,
    d: 'Ghế bành tay cong ôm người, đặt cạnh cửa sổ hoặc góc đọc sách.' },
  { id: 'armchair-doc-sach', n: 'Armchair Đọc Sách', c: 'armchair', k: 'armchair', s: [['Tiêu chuẩn', 6990000]], f: ['dem', 'kem'],
    d: 'Lưng cao đỡ cổ, nệm dày, ngồi lâu không mỏi.' },
  { id: 'don-tron-nam', n: 'Đôn tròn Nấm', c: 'don', k: 'ottoman', s: [['Ø45', 990000], ['Ø60', 1290000]], f: ['gach', 'reu', 'cat'],
    d: 'Đôn tròn bọc vải, dùng làm ghế phụ hoặc gác chân.' },
  { id: 'giuong-go-la-me', n: 'Giường gỗ Lá Me', c: 'giuong', k: 'bed', s: [['1m4', 5490000], ['1m6', 6290000], ['1m8', 6990000]], f: ['soi', 'oc'], feat: 1,
    d: 'Giường gỗ cao su ghép, đầu giường thấp, dát giường chịu lực.' },
  { id: 'giuong-boc-nem-may-trang', n: 'Giường bọc nệm Mây Trắng', c: 'giuong', k: 'bed', s: [['1m6', 8990000], ['1m8', 9790000]], f: ['kem', 'reu'],
    d: 'Đầu giường bọc nệm êm để tựa đọc sách, vải tháo rời giặt được.' },
  { id: 'tu-quan-ao-ba-canh', n: 'Tủ quần áo Ba Cánh', c: 'tu-quan-ao', k: 'wardrobe', s: [['1m2', 12490000], ['1m6', 15490000]], f: ['soi', 'trang'], feat: 1,
    d: 'Ba cánh mở, một ngăn treo dài, hai ngăn kéo. Gỗ MDF chống ẩm phủ melamine.' },
  { id: 'ke-sach-bac-thang', n: 'Kệ sách Bậc Thang', c: 'ke-sach', k: 'shelf', s: [['5 tầng', 2890000]], f: ['soi', 'oc', 'den'],
    d: 'Kệ dựa tường năm tầng, không cần khoan tường.' },
  { id: 'ban-tra-tron-go', n: 'Bàn trà Tròn Gỗ', c: 'ban', k: 'table', s: [['Ø80', 1790000], ['Ø100', 2190000]], f: ['soi', 'oc'], feat: 1,
    d: 'Bàn trà mặt tròn ba chân, góc bo không va đập.' },
  { id: 'ban-lam-viec-gon', n: 'Bàn làm việc Gọn', c: 'ban', k: 'desk', s: [['1m', 2490000], ['1m2', 2790000]], f: ['soi', 'trang'],
    d: 'Bàn làm việc có hộc kéo, vừa góc phòng ngủ.' },
  { id: 'den-cay-vom', n: 'Đèn cây Vòm', c: 'den', k: 'lamp', s: [['1m6', 1490000]], f: ['kem', 'den'], feat: 1,
    d: 'Đèn cây cần cong, chao vải, ánh sáng vàng ấm.' },
];

// --- drawing helpers (200 × 140 viewBox per item) ---
const hx = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
const mix = (c, p, w) => { const a = hx(c), b = w ? [255, 255, 255] : [0, 0, 0]; return '#' + a.map((v, i) => Math.round(v * p / 100 + b[i] * (100 - p) / 100).toString(16).padStart(2, '0')).join(''); };
const S = (c, p, w) => `fill="${mix(c, p, w)}"`;
const shadow = rx => `<ellipse cx="100" cy="124" rx="${rx}" ry="7" fill="#000" fill-opacity=".14"/>`;
const leg = (x, y, h) => `<rect x="${x}" y="${y}" width="5" height="${h}" rx="1.5" fill="#4a3426"/>`;
const D = {
  sofa: c => shadow(84) + `<rect x="22" y="38" width="156" height="52" rx="14" ${S(c, 78)}/><rect x="30" y="40" width="140" height="4" rx="2" ${S(c, 80, 1)}/><rect x="16" y="74" width="168" height="36" rx="10" fill="${c}"/><rect x="34" y="64" width="64" height="22" rx="9" ${S(c, 85, 1)}/><rect x="102" y="64" width="64" height="22" rx="9" ${S(c, 85, 1)}/><rect x="8" y="56" width="26" height="56" rx="11" ${S(c, 88)}/><rect x="166" y="56" width="26" height="56" rx="11" ${S(c, 88)}/>` + leg(16, 110, 12) + leg(179, 110, 12),
  corner: c => shadow(90) + `<rect x="12" y="34" width="176" height="56" rx="14" ${S(c, 78)}/><rect x="20" y="36" width="160" height="4" rx="2" ${S(c, 80, 1)}/><rect x="6" y="72" width="120" height="38" rx="10" fill="${c}"/><rect x="22" y="62" width="50" height="22" rx="9" ${S(c, 85, 1)}/><rect x="76" y="62" width="50" height="22" rx="9" ${S(c, 85, 1)}/><rect x="112" y="72" width="82" height="46" rx="10" ${S(c, 92)}/><rect x="120" y="64" width="68" height="26" rx="9" ${S(c, 88, 1)}/><rect x="2" y="54" width="22" height="58" rx="10" ${S(c, 88)}/>` + leg(8, 110, 12) + leg(186, 116, 8),
  armchair: c => shadow(60) + `<rect x="58" y="28" width="84" height="62" rx="16" ${S(c, 78)}/><rect x="66" y="30" width="68" height="4" rx="2" ${S(c, 80, 1)}/><rect x="50" y="78" width="100" height="32" rx="10" fill="${c}"/><rect x="64" y="68" width="72" height="20" rx="9" ${S(c, 85, 1)}/><rect x="40" y="56" width="24" height="56" rx="11" ${S(c, 88)}/><rect x="136" y="56" width="24" height="56" rx="11" ${S(c, 88)}/>` + leg(48, 110, 12) + leg(147, 110, 12),
  ottoman: c => shadow(54) + `<rect x="52" y="62" width="96" height="56" rx="18" fill="${c}"/><rect x="52" y="90" width="96" height="28" rx="14" ${S(c, 86)}/><ellipse cx="100" cy="66" rx="46" ry="12" ${S(c, 84, 1)}/>`,
  bed: c => shadow(88) + `<rect x="14" y="26" width="18" height="90" rx="5" fill="${c}"/><rect x="14" y="88" width="174" height="18" rx="4" ${S(c, 82)}/><rect x="176" y="70" width="12" height="44" rx="3" fill="${c}"/><rect x="32" y="66" width="146" height="24" rx="6" fill="#f4f0e9"/><ellipse cx="55" cy="62" rx="20" ry="9" fill="#fff" stroke="#e2dccf"/><rect x="84" y="60" width="94" height="32" rx="8" fill="#9fb3b0"/><rect x="84" y="60" width="94" height="6" rx="3" fill="#b9cac7"/>` + leg(18, 106, 12) + leg(180, 106, 12),
  wardrobe: c => shadow(62) + `<rect x="48" y="10" width="104" height="106" rx="4" fill="${c}"/><rect x="48" y="10" width="5" height="106" ${S(c, 80, 1)}/><rect x="48" y="10" width="104" height="5" ${S(c, 82)}/><path d="M83 18v92M117 18v92" stroke="${mix(c, 72)}" stroke-width="2"/><rect x="77" y="56" width="3" height="16" rx="1.5" fill="#3a2a1e"/><rect x="111" y="56" width="3" height="16" rx="1.5" fill="#3a2a1e"/><rect x="120" y="56" width="3" height="16" rx="1.5" fill="#3a2a1e"/><rect x="52" y="116" width="96" height="6" fill="#3a2a1e"/>`,
  shelf: c => {
    let o = shadow(50); const bk = ['#b8673f', '#34465e', '#e6a52a', '#8b978a', '#efe6d6'];
    for (let i = 0; i < 5; i++) {
      const y = 26 + i * 22, d = (y - 14) * .173, l = 80 - d - 4, r = 120 + d + 4;
      if (i < 4) o += bk.map((b, j) => j < 3 + i % 2 ? `<rect x="${l + 6 + j * 9}" y="${y - 14}" width="7" height="14" fill="${b}"/>` : '').join('');
      o += `<rect x="${l}" y="${y}" width="${r - l}" height="6" rx="1.5" ${S(c, 86)}/>`;
    }
    return o + `<path d="M62 120 80 12M138 120 120 12" stroke="${c}" stroke-width="7" stroke-linecap="round" fill="none"/>`;
  },
  table: c => shadow(62) + `<path d="M72 70 64 118M128 70l8 48M100 74v46" stroke="${mix(c, 72)}" stroke-width="6" stroke-linecap="round"/><ellipse cx="100" cy="67" rx="62" ry="16" ${S(c, 78)}/><ellipse cx="100" cy="62" rx="62" ry="16" fill="${c}"/><ellipse cx="86" cy="57" rx="30" ry="5" ${S(c, 80, 1)}/><rect x="112" y="48" width="14" height="12" rx="3" fill="#efe6d6"/>`,
  desk: c => shadow(82) + `<path d="M70 52 78 26h46l-8 26z" fill="#2f3a3d"/><rect x="66" y="50" width="56" height="3" fill="#56666a"/><rect x="24" y="52" width="152" height="10" rx="3" fill="${c}"/><rect x="24" y="62" width="152" height="3" ${S(c, 72)}/><rect x="30" y="62" width="6" height="58" ${S(c, 82)}/><rect x="164" y="62" width="6" height="58" ${S(c, 82)}/><rect x="118" y="65" width="46" height="18" rx="2" ${S(c, 90)}/><rect x="136" y="72" width="10" height="3" rx="1.5" fill="#3a2a1e"/>`,
  lamp: c => `<ellipse cx="96" cy="124" rx="34" ry="6" fill="#000" fill-opacity=".14"/><ellipse cx="128" cy="40" rx="22" ry="6" fill="#ffe7a8" fill-opacity=".85"/><ellipse cx="84" cy="119" rx="22" ry="5" fill="#3a3a3a"/><path d="M84 118V46Q84 14 126 18" fill="none" stroke="#3a3a3a" stroke-width="4"/><path d="M106 36a22 20 0 0 1 44 0z" fill="${c}"/><path d="M106 36a22 20 0 0 1 10-17" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="2"/>`,
};

const SAND = '#efe5d6';
// Product photo: 4:3, sand backdrop with a soft wall/floor split.
const product = (k, c) => `<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="750" viewBox="0 0 200 150"><rect width="200" height="150" fill="${SAND}"/><rect y="112" width="200" height="38" fill="#e6d9c4"/><g transform="translate(10,8) scale(.9)">${D[k](c)}</g></svg>`;

const hero = `<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="880" viewBox="0 0 600 440">
<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffeac2"/><stop offset="1" stop-color="#f3b763"/></linearGradient><radialGradient id="glow"><stop offset="0" stop-color="#ffe7a8" stop-opacity=".85"/><stop offset="1" stop-color="#ffe7a8" stop-opacity="0"/></radialGradient></defs>
<rect width="600" height="440" fill="#eadfcd"/>
<rect x="56" y="48" width="176" height="214" fill="url(#sky)"/><circle cx="190" cy="104" r="24" fill="#fff4d6"/>
<path d="M144 48v214M56 155h176" stroke="#fff" stroke-width="7"/><rect x="56" y="48" width="176" height="214" fill="none" stroke="#fff" stroke-width="10"/><rect x="44" y="258" width="200" height="10" rx="3" fill="#f6efe3"/>
<rect x="344" y="70" width="120" height="86" rx="3" fill="#163a40"/><circle cx="424" cy="102" r="20" fill="#e6a52a"/><path d="M352 146q36-34 70-12t36-2" stroke="#8b978a" stroke-width="6" fill="none"/>
<circle cx="540" cy="138" r="96" fill="url(#glow)"/>
<rect y="330" width="600" height="110" fill="#b98a5e"/><path d="M0 362h600M0 400h600" stroke="#a77a50" stroke-width="2"/>
<path d="M56 330h176l70 110H30z" fill="#ffe7b0" fill-opacity=".25"/>
<ellipse cx="320" cy="400" rx="244" ry="30" fill="#d9c4a4"/><ellipse cx="320" cy="396" rx="204" ry="21" fill="#e5d3b8"/>
<g transform="translate(140,168) scale(1.8)">${D.sofa('#7f9085')}</g>
<rect x="194" y="266" width="54" height="42" rx="13" fill="#e6a52a" transform="rotate(-8 221 287)"/><rect x="390" y="268" width="50" height="40" rx="13" fill="#efe6d6" transform="rotate(7 415 288)"/>
${[-48, -24, 0, 24, 48].map(a => `<ellipse cx="86" cy="290" rx="12" ry="40" fill="${a % 48 ? '#4f8a5c' : '#3e7149'}" transform="rotate(${a} 86 334)"/>`).join('')}
<path d="M58 334h56l-8 54H66z" fill="#b8673f"/><path d="M58 334h56v6H58z" fill="#9c5532"/>
<ellipse cx="540" cy="394" rx="26" ry="6" fill="#2e2e2e"/><path d="M540 392V150" stroke="#2e2e2e" stroke-width="5"/><path d="M510 152h60l-12-50h-36z" fill="#f3ead9"/><path d="M510 152h60" stroke="#e0d3bb" stroke-width="3"/>
</svg>`;

const front = `<svg xmlns="http://www.w3.org/2000/svg" width="1040" height="760" viewBox="0 0 520 380">
<rect width="520" height="380" fill="#e9dcc6"/>
<rect x="40" y="36" width="440" height="310" fill="#163a40"/><rect x="40" y="36" width="440" height="58" fill="#0f2c31"/>
<text x="260" y="75" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="700" font-size="28" fill="#e6a52a">Nhà Êm</text>
${Array.from({ length: 11 }, (_, i) => `<rect x="${40 + i * 40}" y="94" width="40" height="28" fill="${i % 2 ? '#f6efe3' : '#e6a52a'}"/><path d="M${40 + i * 40} 122a20 10 0 0 0 40 0z" fill="${i % 2 ? '#f6efe3' : '#e6a52a'}"/>`).join('')}
<rect x="70" y="150" width="250" height="176" fill="#f6dfb0"/><ellipse cx="195" cy="168" rx="80" ry="10" fill="#fff4d6"/>
<g transform="translate(103,196) scale(.92)">${D.sofa('#b8673f')}</g>
<path d="M195 150v176" stroke="#0f2c31" stroke-width="6"/><rect x="70" y="150" width="250" height="176" fill="none" stroke="#0f2c31" stroke-width="8"/>
<rect x="352" y="156" width="100" height="170" fill="#f6dfb0"/><rect x="352" y="156" width="100" height="170" fill="none" stroke="#0f2c31" stroke-width="8"/><circle cx="436" cy="244" r="5" fill="#e6a52a"/>
<rect y="342" width="520" height="38" fill="#c9bba6"/><path d="M0 346h520" stroke="#b4a58f" stroke-width="3"/>
<path d="M462 300h26l-4 42h-18z" fill="#b8673f"/>${[-30, 0, 30].map(a => `<ellipse cx="475" cy="276" rx="8" ry="26" fill="#3e7149" transform="rotate(${a} 475 300)"/>`).join('')}
</svg>`;

const png = (name, svg) => {
  const buf = new Resvg(svg, { font: { loadSystemFonts: true } }).render().asPng();
  writeFileSync(new URL(name, OUT), buf);
  return name;
};

const catalogue = { fabrics: F, categories: [], products: [], hero: png('hero.png', hero), showroom: png('showroom.png', front) };
for (const [slug, name, k, f] of CATS) catalogue.categories.push({ slug, name, image: png(`cat-${slug}.png`, product(k, F[f][1])) });
for (const p of P) {
  const images = Object.fromEntries(p.f.map(f => [f, png(`${p.id}-${f}.png`, product(p.k, F[f][1]))]));
  catalogue.products.push({ slug: p.id, name: p.n, category: p.c, featured: !!p.feat, description: p.d, sizes: p.s, colours: p.f, images });
}
writeFileSync(new URL('products.json', OUT), JSON.stringify(catalogue, null, 1));
console.log(`Wrote ${2 + CATS.length + P.reduce((a, p) => a + p.f.length, 0)} PNGs and products.json`);
