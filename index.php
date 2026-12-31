<?php

require_once __DIR__ . '/src/Models/Media.php';
require_once __DIR__ . '/src/Models/VideoMedia.php';
require_once __DIR__ . '/src/Models/ReadingMedia.php';
require_once __DIR__ . '/src/Models/User.php';
require_once __DIR__ . '/src/Services/FlipPlayLibrary.php';

use App\Models\ReadingMedia;
use App\Models\User;
use App\Models\VideoMedia;
use App\Services\FlipPlayLibrary;

function printSectionHeader(string $title): void
{
    echo PHP_EOL;
    echo "============================================================" . PHP_EOL;
    echo "  {$title}" . PHP_EOL;
    echo "============================================================" . PHP_EOL;
}

$library = new FlipPlayLibrary("FlipPlay");

echo "Selamat datang di Prototipe Backend Engine {$library->getPlatformName()}!" . PHP_EOL;
echo "Platform terpadu Streaming Video (Anime & Drama) + Digital Reading (Manga & Light Novel)" . PHP_EOL;

// ============================================================
// 1. Menambahkan media ke dalam library
// ============================================================
printSectionHeader("1. MENAMBAHKAN MEDIA KE DALAM LIBRARY");

$anime1 = new VideoMedia(
    "Frieren: Beyond Journey's End",
    "Anime",
    "Adventure, Fantasy",
    2023,
    9.3,
    "Kisah penyihir elf Frieren setelah mengalahkan Raja Iblis bersama kelompok pahlawan.",
    28,
    24,
    "Madhouse"
);

$drama1 = new VideoMedia(
    "Moving",
    "Drama",
    "Action, Supernatural",
    2023,
    8.8,
    "Sekelompok remaja dengan kekuatan super tersembunyi berusaha melindungi keluarga mereka.",
    20,
    50,
    "Studio&New"
);

$manga1 = new ReadingMedia(
    "Blue Lock",
    "Manga",
    "Sports, Thriller",
    2018,
    8.6,
    "Program pelatihan ekstrem untuk menciptakan striker sepak bola terbaik di Jepang.",
    "Muneyuki Kaneshiro",
    275,
    "Kodansha"
);

$manga2 = new ReadingMedia(
    "Chainsaw Man",
    "Manga",
    "Action, Dark Fantasy",
    2018,
    8.7,
    "Pemuda bernama Denji bergabung dengan pemburu iblis setelah menyatu dengan Pochita.",
    "Tatsuki Fujimoto",
    180,
    "Shueisha"
);

$lightNovel1 = new ReadingMedia(
    "Classroom of the Elite",
    "Light Novel",
    "Psychological, School",
    2015,
    8.9,
    "Kiyotaka Ayanokoji menavigasi persaingan ketat di SMA Koudo Ikusei.",
    "Syougo Kinugasa",
    120,
    "MF Bunko J"
);

$animeUpcoming = new VideoMedia(
    "Solo Leveling: Arise Season 2",
    "Anime",
    "Action, Fantasy",
    2025,
    8.7,
    "Kelanjutan perjalanan Sung Jinwoo sebagai Shadow Monarch.",
    13,
    24,
    "A-1 Pictures",
    false
);

$mediaItems = [$anime1, $drama1, $manga1, $manga2, $lightNovel1, $animeUpcoming];

foreach ($mediaItems as $item) {
    $library->addMedia($item);
    echo "[+] Berhasil menambahkan: {$item->getTitle()} ({$item->getCategory()})" . PHP_EOL;
}

echo "Total seluruh media di katalog: " . count($library->getAllMedia()) . PHP_EOL;

// ============================================================
// 2. Menampilkan daftar media yang tersedia
// ============================================================
printSectionHeader("2. DAFTAR MEDIA YANG TERSEDIA");

$library->listAvailableMedia();

// ============================================================
// 3. Mencari media berdasarkan judul
// ============================================================
printSectionHeader("3. MENCARI MEDIA BERDASARKAN JUDUL");

$keywords = ["Frieren", "Man", "One Piece"];

foreach ($keywords as $keyword) {
    echo "Hasil pencarian kata kunci '{$keyword}':" . PHP_EOL;
    $results = $library->searchByTitle($keyword);

    if (count($results) === 0) {
        echo "  -> Tidak ada media yang cocok dengan judul '{$keyword}'." . PHP_EOL;
    } else {
        foreach ($results as $media) {
            echo "  -> " . $media->getSummary() . PHP_EOL;
        }
    }
    echo PHP_EOL;
}

// ============================================================
// 4. Menampilkan informasi detail suatu media
// ============================================================
printSectionHeader("4. INFORMASI DETAIL MEDIA");

echo "--- Detail Streaming Video ---" . PHP_EOL;
$library->showMediaDetail("Frieren: Beyond Journey's End");
echo "Aksi: " . $anime1->accessContent() . PHP_EOL;

echo PHP_EOL . "--- Detail Digital Reading ---" . PHP_EOL;
$library->showMediaDetail("Classroom of the Elite");
echo "Aksi: " . $lightNovel1->accessContent() . PHP_EOL;

echo PHP_EOL . "--- Uji Validasi Encapsulation (Update Rating) ---" . PHP_EOL;
echo "Rating awal '{$manga1->getTitle()}': {$manga1->getRating()}/10" . PHP_EOL;
$manga1->setRating(15.0); // Nilai di luar rentang 0-10 ditolak
echo "Setelah setRating(15.0) [tidak valid]: {$manga1->getRating()}/10" . PHP_EOL;
$manga1->setRating(8.9); // Nilai valid
echo "Setelah setRating(8.9)  [valid]      : {$manga1->getRating()}/10" . PHP_EOL;

// ============================================================
// 5. Menampilkan koleksi media milik pengguna
// ============================================================
printSectionHeader("5. KOLEKSI MEDIA MILIK PENGGUNA");

$user = new User("Raka Pratama", "rakapratama", "Free");
$user->setSubscriptionPlan("Premium");

$toAdd = [
    $anime1,
    $manga1,
    $lightNovel1,
    $anime1,        // Duplikat: akan ditolak
    $animeUpcoming, // Belum tersedia: akan ditolak
];

foreach ($toAdd as $media) {
    $added = $user->addToCollection($media);
    if ($added) {
        echo "[+] '{$media->getTitle()}' ditambahkan ke koleksi {$user->getName()}." . PHP_EOL;
    } else {
        echo "[!] Gagal menambahkan '{$media->getTitle()}' (sudah ada di koleksi atau belum tersedia)." . PHP_EOL;
    }
}

echo PHP_EOL;
$user->showCollection();
echo PHP_EOL;

