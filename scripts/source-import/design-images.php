<?php
/*
 * Downloads the fixed design photos of gofrancetours.com (heroes, section photos, logo, partner logos, icons) into
 * public/images/france as WebP: large (max 1920px) plus a "-800" copy of the large ones for phones. Existing files are kept.
 *   php scripts/source-import/design-images.php
 */
const BASE = 'https://gofrancetours.com/wp-content/uploads/';

$files = [
    // name => [source file, max width]
    'logo' => ['2025/09/gofrancetours-logo-colored.png', 600],
    'home-hero' => ['2026/03/hero-france-scaled-scaled-69ba864a9bb94.webp'], 'home-explore' => ['2026/02/Explore-France_-A-World-of-Discovery-Awaits.webp'],
    'type-self-drive' => ['2026/02/Self-Drive.webp', 900], 'type-chauffeur-driven' => ['2026/02/chauffer-scaled.png', 900], 'type-coach-tours' => ['2026/02/coach-tours-bus-scaled.png', 900],
    'why-pattern' => ['2026/02/france-landmarks-silo-2.png', 900], 'why-photo' => ['2026/02/ChatGPT-Image-Feb-16-2026-05_31_36-PM.png'],
    'row-self-drive' => ['2026/02/Self-Drive.webp', 900], 'row-chauffeur-driven' => ['2026/02/Chauffeur-2.png', 900], 'row-coach-tours' => ['2026/02/Coach-Tours.webp', 900],
    'adventure' => ['2025/12/pexels-le-sixieme-reve-462544708-27273983-scaled.jpg'],
    'gallery-notre-dame' => ['2025/10/france-img-5.png', 900], 'gallery-alsace' => ['2025/09/pexels-hub-jacqu-750015482-29310604-scaled.jpg', 900],
    'gallery-sacre-coeur' => ['2025/10/france-img-2.png', 900], 'gallery-gordes' => ['2026/01/pexels-gaetanthurin-32749694-1-1-1-696decaa32ce3-scaled.webp', 900],
    'gallery-louvre' => ['2025/10/france-img-4.png', 900], 'gallery-valensole' => ['2025/09/pexels-le-sixieme-reve-462544708-29042111-scaled.jpg', 900],
    'offer' => ['2025/12/france-img-11.png'], 'offer-badge' => ['2025/09/store-new-badges-svgrepo-com-1-1.png', 300],
    'hero-about' => ['2026/02/Hero-image-4.webp'], 'about-1' => ['2026/02/1-698b5093236c3.webp', 900], 'about-2' => ['2026/02/2-698b50932360d.webp', 900], 'about-3' => ['2026/02/3-698b509481b01.webp', 900],
    'about-apart' => ['2026/02/What-Sets-Us-Apart.webp', 900], 'about-story' => ['2026/02/Our-Story-1024x576.webp', 1024],
    'hero-why-us' => ['2026/02/Hero-image-5.webp'], 'why-us-1' => ['2026/01/france-img-9.png', 900], 'why-us-2' => ['2026/01/france-img-8.png', 900],
    'step-1' => ['2025/10/pexels-viviana-ceballos-1480481-3261093-1-696a132caf5ad-1024x684.webp', 900], 'step-2' => ['2026/02/Plan-Your-Trip-1024x576.webp', 900],
    'step-3' => ['2026/01/france-hero-img-4-1024x576.png', 900], 'step-4' => ['2026/01/france-hero-img-5-1024x576.png', 900], 'step-5' => ['2025/10/france-img-3-1024x576.png', 900],
    'hero-contact' => ['2026/02/untitled-design-23-698c3798bc4e9.webp'], 'hero-team' => ['2026/02/Hero-Image-6.webp'], 'hero-faqs' => ['2026/02/hero-image-3.webp'],
    'hero-blog' => ['2026/02/untitled-design-22-698b5f724eaa1.webp'], 'hero-testimonials' => ['2026/02/Hero-Image-7.webp'], 'hero-packages' => ['2025/11/arc-de-triomphe-paris-france-1-1.webp'],
    'hero-self-drive' => ['2026/02/hero-image-1-scaled-2-scaled.png'], 'intro-self-drive' => ['2026/02/Your-France-Your-Way-scaled.webp'],
    'hero-chauffeur-driven' => ['2026/02/Gemini_Generated_Image_tkq2fatkq2fatkq2-scaled.png'], 'intro-chauffeur-driven' => ['2026/02/Travel-in-Luxury-and-Comfort.webp'],
    'hero-coach-tours' => ['2026/02/coach-tours-bus-3-scaled.png'], 'intro-coach-tours' => ['2026/02/coach-tours-bus-2-scaled.png'],
    'google-g' => ['2026/02/google-g-logo.png', 96],
    'icon-self-drive' => ['2026/02/drive-icons-68c81fa1a5105-1.webp', 160], 'icon-chauffeur-driven' => ['2026/02/drive-icons-1-68c81fa11f47a-1.webp', 160], 'icon-coach-tours' => ['2026/02/drive-icons-2-68c81fa11eb2b-1.webp', 160],
    'row-icon-self-drive' => ['2025/09/package-icon.png', 160], 'row-icon-chauffeur-driven' => ['2025/09/Layer_1.png', 160], 'row-icon-coach-tours' => ['2025/09/Layer_1-5.png', 160],
];
$partners = ['2026/08/Go-Irish-Tours-Logo-min-1-1-1-2-1-1.png', '2026/08/gold-logo-1-2-1.png', '2026/08/Go-Irish-Tours-Logo-min-1-1-1-2-2-1-1.png', '2026/08/Go-Irish-Tours-Logo-min-1-1-1-2-3-1.png',
    '2026/08/logo-1.png', '2026/08/Go-Irish-Tours-Logo-min-1-1-1-2-3-1-1.png', '2026/08/Layer_1-3-1.png', '2026/08/grt-transparent-logo-white-1.png', '2026/08/main-logo-transparent-white.png'];
