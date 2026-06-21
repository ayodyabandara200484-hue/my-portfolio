<?php
// config.php - Database Connection File

$servername = "localhost";
$username   = "root";        // Default XAMPP username
$password   = "";            // Default XAMPP password is empty
$dbname     = "freshbloom_db";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for proper Sinhala/English support
$conn->set_charset("utf8mb4");
?>

<?php
// cart.php  –  Add / update / remove / fetch cart items
// Called via fetch() from shop.html (JSON API)

session_start();
header('Content-Type: application/json');
include 'config.php';

// ── helpers ──────────────────────────────────────────────────────────────────
function json_out($ok, $data = []) {
    echo json_encode(array_merge(['success' => $ok], $data));
    exit;
}

// ── auth guard ───────────────────────────────────────────────────────────────
if (empty($_SESSION['isLoggedIn']) || empty($_SESSION['user_id'])) {
    json_out(false, ['message' => 'not_logged_in']);
}
$user_id = (int) $_SESSION['user_id'];

// ── route on action ──────────────────────────────────────────────────────────
$action = $_GET['action'] ?? '';

switch ($action) {

    // ── GET cart ──────────────────────────────────────────────────────────────
    case 'get':
        $sql  = "SELECT c.id, p.name, p.price, p.image_url, c.quantity
                 FROM cart c
                 JOIN products p ON p.id = c.product_id
                 WHERE c.user_id = ?
                 ORDER BY c.added_at";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        json_out(true, ['cart' => $rows]);

    // ── ADD / UPDATE ──────────────────────────────────────────────────────────
    case 'add':
        $body       = json_decode(file_get_contents('php://input'), true);
        $product_id = (int)($body['product_id'] ?? 0);
        $qty        = max(1, (int)($body['quantity'] ?? 1));

        if (!$product_id) json_out(false, ['message' => 'invalid_product']);

        // Upsert: insert or increment quantity
        $sql  = "INSERT INTO cart (user_id, product_id, quantity)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $user_id, $product_id, $qty);
        $stmt->execute();
        json_out(true, ['message' => 'added']);

    // ── UPDATE quantity directly ───────────────────────────────────────────────
    case 'update':
        $body       = json_decode(file_get_contents('php://input'), true);
        $product_id = (int)($body['product_id'] ?? 0);
        $qty        = max(1, (int)($body['quantity'] ?? 1));

        $sql  = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $qty, $user_id, $product_id);
        $stmt->execute();
        json_out(true, ['message' => 'updated']);

    // ── REMOVE one item ───────────────────────────────────────────────────────
    case 'remove':
        $body       = json_decode(file_get_contents('php://input'), true);
        $product_id = (int)($body['product_id'] ?? 0);

        $sql  = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $user_id, $product_id);
        $stmt->execute();
        json_out(true, ['message' => 'removed']);

    // ── CLEAR entire cart ─────────────────────────────────────────────────────
    case 'clear':
        $sql  = "DELETE FROM cart WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        json_out(true, ['message' => 'cleared']);

    default:
        json_out(false, ['message' => 'unknown_action']);
}
?>

<?php
// session_status.php  –  Returns JSON with current login state
// Called by shop.html JS to show username / logout link

session_start();
header('Content-Type: application/json');

if (!empty($_SESSION['isLoggedIn']) && !empty($_SESSION['username'])) {
    echo json_encode([
        'loggedIn' => true,
        'username' => htmlspecialchars($_SESSION['username']),
        'user_id'  => (int) $_SESSION['user_id']
    ]);
} else {
    echo json_encode(['loggedIn' => false]);
}
?>
