<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$me = Account::need('account/index.php');
BookingService::expirePending();

// Attach an earlier booking (made as a guest) to this account, proving ownership with the phone number or email used.
if (is_post() && post('action') === 'link') {
    csrf_check();
    $b = BookingService::lookup(post('ref'), post('contact'));
    if (!$b) {
        flash('err', 'Booking not found. Check the reference and use the phone number or email you booked with.');
    } elseif ($b['customer_id'] && (int)$b['customer_id'] !== (int)$me['customer_id']) {
        flash('err', 'That booking is already linked to another account.');
    } else {
        Database::run('UPDATE bookings SET customer_id = ? WHERE booking_id = ?', [(int)$me['customer_id'], (int)$b['booking_id']]);
        flash('ok', 'Booking ' . $b['booking_ref'] . ' was added to your account.');
    }
    redirect('account/index.php');
}

$all = Account::bookings((int)$me['customer_id']);
$today = today();
$upcoming = array_values(array_filter($all, fn($b) => $b['check_out'] >= $today && !in_array($b['status'], ['Cancelled', 'Rejected', 'No-show', 'Checked-out'], true)));
$past = array_values(array_filter($all, fn($b) => !in_array($b, $upcoming, true)));
usort($upcoming, fn($a, $b) => strcmp($a['check_in'], $b['check_in']));

$title = 'My bookings';
$nav = 'mybookings';
include dirname(__DIR__) . '/views/header.php';

$card = function (array $b): string {
    ob_start(); ?>
    <a class="booking-row" href="<?= url('lookup.php?ref=' . rawurlencode($b['booking_ref'])) ?>">
      <div class="when"><span class="m"><?= e(date('M', strtotime($b['check_in']))) ?></span><span class="d"><?= e(date('j', strtotime($b['check_in']))) ?></span></div>
      <div class="what">
        <strong>Room <?= e($b['room_number']) ?> · <?= e($b['category_name']) ?></strong>
        <span class="text-muted small d-block"><?= fmt_date($b['check_in']) ?> → <?= fmt_date($b['check_out']) ?> · <?= (int)$b['nights'] ?> night<?= (int)$b['nights'] === 1 ? '' : 's' ?> · <?= (int)$b['num_guests'] ?> guest<?= (int)$b['num_guests'] === 1 ? '' : 's' ?></span>
        <span class="text-muted small"><?= e($b['booking_ref']) ?></span>
      </div>
      <div class="side"><?= status_badge($b['status']) ?><span class="fw-semibold mt-1"><?= money($b['total_amount']) ?></span></div>
      <i class="bi bi-chevron-right go"></i>
    </a>
    <?php return (string)ob_get_clean();
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
  <div>
    <h1 class="mb-1">Hello, <?= e(explode(' ', trim($me['full_name']))[0]) ?></h1>
    <p class="text-muted mb-0">Everything you have booked with us, in one place.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-oxblood" href="<?= url('rooms.php') ?>"><i class="bi bi-calendar-plus"></i> Book a room</a>
    <a class="btn btn-outline-secondary" href="<?= url('account/profile.php') ?>"><i class="bi bi-person-gear"></i> My details</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <section class="panel mb-4">
      <h2 class="panel-title"><i class="bi bi-calendar-event"></i> Upcoming and current</h2>
      <?php if ($upcoming): foreach ($upcoming as $b) echo $card($b); else: ?>
        <div class="empty">
          <i class="bi bi-door-closed"></i>
          <p class="mb-2">No upcoming stays yet.</p>
          <a class="btn btn-oxblood btn-sm" href="<?= url('rooms.php') ?>">See rooms and dates</a>
        </div>
      <?php endif; ?>
    </section>
    <?php if ($past): ?>
    <section class="panel">
      <h2 class="panel-title"><i class="bi bi-clock-history"></i> Past and cancelled</h2>
      <?php foreach ($past as $b) echo $card($b); ?>
    </section>
    <?php endif; ?>
  </div>
  <div class="col-lg-4">
    <section class="panel">
      <h2 class="panel-title"><i class="bi bi-link-45deg"></i> Add an earlier booking</h2>
      <p class="small text-muted">Booked before you had an account? Enter its reference and the phone number or email you used.</p>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="action" value="link">
        <label class="form-label" for="ref">Booking reference</label>
        <input class="form-control text-uppercase mb-2" id="ref" name="ref" placeholder="HB-20261125-AB3K" required>
        <label class="form-label" for="contact">Phone or email used</label>
        <input class="form-control mb-3" id="contact" name="contact" required>
        <button class="btn btn-outline-oxblood w-100" type="submit">Add to my account</button>
      </form>
    </section>
  </div>
</div>
<?php include dirname(__DIR__) . '/views/footer.php'; ?>
