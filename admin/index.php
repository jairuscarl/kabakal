<?php
/** Admin dashboard: totals + monthly sales chart + item performance + recent orders. */
require_once __DIR__ . '/../includes/init.php';
require_admin();

require_once __DIR__ . '/../includes/reports.php';   // dashboard_summary() + item_performance() + monthly_sales(): also used by the Sales Report download

[$stats, $sales_total, $sales_month, $receivables] = dashboard_summary();

// ---------- Delete an order (full admins only) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete_order') {
        require_admin(['admin']);
        $id = (int)($_POST['order_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM orders WHERE order_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM order_item WHERE order_id = ?')->execute([$id]);
            flash('success', 'Order deleted.');
        }
        redirect('admin/index.php');
    }
}
$recent = array_slice(fetch_orders(), 0, 8);

// ---------- Item performance: units sold per product (cancelled orders excluded), High / Moderate / Low ----------
$perf = item_performance();

// Circle chart beside the sales chart: share of all units sold that each group brought in.
$perf_groups = ['high' => 'High performing', 'moderate' => 'Moderate performing', 'low' => 'Low performing'];
$donut = [];
foreach ($perf_groups as $key => $label) {
    $donut[$key] = [
        'label'   => $label,
        'items'   => count($perf[$key]),
        'units'   => (int)array_sum(array_column($perf[$key], 'units_sold')),
        'revenue' => (float)array_sum(array_column($perf[$key], 'revenue')),
    ];
}
$donut_units = array_sum(array_column($donut, 'units'));
// Ring segments: the circle has circumference 100 (r = 15.9155), so each length is its percent.
// A 1-unit gap separates segments when more than one group has sales.
$donut_live = array_filter($donut, function ($g) { return $g['units'] > 0; });
$gap = count($donut_live) > 1 ? 1 : 0;
$offset = 0;
foreach ($donut as $key => &$g) {
    $g['pct'] = $donut_units ? $g['units'] / $donut_units * 100 : 0;
    $g['dash'] = max(0, $g['pct'] - $gap);
    $g['offset'] = $offset;
    $offset += $g['pct'];
}
unset($g);
// Whole-number percents for the labels that always add up to 100 (largest remainder gets the spare points).
if ($donut_units) {
    foreach ($donut as $key => $g) { $donut[$key]['pct_label'] = (int)floor($g['pct']); }
    $spare = 100 - array_sum(array_column($donut, 'pct_label'));
    $by_rest = array_keys($donut);
    usort($by_rest, function ($a, $b) use ($donut) { return ($donut[$b]['pct'] - floor($donut[$b]['pct'])) <=> ($donut[$a]['pct'] - floor($donut[$a]['pct'])); });
    foreach (array_slice($by_rest, 0, $spare) as $key) $donut[$key]['pct_label']++;
} else {
    foreach ($donut as $key => $g) { $donut[$key]['pct_label'] = 0; }
}

