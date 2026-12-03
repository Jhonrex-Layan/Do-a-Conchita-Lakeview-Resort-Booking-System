<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$user = Auth::needLogin();
BookingService::expirePending();
$today = today();
$rooms = BookingService::roomStatuses($today);
$cnt = ['Available' => 0, 'Pending Verification' => 0, 'Reserved' => 0, 'Occupied' => 0, 'Under Maintenance' => 0];
foreach ($rooms as $r) $cnt[$r['status']]++;
$byFloor = [];
foreach ($rooms as $r) $byFloor[(int)$r['floor']][] = $r;
ksort($byFloor);

$pending   = (int)Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'");
$confirmed = (int)Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed'");
$total     = (int)Database::value('SELECT COUNT(*) FROM bookings');
$revenue   = (float)Database::value('SELECT COALESCE(SUM(amount),0) FROM payments');
$arrivals = Database::all("SELECT b.booking_id, b.booking_ref, b.status, g.full_name, r.room_number FROM bookings b JOIN guests g ON g.guest_id = b.guest_id
                           JOIN rooms r ON r.room_id = b.room_id WHERE b.check_in = ? AND b.status IN ('Confirmed','Checked-in') ORDER BY r.room_number", [$today]);
$departures = Database::all("SELECT b.booking_id, b.booking_ref, b.status, g.full_name, r.room_number FROM bookings b JOIN guests g ON g.guest_id = b.guest_id
                             JOIN rooms r ON r.room_id = b.room_id WHERE b.check_out = ? AND b.status IN ('Checked-in','Checked-out') ORDER BY r.room_number", [$today]);
$recent = Database::all('SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.user_id = a.user_id ORDER BY a.log_id DESC LIMIT 10');
$title = 'Dashboard'; $active = 'dashboard';
include dirname(__DIR__) . '/views/admin_header.php';
$cls = ['Available' => 'available', 'Pending Verification' => 'pending', 'Reserved' => 'reserved', 'Occupied' => 'occupied', 'Under Maintenance' => 'maint'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h3 mb-0">Dashboard</h1><div class="text-muted small"><?= date('l, F j, Y') ?></div></div>
  <a class="btn btn-oxblood" href="<?= url('admin/booking_new.php') ?>">New walk-in / phone booking</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-3"><div class="stat"><div class="n"><?= count($rooms) ?></div><div class="l">Total rooms</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat s-available"><div class="n"><?= $cnt['Available'] ?></div><div class="l">Available rooms today</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat s-pending"><div class="n"><?= $pending ?></div><div class="l">Pending bookings (to verify)</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat s-reserved"><div class="n"><?= $confirmed ?></div><div class="l">Confirmed reservations</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat s-occupied"><div class="n"><?= $cnt['Occupied'] ?></div><div class="l">Occupied rooms</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat s-maint"><div class="n"><?= $cnt['Under Maintenance'] ?></div><div class="l">Under maintenance</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat"><div class="n"><?= count($arrivals) ?> / <?= count($departures) ?></div><div class="l">Today's check-ins / check-outs</div></div></div>
  <div class="col-6 col-md-4 col-xl-3"><div class="stat s-money"><div class="n"><?= $total ?></div><div class="l">Total reservations · revenue <?= money($revenue) ?></div></div></div>
</div>

<section class="panel mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h2 class="panel-title m-0">Room layout today</h2>
    <div class="legend small">
      <?php foreach ($cls as $label => $c): ?><span><i style="background:var(--<?= ['available'=>'ok','pending'=>'pe','reserved'=>'re','occupied'=>'oc','maint'=>'mt'][$c] ?>)"></i><?= e($label) ?> (<?= $cnt[$label] ?>)</span><?php endforeach; ?>
    </div>
  </div>
  <?php foreach ($byFloor as $floor => $list): ?>
    <h3 class="h6 mt-3 mb-2"><?= e(ordinal_floor($floor)) ?></h3>
    <div class="floor-map">
      <?php foreach ($list as $r): ?>
        <a class="tile <?= $cls[$r['status']] ?>" href="<?= url('admin/rooms.php?room=' . (int)$r['room_id']) ?>" title="Room <?= e($r['room_number']) ?> · <?= e($r['status']) ?>">
          <span class="no"><?= e($r['room_number']) ?></span>
          <span class="ty"><?= e($r['category_name']) ?></span>
          <span class="st"><?= e($r['status']) ?></span>
          <span class="who"><?= $r['booking'] ? e($r['booking']['full_name']) : ($r['block_reason'] ? e($r['block_reason']) : '&nbsp;') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</section>

<div class="row g-4">
  <div class="col-lg-6"><section class="panel h-100">
    <h2 class="panel-title">Today's check-ins</h2>
    <?php if (!$arrivals): ?><p class="text-muted mb-0">No arrivals today.</p><?php else: ?>
    <div class="table-wrap"><table class="table table-sm align-middle mb-0"><tbody>
      <?php foreach ($arrivals as $a): ?><tr><td>Room <?= e($a['room_number']) ?></td><td><?= e($a['full_name']) ?></td><td><?= status_badge($a['status']) ?></td>
        <td class="text-end"><a href="<?= url('admin/booking.php?id=' . (int)$a['booking_id']) ?>"><?= e($a['booking_ref']) ?></a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section></div>
  <div class="col-lg-6"><section class="panel h-100">
    <h2 class="panel-title">Today's check-outs</h2>
    <?php if (!$departures): ?><p class="text-muted mb-0">No departures today.</p><?php else: ?>
    <div class="table-wrap"><table class="table table-sm align-middle mb-0"><tbody>
      <?php foreach ($departures as $a): ?><tr><td>Room <?= e($a['room_number']) ?></td><td><?= e($a['full_name']) ?></td><td><?= status_badge($a['status']) ?></td>
        <td class="text-end"><a href="<?= url('admin/booking.php?id=' . (int)$a['booking_id']) ?>"><?= e($a['booking_ref']) ?></a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section></div>
  <div class="col-12"><section class="panel">
    <div class="d-flex justify-content-between"><h2 class="panel-title">Recent booking activity</h2>
      <?php if ($user['role'] === 'admin'): ?><a class="small" href="<?= url('admin/activity.php') ?>">See all</a><?php endif; ?></div>
    <?php if (!$recent): ?><p class="text-muted mb-0">Nothing yet.</p><?php else: ?>
    <div class="table-wrap"><table class="table table-sm mb-0"><tbody>
      <?php foreach ($recent as $a): ?><tr><td class="text-nowrap text-muted"><?= fmt_dt($a['created_at']) ?></td><td><?= e($a['full_name'] ?: 'Guest / system') ?></td>
        <td><?= e(str_replace('_', ' ', $a['action'])) ?></td><td class="text-muted"><?= e($a['details']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section></div>
</div>
<?php include dirname(__DIR__) . '/views/admin_footer.php'; ?>
