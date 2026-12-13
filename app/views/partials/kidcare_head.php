<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="public/images/logo-mark.png">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            fontFamily: {
                sans: ['Be Vietnam Pro', 'Inter', 'system-ui', 'sans-serif'],
                display: ['Be Vietnam Pro', 'Inter', 'system-ui', 'sans-serif'],
            },
            colors: {
                dominant: {
                    white: '#FFFFFF',
                    bg: '#F0FDFA',
                    border: '#99F6E4',
                },
                secondary: {
                    DEFAULT: '#0D9488',
                    dark: '#134E4A',
                    light: '#CCFBF1',
                    soft: '#14B8A6',
                },
                accent: {
                    DEFAULT: '#10B981',
                    hover: '#059669',
                    light: '#D1FAE5',
                    teal: '#0F766E',
                    tealLight: '#CCFBF1',
                }
            }
        }
    }
};
</script>
<script src="https://unpkg.com/lucide@latest"></script>
<?php
$_kcAssetVer = static function (string $relPath): int {
    $full = PUBLIC_PATH . '/' . ltrim($relPath, '/');
    return is_file($full) ? (int)filemtime($full) : time();
};
?>
<link rel="stylesheet" href="public/css/style.css?v=<?= $_kcAssetVer('css/style.css') ?>">
<script src="public/js/kidcare-ui.js?v=<?= $_kcAssetVer('js/kidcare-ui.js') ?>" defer></script>
<script src="public/js/booking-flow.js?v=<?= $_kcAssetVer('js/booking-flow.js') ?>" defer></script>
<script src="public/js/app.js?v=<?= $_kcAssetVer('js/app.js') ?>" defer></script>
