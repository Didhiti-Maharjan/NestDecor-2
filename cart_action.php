<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'add' && isset($_POST['product_id'])) {
    $pid      = (int)$_POST['product_id'];
    $qty      = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
    $redirect = $_POST['redirect'] ?? 'cart.php';
    $chk = mysqli_prepare($conn, "SELECT id, quantity FROM cart WHERE user_id=? AND product_id=?");
    mysqli_stmt_bind_param($chk, "ii", $user_id, $pid);
    mysqli_stmt_execute($chk);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
    if ($row) {
        $nq  = $row['quantity'] + $qty;
        $upd = mysqli_prepare($conn, "UPDATE cart SET quantity=? WHERE id=?");
        mysqli_stmt_bind_param($upd, "ii", $nq, $row['id']);
        mysqli_stmt_execute($upd);
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES (?,?,?)");
        mysqli_stmt_bind_param($ins, "iii", $user_id, $pid, $qty);
        mysqli_stmt_execute($ins);
    }
    header("Location: $redirect"); exit();
}

if ($action === 'remove' && isset($_GET['cart_id'])) {
    $cid = (int)$_GET['cart_id'];
    $del = mysqli_prepare($conn, "DELETE FROM cart WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($del, "ii", $cid, $user_id);
    mysqli_stmt_execute($del);
    header("Location: cart.php"); exit();
}

if ($action === 'update' && isset($_POST['cart_id'], $_POST['quantity'])) {
    $cid = (int)$_POST['cart_id'];
    $qty = (int)$_POST['quantity'];
    if ($qty < 1) {
        $del = mysqli_prepare($conn, "DELETE FROM cart WHERE id=? AND user_id=?");
        mysqli_stmt_bind_param($del, "ii", $cid, $user_id);
        mysqli_stmt_execute($del);
    } else {
        $upd = mysqli_prepare($conn, "UPDATE cart SET quantity=? WHERE id=? AND user_id=?");
        mysqli_stmt_bind_param($upd, "iii", $qty, $cid, $user_id);
        mysqli_stmt_execute($upd);
    }
    header("Location: cart.php"); exit();
}

if ($action === 'checkout') {
    $iq = mysqli_prepare($conn, "SELECT c.quantity, p.price, p.id as product_id FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
    mysqli_stmt_bind_param($iq, "i", $user_id);
    mysqli_stmt_execute($iq);
    $rows  = mysqli_fetch_all(mysqli_stmt_get_result($iq), MYSQLI_ASSOC);
    $total = array_sum(array_map(fn($r) => $r['price'] * $r['quantity'], $rows));

    if (empty($rows)) { header("Location: cart.php"); exit(); }

    $ord = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_amount) VALUES (?,?)");
    mysqli_stmt_bind_param($ord, "id", $user_id, $total);
    mysqli_stmt_execute($ord);
    $order_id = mysqli_insert_id($conn);

    foreach ($rows as $r) {
        $oi = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($oi, "iiid", $order_id, $r['product_id'], $r['quantity'], $r['price']);
        mysqli_stmt_execute($oi);
    }

    $clr = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id=?");
    mysqli_stmt_bind_param($clr, "i", $user_id);
    mysqli_stmt_execute($clr);
    header("Location: cart.php?ordered=1"); exit();
}

header("Location: home.php"); exit();
?>
