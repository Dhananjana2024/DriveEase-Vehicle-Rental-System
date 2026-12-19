<?php
require 'actions.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return 'Rs. ' . number_format($amount);
}

function linkTo($url, $title, $class = '')
{
    echo '<a class="' . $class . '" href="?p=' . h($url) . '">' . h($title) . '</a>';
}

// Include the session token with every POST form.
function startForm($action, $target = null, $class = 'panel')
{
    echo '<form class="' .
        $class .
        '" method="post" ' .
        ($action === 'fleet' ? 'enctype="multipart/form-data" ' : '') .
        ($target === null ? '' : 'action="?p=' . h($target) . '"') .
        '>
    <input type=hidden name=token value="' .
        $_SESSION['token'] .
        '"><input type=hidden name=action value="' .
        $action .
        '">';
}

function input($name, $label, $value = '', $type = 'text', $extra = 'required')
{
    echo '<label>' .
        h($label) .
        '<input name="' .
        $name .
        '" type="' .
        $type .
        '" value="' .
        h($value) .
        '" ' .
        $extra .
        '></label>';
}

function dropdown($fieldName, $label, $items, $selected)
{
    echo '<label>' . $label . '<select name="' . $fieldName . '" required>';
    foreach ($items as $key => $value) {
        echo '<option value="' .
            h($key) .
            '" ' .
            ($selected == $key ? 'selected' : '') .
            '>' .
            h($value) .
            '</option>';
    }
    echo '</select></label>';
}

function removeButton($resource, $key)
{
    startForm('delete', $resource . '&id=' . $key, 'inline');
    echo '<input type=hidden name=resource value="' .
        $resource .
        '"><button class=danger onclick="return confirm(\'Delete this record?\')">Delete</button></form>';
}

function car($vehicle)
{
    $color = h($vehicle['color']);
    $height = $vehicle['seats'] > 5 ? 36 : 51;
    echo "<svg viewBox='0 0 400 195' aria-hidden='true'>
    <ellipse cx='202' cy='164' rx='166' ry='9' fill='#182744' opacity='.14'/>
    <path fill='$color' d='M31 146Q19 138 29 108L39 88 35 78 103 $height Q156 22 228 49L295 91Q368 98 373 124L371 146Z'/>
    <path fill='#19364b' d='M62 84L110 " .
        ($height + 5) .
        " Q166 33 222 56L275 90Z'/>
    <path stroke='$color' stroke-width='8' d='M157 42L153 90'/>
    <path fill='#fff' opacity='.24' d='M40 94L310 98 275 104Z'/>
    <path fill='#142339' opacity='.35' d='M28 133H372V147H28Z'/>
    <path fill='#ffdf9b' d='M326 102L361 110 368 120 341 116Z'/>
    <path fill='#e54239' d='M31 99H64L53 115H27Z'/>
    <path stroke='#19364b' stroke-width='4' d='M125 104h16m31 0h16'/>";
    foreach ([94, 303] as $x) {
        echo "<circle cx='$x' cy='140' r='30' fill='#172332'/><circle cx='$x' cy='140' r='17' fill='#dce5e9'/><circle cx='$x' cy='140' r='10' fill='#71808c'/>";
    }
    echo '</svg>';
}

