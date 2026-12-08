/* JemputAman — tema Tailwind (dipakai layout, login, kartu). Muat SETELAH cdn.tailwindcss.com
   Palet: navy #1C4774 · biru #4075AD · biru muda #9AD0E2 · krem #F3F1E2 · tembaga #D3955E */
tailwind.config = {
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                display: ['Fraunces', 'Georgia', 'serif'],
            },
            colors: {
                /* Biru: warna utama (tombol, link, fokus). 300/500/700 = warna asli palet */
                brand: {
                    50: '#EEF5FA', 100: '#DCEBF5', 200: '#BBDDEA', 300: '#9AD0E2', 400: '#6FA0CE',
                    500: '#4075AD', 600: '#2F5F94', 700: '#1C4774', 800: '#163A62', 900: '#102E50',
                },
                /* Navy gelap untuk sidebar & hero */
                pine: { 700: '#1C4774', 800: '#163A62', 900: '#102E50', 950: '#0A1F38' },
                /* Tembaga: aksen hangat. 500 = warna asli palet */
                sun: { 100: '#F6E8DA', 300: '#E8C29F', 400: '#DDA678', 500: '#D3955E', 600: '#B87A44', 700: '#8F5A2C' },
                /* Netral: latar krem (50-300), teks abu-navy (400-950) */
                slate: {
                    50: '#F7F5EA', 100: '#EEEBD9', 200: '#DEDBC6', 300: '#C4C0A8', 400: '#A0A7B1',
                    500: '#76808F', 600: '#566175', 700: '#3A465A', 800: '#233044', 900: '#14202E', 950: '#0B141F',
                },
                white: '#FDFCF4',
            },
        },
    },
};
