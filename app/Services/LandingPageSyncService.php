<?php

namespace App\Services;

use App\Models\BookingPackage;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class LandingPageSyncService
{
    /**
     * Get configured local landing page directory path (normalized for current OS).
     */
    public function getLocalRepoPath(): string
    {
        $defaultPath = dirname(base_path()) . DIRECTORY_SEPARATOR . 'landing-page-dthree';
        $configured = Setting::getValue('landing_local_path', $defaultPath);
        if (empty($configured)) {
            $configured = $defaultPath;
        }
        return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured), DIRECTORY_SEPARATOR);
    }

    /**
     * Internal build directory inside storage/app/landing_page_build
     */
    public function getBuildPath(): string
    {
        $path = storage_path('app' . DIRECTORY_SEPARATOR . 'landing_page_build');
        if (!File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }
        if (!File::isDirectory($path . DIRECTORY_SEPARATOR . 'asset')) {
            File::makeDirectory($path . DIRECTORY_SEPARATOR . 'asset', 0755, true);
        }
        return $path;
    }

    /**
     * Public preview directory so POS admin can preview gallery thumbnails regardless of server layout
     */
    public function getPublicPreviewAssetPath(): string
    {
        $path = public_path('landing-assets');
        if (!File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }

        // Security Hardening: Disable PHP/CGI script execution inside public/landing-assets
        $htaccessPath = $path . DIRECTORY_SEPARATOR . '.htaccess';
        if (!File::exists($htaccessPath)) {
            $htaccessContent = <<<'HTACCESS'
<IfModule mod_php.c>
    php_flag engine off
</IfModule>
<IfModule mod_php7.c>
    php_flag engine off
</IfModule>
<IfModule mod_php8.c>
    php_flag engine off
</IfModule>
Options -ExecCGI -Indexes
RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar .pl .py .cgi .sh
RemoveType .php .phtml .php3 .php4 .php5 .php7 .php8 .phar .pl .py .cgi .sh
<FilesMatch "\.(php|phtml|php[0-9]?|phar|pl|py|cgi|sh|shtml|asp|aspx|jsp|htaccess)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
HTACCESS;
            @File::put($htaccessPath, $htaccessContent);
        }

        return $path;
    }

    /**
     * Validate raw image bytes against polyglot webshells & verify real image MIME/header
     * Returns verified extension ('jpg', 'png', or 'webp') or throws RuntimeException.
     */
    public function validateAndDetectSafeImageBytes(string $rawBytes): string
    {
        if ($rawBytes === '' || strlen($rawBytes) < 12) {
            throw new \RuntimeException('File gambar kosong atau rusak.');
        }

        // Block polyglot PHP/Script payloads embedded in EXIF or binary body
        $lowerSample = strtolower($rawBytes);
        foreach (['<?php', '<?=', '<script', 'phar://', '__halt_compiler'] as $forbidden) {
            if (str_contains($lowerSample, $forbidden)) {
                throw new \RuntimeException('Keamanan: File gambar ditolak karena terdeteksi mengandung kode/script berbahaya.');
            }
        }

        if (function_exists('getimagesizefromstring')) {
            $info = @getimagesizefromstring($rawBytes);
            if ($info === false || empty($info[0]) || empty($info[1]) || empty($info[2])) {
                throw new \RuntimeException('Keamanan: File yang diunggah bukan file gambar yang valid.');
            }

            $imageType = (int) $info[2];
            $allowedTypes = [
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
            ];

            if (!isset($allowedTypes[$imageType])) {
                throw new \RuntimeException('Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.');
            }

            return $allowedTypes[$imageType];
        }

        return 'jpg';
    }

    /**
     * Ensure build directory & public preview assets are initialized from local repo or embedded templates
     */
    public function ensureInitialized(): void
    {
        $repoPath = $this->getLocalRepoPath();
        $buildPath = $this->getBuildPath();
        $previewPath = $this->getPublicPreviewAssetPath();

        if (File::isDirectory($repoPath)) {
            $staticFiles = ['index.html', 'pricelist.html', 'galeri.html', 'booking.html', 'script.js', '.htaccess'];
            foreach ($staticFiles as $file) {
                $src = $repoPath . DIRECTORY_SEPARATOR . $file;
                $dst = $buildPath . DIRECTORY_SEPARATOR . $file;
                if (File::exists($src) && !File::exists($dst)) {
                    File::copy($src, $dst);
                }
            }

            $repoAssetDir = $repoPath . DIRECTORY_SEPARATOR . 'asset';
            if (File::isDirectory($repoAssetDir)) {
                foreach (File::files($repoAssetDir) as $fileObj) {
                    $filename = $fileObj->getFilename();
                    $buildAsset = $buildPath . DIRECTORY_SEPARATOR . 'asset' . DIRECTORY_SEPARATOR . $filename;
                    $previewAsset = $previewPath . DIRECTORY_SEPARATOR . $filename;
                    if (!File::exists($buildAsset)) {
                        File::copy($fileObj->getPathname(), $buildAsset);
                    }
                    if (!File::exists($previewAsset)) {
                        File::copy($fileObj->getPathname(), $previewAsset);
                    }
                }
            }
        }

        // Fallback templates for Production PC without local landing-page-dthree repo
        $buildScript = $buildPath . DIRECTORY_SEPARATOR . 'script.js';
        if (!File::exists($buildScript)) {
            File::put($buildScript, $this->getDefaultScriptJsTemplate());
        }

        $buildIndex = $buildPath . DIRECTORY_SEPARATOR . 'index.html';
        if (!File::exists($buildIndex)) {
            File::put($buildIndex, $this->getDefaultIndexHtmlTemplate());
        }
    }

    /**
     * Default script.js template for standalone Production PC without local repo
     */
    protected function getDefaultScriptJsTemplate(): string
    {
        return <<<'JS'
const btn = document.getElementById('menu-btn');
const menu = document.getElementById('mobile-menu');
const icon = document.getElementById('menu-icon');
const overlay = document.getElementById('menu-overlay');

function toggleMenu() {
    const isOpen = menu.classList.contains('opacity-100');
    if (isOpen) {
        menu.classList.replace('opacity-100', 'opacity-0');
        menu.classList.replace('translate-y-0', '-translate-y-4');
        menu.classList.replace('pointer-events-auto', 'pointer-events-none');
        overlay.classList.replace('opacity-100', 'opacity-0');
        setTimeout(() => overlay.classList.add('hidden'), 300);
        icon.classList.replace('fa-xmark', 'fa-bars');
        document.body.style.overflow = 'auto';
    } else {
        menu.classList.replace('opacity-0', 'opacity-100');
        menu.classList.replace('-translate-y-4', 'translate-y-0');
        menu.classList.replace('pointer-events-none', 'pointer-events-auto');
        overlay.classList.remove('hidden');
        setTimeout(() => overlay.classList.replace('opacity-0', 'opacity-100'), 10);
        icon.classList.replace('fa-bars', 'fa-xmark');
        document.body.style.overflow = 'hidden';
    }
}

if (btn) btn.addEventListener('click', toggleMenu);
if (overlay) overlay.addEventListener('click', toggleMenu);
document.querySelectorAll('#mobile-menu a').forEach(link => {
    link.addEventListener('click', () => {
        if (menu && menu.classList.contains('opacity-100')) toggleMenu();
    });
});

// MASUKIN GALER I DISINI. NANTI AUTOFILL JUGA
const images = [
    "asset/Galeri1.jpg",
    "asset/Galeri2.jpg",
    "asset/Galeri3.jpg",
    "asset/Galeri4.jpg",
    "asset/Galeri5.jpg",
    "asset/Galeri7.jpg",
    "asset/Galeri6.jpg",
];
// end

// MASUKIN DATA PRICING DISINI. SESUAIKAN DENGAN YANG DIINGINKAN
        const pricingData = {};
// end

const pricingContainer = document.getElementById('pricing-container');
const comparisonBody = document.getElementById('comparison-body');

function switchCategory(cat) {
    if (!pricingContainer) return;
    document.querySelectorAll('[id^="cat-"]').forEach(el => el.classList.remove('active-card'));
    const activeEl = document.getElementById(`cat-${cat}`);
    if (activeEl) activeEl.classList.add('active-card');
    const data = pricingData[cat];
    if (!data) return;

    pricingContainer.innerHTML = data.packages.map(pkg => `
        <div class="bg-white p-8 rounded-[2.5rem] border border-[#EADDCA] shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col">
            <h5 class="text-sm font-bold text-[#826A56] uppercase tracking-widest mb-2">${pkg.name}</h5>
            <div class="text-3xl font-extrabold text-[#634832] mb-6">${pkg.price}</div>
            <ul class="space-y-4 mb-8 text-sm flex-grow">
                <li class="flex items-center"><i class="fa-solid fa-check text-green-500 mr-2"></i> ${pkg.bg}</li>
                <li class="flex items-center"><i class="fa-solid fa-check text-green-500 mr-2"></i> ${pkg.pose}</li>
                ${cat === 'family' || cat === 'prewed' ? `<li class="flex items-center"><i class="fa-solid fa-check text-green-500 mr-2"></i> ${pkg.members}</li>` : ''}
                <li class="flex items-center"><i class="fa-solid fa-check text-green-500 mr-2"></i> ${pkg.costume}</li>
                <li class="flex items-center"><i class="fa-solid fa-check text-green-500 mr-2"></i> ${pkg.print}</li>
                <li class="flex items-center"><i class="fa-solid fa-check text-green-500 mr-2"></i> ${pkg.softfile}</li>
            </ul>
            <a href="booking"><button class="w-full bg-[#634832] text-white py-4 rounded-2xl font-bold hover:bg-[#4A3728] transition uppercase text-xs tracking-widest">
                Pilih Paket ${pkg.name}
            </button></a>
        </div>
    `).join('');

    const rows = data.features;
    const packages = data.packages;
    const theadRow = document.querySelector('table thead tr');
    if (theadRow) {
        theadRow.innerHTML = `<th class="p-6">Fitur Utama</th>${packages.map((pkg, idx) => `<th class="p-6 text-center">${pkg.name || 'Paket ' + (idx+1)}</th>`).join('')}`;
    }
    const keys = ['bg', 'pose', 'members', 'costume', 'print', 'softfile'];
    comparisonBody.innerHTML = rows.map((feature, i) => `
        <tr class="border-b border-[#F5EFE6]">
            <td class="p-6 font-bold text-[#634832]">${feature}</td>
            ${packages.map((pkg, j) => `<td class="p-6 text-center ${j === 1 ? 'bg-[#FDFBF7] font-semibold' : ''}">${pkg[keys[i]] ?? '-'}</td>`).join('')}
        </tr>
    `).join('');
}

if (pricingContainer) switchCategory('family');

const galleryWrapper = document.getElementById('gallery-wrapper');
function renderGallery() {
    if (!galleryWrapper) return;
    galleryWrapper.innerHTML = images.map((src, index) => `
        <div class="masonry-item group cursor-pointer" onclick="openLightbox(${index})">
            <img src="${src}" class="w-full rounded-[2.5rem] shadow-sm hover:shadow-xl transition-all duration-300 border-4 border-white group-hover:scale-[1.02]" loading="lazy">
        </div>
    `).join('');
}
renderGallery();
let currentIndex = 0;
const lightbox = document.getElementById('lightbox');
const lightboxImg = document.getElementById('lightbox-img');
function openLightbox(index) {
    if (!lightbox) return;
    currentIndex = index;
    updateLightboxContent();
    lightbox.classList.remove('pointer-events-none');
    lightbox.classList.add('opacity-100');
    document.body.style.overflow = 'hidden';
}
function closeLightbox() {
    if (!lightbox) return;
    lightbox.classList.add('pointer-events-none');
    lightbox.classList.remove('opacity-100');
    document.body.style.overflow = 'auto';
    if (lightboxImg) lightboxImg.classList.remove('zoom-active');
}
function updateLightboxContent() {
    if (!lightboxImg) return;
    lightboxImg.style.opacity = '0';
    setTimeout(() => {
        lightboxImg.src = images[currentIndex];
        lightboxImg.style.opacity = '1';
        lightboxImg.classList.remove('zoom-active');
    }, 150);
}
        // Swipe & Keyboard Logic (Tetap sama seperti sebelumnya...)
        let touchstartX = 0;
        let touchendX = 0;
        if (lightbox) {
            lightbox.addEventListener('touchstart', e => { touchstartX = e.changedTouches[0].screenX; }, false);
            lightbox.addEventListener('touchend', e => { touchendX = e.changedTouches[0].screenX; handleGesture(); }, false);
        }
        function handleGesture() {
            if (lightboxImg && lightboxImg.classList.contains('zoom-active')) return;
            if (touchendX < touchstartX - 50) nextImg();
            if (touchendX > touchstartX + 50) prevImg();
        }
        document.addEventListener('keydown', (e) => {
            if (!lightbox || !lightbox.classList.contains('opacity-100')) return;
            if (e.key === "ArrowRight") nextImg();
            if (e.key === "ArrowLeft") prevImg();
            if (e.key === "Escape") closeLightbox();
        });
JS;
    }

    /**
     * Default index.html template (100% full original Dthree Studio Landing Page) for standalone Production PC without local repo
     */
    protected function getDefaultIndexHtmlTemplate(): string
    {
        return <<<'HTML'
<!--
        _     _            _____     _          _ _    
  /\  /(_) __| |_   _ _ __/__   \___| | ___ __ (_) | __
 / /_/ / |/ _` | | | | '_ \ / /\/ _ \ |/ / '_ \| | |/ /
/ __  /| | (_| | |_| | |_) / / |  __/   <| | | | |   < 
\/ /_/ |_|\__,_|\__,_| .__/\/   \___|_|\_\_| |_|_|_|\_\
                     |_|                               

                Dibuat oleh TeknikBaik
-->

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dthree Studio | Studio Foto Palangka Raya</title>
    <meta name="description" content="Jasa foto wisuda, wedding, dan studio profesional di Palangka Raya. Abadikan momenmu bersama DThree Studio.">

    <meta property="og:url" content="https://dthreestudio.net/">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Dthree Studio | Studio Foto Palangka Raya">
    <meta property="og:description" content="Jasa foto wisuda, wedding, dan studio profesional di Palangka Raya. Abadikan momenmu bersama DThree Studio.">
    <meta property="og:image" content="https://dthreestudio.net/asset/banner.png">

    <meta name="twitter:card" content="summary_large_image">
    <meta property="twitter:domain" content="dthreestudio.net">
    <meta property="twitter:url" content="https://dthreestudio.net/">
    <meta name="twitter:title" content="Dthree Studio | Studio Foto Palangka Raya">
    <meta name="twitter:description" content="Jasa foto wisuda, wedding, dan studio profesional di Palangka Raya. Abadikan momenmu bersama DThree Studio.">
    <meta name="twitter:image" content="https://dthreestudio.net/asset/banner.png">

    <meta name="theme-color" content="#313338">
    <link rel="stylesheet" href="styleG.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel=stylesheet href="style.css">
    <link rel="shortcut icon" href="asset/icont.jpg" type="image/x-icon">
</head>
<body class="bg-[#FDFBF7] text-[#4A3728]">
    <div id="menu-overlay" class="fixed inset-0 bg-black/20 backdrop-blur-sm z-40 hidden transition-opacity duration-300 opacity-0"></div>
    <header class="fixed w-full z-50 bg-[#FDFBF7]/90 backdrop-blur-md shadow-sm border-b border-[#EADDCA]">
        <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="/" class="text-2xl font-extrabold tracking-tighter text-[#634832]">DTHREE STUDIO</a>
            
            <div class="hidden md:flex space-x-8 font-semibold text-[#826A56]">
                <a href="pricelist" class="hover:text-[#634832] transition">Price List</a>
                <a href="galeri" class="hover:text-[#634832] transition">Gallery</a>
                <a href="#contact" class="hover:text-[#634832] transition">Kontak</a>
            </div>

            <button id="menu-btn" class="md:hidden text-[#634832] text-2xl focus:outline-none transition-transform duration-300">
                <i id="menu-icon" class="fa-solid fa-bars"></i>
            </button>
        </nav>

        <div id="mobile-menu" class="absolute top-full left-0 w-full bg-[#FDFBF7] border-t border-[#EADDCA] px-6 py-6 space-y-4 shadow-xl opacity-0 -translate-y-4 pointer-events-none transition-all duration-300 ease-in-out">
            <a href="pricelist" class="block font-semibold text-[#826A56] hover:text-[#634832] text-lg">Price List</a>
            <a href="galeri" class="block font-semibold text-[#826A56] hover:text-[#634832] text-lg">Gallery</a>
            <a href="#contact" class="block font-semibold text-[#826A56] hover:text-[#634832] text-lg">Kontak</a>
            <hr class="border-[#EADDCA]">
            <div class="flex space-x-4 pt-2">
                <a href="https://instagram.com/dthree_studio" class="text-[#826A56]"><i class="fa-brands fa-instagram text-xl"></i></a>
                <a href="https://wa.me/6281322699098" class="text-[#826A56]"><i class="fa-brands fa-whatsapp text-xl"></i></a>
            </div>
        </div>
    </header>

    <section class="relative h-screen flex items-center justify-center text-center text-white">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1520390138845-fd2d229dd553?auto=format&fit=crop&q=80&w=2000" alt="Landscape" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-[#4A3728]/60"></div>
        </div>
        
        <div class="relative z-10 px-4">
            <h2 class="text-4xl md:text-7xl font-extrabold mb-4 uppercase tracking-tight">Studio Foto Terbesar <br>di Palangka Raya</h2>
            <p class="text-lg md:text-xl mb-8 max-w-2xl mx-auto text-[#FDFBF7]/90">
                Abadikan momen berhargamu dengan sentuhan profesional dalam nuansa studio yang hangat dan estetik.
            </p>
            <div class="flex flex-col md:flex-row gap-4 justify-center">
                <a href="#gallery" class="bg-[#826A56] hover:bg-[#634832] px-10 py-4 rounded-full font-bold transition shadow-lg">Lihat Galeri</a>
                <a href="pricelist" class="bg-[#FDFBF7] text-[#634832] hover:bg-[#EADDCA] px-10 py-4 rounded-full font-bold transition shadow-lg">Lihat Paket</a>
            </div>
        </div>
    </section>

    <section id="gallery" class="py-24 container mx-auto px-6">
        <div class="text-center mb-16">
            <h3 class="text-3xl font-bold text-[#634832]">Top 3 Galeri Studio</h3>
            <div class="w-24 h-1 bg-[#C19A6B] mx-auto mt-4"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
            <div class="group overflow-hidden rounded-2xl shadow-xl border-4 border-[#FDFBF7]">
                <img src="asset/Galeri1.jpg" class="w-full h-96 object-cover group-hover:scale-110 transition duration-700">
                <div class="p-6 bg-white text-center">
                    <p class="font-bold text-[#634832]">Foto Wisuda</p>
                </div>
            </div>
            <div class="group overflow-hidden rounded-2xl shadow-xl border-4 border-[#FDFBF7]">
                <img src="asset/Galeri4.jpg" class="w-full h-96 object-cover group-hover:scale-110 transition duration-700">
                <div class="p-6 bg-white text-center">
                    <p class="font-bold text-[#634832]">Foto Pre-Wedding</p>
                </div>
            </div>
            <div class="group overflow-hidden rounded-2xl shadow-xl border-4 border-[#FDFBF7]">
                <img src="asset/Galeri5.jpg" class="w-full h-96 object-cover group-hover:scale-110 transition duration-700">
                <div class="p-6 bg-white text-center">
                    <p class="font-bold text-[#634832]">Foto Keluarga</p>
                </div>
            </div>
        </div>
        <div class="text-center">
            <a href="galeri">
            <button class="bg-transparent border-2 border-[#826A56] text-[#826A56] px-12 py-3 rounded-full font-bold hover:bg-[#826A56] hover:text-white transition">Lihat Semua Galeri</button>
            </a>
        </div>
    </section>

    <section class="bg-[#F5EFE6] py-24">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16">
                <h3 class="text-5xl font-extrabold text-[#634832] mb-2">Overall ⭐4.8</h3>
                <p class="text-[#826A56] font-medium italic">Cerita dari pelanggan setia Dthree Studio</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-5 gap-6">
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-[#C19A6B]">
                    <img src="asset/default.png" class="w-16 h-16 rounded-full mx-auto mb-4 border-2 border-[#EADDCA]">
                    <h4 class="font-bold text-center text-[#634832] text-sm">Kingdom Alams</h4>
                    <p class="text-xs text-[#826A56] text-center italic mt-2">"Rekomended Studio Foto, Petugasnya ramah, harga bersahabat, dan hasil nya memuaskan."</p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-[#C19A6B]">
                    <img src="asset/default.png" class="w-16 h-16 rounded-full mx-auto mb-4 border-2 border-[#EADDCA]">
                    <h4 class="font-bold text-center text-[#634832] text-sm">Pasha Ramadhan</h4>
                    <p class="text-xs text-[#826A56] text-center italic mt-2">"Pelayanan terbaik ramah dan tercepat di seluruh palangkaraya mau pun di luar kota"</p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-[#C19A6B]">
                    <img src="asset/default.png" class="w-16 h-16 rounded-full mx-auto mb-4 border-2 border-[#EADDCA]">
                    <h4 class="font-bold text-center text-[#634832] text-sm">Bobby Rahmansyah</h4>
                    <p class="text-xs text-[#826A56] text-center italic mt-2">"Pelayanannya bagus, hasil bagus dan cepat "</p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-[#C19A6B]">
                    <img src="asset/default.png" class="w-16 h-16 rounded-full mx-auto mb-4 border-2 border-[#EADDCA]">
                    <h4 class="font-bold text-center text-[#634832] text-sm">Yulika Kristiana</h4>
                    <p class="text-xs text-[#826A56] text-center italic mt-2">"Good banget, nikahan sama prewedding disini jadi aman"</p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-b-4 border-[#C19A6B]">
                    <img src="asset/default.png" class="w-16 h-16 rounded-full mx-auto mb-4 border-2 border-[#EADDCA]">
                    <h4 class="font-bold text-center text-[#634832] text-sm">Yusmice Hatniaty</h4>
                    <p class="text-xs text-[#826A56] text-center italic mt-2">"Pelayanan cepat, harga murah, ramah lagi"</p>
                </div>
            </div>
        </div>
    </section>

    <section id="price" class="py-24 text-center bg-white">
        <h3 class="text-3xl font-bold text-[#634832] mb-8 uppercase tracking-widest">Abadikan Momen Anda</h3>
        <div class="flex flex-wrap justify-center gap-6">
            <a href="pricelist"><button class="bg-[#F5EFE6] text-[#634832] px-12 py-5 rounded-full font-extrabold hover:bg-[#EADDCA] transition shadow-md">LIHAT HARGA</button></a>
            <a href="booking"><button class="bg-[#634832] text-white px-12 py-5 rounded-full font-extrabold hover:bg-[#4A3728] shadow-xl shadow-stone-200 transition tracking-wider">BOOKING SEKARANG</button></a>
        </div>
    </section>

    <section id="contact" class="py-24 bg-[#FDFBF7]">
    <div class="container mx-auto px-6 grid grid-cols-1 md:grid-cols-2 gap-16 items-center">
        
        <div>
            <h3 class="text-4xl font-extrabold text-[#634832] mb-8">Hubungi Kami</h3>
            <div class="space-y-6">
                <a href="https://wa.me/6281322699098" class="flex items-center space-x-6 bg-[#25D366] text-white p-5 rounded-2xl hover:scale-105 transition transform">
                    <i class="fa-brands fa-whatsapp text-3xl"></i>
                    <span class="font-bold text-xl">WhatsApp CS 1</span>
                </a>
                <a href="https://wa.me/6282352059520" class="flex items-center space-x-6 bg-[#25D366] text-white p-5 rounded-2xl hover:scale-105 transition transform">
                    <i class="fa-brands fa-whatsapp text-3xl"></i>
                    <span class="font-bold text-xl">WhatsApp CS 2</span>
                </a>
                <a href="https://instagram.com/dthree_studio" class="flex items-center space-x-6 bg-gradient-to-r from-[#833ab4] via-[#fd1d1d] to-[#fcb045] text-white p-5 rounded-2xl hover:scale-105 transition transform">
                    <i class="fa-brands fa-instagram text-3xl"></i>
                    <span class="font-bold text-xl">Instagram @dthree_studio</span>
                </a>
            </div>
        </div>

        <div>
            <div class="mb-6 text-center md:text-left">
                <h3 class="text-2xl font-extrabold text-[#634832] mb-1">Lokasi Studio Kami</h3>
                <p class="text-[#826A56] font-medium italic">Buka setiap hari dari jam 07.30 - 20.30</p>
            </div>
            <div class="h-80 rounded-3xl overflow-hidden shadow-2xl border-8 border-white">
                <iframe 
                    src="https://www.google.com/maps/embed/v1/place?key=AIzaSyB2NIWI3Tv9iDPrlnowr_0ZqZWoAQydKJU&q=DTHREE%20FOTO%20STUDIO%2C%20Jalan%20Rajawali%2C%20Palangka%2C%20Palangka%20Raya%20City%2C%20Central%20Kalimantan%2C%20Indonesia&maptype=roadmap" 
                    width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy">
                </iframe>
            </div>
            <div class="flex flex-col md:flex-row gap-4 m-4 justify-center">
            <a href="https://www.google.com/maps/place/DTHREE+FOTO+STUDIO/@-2.193813,113.8972622,14z/data=!4m6!3m5!1s0x2dfcb3dfa2ff51e5:0x1d5aa275e554c420!8m2!3d-2.1887494!4d113.8901679!16s%2Fg%2F11qqgb0fd6?entry=ttu&g_ep=EgoyMDI2MDIwNC4wIKXMDSoASAFQAw%3D%3D"><button class="bg-[#634832] text-white px-10 py-4 rounded-full font-extrabold hover:bg-[#4A3728] shadow-xl shadow-stone-200 transition tracking-wider w-full md:w-auto uppercase text-center">Buka di Google Maps</button></a>
            </div>
        </div>

    </div>
    </section>

    <footer class="py-12 border-t border-[#EADDCA] bg-white">
        <div class="container mx-auto px-6 flex flex-col md:flex-row justify-between items-center space-y-6 md:space-y-0 text-[#826A56]">
            <p class="font-bold tracking-widest text-sm uppercase">© 2026 Dthree Studio Palangka Raya</p>
            <div class="flex space-x-8">
                <a href="https://instagram.com/dthree_studio" class="hover:text-[#634832] text-2xl transition"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://wa.me/6281322699098" class="hover:text-[#25D366] text-2xl transition"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>
HTML;
    }

    /**
     * Get current Gallery images list (array of "asset/xxx.jpg")
     */
    public function getGalleryList(): array
    {
        $default = [
            'asset/Galeri1.jpg',
            'asset/Galeri2.jpg',
            'asset/Galeri3.jpg',
            'asset/Galeri4.jpg',
            'asset/Galeri5.jpg',
            'asset/Galeri7.jpg',
            'asset/Galeri6.jpg',
        ];

        $raw = Setting::getValue('landing_gallery_json');
        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && count($decoded) > 0) {
                return array_values($decoded);
            }
        }

        // Try reading from build script.js (downloaded from FTP) or local repo script.js if available
        $scriptCandidates = [
            $this->getBuildPath() . DIRECTORY_SEPARATOR . 'script.js',
            $this->getLocalRepoPath() . DIRECTORY_SEPARATOR . 'script.js',
        ];
        foreach ($scriptCandidates as $scriptCandidate) {
            if (File::exists($scriptCandidate)) {
                $parsed = $this->parseImagesFromScriptContent((string) File::get($scriptCandidate));
                if (!empty($parsed)) {
                    return $parsed;
                }
            }
        }

        return $default;
    }

    /**
     * Extract clean "asset/xxx.jpg" paths from script.js content
     */
    public function parseImagesFromScriptContent(string $content): array
    {
        if (preg_match('/const\s+images\s*=\s*\[(.*?)\];/s', $content, $matches)) {
            preg_match_all('/["\']([^"\']+)["\']/', $matches[1], $imgMatches);
            if (!empty($imgMatches[1])) {
                return array_values(array_map(fn ($p) => preg_replace('/\?.*$/', '', trim(str_replace('\\', '/', $p))), $imgMatches[1]));
            }
        }
        return [];
    }

    /**
     * Extract Top 3 Gallery items (image & title) from index.html content
     */
    public function parseTop3FromIndexContent(string $htmlContent): array
    {
        if (preg_match('/<section\s+id="gallery"[^>]*>(.*?)<\/section>/is', $htmlContent, $secMatch)) {
            $sectionHtml = $secMatch[1];
            if (preg_match_all('/<img\s+[^>]*src=["\']([^"\']+)["\'][^>]*>.*?<p\s+[^>]*>(.*?)<\/p>/is', $sectionHtml, $cardMatches, PREG_SET_ORDER)) {
                $top3 = [];
                foreach (array_slice($cardMatches, 0, 3) as $match) {
                    $cleanImg = preg_replace('/\?.*$/', '', trim(str_replace('\\', '/', html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'))));
                    $cleanTitle = trim(strip_tags(html_entity_decode($match[2], ENT_QUOTES, 'UTF-8')));
                    if ($cleanImg !== '') {
                        $top3[] = [
                            'image' => $cleanImg,
                            'title' => $cleanTitle !== '' ? $cleanTitle : 'Galeri Studio',
                        ];
                    }
                }
                if (count($top3) === 3) {
                    return $top3;
                }
            }
        }
        return [];
    }

    /**
     * Get Top 3 Gallery cards for index.html
     */
    public function getTop3Gallery(): array
    {
        $default = [
            ['image' => 'asset/Galeri1.jpg', 'title' => 'Foto Wisuda'],
            ['image' => 'asset/Galeri4.jpg', 'title' => 'Foto Pre-Wedding'],
            ['image' => 'asset/Galeri5.jpg', 'title' => 'Foto Keluarga'],
        ];

        $raw = Setting::getValue('landing_top3_json');
        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && count($decoded) === 3) {
                return array_values($decoded);
            }
        }

        $indexCandidates = [
            $this->getBuildPath() . DIRECTORY_SEPARATOR . 'index.html',
            $this->getLocalRepoPath() . DIRECTORY_SEPARATOR . 'index.html',
        ];
        foreach ($indexCandidates as $indexCandidate) {
            if (File::exists($indexCandidate)) {
                $parsed = $this->parseTop3FromIndexContent((string) File::get($indexCandidate));
                if (count($parsed) === 3) {
                    return $parsed;
                }
            }
        }

        return $default;
    }

    /**
     * Build pricingData structure from BookingPackage database records
     */
    public function buildPricingDataArray(): array
    {
        $packages = BookingPackage::getAllActive();

        $categoryFeaturesMap = [
            'family' => ['Tema Background', 'Jumlah Pose', 'Maks. Anggota', 'Jumlah Kostum', 'Cetak Foto', 'Akses Softfile'],
            'prewed' => ['Tema Background', 'Sesi Gaya', 'Kapasitas', 'Kostum & MUA', 'Hasil Cetak', 'Akses Softfile'],
            'outdoor' => ['Jumlah Fotografer', 'Sesi Gaya', 'Kapasitas', 'Tambahan Fitur', 'File Editing', 'Akses Softfile'],
            'event' => ['Jumlah Hari Acara', 'Gaya & Jumlah Foto', 'Durasi per 1 Hari', 'Output Foto', 'Tambahan', 'Akses Softfile'],
        ];

        $pricingData = [
            'family' => ['packages' => [], 'features' => $categoryFeaturesMap['family']],
            'prewed' => ['packages' => [], 'features' => $categoryFeaturesMap['prewed']],
            'outdoor' => ['packages' => [], 'features' => $categoryFeaturesMap['outdoor']],
            'event' => ['packages' => [], 'features' => $categoryFeaturesMap['event']],
        ];

        $categoryToLandingKey = [
            'family_graduation' => 'family',
            'prewedding_indoor' => 'prewed',
            'studio_outdoor' => 'outdoor',
            'sewa_event' => 'event',
        ];

        foreach ($packages as $pkg) {
            $landingKey = $pkg->landing_key ?: ($categoryToLandingKey[$pkg->category_key] ?? null);
            if (!$landingKey || !isset($pricingData[$landingKey])) {
                continue;
            }

            $features = $pkg->features;
            $membersText = $features['members'] ?? ($pkg->max_people ? "Maks. {$pkg->max_people} Orang" : 'Unlimited member');
            if ($pkg->category_key === 'family_graduation' && $pkg->max_people) {
                $membersText = "Maks. {$pkg->max_people} Orang";
            }

            $pricingData[$landingKey]['packages'][] = [
                'name' => $pkg->landing_name ?: $pkg->name,
                'price' => 'Rp ' . number_format((float) $pkg->price, 0, ',', '.'),
                'bg' => $features['bg'] ?? '-',
                'pose' => $features['pose'] ?? '-',
                'members' => $membersText,
                'costume' => $features['costume'] ?? '-',
                'print' => $features['print'] ?? '-',
                'softfile' => $features['softfile'] ?? 'G-Drive Link',
            ];
        }

        return $pricingData;
    }

    /**
     * Format the images and pricingData JS blocks and inject into script.js
     */
    public function generateUpdatedScriptJs(string $originalContent): string
    {
        $gallery = $this->getGalleryList();
        $pricingData = $this->buildPricingDataArray();

        // Build images block with cache-busting version query string for Cloudflare & Browser Disk Cache
        $ver = time();
        $imagesLines = ["// MASUKIN GALER I DISINI. NANTI AUTOFILL JUGA", "const images = ["];
        foreach ($gallery as $imgPath) {
            $cleanPath = preg_replace('/\?.*$/', '', str_replace('\\', '/', trim($imgPath)));
            $safeBase = basename($cleanPath);
            $safeRelPath = 'asset/' . preg_replace('/[^A-Za-z0-9._-]/', '', $safeBase);
            $encodedImg = json_encode($safeRelPath . '?v=' . $ver, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            $imagesLines[] = '    ' . $encodedImg . ',';
        }
        $imagesLines[] = "];";
        $imagesLines[] = "// end";
        $newImagesBlock = implode("\n", $imagesLines);

        // Build pricingData block (using json_encode with JSON_HEX_TAG to prevent JS string breakout / XSS)
        $pricingLines = [
            "// MASUKIN DATA PRICING DISINI. SESUAIKAN DENGAN YANG DIINGINKAN",
            "        const pricingData = {"
        ];

        $catKeys = array_keys($pricingData);
        foreach ($catKeys as $idx => $catKey) {
            $catData = $pricingData[$catKey];
            $pricingLines[] = "            {$catKey}: {";
            $pricingLines[] = "                packages: [";
            foreach ($catData['packages'] as $pIdx => $pkg) {
                $comma = ($pIdx < count($catData['packages']) - 1) ? ',' : '';
                $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;
                $name = json_encode((string) $pkg['name'], $flags);
                $price = json_encode((string) $pkg['price'], $flags);
                $bg = json_encode((string) $pkg['bg'], $flags);
                $pose = json_encode((string) $pkg['pose'], $flags);
                $members = json_encode((string) $pkg['members'], $flags);
                $costume = json_encode((string) $pkg['costume'], $flags);
                $print = json_encode((string) $pkg['print'], $flags);
                $softfile = json_encode((string) $pkg['softfile'], $flags);
                $pricingLines[] = "                    { name: {$name}, price: {$price}, bg: {$bg}, pose: {$pose}, members: {$members}, costume: {$costume}, print: {$print}, softfile: {$softfile} }{$comma}";
            }
            $pricingLines[] = "                ],";
            $featuresJson = json_encode($catData['features'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            $pricingLines[] = "                features: {$featuresJson}";
            $catComma = ($idx < count($catKeys) - 1) ? ',' : '';
            $pricingLines[] = "            }{$catComma}";
        }

        $pricingLines[] = "        };";
        $pricingLines[] = "// end";
        $newPricingBlock = implode("\n", $pricingLines);

        // Replace in original script.js
        $updated = preg_replace(
            '/\/\/\s*MASUKIN GALER\s*I DISINI.*?\/\/\s*end/s',
            $newImagesBlock,
            $originalContent
        );

        $updated = preg_replace(
            '/\/\/\s*MASUKIN DATA PRICING DISINI.*?\/\/\s*end/s',
            $newPricingBlock,
            $updated
        );

        return $updated;
    }

    /**
     * Format Top 3 Galeri Studio in index.html with cache-busting query string for Cloudflare & Browser Disk Cache
     */
    public function generateUpdatedIndexHtml(string $originalHtml): string
    {
        $top3 = $this->getTop3Gallery();
        if (count($top3) < 3) {
            return $originalHtml;
        }

        $ver = time();
        $cardsHtml = "        <div class=\"grid grid-cols-1 md:grid-cols-3 gap-8 mb-12\">\n";
        foreach ($top3 as $item) {
            $cleanImg = preg_replace('/\?.*$/', '', str_replace('\\', '/', trim($item['image'])));
            $img = htmlspecialchars($cleanImg . '?v=' . $ver, ENT_QUOTES, 'UTF-8');
            $title = htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8');
            $cardsHtml .= "            <div class=\"group overflow-hidden rounded-2xl shadow-xl border-4 border-[#FDFBF7]\">\n";
            $cardsHtml .= "                <img src=\"{$img}\" class=\"w-full h-96 object-cover group-hover:scale-110 transition duration-700\">\n";
            $cardsHtml .= "                <div class=\"p-6 bg-white text-center\">\n";
            $cardsHtml .= "                    <p class=\"font-bold text-[#634832]\">{$title}</p>\n";
            $cardsHtml .= "                </div>\n";
            $cardsHtml .= "            </div>\n";
        }
        $cardsHtml .= "        </div>";

        $pattern = '/(<section\s+id="gallery"[^>]*>.*?<div\s+class="text-center\s+mb-16">.*?<\/div>\s*)<div\s+class="grid\s+grid-cols-1\s+md:grid-cols-3\s+gap-8\s+mb-12">.*?<\/div>(\s*<div\s+class="text-center">)/s';

        $updatedHtml = $originalHtml;
        if (preg_match($pattern, $updatedHtml)) {
            $updatedHtml = preg_replace($pattern, '$1' . $cardsHtml . '$2', $updatedHtml, 1);
        }

        // Also cache-bust script.js reference in index.html
        $updatedHtml = preg_replace('/<script\s+src="script\.js(\?[^"]*)?"\s*><\/script>/i', '<script src="script.js?v=' . $ver . '"></script>', $updatedHtml);

        return $updatedHtml;
    }

    /**
     * Synchronize static files locally and optionally dispatch non-blocking FTP sync.
     */
    public function syncStaticFiles(bool $dispatchRemoteFtp = true, array $extraAssetsToUpload = []): array
    {
        $this->ensureInitialized();

        $repoPath = $this->getLocalRepoPath();
        $buildPath = $this->getBuildPath();

        // 1. Update script.js
        $scriptSourcePath = File::exists($repoPath . DIRECTORY_SEPARATOR . 'script.js')
            ? $repoPath . DIRECTORY_SEPARATOR . 'script.js'
            : $buildPath . DIRECTORY_SEPARATOR . 'script.js';

        $updatedFiles = [];

        if (File::exists($scriptSourcePath)) {
            $originalScript = File::get($scriptSourcePath);
            $newScript = $this->generateUpdatedScriptJs($originalScript);

            File::put($buildPath . DIRECTORY_SEPARATOR . 'script.js', $newScript);
            if (File::isDirectory($repoPath) && is_writable($repoPath)) {
                File::put($repoPath . DIRECTORY_SEPARATOR . 'script.js', $newScript);
            }
            $updatedFiles[] = 'script.js';
        }

        // 2. Update index.html
        $indexSourcePath = File::exists($repoPath . DIRECTORY_SEPARATOR . 'index.html')
            ? $repoPath . DIRECTORY_SEPARATOR . 'index.html'
            : $buildPath . DIRECTORY_SEPARATOR . 'index.html';

        if (File::exists($indexSourcePath)) {
            $originalIndex = File::get($indexSourcePath);
            $newIndex = $this->generateUpdatedIndexHtml($originalIndex);

            File::put($buildPath . DIRECTORY_SEPARATOR . 'index.html', $newIndex);
            if (File::isDirectory($repoPath) && is_writable($repoPath)) {
                File::put($repoPath . DIRECTORY_SEPARATOR . 'index.html', $newIndex);
            }
            $updatedFiles[] = 'index.html';
        }

        // 3. Also update script.js?v=... cache-buster in galeri.html, pricelist.html, booking.html if present
        $ver = time();
        foreach (['galeri.html', 'pricelist.html', 'booking.html'] as $htmlPage) {
            $pageSource = File::exists($repoPath . DIRECTORY_SEPARATOR . $htmlPage)
                ? $repoPath . DIRECTORY_SEPARATOR . $htmlPage
                : $buildPath . DIRECTORY_SEPARATOR . $htmlPage;
            if (File::exists($pageSource)) {
                $pageContent = File::get($pageSource);
                $updatedPage = preg_replace('/<script\s+src="script\.js(\?[^"]*)?"\s*><\/script>/i', '<script src="script.js?v=' . $ver . '"></script>', $pageContent);
                File::put($buildPath . DIRECTORY_SEPARATOR . $htmlPage, $updatedPage);
                if (File::isDirectory($repoPath) && is_writable($repoPath)) {
                    File::put($repoPath . DIRECTORY_SEPARATOR . $htmlPage, $updatedPage);
                }
                $updatedFiles[] = $htmlPage;
            }
        }

        foreach ($extraAssetsToUpload as $assetRel) {
            $updatedFiles[] = str_replace('\\', '/', $assetRel);
        }

        $localSynced = File::isDirectory($repoPath);
        $timestamp = now()->format('Y-m-d H:i:s');

        Setting::setValue('landing_last_synced_at', $timestamp);
        Setting::setValue(
            'landing_last_sync_message',
            $localSynced
                ? "File statis lokal berhasil diperbarui ({$repoPath}) pada {$timestamp}."
                : "Snapshot build statis berhasil diperbarui pada {$timestamp}."
        );
        Setting::setValue('landing_sync_status', 'success');

        // 3. If FTP is enabled, run asynchronously after HTTP response so POS never blocks
        $ftpEnabled = Setting::getValue('ftp_enabled', '0') === '1';
        $ftpHost = trim((string) Setting::getValue('ftp_host', ''));

        if ($dispatchRemoteFtp && $ftpEnabled && !empty($ftpHost)) {
            Setting::setValue('landing_sync_status', 'syncing');
            Setting::setValue('landing_last_sync_message', 'Sedang mensinkronkan secara asynchronous ke server FTP...');

            $filesToPush = array_unique($updatedFiles);
            app()->terminating(function () use ($filesToPush) {
                try {
                    $this->pushViaFtp($filesToPush);
                } catch (\Throwable $e) {
                    Log::error('Async Landing Page FTP Sync Error: ' . $e->getMessage());
                    Setting::setValue('landing_sync_status', 'error');
                    Setting::setValue('landing_last_sync_message', 'Lokal tersimpan, namun FTP gagal: ' . $e->getMessage());
                }
            });
        }

        return [
            'success' => true,
            'local_synced' => $localSynced,
            'updated_files' => $updatedFiles,
            'timestamp' => $timestamp,
        ];
    }

    /**
     * Upload a new gallery photo to local repo, build dir, and preview dir
     */
    public function uploadGalleryPhoto(UploadedFile $file, ?string $customName = null): string
    {
        $this->ensureInitialized();

        $rawBytes = (string) File::get($file->getRealPath());
        $verifiedExt = $this->validateAndDetectSafeImageBytes($rawBytes);

        if ($customName) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($customName, PATHINFO_FILENAME));
            $filename = ($safeName ?: 'Galeri_' . time()) . '.' . $verifiedExt;
        } else {
            // Find next GaleriN.jpg number
            $existing = $this->getGalleryList();
            $maxNum = 7;
            foreach ($existing as $item) {
                if (preg_match('/Galeri(\d+)\./i', $item, $m)) {
                    $num = (int) $m[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
            $nextNum = $maxNum + 1;
            $filename = "Galeri{$nextNum}.{$verifiedExt}";
        }

        $buildAssetDir = $this->getBuildPath() . DIRECTORY_SEPARATOR . 'asset';
        $previewAssetDir = $this->getPublicPreviewAssetPath();
        $repoAssetDir = $this->getLocalRepoPath() . DIRECTORY_SEPARATOR . 'asset';

        if (!File::isDirectory($buildAssetDir)) {
            File::makeDirectory($buildAssetDir, 0755, true, true);
        }
        if (!File::isDirectory($previewAssetDir)) {
            File::makeDirectory($previewAssetDir, 0755, true, true);
        }

        $buildTarget = $buildAssetDir . DIRECTORY_SEPARATOR . $filename;
        $file->move($buildAssetDir, $filename);

        // Copy to public preview dir
        if (File::exists($buildTarget)) {
            @copy($buildTarget, $previewAssetDir . DIRECTORY_SEPARATOR . $filename);
        }

        // Copy to local landing page repo if exists
        if (File::isDirectory($repoAssetDir) && is_writable($repoAssetDir)) {
            @copy($buildTarget, $repoAssetDir . DIRECTORY_SEPARATOR . $filename);
        }

        return 'asset/' . $filename;
    }

    /**
     * Push static files to remote Apache server via FTP / FTPS / SFTP
     */
    public function pushViaFtp(array $relativeFiles = []): array
    {
        $protocol = strtolower(trim((string) Setting::getValue('ftp_protocol', '')));
        if (!in_array($protocol, ['ftp', 'ftps', 'sftp'], true)) {
            $protocol = Setting::getValue('ftp_ssl', '0') === '1' ? 'ftps' : 'ftp';
        }

        $host = trim((string) Setting::getValue('ftp_host', ''));
        $defaultPort = $protocol === 'sftp' ? 22 : 21;
        $port = (int) Setting::getValue('ftp_port', $defaultPort) ?: $defaultPort;
        $username = trim((string) Setting::getValue('ftp_username', ''));
        $password = (string) Setting::getValue('ftp_password', '');
        $remoteRoot = '/' . trim(str_replace('\\', '/', (string) Setting::getValue('ftp_root', '/public_html')), '/');
        $usePassive = Setting::getValue('ftp_passive', '1') === '1';

        if (empty($host) || empty($username)) {
            throw new \RuntimeException('Konfigurasi Host atau Username belum diisi.');
        }

        $buildPath = $this->getBuildPath();
        $repoPath = $this->getLocalRepoPath();
        $sourceBase = File::isDirectory($repoPath) ? $repoPath : $buildPath;

        if (empty($relativeFiles)) {
            $relativeFiles = ['index.html', 'pricelist.html', 'galeri.html', 'booking.html', 'script.js'];
            foreach ($this->getGalleryList() as $img) {
                $relativeFiles[] = $img;
            }
        }

        $filesToUpload = [];
        foreach (array_unique($relativeFiles) as $relFile) {
            $relFileClean = ltrim(str_replace('\\', '/', $relFile), '/');
            $localFile = $sourceBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFileClean);
            if (!File::exists($localFile) || filesize($localFile) === 0) {
                $localFile = $buildPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFileClean);
            }
            // Never upload non-existent or 0-byte local files
            if (File::exists($localFile) && filesize($localFile) > 0) {
                $filesToUpload[$relFileClean] = $localFile;
            }
        }

        $protoUpper = strtoupper($protocol);

        // Handle SFTP protocol
        if ($protocol === 'sftp') {
            $uploadedCount = $this->pushViaSftp($host, $port, $username, $password, $remoteRoot, $filesToUpload);
            $now = now()->format('Y-m-d H:i:s');
            Setting::setValue('landing_sync_status', 'success');
            Setting::setValue('landing_last_synced_at', $now);
            Setting::setValue('landing_last_sync_message', "Berhasil sinkronisasi {$uploadedCount} file ke SFTP ({$host}:{$port}) pada {$now}.");

            return [
                'success' => true,
                'uploaded_count' => $uploadedCount,
                'message' => "Berhasil mengunggah {$uploadedCount} file ke server SFTP {$host}:{$port}.",
            ];
        }

        // Primary FTP / FTPS Engine: cURL with Explicit TLS negotiation & EPSV/PASV IP skip (100% compatible with cPanel Pure-FTPd / ProFTPD behind NAT)
        if (function_exists('curl_init')) {
            $uploadedCount = $this->pushViaCurlFtp($protocol, $host, $port, $username, $password, $remoteRoot, $usePassive, $filesToUpload);
            $now = now()->format('Y-m-d H:i:s');
            Setting::setValue('landing_sync_status', 'success');
            Setting::setValue('landing_last_synced_at', $now);
            Setting::setValue('landing_last_sync_message', "Berhasil sinkronisasi {$uploadedCount} file ke {$protoUpper} ({$host}:{$port}) pada {$now}.");

            return [
                'success' => true,
                'uploaded_count' => $uploadedCount,
                'message' => "Berhasil mengunggah {$uploadedCount} file ke server {$protoUpper} {$host}:{$port}.",
            ];
        }

        // Fallback if ext-curl is not installed
        if (!function_exists('ftp_connect')) {
            throw new \RuntimeException('Ekstensi PHP cURL atau FTP belum aktif di server ini.');
        }

        $conn = ($protocol === 'ftps' && function_exists('ftp_ssl_connect'))
            ? @ftp_ssl_connect($host, $port, 15)
            : @ftp_connect($host, $port, 15);

        if (!$conn) {
            throw new \RuntimeException("Tidak dapat terhubung ke server {$protoUpper} {$host}:{$port}.");
        }

        try {
            if (!@ftp_login($conn, $username, $password)) {
                throw new \RuntimeException("Autentikasi {$protoUpper} gagal (periksa username/password).");
            }

            if ($usePassive) {
                if (defined('FTP_USEPASVADDRESS')) {
                    @ftp_set_option($conn, FTP_USEPASVADDRESS, false);
                }
                @ftp_pasv($conn, true);
            }

            @ftp_mkdir($conn, $remoteRoot);
            @ftp_mkdir($conn, rtrim($remoteRoot, '/') . '/asset');

            $uploadedCount = 0;
            foreach ($filesToUpload as $relFileClean => $localFile) {
                $remoteFile = rtrim($remoteRoot, '/') . '/' . $relFileClean;
                if (@ftp_put($conn, $remoteFile, $localFile, FTP_BINARY)) {
                    $uploadedCount++;
                }
            }

            $now = now()->format('Y-m-d H:i:s');
            Setting::setValue('landing_sync_status', 'success');
            Setting::setValue('landing_last_synced_at', $now);
            Setting::setValue('landing_last_sync_message', "Berhasil sinkronisasi {$uploadedCount} file ke {$protoUpper} ({$host}:{$port}) pada {$now}.");

            return [
                'success' => true,
                'uploaded_count' => $uploadedCount,
                'message' => "Berhasil mengunggah {$uploadedCount} file ke server {$protoUpper} {$host}:{$port}.",
            ];
        } finally {
            @ftp_close($conn);
        }
    }

    /**
     * Upload files over FTP / FTPS using cURL (handles cPanel Pure-FTPd TLS session reuse, NAT, and EPSV properly so files are never 0B)
     */
    protected function pushViaCurlFtp(
        string $protocol,
        string $host,
        int $port,
        string $username,
        string $password,
        string $remoteRoot,
        bool $usePassive,
        array $filesToUpload
    ): int {
        $uploadedCount = 0;
        $lastError = '';

        foreach ($filesToUpload as $relFileClean => $localFile) {
            $fileSize = @filesize($localFile);
            if (!$fileSize || $fileSize <= 0) {
                continue;
            }

            $remotePath = '/' . ltrim(rtrim($remoteRoot, '/') . '/' . ltrim($relFileClean, '/'), '/');
            $url = "ftp://{$host}:{$port}" . $remotePath;

            $fp = @fopen($localFile, 'rb');
            if (!$fp) {
                continue;
            }

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_USERPWD, "{$username}:{$password}");
            curl_setopt($ch, CURLOPT_UPLOAD, true);
            curl_setopt($ch, CURLOPT_INFILE, $fp);
            curl_setopt($ch, CURLOPT_INFILESIZE, $fileSize);
            curl_setopt($ch, CURLOPT_FTP_CREATE_MISSING_DIRS, true);
            curl_setopt($ch, CURLOPT_FTP_SKIP_PASV_IP, true);
            curl_setopt($ch, CURLOPT_FTP_USE_EPSV, true);

            // Use Explicit TLS (CURLUSESSL_ALL for FTPS, CURLUSESSL_TRY for FTP so cPanel Pure-FTPd TLS works seamlessly through NAT/ALG)
            if ($protocol === 'ftps') {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_ALL);
            } else {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_TRY);
            }
            curl_setopt($ch, CURLOPT_FTPSSLAUTH, CURLFTPAUTH_TLS);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            if (!$usePassive) {
                curl_setopt($ch, CURLOPT_FTPPORT, '-');
            }

            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);

            $result = @curl_exec($ch);
            $err = curl_error($ch);
            unset($ch);
            @fclose($fp);

            if ($result !== false) {
                $uploadedCount++;
            } else {
                $lastError = $err;
                Log::warning("cURL FTP upload failed for {$relFileClean}: {$err}");
            }
        }

        if ($uploadedCount === 0 && count($filesToUpload) > 0) {
            throw new \RuntimeException("Gagal mengunggah file ke {$host}:{$port} — {$lastError}");
        }

        return $uploadedCount;
    }

    /**
     * Push static files over SFTP using ext-ssh2 or cURL SFTP protocol
     */
    protected function pushViaSftp(string $host, int $port, string $username, string $password, string $remoteRoot, array $filesToUpload): int
    {
        $uploadedCount = 0;

        // 1. Try native ext-ssh2 if available
        if (function_exists('ssh2_connect') && function_exists('ssh2_sftp')) {
            $session = @ssh2_connect($host, $port);
            if (!$session) {
                throw new \RuntimeException("Tidak dapat terhubung ke server SFTP {$host}:{$port}.");
            }
            if (!@ssh2_auth_password($session, $username, $password)) {
                throw new \RuntimeException('Autentikasi SFTP gagal (periksa username/password).');
            }
            $sftp = @ssh2_sftp($session);
            if (!$sftp) {
                throw new \RuntimeException('Gagal menginisialisasi subsistem SFTP.');
            }

            @ssh2_sftp_mkdir($sftp, $remoteRoot, 0755, true);
            @ssh2_sftp_mkdir($sftp, rtrim($remoteRoot, '/') . '/asset', 0755, true);

            foreach ($filesToUpload as $relFileClean => $localFile) {
                $remoteFile = rtrim($remoteRoot, '/') . '/' . $relFileClean;
                $stream = @fopen("ssh2.sftp://" . intval($sftp) . $remoteFile, 'wb');
                if ($stream) {
                    $data = File::get($localFile);
                    if (@fwrite($stream, $data) !== false) {
                        $uploadedCount++;
                    }
                    @fclose($stream);
                }
            }

            return $uploadedCount;
        }

        // 2. Fallback to cURL with SFTP protocol support
        if (function_exists('curl_init')) {
            $curlVersion = curl_version();
            $protocols = $curlVersion['protocols'] ?? [];
            if (!in_array('sftp', $protocols, true)) {
                throw new \RuntimeException('Server PHP ini belum mengaktifkan ekstensi ssh2 (ext-ssh2) maupun protokol SFTP pada cURL.');
            }

            foreach ($filesToUpload as $relFileClean => $localFile) {
                $remoteFile = rtrim($remoteRoot, '/') . '/' . $relFileClean;
                $url = "sftp://{$host}:{$port}" . $remoteFile;
                $fp = @fopen($localFile, 'rb');
                if (!$fp) {
                    continue;
                }

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_USERPWD, "{$username}:{$password}");
                curl_setopt($ch, CURLOPT_UPLOAD, true);
                curl_setopt($ch, CURLOPT_INFILE, $fp);
                curl_setopt($ch, CURLOPT_INFILESIZE, filesize($localFile));
                curl_setopt($ch, CURLOPT_FTP_CREATE_MISSING_DIRS, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);

                $result = @curl_exec($ch);
                $err = curl_error($ch);
                unset($ch);
                @fclose($fp);

                if ($result === false && $uploadedCount === 0) {
                    throw new \RuntimeException("Gagal unggah SFTP ke {$host}:{$port} — {$err}");
                }
                if ($result !== false) {
                    $uploadedCount++;
                }
            }

            return $uploadedCount;
        }

        throw new \RuntimeException('Ekstensi SFTP (ext-ssh2 atau ext-curl) tidak tersedia di server ini.');
    }

    /**
     * Create a downloadable ZIP package of the entire static landing page
     */
    public function createZipArchive(): string
    {
        $this->syncStaticFiles(false);

        $repoPath = $this->getLocalRepoPath();
        $buildPath = $this->getBuildPath();
        $sourceBase = File::isDirectory($repoPath) ? $repoPath : $buildPath;

        $zipDir = storage_path('app' . DIRECTORY_SEPARATOR . 'temp');
        if (!File::isDirectory($zipDir)) {
            File::makeDirectory($zipDir, 0755, true);
        }

        $zipPath = $zipDir . DIRECTORY_SEPARATOR . 'dthree-landing-page-static.zip';
        if (File::exists($zipPath)) {
            File::delete($zipPath);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip ZIP.');
        }

        $rootFiles = ['index.html', 'pricelist.html', 'galeri.html', 'booking.html', 'script.js', '.htaccess'];
        foreach ($rootFiles as $file) {
            $full = $sourceBase . DIRECTORY_SEPARATOR . $file;
            if (!File::exists($full)) {
                $full = $buildPath . DIRECTORY_SEPARATOR . $file;
            }
            if (File::exists($full)) {
                $zip->addFile($full, $file);
            }
        }

        $assetDir = $sourceBase . DIRECTORY_SEPARATOR . 'asset';
        if (!File::isDirectory($assetDir)) {
            $assetDir = $buildPath . DIRECTORY_SEPARATOR . 'asset';
        }
        if (File::isDirectory($assetDir)) {
            foreach (File::files($assetDir) as $fileObj) {
                $zip->addFile($fileObj->getPathname(), 'asset/' . $fileObj->getFilename());
            }
        }

        $zip->close();
        return $zipPath;
    }

    /**
     * Full Pipeline:
     * 1. Admin Login FTP > Cek Login Status
     * 2. Cek Ketersediaan File yang Diminta (index.html, script.js, & asset/*)
     * 3. Asset Didownload ke Server POS (storage/app/landing_page_build & public/landing-assets)
     * 4. Deliver ke Admin
     */
    public function loginCheckAndPullAssets(array $ftpConfig = []): array
    {
        $protocol = strtolower(trim((string) ($ftpConfig['ftp_protocol'] ?? Setting::getValue('ftp_protocol', 'ftp'))));
        if (!in_array($protocol, ['ftp', 'ftps', 'sftp'], true)) {
            $protocol = 'ftp';
        }

        $host = trim((string) ($ftpConfig['ftp_host'] ?? Setting::getValue('ftp_host', '')));
        $defaultPort = $protocol === 'sftp' ? 22 : 21;
        $port = (int) ($ftpConfig['ftp_port'] ?? Setting::getValue('ftp_port', $defaultPort)) ?: $defaultPort;
        $username = trim((string) ($ftpConfig['ftp_username'] ?? Setting::getValue('ftp_username', '')));
        $password = (string) ($ftpConfig['ftp_password'] ?? Setting::getValue('ftp_password', ''));
        $remoteRoot = '/' . trim(str_replace('\\', '/', (string) ($ftpConfig['ftp_root'] ?? Setting::getValue('ftp_root', '/public_html'))), '/');
        $usePassive = isset($ftpConfig['ftp_passive'])
            ? (bool) $ftpConfig['ftp_passive']
            : (Setting::getValue('ftp_passive', '1') === '1');

        $protoUpper = strtoupper($protocol);

        if (empty($host) || empty($username) || empty($password)) {
            throw new \RuntimeException("Host, Username, dan Password {$protoUpper} wajib diisi untuk melakukan pengecekan login.");
        }

        // STEP 1: Cek Login Status & Akses Direktori Remote
        $rootListing = $this->checkRemoteLoginAndList($protocol, $host, $port, $username, $password, $remoteRoot, $usePassive);

        // STEP 2: Cek Ketersediaan File yang Diminta (index.html & script.js)
        $buildPath = $this->getBuildPath();
        $previewPath = $this->getPublicPreviewAssetPath();

        $indexBytes = $this->downloadRemoteFileBytes($protocol, $host, $port, $username, $password, $remoteRoot, 'index.html', $usePassive);
        $scriptBytes = $this->downloadRemoteFileBytes($protocol, $host, $port, $username, $password, $remoteRoot, 'script.js', $usePassive);

        if ($indexBytes === null && $scriptBytes === null) {
            throw new \RuntimeException(
                "Login {$protoUpper} berhasil, namun file yang diminta (index.html & script.js) tidak ditemukan di folder '{$remoteRoot}'. Pastikan Remote Root Folder mengarah ke direktori Landing Page yang benar."
            );
        }

        $checkedFiles = [];
        $downloadedFiles = [];
        $missingFiles = [];

        if ($indexBytes !== null && strlen($indexBytes) > 0) {
            File::put($buildPath . DIRECTORY_SEPARATOR . 'index.html', $indexBytes);
            $checkedFiles[] = 'index.html';
            $downloadedFiles[] = 'index.html';

            $parsedTop3 = $this->parseTop3FromIndexContent($indexBytes);
            if (count($parsedTop3) === 3) {
                Setting::setValue('landing_top3_json', $parsedTop3);
            }
        } else {
            $missingFiles[] = 'index.html';
        }

        if ($scriptBytes !== null && strlen($scriptBytes) > 0) {
            File::put($buildPath . DIRECTORY_SEPARATOR . 'script.js', $scriptBytes);
            $checkedFiles[] = 'script.js';
            $downloadedFiles[] = 'script.js';

            $parsedImages = $this->parseImagesFromScriptContent($scriptBytes);
            if (!empty($parsedImages)) {
                Setting::setValue('landing_gallery_json', $parsedImages);
            }
        } else {
            $missingFiles[] = 'script.js';
        }

        // Optional static pages
        foreach (['pricelist.html', 'galeri.html', 'booking.html'] as $optPage) {
            $optBytes = $this->downloadRemoteFileBytes($protocol, $host, $port, $username, $password, $remoteRoot, $optPage, $usePassive);
            if ($optBytes !== null && strlen($optBytes) > 0) {
                File::put($buildPath . DIRECTORY_SEPARATOR . $optPage, $optBytes);
                $downloadedFiles[] = $optPage;
            }
        }

        // Gather all requested image assets from script.js, index.html (Top 3), and remote /asset directory
        $requestedAssets = [];
        foreach ($this->getGalleryList() as $imgRel) {
            $cleanRel = ltrim(preg_replace('/\?.*$/', '', str_replace('\\', '/', trim($imgRel))), '/');
            if ($cleanRel !== '' && !in_array($cleanRel, $requestedAssets, true)) {
                $requestedAssets[] = $cleanRel;
            }
        }
        foreach ($this->getTop3Gallery() as $topCard) {
            $cleanRel = ltrim(preg_replace('/\?.*$/', '', str_replace('\\', '/', trim($topCard['image'] ?? ''))), '/');
            if ($cleanRel !== '' && !in_array($cleanRel, $requestedAssets, true)) {
                $requestedAssets[] = $cleanRel;
            }
        }

        // Also check remote /asset directory listing for any additional gallery images
        $assetDirListing = $this->listRemoteSubdirectory($protocol, $host, $port, $username, $password, rtrim($remoteRoot, '/') . '/asset', $usePassive);
        foreach ($assetDirListing as $entryName) {
            $baseName = basename(str_replace('\\', '/', trim($entryName)));
            $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $relAsset = 'asset/' . $baseName;
                if (!in_array($relAsset, $requestedAssets, true)) {
                    $requestedAssets[] = $relAsset;
                }
            }
        }

        // STEP 3: Download requested assets to POS server (storage/app/landing_page_build/asset & public/landing-assets)
        $downloadedAssetCount = 0;
        foreach ($requestedAssets as $assetRel) {
            $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '', basename($assetRel));
            $ext = strtolower(pathinfo($safeFilename, PATHINFO_EXTENSION));
            if ($safeFilename === '' || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }

            $safeAssetRel = 'asset/' . $safeFilename;
            $checkedFiles[] = $safeAssetRel;
            $assetBytes = $this->downloadRemoteFileBytes($protocol, $host, $port, $username, $password, $remoteRoot, $safeAssetRel, $usePassive);

            if ($assetBytes !== null && strlen($assetBytes) > 0) {
                try {
                    // Verify downloaded bytes are a genuine image and free of embedded PHP/script webshells
                    $this->validateAndDetectSafeImageBytes($assetBytes);

                    $buildAssetTarget = $buildPath . DIRECTORY_SEPARATOR . 'asset' . DIRECTORY_SEPARATOR . $safeFilename;
                    $previewAssetTarget = $previewPath . DIRECTORY_SEPARATOR . $safeFilename;

                    File::put($buildAssetTarget, $assetBytes);
                    File::put($previewAssetTarget, $assetBytes);

                    $downloadedFiles[] = $safeAssetRel;
                    $downloadedAssetCount++;
                } catch (\Throwable $imgErr) {
                    Log::warning("Skipped unsafe remote image asset {$safeAssetRel}: " . $imgErr->getMessage());
                    $missingFiles[] = $safeAssetRel;
                }
            } else {
                $missingFiles[] = $safeAssetRel;
            }
        }

        $now = now()->format('Y-m-d H:i:s');
        Setting::setValue('landing_sync_status', 'success');
        Setting::setValue('landing_last_synced_at', $now);
        Setting::setValue(
            'landing_last_sync_message',
            "Login {$protoUpper} terverifikasi & " . count($downloadedFiles) . " file/asset berhasil diunduh ke server POS ({$now})."
        );

        return [
            'success' => true,
            'protocol' => $protoUpper,
            'host' => $host,
            'port' => $port,
            'remote_root' => $remoteRoot,
            'root_entries_count' => count($rootListing),
            'checked_files' => $checkedFiles,
            'downloaded_files' => $downloadedFiles,
            'missing_files' => $missingFiles,
            'downloaded_asset_count' => $downloadedAssetCount,
            'message' => "Login {$protoUpper} berhasil! " . count($downloadedFiles) . " file (" . $downloadedAssetCount . " gambar asset) berhasil diunduh dari server dan siap diedit.",
        ];
    }

    /**
     * Step 1 Helper: Verify Login Status & Remote Root Directory Access
     */
    protected function checkRemoteLoginAndList(
        string $protocol,
        string $host,
        int $port,
        string $username,
        string $password,
        string $remoteRoot,
        bool $usePassive
    ): array {
        $protoUpper = strtoupper($protocol);

        if ($protocol === 'sftp') {
            if (function_exists('ssh2_connect') && function_exists('ssh2_sftp')) {
                $session = @ssh2_connect($host, $port);
                if (!$session) {
                    throw new \RuntimeException("Gagal terhubung ke server SFTP {$host}:{$port}. Periksa Host dan Port.");
                }
                if (!@ssh2_auth_password($session, $username, $password)) {
                    throw new \RuntimeException("Login SFTP ditolak oleh {$host}:{$port}. Periksa kembali Username dan Password.");
                }
                $sftp = @ssh2_sftp($session);
                if (!$sftp) {
                    throw new \RuntimeException('Gagal menginisialisasi subsistem SFTP.');
                }
                $dirHandle = @opendir("ssh2.sftp://" . intval($sftp) . $remoteRoot);
                if (!$dirHandle) {
                    throw new \RuntimeException("Login SFTP berhasil, tetapi folder '{$remoteRoot}' tidak ditemukan di server.");
                }
                $entries = [];
                while (($entry = readdir($dirHandle)) !== false) {
                    if ($entry !== '.' && $entry !== '..') {
                        $entries[] = $entry;
                    }
                }
                closedir($dirHandle);
                return $entries;
            }
        }

        if (function_exists('curl_init')) {
            $scheme = $protocol === 'sftp' ? 'sftp' : 'ftp';
            $cleanRoot = '/' . ltrim(rtrim($remoteRoot, '/'), '/');
            if ($cleanRoot !== '/') {
                $cleanRoot .= '/';
            }
            $url = "{$scheme}://{$host}:{$port}{$cleanRoot}";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_USERPWD, "{$username}:{$password}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FTPLISTONLY, true);
            curl_setopt($ch, CURLOPT_FTP_SKIP_PASV_IP, true);
            curl_setopt($ch, CURLOPT_FTP_USE_EPSV, true);

            if ($protocol === 'ftps') {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_ALL);
                curl_setopt($ch, CURLOPT_FTPSSLAUTH, CURLFTPAUTH_TLS);
            } elseif ($protocol === 'ftp') {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_TRY);
                curl_setopt($ch, CURLOPT_FTPSSLAUTH, CURLFTPAUTH_TLS);
            }
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            if (!$usePassive && $protocol !== 'sftp') {
                curl_setopt($ch, CURLOPT_FTPPORT, '-');
            }

            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 12);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);

            $response = @curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            unset($ch);

            if ($response === false) {
                if ($errno === 67) {
                    throw new \RuntimeException("Login {$protoUpper} gagal (Access Denied): Username atau Password salah.");
                }
                if ($errno === 9 || $errno === 78) {
                    throw new \RuntimeException("Login {$protoUpper} berhasil, tetapi direktori '{$remoteRoot}' tidak ditemukan di server.");
                }
                throw new \RuntimeException("Gagal login ke server {$protoUpper} {$host}:{$port} — {$error}");
            }

            $lines = preg_split('/\r\n|\r|\n/', trim((string) $response));
            return array_values(array_filter($lines, fn ($l) => trim($l) !== '' && $l !== '.' && $l !== '..'));
        }

        if (function_exists('ftp_connect')) {
            $conn = ($protocol === 'ftps' && function_exists('ftp_ssl_connect'))
                ? @ftp_ssl_connect($host, $port, 12)
                : @ftp_connect($host, $port, 12);
            if (!$conn) {
                throw new \RuntimeException("Tidak dapat terhubung ke server {$protoUpper} {$host}:{$port}.");
            }
            try {
                if (!@ftp_login($conn, $username, $password)) {
                    throw new \RuntimeException("Login {$protoUpper} gagal: periksa kembali Username dan Password.");
                }
                if ($usePassive) {
                    if (defined('FTP_USEPASVADDRESS')) {
                        @ftp_set_option($conn, FTP_USEPASVADDRESS, false);
                    }
                    @ftp_pasv($conn, true);
                }
                $list = @ftp_nlist($conn, $remoteRoot);
                if ($list === false) {
                    throw new \RuntimeException("Login {$protoUpper} berhasil, tetapi direktori '{$remoteRoot}' tidak ditemukan.");
                }
                return is_array($list) ? $list : [];
            } finally {
                @ftp_close($conn);
            }
        }

        throw new \RuntimeException("Ekstensi PHP cURL / FTP tidak tersedia di server POS ini.");
    }

    /**
     * List files in a remote subdirectory (non-fatal if directory doesn't exist yet)
     */
    protected function listRemoteSubdirectory(
        string $protocol,
        string $host,
        int $port,
        string $username,
        string $password,
        string $remoteDir,
        bool $usePassive
    ): array {
        try {
            return $this->checkRemoteLoginAndList($protocol, $host, $port, $username, $password, $remoteDir, $usePassive);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Step 2 & 3 Helper: Check availability & download a remote file's bytes from FTP / FTPS / SFTP
     */
    protected function downloadRemoteFileBytes(
        string $protocol,
        string $host,
        int $port,
        string $username,
        string $password,
        string $remoteRoot,
        string $relativeFile,
        bool $usePassive
    ): ?string {
        $relClean = ltrim(str_replace('\\', '/', trim($relativeFile)), '/');
        $remoteFile = '/' . ltrim(rtrim($remoteRoot, '/') . '/' . $relClean, '/');

        if ($protocol === 'sftp' && function_exists('ssh2_connect') && function_exists('ssh2_sftp')) {
            $session = @ssh2_connect($host, $port);
            if ($session && @ssh2_auth_password($session, $username, $password)) {
                $sftp = @ssh2_sftp($session);
                if ($sftp) {
                    $stream = @fopen("ssh2.sftp://" . intval($sftp) . $remoteFile, 'rb');
                    if ($stream) {
                        $contents = stream_get_contents($stream);
                        @fclose($stream);
                        if ($contents !== false && strlen($contents) > 0) {
                            return $contents;
                        }
                    }
                }
            }
        }

        if (function_exists('curl_init')) {
            $scheme = $protocol === 'sftp' ? 'sftp' : 'ftp';
            $encodedParts = array_map('rawurlencode', explode('/', ltrim($remoteFile, '/')));
            $url = "{$scheme}://{$host}:{$port}/" . implode('/', $encodedParts);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_USERPWD, "{$username}:{$password}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
            curl_setopt($ch, CURLOPT_FTP_SKIP_PASV_IP, true);
            curl_setopt($ch, CURLOPT_FTP_USE_EPSV, true);

            if ($protocol === 'ftps') {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_ALL);
                curl_setopt($ch, CURLOPT_FTPSSLAUTH, CURLFTPAUTH_TLS);
            } elseif ($protocol === 'ftp') {
                curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_TRY);
                curl_setopt($ch, CURLOPT_FTPSSLAUTH, CURLFTPAUTH_TLS);
            }
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            if (!$usePassive && $protocol !== 'sftp') {
                curl_setopt($ch, CURLOPT_FTPPORT, '-');
            }

            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 12);
            curl_setopt($ch, CURLOPT_TIMEOUT, 45);

            $data = @curl_exec($ch);
            $errno = curl_errno($ch);
            unset($ch);

            if ($data !== false && $errno === 0 && strlen((string) $data) > 0) {
                return (string) $data;
            }
            return null;
        }

        if (function_exists('ftp_connect')) {
            $conn = ($protocol === 'ftps' && function_exists('ftp_ssl_connect'))
                ? @ftp_ssl_connect($host, $port, 12)
                : @ftp_connect($host, $port, 12);
            if (!$conn) {
                return null;
            }
            try {
                if (!@ftp_login($conn, $username, $password)) {
                    return null;
                }
                if ($usePassive) {
                    if (defined('FTP_USEPASVADDRESS')) {
                        @ftp_set_option($conn, FTP_USEPASVADDRESS, false);
                    }
                    @ftp_pasv($conn, true);
                }
                $tempStream = fopen('php://temp', 'r+b');
                if ($tempStream && @ftp_fget($conn, $tempStream, $remoteFile, FTP_BINARY)) {
                    rewind($tempStream);
                    $contents = stream_get_contents($tempStream);
                    fclose($tempStream);
                    if ($contents !== false && strlen($contents) > 0) {
                        return $contents;
                    }
                } elseif (is_resource($tempStream)) {
                    fclose($tempStream);
                }
            } finally {
                @ftp_close($conn);
            }
        }

        return null;
    }
}
