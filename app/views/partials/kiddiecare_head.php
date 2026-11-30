<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
                display: ['Plus Jakarta Sans', 'sans-serif'],
            },
            colors: {
                dominant: {
                    white: '#FFFFFF',
                    bg: '#F4F9FC',
                    border: '#DCE8F2',
                },
                secondary: {
                    DEFAULT: '#1E6091',
                    dark: '#15476D',
                    light: '#E6F1F8',
                    soft: '#2B7BB5',
                },
                accent: {
                    DEFAULT: '#F97316',
                    hover: '#EA580C',
                    light: '#FFEDD5',
                    teal: '#0D9488',
                    tealLight: '#CCFBF1',
                }
            }
        }
    }
};
</script>
<script src="https://unpkg.com/lucide@latest"></script>
<link rel="stylesheet" href="public/css/style.css">
<script src="public/js/kiddiecare-ui.js" defer></script>
<script src="public/js/app.js" defer></script>
