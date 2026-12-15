<?php
/*
 * admin_users.php
 * An admin sees all users and blocks or unblocks accounts (FR-17).
 *   admin_users.php?role=manager -> only managers
 */

require_once "includes/init.php";

// Proxy + role check: only admins
$user = requireRole("admin");

$role   = $_GET['role'] ?? "";
$backTo = "admin_users.php?role=" . urlencode($role);

// "Block" or "Unblock" button
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $userId  = (int) ($_POST['user_id'] ?? 0);
    $blocked = (($_POST['action'] ?? "") == "block") ? 1 : 0;

    finishWith(Account::setBlocked($user->getId(), $userId, $blocked), $backTo);
}

$users = Account::getAll($role);

// Filter buttons: value => label
$filters = ["" => "All", "customer" => "Customers", "manager" => "Managers", "admin" => "Admins"];

$pageTitle = "Users";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="page-title mb-0">Users</h1>
        <div class="btn-group">
            <?php foreach ($filters as $value => $label): ?>
                <a href="admin_users.php?role=<?php echo e($value); ?>"
                   class="btn btn-sm <?php echo ($role == $value) ? 'btn-brand' : 'btn-outline-secondary'; ?>">
                    <?php echo e($label); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="panel">
        <?php if (count($users) == 0): ?>
            <p class="text-muted mb-0">No users found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Account</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo e($u['name']); ?></td>
                                <td><?php echo e($u['email']); ?></td>
                                <td><?php echo e($u['phone']); ?></td>
                                <td><span class="badge role-badge role-<?php echo e($u['role']); ?>"><?php echo e(ucfirst($u['role'])); ?></span></td>
                                <td><?php echo formatDate($u['created_at']); ?></td>
                                <td>
                                    <?php if ($u['is_blocked'] == 1): ?>
                                        <span class="badge text-bg-danger">Blocked</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <!-- Admins cannot be blocked -->
                                    <?php if ($u['role'] != "admin"): ?>
                                        <form method="POST" action="<?php echo e($backTo); ?>" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo e($u['user_id']); ?>">
                                            <?php if ($u['is_blocked'] == 1): ?>
                                                <button type="submit" name="action" value="unblock" class="btn btn-sm btn-outline-success">Unblock</button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="block" class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Block this user? They will be logged out.');">Block</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
