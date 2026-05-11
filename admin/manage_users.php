<?php
/**
 * Admin — Manage Users
 */
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();

$db = getDB();

// Handle toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $uid = (int) $_POST['toggle_id'];
    if ($uid !== (int) $_SESSION['user_id']) {
        $cur = $db->prepare("SELECT status FROM users WHERE id=?");
        $cur->execute([$uid]);
        $u = $cur->fetch();
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        $db->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new, $uid]);
    }
    redirect('/Smart Parking Management System/admin/manage_users.php');
}

$users = $db->query("
    SELECT u.id, u.name, u.email, u.phone, u.role, u.status, u.created_at,
           COUNT(b.id) AS booking_count
    FROM users u
    LEFT JOIN bookings b ON b.user_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Manage Users — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
</head>

<body>
    <div id="toast-container"></div>
    <div class="layout">
        <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <div class="topbar-title">
                    <h2>Manage Users</h2>
                    <p>View and manage registered users</p>
                </div>
            </div>
            <div class="page-content">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">All Users (
                            <?= count($users) ?>)
                        </h3>
                    </div>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Bookings</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>
                                            <?= $u['id'] ?>
                                        </td>
                                        <td>
                                            <div style="display:flex;align-items:center;gap:10px">
                                                <div
                                                    style="width:32px;height:32px;background:linear-gradient(135deg,var(--primary),var(--secondary));border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8rem">
                                                    <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                                </div>
                                                <?= sanitize($u['name']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?= sanitize($u['email']) ?>
                                        </td>
                                        <td>
                                            <?= sanitize($u['phone'] ?? '—') ?>
                                        </td>
                                        <td><span
                                                class="badge <?= $u['role'] === 'admin' ? 'badge-primary' : 'badge-info' ?>">
                                                <?= ucfirst($u['role']) ?>
                                            </span></td>
                                        <td>
                                            <?= $u['booking_count'] ?>
                                        </td>
                                        <td><span
                                                class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                                <?= ucfirst($u['status']) ?>
                                            </span></td>
                                        <td>
                                            <?= date('d M Y', strtotime($u['created_at'])) ?>
                                        </td>
                                        <td>
                                            <?php if ($u['id'] !== (int) $_SESSION['user_id']): ?>
                                                <form method="POST" style="display:inline">
                                                    <input type="hidden" name="toggle_id" value="<?= $u['id'] ?>">
                                                    <button type="submit"
                                                        class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>">
                                                        <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.8rem">(You)</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="/Smart Parking Management System/assets/js/main.js"></script>
</body>

</html>