// ---------- Sales chart: verified sales per month, last 12 months ----------
$monthly = monthly_sales();
$peak = max(array_column($monthly, 'sales'));
// y-axis top: the peak rounded up to a "nice" number (1, 1.2, 1.5, 2 ... 8 x 10^n), so the gridlines read cleanly
$axis_max = 1000;
if ($peak > 0) {
    $mag = 10 ** floor(log10($peak));
    foreach ([1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) { if ($m * $mag >= $peak) { $axis_max = $m * $mag; break; } }
}
$peak_i = $peak > 0 ? array_search($peak, array_column($monthly, 'sales')) : -1;

$page_title = 'Dashboard';
require __DIR__ . '/_header.php';
?>
<div class="page-head"><h1>Dashboard</h1><?= export_buttons('sales') ?></div>
<?php if (!empty($_SESSION['admin_default_pw'])): ?>
  <div class="alert alert-error"><b>You are still using the default password.</b> Anyone who has read the setup guide can log in as you.
    <a href="<?= url('admin/account.php') ?>">Change it now</a>, before the site goes live.</div>
<?php endif; ?>
<?php /* Summary band: money first (largest), then the counts. Counts that need someone to act
         (payments to check, items out of stock) link to that page and are flagged when not zero. */
$attention = ['Pending verification' => 'admin/payments.php', 'Out of stock items' => 'admin/inventory.php'];
$count_links = ['Products' => 'admin/products.php', 'Orders' => 'admin/orders.php', 'Customers' => 'admin/customers.php'] + $attention; ?>
<section class="kpis" aria-label="Shop summary">
  <div class="kpi-money">
    <div class="kpi kpi-lead"><span>Sales this month</span><b><?= peso($sales_month) ?></b><small><?= date('F Y') ?> &middot; verified payments</small></div>
    <div class="kpi"><span>Total sales</span><b><?= peso($sales_total) ?></b><small>All verified payments</small></div>
    <div class="kpi"><span>Unpaid balances</span><b><?= peso($receivables) ?></b><small>Still owed on open orders</small></div>
  </div>
  <div class="kpi-counts">
    <?php foreach ($stats as $label => $n): $warn = isset($attention[$label]) && $n > 0; ?>
      <a class="kpi-count<?= $warn ? ' is-warn' : '' ?>" href="<?= url($count_links[$label]) ?>">
        <b><?= $n ?></b><span><?= e($label === 'Pending verification' ? 'Payments to check' : $label) ?></span></a>
    <?php endforeach; ?>
  </div>
</section>
</div>
<div class="dash-charts">
<div class="dash-chart-main">
<div class="page-head"><h2>Sales per month</h2><span class="muted">Verified payments &middot; last 12 months</span></div>
<div class="sales-chart">
  <div class="sc-plot" role="img" aria-label="Bar chart of verified sales per month for the last 12 months. The same numbers are in the table below.">
    <?php foreach ([1, .5, 0] as $f): ?>
      <div class="sc-grid" style="bottom: <?= $f * 100 ?>%"><span><?= $f ? '&#8369;' . number_format($axis_max * $f) : '0' ?></span></div>
    <?php endforeach; ?>
    <div class="sc-bars">
      <?php foreach ($monthly as $i => $m): $label = date('M Y', strtotime($m['ym'] . '-01')); ?>
        <div class="sc-col<?= $i === count($monthly) - 1 ? ' sc-now' : '' ?>" tabindex="0" aria-label="<?= e($label . ': ' . peso($m['sales']) . ', ' . $m['orders'] . ' orders') ?>">
          <div class="sc-bar" style="height: <?= round($m['sales'] / $axis_max * 100, 2) ?>%">
            <?php if ($i === $peak_i): ?><span class="sc-value"><?= peso($m['sales']) ?></span><?php endif; ?>
          </div>
          <div class="sc-tip" aria-hidden="true"><b><?= e($label) ?></b><?= peso($m['sales']) ?><span><?= (int)$m['orders'] ?> order<?= $m['orders'] == 1 ? '' : 's' ?> placed</span></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="sc-months" aria-hidden="true">
    <?php foreach ($monthly as $i => $m): $t = strtotime($m['ym'] . '-01'); ?>
      <span><?= date('M', $t) ?><?php if ($i === 0 || date('n', $t) == 1): ?><small><?= date('Y', $t) ?></small><?php endif; ?></span>
    <?php endforeach; ?>
  </div>
  <details class="sc-table">
    <summary>Show as table</summary>
    <div class="table-wrap"><table>
      <tr><th>Month</th><th>Verified sales</th><th>Orders placed</th></tr>
      <?php foreach (array_reverse($monthly) as $m): ?>
        <tr><td><?= date('F Y', strtotime($m['ym'] . '-01')) ?></td><td><?= peso($m['sales']) ?></td><td><?= (int)$m['orders'] ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  </details>
</div>
</div>
<div class="dash-chart-side">
<div class="page-head"><h2>Units sold by performance</h2><span class="muted">Cancelled orders not counted</span></div>
<div class="perf-donut">
  <?php if (!$donut_units): ?>
    <p class="muted">No items sold yet.</p>
  <?php else: ?>
    <div class="pd-ring">
      <svg viewBox="0 0 42 42" role="img" aria-label="Circle chart: share of units sold by High, Moderate and Low performing items. The same numbers are listed beside it.">
        <circle class="pd-track" cx="21" cy="21" r="15.9155"/>
        <?php foreach ($donut as $key => $g): if (!$g['units']) continue; ?>
          <circle class="pd-seg pd-<?= $key ?>" cx="21" cy="21" r="15.9155" data-group="<?= $key ?>"
                  stroke-dasharray="<?= round($g['dash'], 3) ?> <?= round(100 - $g['dash'], 3) ?>"
                  stroke-dashoffset="<?= round(25 - $g['offset'], 3) ?>"><title><?= e($g['label'] . ': ' . $g['units'] . ' units (' . $g['pct_label'] . '%)') ?></title></circle>
        <?php endforeach; ?>
      </svg>
      <div class="pd-center" aria-hidden="true" data-total="<?= (int)$donut_units ?>">
        <b><?= number_format($donut_units) ?></b><span>units sold</span>
      </div>
    </div>
  <?php endif; ?>
  <ul class="pd-legend">
    <?php foreach ($donut as $key => $g): ?>
      <li class="pd-<?= $key ?>" data-group="<?= $key ?>" data-units="<?= $g['units'] ?>" data-pct="<?= $g['pct_label'] ?>" tabindex="0">
        <span class="pd-swatch" aria-hidden="true"></span>
        <span class="pd-name"><?= e($g['label']) ?><small><?= $g['items'] ?> item<?= $g['items'] === 1 ? '' : 's' ?> &middot; <?= peso($g['revenue']) ?></small></span>
        <span class="pd-val"><?= $g['pct_label'] ?>%<small><?= number_format($g['units']) ?> sold</small></span>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
</div>
</div>
<div class="page-head"><h2>Item performance</h2><span class="muted">Based on units sold &middot; cancelled orders not counted</span></div>
<div class="perf-grid">
  <?php foreach ([['high', 'High Performing Items'], ['moderate', 'Moderate Performing Items'], ['low', 'Low Performing Items']] as [$key, $label]): ?>
    <div class="perf-col perf-<?= $key ?>">
      <h3><?= e($label) ?><span class="perf-count"><?= count($perf[$key]) ?></span></h3>
      <?php if (!$perf[$key]): ?>
        <p class="muted">Nothing in this group yet.</p>
      <?php else: ?>
        <ul class="perf-list">
          <?php foreach ($perf[$key] as $r): ?>
            <li><span class="perf-name"><?= e($r['name']) ?></span>
                <span class="perf-meta"><?= (int)$r['units_sold'] ?> sold &middot; <?= peso($r['revenue']) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<div class="page-head"><h2>Recent orders</h2><a class="btn btn-sm btn-outline" href="<?= url('admin/orders.php') ?>">All orders</a></div>
<div class="table-wrap"><table>
  <tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr>
  <?php foreach ($recent as $o): ?>
    <tr>
      <td>#<?= (int)$o['order_id'] ?></td><td><?= e($o['customer_name']) ?></td><td><?= e($o['order_date']) ?></td>
      <td><?= peso($o['total_amount']) ?></td><td><?= badge($o['status']) ?></td><td><?= badge($o['pay_state']) ?></td>
      <td class="actions">
        <a class="btn btn-sm btn-outline" href="<?= url('admin/order_view.php?id=' . (int)$o['order_id']) ?>">Open</a>
        <form method="post" class="inline-form" data-confirm="Delete this order and its items?">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_order">
          <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="7" class="empty">No orders yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_footer.php'; ?>
