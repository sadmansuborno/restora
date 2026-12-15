<?php
/*
 * includes/restaurant_picker.php
 * Dropdown for managers with more than one restaurant, used on
 * manage_tables.php and manage_menu.php.
 * The page must set $restaurant (the chosen one) and $user before including it.
 */

$myRestaurants = Restaurant::getOwnedBy($user->getId());
?>
<?php if (count($myRestaurants) > 1): ?>
    <!-- Changing the dropdown reloads the page for that restaurant -->
    <form method="GET" class="mb-3">
        <label for="restaurant_id" class="form-label small text-muted mb-1">Restaurant</label>
        <select id="restaurant_id" name="restaurant_id" class="form-select picker-select" onchange="this.form.submit()">
            <?php foreach ($myRestaurants as $r): ?>
                <option value="<?php echo e($r['restaurant_id']); ?>"
                        <?php if ($r['restaurant_id'] == $restaurant['restaurant_id']) echo "selected"; ?>>
                    <?php echo e($r['name']); ?> (<?php echo e($r['status']); ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
<?php endif; ?>

<?php if ($restaurant['status'] != "approved"): ?>
    <div class="alert alert-warning">
        This restaurant is <?php echo e($restaurant['status']); ?>, so customers cannot see it yet.
        You can still set it up.
    </div>
<?php endif; ?>
