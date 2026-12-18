<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Otomatis batalkan booking yang lewat 30 menit (Aturan Bab 3.4)
$nowMs = (int) round(microtime(true) * 1000);
$stmtExp = $pdo->prepare("UPDATE booking SET status = 'Dibatalkan', catatan_admin = 'Batas waktu pembayaran habis' WHERE status = 'Menunggu Pembayaran' AND batas_bayar < ?");
$stmtExp->execute([$nowMs]);

if ($action === 'state') {
    $users = $pdo->query("SELECT id, nama, email, hp, password, role FROM users")->fetchAll();
    foreach ($users as &$u) { $u['id'] = (int)$u['id']; }

    $lapRows = $pdo->query("SELECT * FROM lapangan")->fetchAll();
    $lapangan = array_map(function($r) {
        return [
            'id' => (int)$r['id'],
            'nama' => $r['nama'],
            'jenis' => $r['jenis'],
            'aktif' => (bool)$r['aktif'],
            'buka' => (int)$r['buka'],
            'tutup' => (int)$r['tutup'],
            'tarif' => [
                'biasa' => (int)$r['tarif_biasa'],
                'sabtu' => (int)$r['tarif_sabtu'],
                'minggu' => (int)$r['tarif_minggu'],
            ]
        ];
    }, $lapRows);

    $booking = $pdo->query("SELECT * FROM booking")->fetchAll();
    foreach ($booking as &$b) {
        $b['id'] = (int)$b['id'];
        $b['user_id'] = (int)$b['user_id'];
        $b['lapangan_id'] = (int)$b['lapangan_id'];
        $b['durasi'] = (int)$b['durasi'];
        $b['total'] = (int)$b['total'];
        $b['batas_bayar'] = (int)$b['batas_bayar'];
        $b['dibuat'] = (int)$b['dibuat'];
    }

    $pembayaran = $pdo->query("SELECT * FROM pembayaran")->fetchAll();
    foreach ($pembayaran as &$p) {
        $p['id'] = (int)$p['id'];
        $p['booking_id'] = (int)$p['booking_id'];
        $p['jumlah'] = (int)$p['jumlah'];
    }

    $blokir = $pdo->query("SELECT * FROM blokir")->fetchAll();
    foreach ($blokir as &$k) {
        $k['id'] = (int)$k['id'];
        $k['lapangan_id'] = (int)$k['lapangan_id'];
    }

    echo json_encode([
        'ok' => true,
        'users' => $users,
        'lapangan' => $lapangan,
        'booking' => $booking,
        'pembayaran' => $pembayaran,
        'blokir' => $blokir
    ]);
    exit;
}

if ($action === 'sync' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sinkronisasi perubahan data ke MySQL secara aman
    $pdo->beginTransaction();
    try {
        if (isset($input['users'])) {
            $stmt = $pdo->prepare("INSERT INTO users (id, nama, email, hp, password, role) VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE nama=VALUES(nama), hp=VALUES(hp), password=VALUES(password), role=VALUES(role)");
            foreach ($input['users'] as $u) {
                $stmt->execute([$u['id'], $u['nama'], $u['email'], $u['hp'] ?? '', $u['password'], $u['role']]);
            }
        }
        if (isset($input['lapangan'])) {
            $ids = array_column($input['lapangan'], 'id');
            if ($ids) {
                $in = implode(',', array_map('intval', $ids));
                $pdo->exec("DELETE FROM lapangan WHERE id NOT IN ($in)");
            }
            $stmt = $pdo->prepare("INSERT INTO lapangan (id, nama, jenis, aktif, buka, tutup, tarif_biasa, tarif_sabtu, tarif_minggu)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE nama=VALUES(nama), jenis=VALUES(jenis), aktif=VALUES(aktif), buka=VALUES(buka), tutup=VALUES(tutup),
                tarif_biasa=VALUES(tarif_biasa), tarif_sabtu=VALUES(tarif_sabtu), tarif_minggu=VALUES(tarif_minggu)");
            foreach ($input['lapangan'] as $l) {
                $stmt->execute([
                    $l['id'], $l['nama'], $l['jenis'], $l['aktif'] ? 1 : 0, $l['buka'], $l['tutup'],
                    $l['tarif']['biasa'], $l['tarif']['sabtu'], $l['tarif']['minggu']
                ]);
            }
        }
        if (isset($input['booking'])) {
            $stmt = $pdo->prepare("INSERT INTO booking (id, user_id, lapangan_id, tanggal, jam_mulai, jam_selesai, durasi, total, nama, hp, catatan, status, catatan_admin, batas_bayar, dibuat)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status=VALUES(status), catatan_admin=VALUES(catatan_admin)");
            foreach ($input['booking'] as $b) {
                $stmt->execute([
                    $b['id'], $b['user_id'], $b['lapangan_id'], $b['tanggal'], $b['jam_mulai'], $b['jam_selesai'],
                    $b['durasi'], $b['total'], $b['nama'], $b['hp'], $b['catatan'] ?? '', $b['status'],
                    $b['catatan_admin'] ?? '', $b['batas_bayar'], $b['dibuat']
                ]);
            }
        }
        if (isset($input['pembayaran'])) {
            $stmt = $pdo->prepare("INSERT INTO pembayaran (id, booking_id, jumlah, status, bukti)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status=VALUES(status), bukti=VALUES(bukti)");
            foreach ($input['pembayaran'] as $p) {
                $stmt->execute([$p['id'], $p['booking_id'], $p['jumlah'], $p['status'], $p['bukti'] ?? null]);
            }
        }
        if (isset($input['blokir'])) {
            $pdo->exec("DELETE FROM blokir");
            $stmt = $pdo->prepare("INSERT INTO blokir (id, lapangan_id, tanggal, mulai, selesai, ket) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($input['blokir'] as $k) {
                $stmt->execute([$k['id'], $k['lapangan_id'], $k['tanggal'], $k['mulai'], $k['selesai'], $k['ket'] ?? '']);
            }
        }
        $pdo->commit();
        echo json_encode(['ok' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Endpoint tidak dikenal']);