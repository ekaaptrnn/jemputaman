# Palet Warna JemputAman

| Warna | Kode | Dipakai untuk |
|---|---|---|
| Navy Biru | `#14296B` / `#1E40AF` | Sidebar, hero, ujung gelap tombol (`pine-900` / `brand-700`) |
| Biru Royal | `#2563EB` / `#1D4ED8` | Warna utama: tombol, link, fokus input (`brand-500` / `brand-600`) |
| Biru Muda | `#93C5FD` | Aksen lembut, hover, latar info (`brand-300`) |
| Putih Bersih | `#FFFFFF` / `#F4F7FC` | Kartu konten (`--card`) & latar halaman (`--paper`) |
| Kuning Gold | `#FBBF24` / `#F59E0B` | Aksen cerah: nav aktif, badge, ikon brand, marker peta (`sun-400` / `sun-500`) |

## Cara mengganti palet
1. `public/js/tailwind-theme.js` — skala `brand`, `pine`, `sun`, `slate`, `white`.
2. `public/css/jemputaman.css` — blok `:root { ... }` paling atas.
3. Kode hex/rgba yang tertulis langsung:
   - Gradasi tombol: `#3B82F6` -> `#1D4ED8`
   - Hero & kartu siswa: `#1E40AF`, `#14296B`, `#0B1945`
   - Bayangan & glow gold: `rgba(251,191,36,…)`, `rgba(245,158,11,…)`, `rgba(37,99,235,…)`
   - SVG rute/marker: `#FBBF24`, `#0B1945`