// Build the menu for the current role.
$nav = ['fleet' => 'Vehicles'];
if ($uid) {
    $nav += ['dashboard' => 'Dashboard', 'bookings' => $admin ? 'Bookings' : 'My bookings'];
}
if ($admin) {
    $nav += ['categories' => 'Categories', 'customers' => 'Customers', 'reports' => 'Reports'];
}
$nav += $uid ? ['profile' => 'Profile'] : ['login' => 'Sign in', 'register' => 'Register'];
$nav += ['about' => 'About', 'contact' => 'Contact'];
if (!isset($nav[$p]) && !($p === 'reserve' && $uid && !$admin)) {
    go('fleet');
}
$categories = query('SELECT id,name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);

// Load the existing record only when editing.
$edit = isset($_GET['edit']);
$record = [];
if ($edit && $admin && in_array($p, ['fleet', 'categories', 'customers']) && $id) {
    $record = row('SELECT * FROM ' . $tables[$p] . ' WHERE id=?', [$id]);
    if (!$record || ($p === 'customers' && $record['role'] !== 'customer')) {
        go($p);
    }
}
if ($p === 'profile') {
    $record = $user;
}

// Customers can only see their own rental history.
$filter = $admin ? '' : ' WHERE b.user_id=' . (int) $uid;
?>
<!doctype html>
<html lang=en>
<meta charset=utf-8>
<meta name=viewport content="width=device-width, initial-scale=1">
<title>DriveEase | <?= h($nav[$p] ?? 'Reserve') ?></title>
<link rel=stylesheet href="style.css">

<body>
    <header>
        <nav><a class=logo href="index.php">Drive<span>Ease</span></a>
            <?php
            foreach ($nav as $key => $label) {
                if (!in_array($key, ['about', 'contact'])) {
                    linkTo($key, $label, $key === $p ? 'active' : '');
                }
            }
            if ($uid) {
                startForm('logout', null, 'inline');
                echo '<button>Sign out</button></form>';
            }
            ?>
        </nav>
    </header>
    <main>
        <?php
        if (isset($error)) {
            echo '<p class=error>' . h($error) . '</p>';
        }
        if (isset($_SESSION['notice'])) {
            echo '<p class=notice>' . h($_SESSION['notice']) . '</p>';
            unset($_SESSION['notice']);
        }

        // Render the requested page.
        if ($p === 'login') {
            startForm('login');
            echo '<h1>Sign in</h1>';
            input('email', 'Email', '', 'email');
            input('password', 'Password', '', 'password');
            echo '<button>Sign in</button> ';
            linkTo('register', 'Create account');
            echo '</form>';
        } elseif (in_array($p, ['register', 'profile']) || ($p === 'customers' && $edit)) {
            startForm($p);
            echo '<h1>' .
                ($p === 'register'
                    ? 'Create account'
                    : ($p === 'profile'
                        ? 'Your profile'
                        : 'Customer details')) .
                '</h1>';
            input('name', 'Full name', $record['name'] ?? '');
            input('email', 'Email', $record['email'] ?? '', 'email');
            input('phone', 'Phone', $record['phone'] ?? '', 'tel', '');
            input('address', 'Address', $record['address'] ?? '', 'text', '');
            input(
                'password',
                $record ? 'New password (leave blank to keep current)' : 'Password (8+ characters)',
                '',
                'password',
                'minlength=8 maxlength=72 ' . ($record ? '' : 'required'),
            );
            echo '<button>' . ($p === 'register' ? 'Register' : 'Save changes') . '</button></form>';
        } elseif ($p === 'fleet' && $edit && $admin) {
            startForm('fleet');
            echo '<h1>Vehicle details</h1><div class=pair>';
            input('name', 'Make and model', $record['name'] ?? '');
            input('plate', 'Registration number', $record['plate'] ?? '');
            dropdown('category_id', 'Category', $categories, $record['category_id'] ?? 0);
            input('model_year', 'Year', $record['model_year'] ?? date('Y'), 'number');
            input('fuel', 'Fuel', $record['fuel'] ?? 'Petrol');
            input('transmission', 'Transmission', $record['transmission'] ?? 'Automatic');
            input('seats', 'Seats', $record['seats'] ?? 5, 'number');
            input('rate', 'Daily rate (Rs.)', $record['rate'] ?? '', 'number');
            input('color', 'Body colour', $record['color'] ?? '#128880', 'color');
            dropdown(
                'status',
                'Status',
                ['Active' => 'Active', 'Maintenance' => 'Maintenance'],
                $record['status'] ?? '',
            );
            echo '</div>';
            input('description', 'Description', $record['description'] ?? '', 'text', '');
            photoFields($record['id'] ?? 0);
            echo '<button>Save vehicle</button></form>';
        } elseif ($p === 'fleet') {
            $search = trim($_GET['q'] ?? '');
            $categoryId = (int) ($_GET['cat'] ?? 0);
            echo '<section class=hero><small>DRIVEEASE &nbsp; / &nbsp; SRI LANKA</small><h1>Find your next ride.</h1>Daily rentals · Pay at pickup · Kandy</section>';
            echo '<form class=bar><input aria-label="Search vehicles" name=q placeholder="Search make or model" value="' .
                h($search) .
                '"><select aria-label="Category" name=cat><option value=0>All categories</option>';
            foreach ($categories as $key => $value) {
                echo '<option value="' .
                    $key .
                    '" ' .
                    ($categoryId === $key ? 'selected' : '') .
                    '>' .
                    h($value) .
                    '</option>';
            }
            echo '</select><button>Search</button>';
            linkTo('fleet', 'Reset');
            echo '</form>';
            $cars = query('SELECT * FROM vehicles WHERE name LIKE ? AND (?=0 OR category_id=?) ORDER BY id', [
                "%$search%",
                $categoryId,
                $categoryId,
            ])->fetchAll();
            echo '<div class=line><h2>Our fleet · ' . count($cars) . '</h2>';
            if ($admin) {
                linkTo('fleet&edit', '+ Add vehicle', 'btn');
            }
            echo '</div><div class=grid>';
            foreach ($cars as $vehicle) {
                $key = $vehicle['id'];
                echo '<article><div class=art><small>' .
                    h($categories[$vehicle['category_id']]) .
                    ' · ' .
                    $vehicle['model_year'] .
                    '</small>';
                vehicleGallery($vehicle);
                echo '</div><section><h2>' .
                    h($vehicle['name']) .
                    '</h2><p>' .
                    h(
                        $vehicle['fuel'] .
                            ' · ' .
                            $vehicle['transmission'] .
                            ' · ' .
                            $vehicle['seats'] .
                            ' seats',
                    ) .
                    '</p>';
                echo '<details><summary>Vehicle details</summary><p>' .
                    h($vehicle['plate'] . ' · ' . $vehicle['description']) .
                    '</p>';
                foreach (
                    query(
                        "SELECT pickup,due FROM bookings WHERE vehicle_id=? AND status IN ('Approved','Ongoing') AND (due>? OR status='Ongoing')",
                        [$key, $today],
                    )
                    as $period
                ) {
                    echo '<p>Reserved ' . h($period['pickup'] . ' → ' . $period['due']) . '</p>';
                }
                echo '</details><div class=line><b>' . money($vehicle['rate']) . ' / day</b>';
                if ($vehicle['status'] !== 'Active') {
                    echo 'Maintenance';
                } elseif (!$admin) {
                    linkTo(
                        $uid ? 'reserve&vehicle=' . $key : 'login',
                        $uid ? 'Book now' : 'Sign in to book',
                        'btn',
                    );
                }
                echo '</div>';
                if ($admin) {
                    linkTo('fleet&edit&id=' . $key, 'Edit');
                    removeButton('fleet', $key);
                }
                echo '</section></article>';
            }
            echo '</div>';
        } elseif ($p === 'reserve') {

            if ($id) {
                $record = row("SELECT * FROM bookings WHERE id=? AND user_id=? AND status='Pending'", [
                    $id,
                    $uid,
                ]);
                if (!$record) {
                    exit('Pending booking unavailable.');
                }
            }
            $cars = query("SELECT * FROM vehicles WHERE status='Active'")->fetchAll();
            $options = [];
            $rates = [];
            foreach ($cars as $vehicle) {
                $options[$vehicle['id']] =
                    $vehicle['name'] . ' · ' . $vehicle['plate'] . ' · ' . money($vehicle['rate']) . '/day';
                $rates[$vehicle['id']] = $vehicle['rate'];
            }
            startForm('bookings');
            echo '<h1>Reserve a vehicle</h1>';
            dropdown('vehicle_id', 'Vehicle', $options, $record['vehicle_id'] ?? ($_GET['vehicle'] ?? 0));
            input('pickup', 'Pickup date', $record['pickup'] ?? $today, 'date', "required min=$today");
            input(
                'due',
                'Return date',
                $record['due'] ?? date('Y-m-d', strtotime('+1 day')),
                'date',
                "required min=$today",
            );
            echo '<p id=quote></p><p>Pay at pickup in Kandy. Your request needs admin approval.</p><button>Save request</button></form>';
        ?>
            <script>
                const rates = <?= json_encode($rates) ?>;
                const form = document.querySelector('.panel');

                function quote() {
                    const days = (form.due.valueAsNumber - form.pickup.valueAsNumber) / 86400000;
                    document.querySelector('#quote').textContent = days > 0 && form.vehicle_id.value ?
                        days + ' day(s) · Rs. ' + (days * rates[form.vehicle_id.value]).toLocaleString('en-US') :
                        'Select a vehicle and valid rental dates.';
                }

                form.oninput = quote;
                quote();
            </script>
        <?php
        } elseif ($p === 'customers' || $p === 'categories') {
            echo '<div class=line><h1>' . $nav[$p] . '</h1>';
            linkTo($p . '&edit', '+ Add new', 'btn');
            echo '</div>';
            if ($p === 'categories' && $edit) {
                startForm($p);
                input('name', 'Category name', $record['name'] ?? '');
                echo '<button>Save category</button></form>';
            }
            foreach (
                query(
                    $p === 'categories'
                        ? 'SELECT * FROM categories ORDER BY id'
                        : "SELECT * FROM users WHERE role='customer' ORDER BY id",
                )
                as $item
            ) {
                echo '<article class=line><b>' .
                    h($item['name']) .
                    '</b>' .
                    h(($item['email'] ?? '') . ' ' . ($item['phone'] ?? ''));
                linkTo($p . '&edit&id=' . $item['id'], 'Edit');
                removeButton($p, $item['id']);
                echo '</article>';
            }
        } elseif ($p === 'dashboard' || $p === 'reports') {
            echo '<h1>' . ($admin ? $nav[$p] : 'Welcome, ' . h($user['name'])) . '</h1><div class=grid>';
            foreach (['Pending', 'Approved', 'Ongoing', 'Completed', 'Rejected', 'Cancelled'] as $value) {
                $count = row(
                    "SELECT COUNT(*) n FROM bookings b $filter " . ($admin ? 'WHERE' : 'AND') . ' status=?',
                    [$value],
                )['n'];
                echo "<article class=line>$value<h2>$count</h2></article>";
            }
            echo '</div>';
            linkTo('bookings', 'View bookings →', 'btn');
            if ($admin) {
                $sum = row("SELECT SUM(total) amount FROM bookings WHERE status IN ('Ongoing','Completed')")['amount'];
                echo '<h2>Rental revenue · ' .
                    money($sum) .
                    '</h2><p>Assumes payment in full at pickup. Grouped by scheduled pickup month.</p>';
                foreach (
                    query(
                        "SELECT LEFT(pickup,7) m,COUNT(*) n,SUM(total) amount FROM bookings WHERE status IN ('Ongoing','Completed') GROUP BY LEFT(pickup,7) ORDER BY m DESC",
                    )
                    as $value
                ) {
                    echo '<article class=line>' .
                        $value['m'] .
                        ' · ' .
                        $value['n'] .
                        ' rentals<b>' .
                        money($value['amount']) .
                        '</b></article>';
                }
            }
        } elseif ($p === 'bookings') {
            echo '<h1>' . $nav[$p] . '</h1>';
            $list = query(
                "SELECT b.*,u.name customer,u.phone,u.email,v.name,v.plate FROM bookings b JOIN users u ON u.id=b.user_id JOIN vehicles v ON v.id=b.vehicle_id $filter ORDER BY b.id DESC",
            )->fetchAll();
            if (!$list) {
                echo '<p>No bookings yet.</p>';
            }
            foreach ($list as $booking) {
                $key = $booking['id'];
                $status = $booking['status'];
                echo '<article><section><div class=line><h2>#' .
                    $key .
                    ' · ' .
                    h($booking['name'] . ' / ' . $booking['plate']) .
                    '</h2><small>' .
                    $status .
                    '</small></div>';
                if ($admin) {
                    echo h($booking['customer'] . ' · ' . $booking['email'] . ' · ' . $booking['phone']);
                }
                echo '<p>' .
                    $booking['pickup'] .
                    ' → ' .
                    $booking['due'] .
                    ' · ' .
                    money($booking['total']) .
                    ($booking['returned'] ? ' · Returned ' . $booking['returned'] : '') .
                    '</p>';
                if ($admin) {
                    foreach ($steps[$status] ?? [] as $next) {
                        startForm('transition', 'bookings&id=' . $key, 'inline');
                        echo '<button name=next value="' .
                            $next .
                            '">' .
                            [
                                'Ongoing' => 'Record pickup',
                                'Completed' => 'Record return',
                                'Approved' => 'Approve',
                                'Rejected' => 'Reject',
                                'Cancelled' => 'Cancel',
                            ][$next] .
                            '</button></form>';
                    }
                } elseif ($status === 'Pending') {
                    linkTo('reserve&id=' . $key, 'Edit dates', 'btn');
                }
                if ($status === 'Pending' || ($admin && in_array($status, ['Rejected', 'Cancelled']))) {
                    removeButton('bookings', $key);
                }
                echo '</section></article>';
            }
        } elseif ($p === 'about') {
            echo '<h1>About DriveEase</h1><p>Explore Sri Lanka with daily car rentals from Kandy. Request dates online and check My bookings for approval before pickup.</p>';
        } else {
            echo '<h1>Contact</h1><p>Kandy rental desk · contact@driveease.test (demo address)</p>';
        }
        ?>
    </main>
    <footer>DriveEase &nbsp; · &nbsp; <a href="?p=about">About</a> &nbsp; <a href="?p=contact">Contact</a></footer>
</body>

</html>