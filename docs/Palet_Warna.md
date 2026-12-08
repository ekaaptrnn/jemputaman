# Palet Warna JemputAman

| Warna | Kode | Dipakai untuk |
|---|---|---|
| Navy | `#1C4774` | Sidebar, hero, ujung gelap tombol (`pine-700` / `brand-700`) |
| Biru | `#4075AD` | Warna utama: tombol, link, fokus input (`brand-500`) |
| Biru muda | `#9AD0E2` | Aksen lembut, hover, latar info (`brand-300`) |
| Krem | `#F3F1E2` | Latar halaman (`--paper`) |
| Tembaga | `#D3955E` | Aksen hangat: nav aktif, badge, marker peta (`sun-500`) |

## Cara mengganti palet
1. `public/js/tailwind-theme.js` — skala `brand`, `pine`, `sun`, `slate`, `white`.
2. `public/css/jemputaman.css` — blok `:root { ... }` paling atas.
3. Kode hex/rgba yang tertulis langsung (cari dengan `Ctrl+Shift+H`):
   - Gradasi tombol: `#4F86BE` -> `#1C4774`
   - Hero & kartu siswa: `#1C4774`, `#12335A`, `#0A1F38`
   - Bayangan: `rgba(211,149,94,…)`, `rgba(64,117,173,…)`, `rgba(28,71,116,…)`
   - SVG rute/marker: `#D3955E`, `#102E50`
