<?php
require 'config.php';
require 'logger.php';

$results = [];
$searched_q = '';
$is_searched = false;

// Ambil parameter pencarian
$raw_q = trim($_GET['q'] ?? $_GET['code'] ?? '');

if ($raw_q !== '') {
    $is_searched = true;
    $searched_q = clean($raw_q, 100);
    
    // Cari berdasarkan Code ATAU Name ATAU Course
    // TANPA LIMIT agar semua data yang cocok muncul
    $stmt = db()->prepare('
        SELECT code, name, course, category, issue_date, status, keterangan, file_path, latitude, longitude
        FROM certificates
        WHERE code = ? 
           OR LOWER(course) LIKE ? 
           OR LOWER(name) LIKE ?
        ORDER BY created_at DESC
    ');
    
    $stmt->execute([
        strtoupper($searched_q), 
        '%' . strtolower($searched_q) . '%',
        '%' . strtolower($searched_q) . '%'
    ]);
    
    $results = $stmt->fetchAll();
    
    logActivity('verify_cert', $searched_q . ' (' . count($results) . ' hasil)');
}

$labels = ['terbit'=>'✅ Terbit / Sah','diproses'=>'⏳ Masih Diproses','dibatalkan'=>'🚫 Dibatalkan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verifikasi Sertifikat - SITASIGI</title>
<style>
  body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background-color: #F4F7F6; margin: 0; padding: 40px 20px; color: #2D3748; }
  .wrap { max-width: 600px; margin: 0 auto; }
  .card { background: #fff; padding: 35px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
  h1 { font-size: 1.6rem; margin: 0 0 8px; text-align: center; color: #3594A3; }
  p.sub { color: #64748B; font-size: 0.9rem; margin: 0 0 25px; text-align: center; }
  label { display: block; font-size: 0.85rem; font-weight: 700; margin: 10px 0 6px; }
  input { width: 100%; padding: 12px; border: 1px solid #CBD5E1; border-radius: 8px; box-sizing: border-box; font-family: monospace; font-size: 1rem; }
  input:focus { outline: none; border-color: #48B0C0; box-shadow: 0 0 0 3px rgba(72,176,192,0.2); }
  button { width: 100%; padding: 12px; margin-top: 15px; background: #48B0C0; color: #fff; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 1rem; transition: 0.2s; }
  button:hover { background: #3594A3; }
  
  .result-list { margin-top: 25px; }
  .result-list h3 {
    font-size: 1rem; margin: 0 0 12px; color: #3594A3;
    padding-bottom: 8px; border-bottom: 2px solid #E2E8F0;
  }
  .result-item {
    background: #fff; border: 1px solid #E2E8F0; border-radius: 8px;
    padding: 14px 16px; margin-bottom: 10px; text-align: left;
    transition: 0.2s;
  }
  .result-item:hover {
    border-color: #48B0C0; box-shadow: 0 2px 8px rgba(72,176,192,0.15);
  }
  .result-item .code {
    font-family: monospace; font-weight: 700; color: #4056A1;
    font-size: 0.9rem;
  }
  .result-item .nm {
    font-weight: 700; color: #2D3748; margin: 4px 0;
  }
  .result-item .meta {
    font-size: 0.8rem; color: #64748B;
  }
  .result-item .badge {
    display: inline-block; padding: 2px 8px; border-radius: 4px;
    font-size: 0.7rem; font-weight: 700; text-transform: capitalize;
    margin-left: 6px;
  }
  .badge.terbit { background: #D1FAE5; color: #065F46; }
  .badge.diproses { background: #FEF3C7; color: #92400E; }
  .badge.dibatalkan { background: #FEE2E2; color: #991B1B; }
  
  .no-result { text-align: center; margin-top: 25px; padding: 20px; border: 2px dashed #F13C20; border-radius: 10px; background: #fef2f2; }
  
  .admin-link { margin-top: 25px; text-align: center; }
  .admin-link a { color: #48B0C0; font-size: 0.9rem; font-weight: 600; text-decoration: none; }
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>🔍 Cek Sertifikat</h1>
    <p class="sub">Masukkan <b>Kode Sertifikat</b>, <b>Nama</b>, atau <b>Course</b> untuk mencari data.</p>
    
    <form method="GET" action="">
      <label>Kata Kunci Pencarian</label>
      <input name="q" placeholder="Cth: 0000.36 / SDN 1 Sigi / Puskesmas" value="<?= htmlspecialchars($searched_q) ?>" required>
      <button type="submit">Cari Sertifikat</button>
    </form>

    <?php if ($is_searched && count($results) === 0): ?>
      <!-- TIDAK ADA HASIL -->
      <div class="no-result">
        <div style="font-size: 1.5rem">❌</div>
        <div style="font-weight:700; color:#F13C20; margin-top:6px">Data Tidak Ditemukan</div>
        <div style="font-size: 0.85rem; color: #64748B;">Pastikan kata kunci yang Anda masukkan sudah benar.</div>
      </div>
    <?php elseif (count($results) > 0): ?>
      <!-- HASIL PENCARIAN (KESELURUHAN) -->
      <div class="result-list">
        <h3>Hasil Pencarian: "<?= htmlspecialchars($searched_q) ?>" (<?= count($results) ?> data ditemukan)</h3>

        <?php foreach ($results as $r): ?>
          <div class="result-item">
            <div class="code">
              <?= htmlspecialchars($r['code']) ?>
              <?php if (!empty($r['latitude']) && !empty($r['longitude'])): ?>
                <a href="https://www.google.com/maps?q=<?= rawurlencode($r['latitude'] . ',' . $r['longitude']) ?>" target="_blank" title="Buka di Google Maps" style="text-decoration:none; margin-left:4px;">📍</a>
              <?php endif; ?>
            </div>
            <div class="nm"><?= htmlspecialchars(maskName($r['name'])) ?></div>
            <div class="meta">
              <?= htmlspecialchars($r['course']) ?> &middot; <?= htmlspecialchars($r['category'] ?? '-') ?>
              <span class="badge <?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span>
            </div>
            <!-- Tautan untuk melihat detail (memakai parameter code) -->
            <a href="index.php?q=<?= urlencode($r['code']) ?>" style="display:inline-block; margin-top:8px; font-size:0.8rem; color:#48B0C0; font-weight:700; text-decoration:none;">Lihat Detail &rarr;</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="admin-link">
      <a href="login.php">Login Admin &rarr;</a>
    </div>
  </div>
</div>
</body>
</html>