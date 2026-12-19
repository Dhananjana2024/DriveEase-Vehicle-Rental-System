<?php
require __DIR__ . '/config.php';
require __DIR__ . '/photos.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
function query($sql, $args = [])
{
    global $db;
    $s = $db->prepare($sql);
    $s->execute($args);
    return $s;
}
function row($sql, $args = [])
{
    return query($sql, $args)->fetch();
}
function check($ok, $msg = 'Access denied.')
{
    if (!$ok) throw new DomainException($msg);
}
function go($page, $msg = '')
{
    if ($msg) $_SESSION['notice'] = $msg;
    header('Location: index.php?p=' . $page);
    exit;
}
function field($key, $limit = 100, $optional = false)
{
    $s = trim($_POST[$key] ?? '');
    check(($optional || $s !== '') && strlen($s) <= $limit, "Check the $key field.");
    return $s;
}
function number($key, $min, $max)
{
    $n = filter_var(field($key), FILTER_VALIDATE_INT);
    check($n !== false && $n >= $min && $n <= $max, "Invalid $key.");
    return $n;
}
function rentalDate($key)
{
    $s = field($key, 10);
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
    check($d && $d->format('Y-m-d') === $s && $s >= date('Y-m-d'), 'Choose valid dates from today onward.');
    return $d;
}
function available($v, $start, $end, $except)
{
    check($v && $v['status'] === 'Active', 'Vehicle unavailable.');
    // A return and the next pickup may share a date.
    $busy = row(
        "SELECT id FROM bookings WHERE vehicle_id=? AND id<>? AND status IN ('Approved','Ongoing')
        AND pickup<? AND (due>? OR (status='Ongoing' AND due<=?)) FOR UPDATE",
        [$v['id'], $except, $end, $start, date('Y-m-d')]
    );
    check(!$busy, 'Vehicle already reserved. Choose other dates.');
}
$today = date('Y-m-d');
$user = row('SELECT * FROM users WHERE id=?', [$_SESSION['uid'] ?? 0]);
$uid = $user['id'] ?? 0;
$admin = ($user['role'] ?? '') === 'admin';
$p = $_GET['p'] ?? 'fleet';
$id = (int)($_GET['id'] ?? 0);
$tables = ['categories' => 'categories', 'fleet' => 'vehicles', 'customers' => 'users', 'bookings' => 'bookings'];
$steps = ['Pending' => ['Approved', 'Rejected'], 'Approved' => ['Ongoing', 'Cancelled'], 'Ongoing' => ['Completed']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check(hash_equals($_SESSION['token'], $_POST['token'] ?? ''), 'Refresh the page and try again.');
        $action = field('action');
        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            go('fleet');
        }
        if ($action === 'login') {
            $u = row('SELECT * FROM users WHERE email=?', [field('email', 150)]);
            check(!$uid && $u && password_verify($_POST['password'], $u['password_hash']), 'Incorrect email or password.');
            session_regenerate_id(true);
            $_SESSION = ['uid' => $u['id']];
            go('dashboard');
        }
        $db->beginTransaction();
        $dest = $action;
        switch ($action) {
            case 'register':
            case 'customers':
            case 'profile':
                if ($action === 'register') {
                    check(!$uid);
                    $id = 0;
                    $dest = 'login';
                } elseif ($action === 'profile') {
                    check($uid);
                    $id = $uid;
                } else check($admin);
                $email = field('email', 150);
                check(filter_var($email, FILTER_VALIDATE_EMAIL), 'Enter a valid email.');
                $args = [field('name'), $email, field('phone', 30, true), field('address', 200, true)];
                $set = 'name=?,email=?,phone=?,address=?';
                $password = $_POST['password'] ?? '';
                if (!$id || $password !== '') {
                    check(strlen($password) >= 8 && strlen($password) <= 72, 'Use 8 to 72 bytes for your password.');
                    $args[] = password_hash($password, PASSWORD_DEFAULT);
                    $set .= ',password_hash=?';
                }
                if ($id) {
                    if ($action === 'customers') check(row("SELECT id FROM users WHERE id=? AND role='customer'", [$id]));
                    $args[] = $id;
                    query("UPDATE users SET $set WHERE id=?", $args);
                } else query("INSERT INTO users SET $set", $args);
                break;
            case 'categories':
                check($admin);
                query(
                    $id ? 'UPDATE categories SET name=? WHERE id=?' : 'INSERT INTO categories(name) VALUES (?)',
                    $id ? [field('name'), $id] : [field('name')]
                );
                break;
            case 'fleet':
                check($admin);
                $color = field('color', 7);
                check(preg_match('/^#[a-f0-9]{6}$/i', $color), 'Invalid colour.');
                $status = field('status');
                check(in_array($status, ['Active', 'Maintenance'], true));
                if ($id) {
                    check(row('SELECT id FROM vehicles WHERE id=? FOR UPDATE', [$id]));
                    if ($status === 'Maintenance') check(!row("SELECT id FROM bookings WHERE vehicle_id=? AND status IN ('Approved','Ongoing')", [$id]), 'Resolve active rentals first.');
                }
                $args = [
                    field('name'),
                    field('plate', 20),
                    number('category_id', 1, 2147483647),
                    number('model_year', 1900, 2100),
                    field('fuel', 30),
                    field('transmission', 30),
                    number('seats', 1, 60),
                    number('rate', 1, 9999999),
                    $color,
                    field('description', 500, true),
                    $status
                ];
                $set = 'name=?,plate=?,category_id=?,model_year=?,fuel=?,transmission=?,seats=?,rate=?,color=?,description=?,status=?';
                if ($id) {
                    $args[] = $id;
                    query("UPDATE vehicles SET $set WHERE id=?", $args);
                } else query("INSERT INTO vehicles SET $set", $args);
                savePhotos($id ?: $db->lastInsertId());
                break;
            case 'bookings':
                check($uid && !$admin);
                $a = rentalDate('pickup');
                $b = rentalDate('due');
                check($b > $a, 'Return must follow pickup.');
                $v = row('SELECT * FROM vehicles WHERE id=? FOR UPDATE', [field('vehicle_id')]);
                available($v, $_POST['pickup'], $_POST['due'], $id);
                $args = [$v['id'], $a->format('Y-m-d'), $b->format('Y-m-d'), $v['rate'] * $a->diff($b)->days, $uid];
                if ($id) {
                    check(row("SELECT id FROM bookings WHERE user_id=? AND id=? AND status='Pending' FOR UPDATE", [$uid, $id]));
                    $args[] = $id;
                    query('UPDATE bookings SET vehicle_id=?,pickup=?,due=?,total=? WHERE user_id=? AND id=?', $args);
                } else query('INSERT INTO bookings(vehicle_id,pickup,due,total,user_id) VALUES(?,?,?,?,?)', $args);
                break;
            case 'transition':
                check($admin);
                $dest = 'bookings';
                $b = row('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$id]);
                $next = field('next');
                check($b && in_array($next, $steps[$b['status']] ?? [], true), 'Invalid booking change.');
                if (in_array($next, ['Approved', 'Ongoing'])) {
                    check($b['due'] > $today, 'Rental period has expired.');
                    if ($next === 'Ongoing') check($b['pickup'] <= $today, 'Wait until the pickup date.');
                    $v = row('SELECT * FROM vehicles WHERE id=? FOR UPDATE', [$b['vehicle_id']]);
                    available($v, $b['pickup'], $b['due'], $id);
                }
                query('UPDATE bookings SET status=?,returned=? WHERE id=?', [$next, $next === 'Completed' ? $today : null, $id]);
                break;
            case 'delete':
                $dest = field('resource');
                check($uid && isset($tables[$dest]) && ($admin || $dest === 'bookings'));
                $where = match ($dest) {
                    'customers' => " AND role='customer'",
                    'bookings' => $admin ? " AND status IN ('Pending','Rejected','Cancelled')" : " AND user_id=$uid AND status='Pending'",
                    default => ''
                };
                check(query("DELETE FROM " . $tables[$dest] . " WHERE id=?" . $where, [$id])->rowCount(), 'Cannot delete this record.');
                break;
            default:
                check(false);
        }
        $db->commit();
        go($dest, $action === 'register' ? 'Account created. Please sign in.' : 'Changes saved.');
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error = $e instanceof DomainException ? $e->getMessage() : 'Unable to save. Check for duplicate values or linked records.';
    }
}