foreach ($partners as $i => $p) {
    $files['partner-'.($i + 1)] = [$p, 360];
}

$dir = dirname(__DIR__, 2).'/public/images/france';
@mkdir($dir, 0755, true);
ini_set('memory_limit', '1G');
$cache = [];
foreach ($files as $name => $spec) {
    [$src, $max] = $spec + [1 => 1920];
    if (is_file("$dir/$name.webp")) {
        continue;
    }
    $bytes = $cache[$src] ??= file_get_contents(BASE.$src, false, stream_context_create(['http' => ['timeout' => 90, 'user_agent' => 'Mozilla/5.0 (content migration)']]));
    $im = $bytes ? imagecreatefromstring($bytes) : false;
    if (! $im) {
        echo "FAILED $name $src\n";
        continue;
    }
    imagepalettetotruecolor($im);
    foreach ($max > 1024 ? [[$max, "$name.webp"], [800, "$name-800.webp"]] : [[$max, "$name.webp"]] as [$w, $out]) {
        $copy = imagesx($im) > $w ? imagescale($im, $w, -1, IMG_BICUBIC) : $im;
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagewebp($copy, "$dir/$out", 76);
    }
    [$w, $h] = getimagesize("$dir/$name.webp");
    echo "$name {$w}x{$h} ".round(filesize("$dir/$name.webp") / 1024)."kB; ";
}

// favicon: the logo centred on a square
$logo = imagecreatefromwebp("$dir/logo.webp");
$s = 192;
$fav = imagecreatetruecolor($s, $s);
imagealphablending($fav, false);
imagesavealpha($fav, true);
imagefill($fav, 0, 0, imagecolorallocatealpha($fav, 0, 0, 0, 127));
$h = (int) round($s * imagesy($logo) / imagesx($logo));
imagecopyresampled($fav, $logo, 0, (int) (($s - $h) / 2), 0, 0, $s, $h, imagesx($logo), imagesy($logo));
imagepng($fav, "$dir/favicon.png");
