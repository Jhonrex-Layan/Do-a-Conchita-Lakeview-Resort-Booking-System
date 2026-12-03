<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/views/partials.php';
$title = 'Book your stay';
$nav = 'home';
$cats = Database::all('SELECT c.*, (SELECT COUNT(*) FROM rooms r WHERE r.category_id = c.category_id) AS room_count FROM room_categories c ORDER BY c.rate');
include __DIR__ . '/views/header.php';
?>
<section class="hero">
  <div class="hero-inner">
    <div>
      <h1>Rest by the lake at Doña Conchita.</h1>
      <p class="lead">Twelve rooms on the 2nd and 3rd floors, with the restaurant downstairs. Check which rooms are free, see your total right away, and book at any hour.</p>
      <form class="search-card" method="get" action="<?= url('rooms.php') ?>">
        <div class="row g-2 align-items-end">
          <div class="col-6 col-md-4"><label class="form-label" for="ci">Check-in</label>
            <input class="form-control" type="date" id="ci" name="check_in" min="<?= today() ?>" value="<?= e(today()) ?>" required></div>
          <div class="col-6 col-md-4"><label class="form-label" for="co">Check-out</label>
            <input class="form-control" type="date" id="co" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required></div>
          <div class="col-6 col-md-2"><label class="form-label" for="gs">Guests</label>
            <input class="form-control" type="number" id="gs" name="guests" min="1" max="10" value="2" required></div>
          <div class="col-6 col-md-2 d-grid"><button class="btn btn-oxblood" type="submit">Check rooms</button></div>
        </div>
      </form>
    </div>
    <img class="hero-sign" src="<?= asset('img/logo-512.png') ?>" width="380" height="380" alt="Doña Conchita Hotel sign">
  </div>
</section>

<?php $gUser = Account::user(); ?>
<nav class="quick-links" aria-label="Quick links">
  <a href="<?= url('rooms.php') ?>"><i class="bi bi-calendar-plus"></i><strong>Book a room</strong><span>Pick dates and a room</span></a>
  <a href="<?= url('calendar.php') ?>"><i class="bi bi-calendar3"></i><strong>Availability</strong><span>See free dates at a glance</span></a>
  <a href="<?= url('lookup.php') ?>"><i class="bi bi-search"></i><strong>Find my booking</strong><span>Use your reference number</span></a>
  <?php if ($gUser): ?>
    <a href="<?= url('account/index.php') ?>"><i class="bi bi-journal-text"></i><strong>My bookings</strong><span>Hello, <?= e(explode(' ', trim($gUser['full_name']))[0]) ?></span></a>
  <?php else: ?>
    <a href="<?= url('login.php') ?>"><i class="bi bi-person-circle"></i><strong>Sign in</strong><span>Or create a guest account</span></a>
  <?php endif; ?>
</nav>

<div class="facts">
  <div class="fact"><strong>Free breakfast</strong><span>Included for 2 guests, or 4 in the Presidential Suite.</span></div>
  <div class="fact"><strong>See the price first</strong><span>Your total is calculated before you send anything.</span></div>
  <div class="fact"><strong>Live availability</strong><span>Rooms and dates update the moment a booking changes.</span></div>
  <div class="fact"><strong>Restaurant downstairs</strong><span>Our restaurant is on the 1st floor.</span></div>
</div>

<section class="mt-5">
  <div class="section-head"><h2>Three kinds of rooms</h2>
  <p>Every room includes free breakfast. Extra beds are ₱<?= number_format(Settings::num('extra_bed_price', 150)) ?> each.</p></div>
  <div class="row g-4">
    <?php foreach ($cats as $c): ?>
    <div class="col-md-4">
      <article class="room-card">
        <div class="photo"><img src="<?= url($c['photo_url']) ?>" alt="<?= e($c['name']) ?> room photo" loading="lazy"></div>
        <div class="body">
          <div class="d-flex justify-content-between align-items-baseline">
            <h3 class="h4 m-0"><?= e($c['name']) ?></h3>
            <div class="price"><?= money($c['rate']) ?> <small>/ night</small></div>
          </div>
          <p class="mb-1"><?= e($c['description']) ?></p>
          <ul class="feature-list">
            <li><?= (int)$c['room_count'] ?> rooms · sleeps <?= (int)$c['capacity_min'] ?>–<?= (int)$c['capacity_max'] ?> guests</li>
            <?php foreach (array_filter(array_map('trim', explode(',', (string)$c['amenities']))) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
          </ul>
        </div>
      </article>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="mt-5">
  <div class="section-head"><h2>How booking works</h2><p>Three steps, and you can do it at any hour.</p></div>
  <div class="how">
    <div><h3>Send your request</h3><p>Pick your dates and a room, then add your name, phone number and a photo of one valid ID.</p></div>
    <div><h3>Get your reference</h3><p>You receive a booking reference right away. Your request is <strong>Pending Verification</strong>, not yet a confirmed reservation.</p></div>
    <div><h3>We confirm it</h3><p>Our staff checks your ID and confirms. Use <a href="<?= url('lookup.php') ?>">Find my booking</a> to follow the status.</p></div>
  </div>
</section>
<script>
// keep check-out after check-in
(function () {
  var ci = document.getElementById('ci'), co = document.getElementById('co');
  ci.addEventListener('change', function () {
    var d = new Date(ci.value); if (isNaN(d)) return; d.setDate(d.getDate() + 1);
    var min = d.toISOString().slice(0, 10); co.min = min; if (!co.value || co.value < min) co.value = min;
  });
})();
</script>
<?php include __DIR__ . '/views/footer.php'; ?>
