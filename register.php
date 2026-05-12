<?php
declare(strict_types=1);
session_start();

header('X-Content-Type-Options: nosniff');

$filieres = [
    'info' => 'Informatique',
    'math' => 'Mathématiques',
    'phys' => 'Physique',
    'chim' => 'Chimie',
    'eco' => 'Économie',
    'droit' => 'Droit',
    'med' => 'Médecine',
];

$niveaux = [
    'l1' => 'Licence 1',
    'l2' => 'Licence 2',
    'l3' => 'Licence 3',
    'm1' => 'Master 1',
    'm2' => 'Master 2',
];

function field_string(string $key, int $max = 5000): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    if (mb_strlen($v) > $max) {
        $v = mb_substr($v, 0, $max);
    }
    return $v;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html', true, 303);
    exit;
}

$tokenIn = $_POST['csrf_token'] ?? '';
$tokenSess = $_SESSION['csrf_token'] ?? '';
if (!is_string($tokenIn) || $tokenIn === '' || !hash_equals($tokenSess, $tokenIn)) {
    http_response_code(403);
    echo 'Session invalide ou expirée. Rechargez la page.';
    exit;
}

$errors = [];

$prenom = field_string('prenom', 80);
$nom = field_string('nom', 80);
$email = field_string('email', 120);
$telephone = field_string('telephone', 30);
$dateN = field_string('date_naissance', 10);
$filiere = field_string('filiere', 20);
$niveau = field_string('niveau', 10);
$message = field_string('message', 2000);
$charte = isset($_POST['charte']) && $_POST['charte'] === '1';

if ($prenom === '' || mb_strlen($prenom) < 2) {
    $errors[] = 'Prénom invalide.';
}
if ($nom === '' || mb_strlen($nom) < 2) {
    $errors[] = 'Nom invalide.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'E-mail invalide.';
}
if ($telephone === '' || !preg_match('/^[0-9+\s().-]{8,20}$/', $telephone)) {
    $errors[] = 'Téléphone invalide.';
}
if ($dateN === '') {
    $errors[] = 'Date de naissance manquante.';
} else {
    $d = DateTime::createFromFormat('Y-m-d', $dateN);
    if (!$d || $d->format('Y-m-d') !== $dateN) {
        $errors[] = 'Date de naissance invalide.';
    } elseif ($d > new DateTime('today')) {
        $errors[] = 'La date de naissance ne peut pas être dans le futur.';
    }
}
if ($filiere === '' || !isset($filieres[$filiere])) {
    $errors[] = 'Filière non reconnue.';
}
if ($niveau === '' || !isset($niveaux[$niveau])) {
    $errors[] = 'Niveau non reconnu.';
}
if (!$charte) {
    $errors[] = 'Vous devez accepter la charte.';
}

if ($errors !== []) {
    http_response_code(422);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Erreur</title></head><body>';
    echo '<h1>Inscription refusée</h1><ul>';
    foreach ($errors as $e) {
        echo '<li>' . htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul><p><a href="inscription.html">Retour au formulaire</a></p></body></html>';
    exit;
}

$dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}

$record = [
    'date' => gmdate('c'),
    'prenom' => $prenom,
    'nom' => $nom,
    'email' => $email,
    'telephone' => $telephone,
    'date_naissance' => $dateN,
    'filiere' => $filieres[$filiere],
    'niveau' => $niveaux[$niveau],
    'message' => $message,
];

$file = $dataDir . DIRECTORY_SEPARATOR . 'inscriptions.jsonl';
$line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
file_put_contents($file, $line, FILE_APPEND | LOCK_EX);

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header('Location: inscription.html?ok=1', true, 303);
exit;
