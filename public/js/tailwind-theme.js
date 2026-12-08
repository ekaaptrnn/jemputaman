/* JemputAman — tema Tailwind (dipakai layout, login, kartu). Muat SETELAH cdn.tailwindcss.com
   Palet: biru royal #1D4ED8 · biru navy #14296B · kuning gold #FBBF24 / #F59E0B · putih bersih #FFFFFF */
tailwind.config = {
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                display: ['Fraunces', 'Georgia', 'serif'],
            },
            colors: {
                /* Biru: warna utama (tombol, link, fokus) */
                brand: {
                    50: '#EFF6FF', 100: '#DBEAFE', 200: '#BFDBFE', 300: '#93C5FD', 400: '#60A5FA',
                    500: '#2563EB', 600: '#1D4ED8', 700: '#1E40AF', 800: '#1E3A8A', 900: '#172554',
                },
                /* Navy biru gelap untuk sidebar & hero */
                pine: { 700: '#1E40AF', 800: '#1E3A8A', 900: '#14296B', 950: '#0B1945' },
                /* Kuning Gold: aksen cerah & elegan */
                sun: { 100: '#FEF3C7', 300: '#FCD34D', 400: '#FBBF24', 500: '#F59E0B', 600: '#D97706', 700: '#92400E' },
                /* Netral bersih (cool slate + pure white) */
                slate: {
                    50: '#F8FAFC', 100: '#F1F5F9', 200: '#E2E8F0', 300: '#CBD5E1', 400: '#94A3B8',
                    500: '#64748B', 600: '#475569', 700: '#334155', 800: '#1E293B', 900: '#0F172A', 950: '#020617',
                },
                white: '#FFFFFF',
            },
        },
    },
};
