<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Jelajah & Pencarian Venue Terverifikasi (explore.php)
 * Fitur Utama: Pencarian kata kunci (escape_like), filter kota, filter olahraga,
 * filter rentang harga per jam, dan paginasi 6 venue per halaman.
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Jelajah';
$mainClass = 'explore-main';

// 1. Ambil daftar kota unik dari venue yang sudah disetujui & aktif
$cityRows = db_query_all(
    'SELECT DISTINCT v.city
     FROM venues v
     INNER JOIN users u ON u.id = v.owner_id
     WHERE v.deleted_at IS NULL
       AND v.status = "approved"
       AND v.is_active = 1
       AND u.status = "active"
     ORDER BY v.city ASC'
);
$cities = array_values(array_filter(array_map(static fn (array $r): string => (string) $r['city'], $cityRows)));

// 2. Ambil daftar kategori olahraga aktif dengan urutan prioritas katalog
$sportRows = db_query_all('SELECT id, name, slug FROM sports WHERE is_active = 1 ORDER BY name ASC');
$sportOrder = ['futsal' => 0, 'badminton' => 1, 'basket' => 2, 'tenis' => 3];
usort($sportRows, static function (array $a, array $b) use ($sportOrder): int {
    $pa = $sportOrder[$a['slug']] ?? 99;
    $pb = $sportOrder[$b['slug']] ?? 99;
    return $pa !== $pb ? ($pa <=> $pb) : strcmp((string) $a['name'], (string) $b['name']);
});

// 3. Opsi rentang harga per jam
$priceRanges = [
    0 => ['label' => 'Semua harga',            'min' => null,     'max' => null],
    1 => ['label' => '< Rp150.000/jam',        'min' => null,     'max' => 149999.99],
    2 => ['label' => 'Rp150.000 - Rp300.000',  'min' => 150000.0, 'max' => 300000.0],
];

// 4. Baca parameter filter GET dengan nilai default aman
$defaultCity = 'Jakarta Selatan';
$selectedCity = array_key_exists('city', $_GET)
    ? trim((string) $_GET['city'])
    : (in_array($defaultCity, $cities, true) ? $defaultCity : '');

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$selectedSport = trim((string) ($_GET['sport'] ?? ''));
$rangeKey = isset($_GET['range']) && isset($priceRanges[(int) $_GET['range']]) ? (int) $_GET['range'] : 0;
$minPrice = $priceRanges[$rangeKey]['min'];
$maxPrice = $priceRanges[$rangeKey]['max'];

$perPage = 6;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

// 5. Bangun klausa WHERE dinamis dengan prepared statement
$where = [
    'v.deleted_at IS NULL',
    'v.status = "approved"',
    'v.is_active = 1',
    'u.status = "active"',
];
$types = '';
$params = [];

if ($selectedCity !== '') {
    $where[] = 'v.city = ?';
    $types .= 's';
    $params[] = $selectedCity;
}

if ($searchQuery !== '') {
    $escaped = '%' . escape_like($searchQuery) . '%';
    $where[] = '(v.name LIKE ? ESCAPE "\\\\" OR v.address LIKE ? ESCAPE "\\\\")';
    $types .= 'ss';
    $params[] = $escaped;
    $params[] = $escaped;
}

// Filter court level (kategori olahraga dan/atau rentang tarif per jam)
if ($selectedSport !== '' || $minPrice !== null || $maxPrice !== null) {
    $courtSub = [
        'cf.venue_id = v.id',
        'cf.deleted_at IS NULL',
        'cf.is_active = 1',
        'sf.is_active = 1',
    ];
    if ($selectedSport !== '') {
        $courtSub[] = 'sf.slug = ?';
        $types .= 's';
        $params[] = $selectedSport;
    }
    if ($minPrice !== null) {
        $courtSub[] = 'cf.price_per_hour >= ?';
        $types .= 'd';
        $params[] = $minPrice;
    }
    if ($maxPrice !== null) {
        $courtSub[] = 'cf.price_per_hour <= ?';
        $types .= 'd';
        $params[] = $maxPrice;
    }
    $where[] = 'EXISTS (SELECT 1 FROM courts cf INNER JOIN sports sf ON sf.id = cf.sport_id WHERE ' . implode(' AND ', $courtSub) . ')';
}

