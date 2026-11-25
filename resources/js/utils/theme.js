export const DEFAULT_COLORS = {
    primary: '#44AD9F',
    secondary: '#F73A38',
    accent: '#E3FAA2',
    dark: '#174D0B',
    extra: '#291000',
};

const HEX = /^#[0-9a-fA-F]{6}$/;

// Warna yang tidak valid diganti dengan default agar tampilan tidak rusak.
export function sanitizeColors(colors = {}) {
    const result = {};

    Object.keys(DEFAULT_COLORS).forEach((name) => {
        const value = (colors[name] ?? '').trim();
        result[name] = HEX.test(value) ? value.toUpperCase() : DEFAULT_COLORS[name];
    });

    return result;
}

// Variabel CSS untuk elemen dengan kelas .theme-scope.
export function themeStyle(colors) {
    const c = sanitizeColors(colors);

    return {
        '--color-primary': c.primary,
        '--color-secondary': c.secondary,
        '--color-accent': c.accent,
        '--color-dark': c.dark,
        '--color-brown': c.extra,
    };
}

// Terapkan tema ke seluruh dokumen (setelah Superadmin mempublikasikan).
export function applySiteTheme({ colors, name, faviconUrl }) {
    const root = document.documentElement;

    Object.entries(themeStyle(colors)).forEach(([key, value]) => {
        root.style.setProperty(key, value);
    });

    if (name) {
        root.dataset.siteName = name;
    }

    const themeMeta = document.querySelector('meta[name="theme-color"]');
    if (themeMeta) {
        themeMeta.setAttribute('content', sanitizeColors(colors).primary);
    }

    let link = document.querySelector('link[rel="icon"]');

    if (faviconUrl) {
        if (!link) {
            link = document.createElement('link');
            link.rel = 'icon';
            document.head.appendChild(link);
        }
        link.href = faviconUrl;
    } else if (link) {
        link.remove();
    }
}
