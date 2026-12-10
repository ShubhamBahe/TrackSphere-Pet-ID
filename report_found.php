<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(''); }
csrf_check();

$token = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)($_POST['t'] ?? '')));
$back  = 'p.php?t=' . $token . '#report';

$st = db()->prepare('SELECT p.id FROM qr_tokens q JOIN pets p ON p.id = q.pet_id WHERE q.token = ? AND q.is_active = 1');
$st->execute([$token]);
$pet = $st->fetch();
if (!$pet) { flash('This tag is no longer active.', 'err'); redirect(''); }

// spam trap: real people never fill this hidden field
if (trim((string)($_POST['website'] ?? '')) !== '') { flash('Thank you. The owner has been notified.'); redirect($back); }

$name    = mb_substr(trim((string)($_POST['finder_name'] ?? '')), 0, 120);
$phone   = mb_substr(trim((string)($_POST['finder_phone'] ?? '')), 0, 30);
$message = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 600);

if ($message === '') { flash('Please write a short message for the owner.', 'err'); redirect($back); }
if ($phone !== '' && strlen(preg_replace('/\D/', '', $phone)) < 7) { flash('That phone number looks too short. Fix it or leave it empty.', 'err'); redirect($back); }

$lat = $lng = null;
if (($_POST['lat'] ?? '') !== '' && ($_POST['lng'] ?? '') !== '') {
    $la = filter_var($_POST['lat'], FILTER_VALIDATE_FLOAT);
    $lo = filter_var($_POST['lng'], FILTER_VALIDATE_FLOAT);
    if ($la !== false && $lo !== false && abs($la) <= 90 && abs($lo) <= 180) { $lat = $la; $lng = $lo; }
}

// limit: 3 reports per hour per device/network for each pet
$ip = client_hash();
$st = db()->prepare('SELECT COUNT(*) FROM found_reports WHERE pet_id = ? AND ip_hash = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
$st->execute([$pet['id'], $ip]);
if ((int)$st->fetchColumn() >= 3) { flash('You have already sent several messages. The owner has them. Please wait a while before sending more.', 'err'); redirect($back); }

db()->prepare(
    'INSERT INTO found_reports (pet_id, finder_name, finder_phone, message, latitude, longitude, ip_hash) VALUES (?,?,?,?,?,?,?)'
)->execute([$pet['id'], $name, $phone, $message, $lat, $lng, $ip]);

flash('Thank you. The owner has been notified.');
redirect($back);