$whereSql = implode(' AND ', $where);

// Hitung total hasil dan batas paginasi sebelum mengambil data venue pada halaman aktif
$totalVenues = (int) db_scalar(
    "SELECT COUNT(*) FROM venues v INNER JOIN users u ON u.id = v.owner_id WHERE {$whereSql}",
    $types,
    $params
);

$lastPage = max(1, (int) ceil($totalVenues / $perPage));
if ($currentPage > $lastPage) {
    $currentPage = $lastPage;
}
$offset = ($currentPage - 1) * $perPage;

// Ambil data venue halaman ini beserta foto sampul pertama, jumlah court, dan tarif termurah
$venues = db_query_all(
    "SELECT v.id, v.name, v.slug, v.address, v.city, v.province,
            (SELECT vi.path FROM venue_images vi WHERE vi.venue_id = v.id ORDER BY vi.sort_order ASC, vi.id ASC LIMIT 1) AS cover_path,
            (SELECT COUNT(*) FROM courts c INNER JOIN sports s ON s.id = c.sport_id
             WHERE c.venue_id = v.id AND c.deleted_at IS NULL AND c.is_active = 1 AND s.is_active = 1) AS court_count,
            (SELECT MIN(c.price_per_hour) FROM courts c INNER JOIN sports s ON s.id = c.sport_id
             WHERE c.venue_id = v.id AND c.deleted_at IS NULL AND c.is_active = 1 AND s.is_active = 1) AS starting_price
     FROM venues v
     INNER JOIN users u ON u.id = v.owner_id
     WHERE {$whereSql}
     ORDER BY v.verified_at DESC, v.id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, [$perPage, $offset])
);

// 6. Muat daftar olahraga aktif untuk setiap venue pada halaman ini (menghindari N+1 query)
$venueSportsMap = [];
if ($venues !== []) {
    $venueIds = array_map(static fn (array $v): int => (int) $v['id'], $venues);
    $placeholders = implode(',', array_fill(0, count($venueIds), '?'));
    $idTypes = str_repeat('i', count($venueIds));

    $vsRows = db_query_all(
        "SELECT DISTINCT c.venue_id, s.name, s.slug
         FROM courts c
         INNER JOIN sports s ON s.id = c.sport_id
         WHERE c.venue_id IN ({$placeholders})
           AND c.deleted_at IS NULL
           AND c.is_active = 1
           AND s.is_active = 1
         ORDER BY s.name ASC",
        $idTypes,
        $venueIds
    );
    foreach ($vsRows as $vs) {
        $vid = (int) $vs['venue_id'];
        $venueSportsMap[$vid][] = ['name' => (string) $vs['name'], 'slug' => (string) $vs['slug']];
    }
}

/**
 * Helper pembangun query string paginasi dengan mempertahankan filter aktif.
 */
$buildExplorePageUrl = static function (int $targetPage) use ($searchQuery, $selectedCity, $selectedSport, $rangeKey): string {
    $query = ['city' => $selectedCity];
    if ($searchQuery !== '') {
        $query['q'] = $searchQuery;
    }
    if ($selectedSport !== '') {
        $query['sport'] = $selectedSport;
    }
    if ($rangeKey > 0) {
        $query['range'] = (string) $rangeKey;
    }
    if ($targetPage > 1) {
        $query['page'] = (string) $targetPage;
    }
    return base_url('explore.php?' . http_build_query($query));
};

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/public/explore.php';
require __DIR__ . '/includes/footer.php';
