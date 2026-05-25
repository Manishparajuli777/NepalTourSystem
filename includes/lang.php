<?php
// Simple i18n helper — supports English (en) and Spanish (es) for UI text
if (!isset($_SESSION)) { session_start(); }

$supportedLangs = ['en', 'es'];

// Select language from GET, then session, otherwise default to 'en'
if (!empty($_GET['lang']) && in_array($_GET['lang'], $supportedLangs, true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$currentLang = isset($_SESSION['lang']) && in_array($_SESSION['lang'], $supportedLangs, true) ? $_SESSION['lang'] : 'en';

$translations = [
    'en' => [
        'nav.home' => 'Home',
        'nav.explore' => 'Explore',
        'nav.mytrips' => 'My Trips',
        'nav.profile' => 'Profile',
        'nav.logout' => 'Logout',
        'nav.login' => 'Login',
        'nav.signup' => 'Sign Up',
        'nav.cart' => 'Cart',
        'nav.about' => 'About',
        'nav.contact' => 'Contact',
        'my_profile' => 'My Profile',
        'login_title' => 'Login',
        'signup_title' => 'Sign Up',
        'dont_have_account' => "Don't have an account?",
        'already_have_account' => 'Already have an account?',
        'sign_in' => 'Sign In',
        'sign_up_cta' => 'Sign Up',
        'back_to_home' => 'Back to Home',
        'hero.title' => 'Discover Your Next Adventure',
        'hero.subtitle' => 'Explore breathtaking destinations and create unforgettable memories',
        'search.placeholder' => 'Search destinations, experiences, or adventures...',
        'filter.all' => 'All',
        'type.Adventure' => 'Adventure',
        'type.Cultural' => 'Cultural',
        'type.Wildlife' => 'Wildlife',
        'type.Trekking' => 'Trekking',
        'section.featured' => 'Featured Destinations',
        'section.popular' => 'Popular Packages',
        'section.subtitle' => 'Handpicked destinations and experiences curated just for you',
        'recommended.title' => 'Recommended for you',
        'related.title' => 'You may also like',
        'per_person' => 'per person',
        'view_details' => 'View Details',
        'starting_from' => 'Starting from',
        'book_now' => 'Book Now',
        'special_requests' => 'Special Requests',
        'travel_days' => 'Travel days',
        'estimated_total' => 'Estimated total',
        'no_packages_found' => 'No packages found',
        'search_try' => 'Try different keywords or browse all packages',
        'footer.contact' => 'Contact',
        'footer.quick_links' => 'Quick Links'
    ],
    'es' => [
        'nav.home' => 'Inicio',
        'nav.explore' => 'Explorar',
        'nav.mytrips' => 'Mis viajes',
        'nav.profile' => 'Perfil',
        'nav.logout' => 'Cerrar sesión',
        'nav.login' => 'Iniciar sesión',
        'nav.signup' => 'Registrarse',
        'nav.cart' => 'Carrito',
        'nav.about' => 'Acerca de',
        'nav.contact' => 'Contacto',
        'my_profile' => 'Mi perfil',
        'login_title' => 'Iniciar sesión',
        'signup_title' => 'Registrarse',
        'dont_have_account' => '¿No tienes una cuenta?',
        'already_have_account' => '¿Ya tienes una cuenta?',
        'sign_in' => 'Iniciar sesión',
        'sign_up_cta' => 'Registrarse',
        'back_to_home' => 'Volver al inicio',
        'hero.title' => 'Descubre tu próxima aventura',
        'hero.subtitle' => 'Explora destinos impresionantes y crea recuerdos inolvidables',
        'search.placeholder' => 'Buscar destinos, experiencias o aventuras...',
        'filter.all' => 'Todos',
        'type.Adventure' => 'Aventura',
        'type.Cultural' => 'Cultural',
        'type.Wildlife' => 'Vida silvestre',
        'type.Trekking' => 'Senderismo',
        'section.featured' => 'Destinos destacados',
        'section.popular' => 'Paquetes populares',
        'section.subtitle' => 'Destinos y experiencias seleccionadas especialmente para ti',
        'recommended.title' => 'Recomendado para ti',
        'related.title' => 'También te puede interesar',
        'per_person' => 'por persona',
        'view_details' => 'Ver detalles',
        'starting_from' => 'Desde',
        'book_now' => 'Reservar ahora',
        'special_requests' => 'Solicitudes especiales',
        'travel_days' => 'Días de viaje',
        'estimated_total' => 'Total estimado',
        'no_packages_found' => 'No se encontraron paquetes',
        'search_try' => 'Prueba con otras palabras clave o explora todos los paquetes',
        'footer.contact' => 'Contacto',
        'footer.quick_links' => 'Enlaces rápidos'
    ]
];

function __($key)
{
    global $translations, $currentLang;
    if (isset($translations[$currentLang][$key])) {
        return $translations[$currentLang][$key];
    }
    // fallback to English or key
    return $translations['en'][$key] ?? $key;
}

function format_currency_local($amount)
{
    // Primary user-facing display currency: NPR (converted from stored USD)
    $sym = defined('SECONDARY_CURRENCY_SYMBOL') ? SECONDARY_CURRENCY_SYMBOL : 'Rs.';
    return $sym . number_format(convert_usd_to_npr($amount), 2);
}

// --- Currency conversion helpers (USD -> NPR display) ---
function convert_usd_to_npr($usd)
{
    $rate = defined('USD_TO_NPR_RATE') ? USD_TO_NPR_RATE : 130.00;
    return (float)$usd * $rate;
}

function convert_npr_to_usd($npr)
{
    $rate = defined('USD_TO_NPR_RATE') ? (float)USD_TO_NPR_RATE : 130.00;
    if ($rate <= 0) {
        return 0.0;
    }
    return (float)$npr / $rate;
}

function format_currency_npr_from_usd($usd)
{
    $sym = defined('SECONDARY_CURRENCY_SYMBOL') ? SECONDARY_CURRENCY_SYMBOL : 'Rs.';
    return $sym . number_format(convert_usd_to_npr($usd), 2);
}

function format_currency_usd($amount)
{
    $symbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';
    return $symbol . number_format((float)$amount, 2);
}
?>