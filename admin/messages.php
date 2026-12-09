<?php
declare(strict_types=1);

/* กล่องข้อความ — ติดต่อ/สอบถาม เรื่องร้องเรียน และแจ้งเบาะแสการทุจริต จากแบบฟอร์มหน้าเว็บ */

require __DIR__ . '/_init.php';
$me = Auth::require('admin');
Csrf::verify();

$id   = input_int('id');
$kind = array_key_exists(input('k'), MESSAGE_KINDS) ? input('k') : '';
$st   = array_key_exists(input('s'), MESSAGE_STATES) ? input('s') : '';
$msg  = $id ? Database::one('SELECT m.*, u.display_name AS handler FROM messages m LEFT JOIN users u ON u.id = m.handled_by WHERE m.id = ?', [$id]) : null;
if ($id && !$msg) {
    abort(404, 'ไม่พบข้อความนี้');
}

if (is_post() && $msg) {
    if (input('act') === 'delete') {
        Database::delete('messages', $id);
        flash('ok', 'ลบข้อความแล้ว');
        redirect(url('admin/messages.php', ['k' => $kind ?: null, 's' => $st ?: null]));
    }
    $status = array_key_exists(input('status'), MESSAGE_STATES) ? input('status') : $msg['status'];
    Database::update('messages', ['status' => $status, 'note' => mb_substr((string) ($_POST['note'] ?? ''), 0, 5000), 'handled_by' => $me['id']], $id);
    flash('ok', 'บันทึกสถานะเรื่องแล้ว');
    redirect(url('admin/messages.php', ['id' => $id]));
}
// เปิดอ่านเรื่องใหม่ = รับเรื่องแล้ว
if ($msg && $msg['status'] === 'new') {
    Database::update('messages', ['status' => 'progress', 'handled_by' => $me['id']], $id);
    $msg['status'] = 'progress';
}

$where = [];
$params = [];
if ($kind) {
    $where[] = 'kind = ?';
    $params[] = $kind;
}
if ($st) {
    $where[] = 'status = ?';
    $params[] = $st;
}
$total = (int) Database::value('SELECT COUNT(*) FROM messages' . ($where ? ' WHERE ' . implode(' AND ', $where) : ''), $params);
$pg    = paginate($total, 30, input_int('page', 1));
$rows  = Database::all('SELECT id, kind, name, subject, is_anonymous, status, tracking, created_at FROM messages' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY (status = 'new') DESC, created_at DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}", $params);
$newBy = array_column(Database::all("SELECT kind, COUNT(*) n FROM messages WHERE status = 'new' GROUP BY kind"), 'n', 'kind');

admin_header('กล่องข้อความ', 'messages', 'กล่องข้อความ' . ($msg ? ' › ' . $msg['tracking'] : ''));
?>
<div class="head"><div><h1>กล่องข้อความ / ร้องเรียน</h1><p>ข้อความจากแบบฟอร์มติดต่อ ร้องเรียน และแจ้งเบาะแสการทุจริต · ผู้แจ้งติดตามสถานะได้ด้วยรหัสติดตามเรื่อง
  <?php if (!Settings::get('contact_notify')): ?><br><a href="<?= e(url('admin/settings.php')) ?>">ตั้งค่าอีเมลแจ้งเตือนเมื่อมีข้อความใหม่</a><?php endif; ?></p></div></div>

<?php if ($msg): [$sl, $sbg, $sfg] = message_state($msg['status']); ?>
<div class="cols">
  <div class="wide"><section class="card">
    <p style="margin:0 0 6px"><?= status_pill([MESSAGE_KINDS[$msg['kind']][0] ?? $msg['kind'], '#fdf3e6', '#8a1c24']) ?> <?= status_pill(message_state($msg['status'])) ?> <span class="small mute">รหัส <b><?= e($msg['tracking']) ?></b></span></p>
    <h2 style="margin:8px 0"><?= e($msg['subject']) ?></h2>
    <p class="small mute" style="margin:0 0 12px">ส่งเมื่อ <?= e(thai_date($msg['created_at'], 'long')) ?> <?= e(date('H:i', strtotime($msg['created_at']))) ?> น. · IP <?= e($msg['ip']) ?></p>
    <div class="msg-body"><?= e($msg['body']) ?></div>
    <h3 style="margin:18px 0 6px">ผู้ส่ง</h3>
    <?php if ($msg['is_anonymous']): ?><p class="mute" style="margin:0">ไม่ประสงค์ออกนาม</p>
    <?php else: ?><p style="margin:0;line-height:1.9"><?= e($msg['name'] ?: '—') ?>
      <?php if ($msg['phone']): ?><br>โทร <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $msg['phone'])) ?>"><?= e($msg['phone']) ?></a><?php endif; ?>
      <?php if ($msg['email']): ?><br><a href="mailto:<?= e($msg['email']) ?>?subject=<?= rawurlencode('Re: ' . $msg['subject']) ?>"><?= e($msg['email']) ?></a><?php endif; ?></p><?php endif; ?>
  </section></div>
  <aside class="narrow"><form class="card" method="post"><?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
    <h2>การดำเนินการ</h2>
    <label class="f" for="ms">สถานะ</label>
    <select id="ms" name="status"><?php foreach (MESSAGE_STATES as $k => [$lb]): ?><option value="<?= e($k) ?>" <?= $msg['status'] === $k ? 'selected' : '' ?>><?= e($lb) ?></option><?php endforeach; ?></select>
    <label class="f" for="mn">ผลการดำเนินการ <span class="opt">(ผู้แจ้งเห็นข้อความนี้ในหน้าติดตามเรื่อง)</span></label>
    <textarea id="mn" name="note" rows="6" maxlength="5000"><?= e((string) $msg['note']) ?></textarea>
    <?php if ($msg['handler']): ?><p class="small mute">ผู้รับผิดชอบล่าสุด: <?= e($msg['handler']) ?></p><?php endif; ?>
    <p style="margin:14px 0 0;display:flex;gap:8px;flex-wrap:wrap"><button class="btn" type="submit">บันทึก</button><a class="btn ghost" href="<?= e(url('admin/messages.php')) ?>">กลับ</a></p>
    <p style="margin:12px 0 0"><button class="linkbtn danger" type="submit" form="del-msg">ลบข้อความนี้</button></p>
  </form></aside>
</div>
<form id="del-msg" method="post" data-confirm="ลบข้อความนี้ถาวร?"><?= Csrf::field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $msg['id'] ?>"></form>
<div style="height:20px"></div>
<?php endif; ?>

<nav class="tabs-a"><a href="<?= e(url('admin/messages.php', ['s' => $st ?: null])) ?>"<?= !$kind ? ' class="on"' : '' ?>>ทุกประเภท<?= array_sum($newBy) ? '<b>' . array_sum($newBy) . '</b>' : '' ?></a>
  <?php foreach (MESSAGE_KINDS as $k => [$lb]): ?><a href="<?= e(url('admin/messages.php', ['k' => $k, 's' => $st ?: null])) ?>"<?= $kind === $k ? ' class="on"' : '' ?>><?= e($lb) ?><?= !empty($newBy[$k]) ? '<b>' . (int) $newBy[$k] . '</b>' : '' ?></a><?php endforeach; ?></nav>
<nav class="tabs-a"><a href="<?= e(url('admin/messages.php', ['k' => $kind ?: null])) ?>"<?= !$st ? ' class="on"' : '' ?>>ทุกสถานะ</a>
  <?php foreach (MESSAGE_STATES as $k => [$lb]): ?><a href="<?= e(url('admin/messages.php', ['k' => $kind ?: null, 's' => $k])) ?>"<?= $st === $k ? ' class="on"' : '' ?>><?= e($lb) ?></a><?php endforeach; ?></nav>
<section class="tbl"><div class="tw"><table style="min-width:760px">
  <thead><tr><th>เรื่อง</th><th>ประเภท</th><th>ผู้ส่ง</th><th>วันที่</th><th>สถานะ</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">ยังไม่มีข้อความ</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr class="row"<?= $r['status'] === 'new' ? ' style="font-weight:600"' : '' ?>>
      <td><a href="<?= e(url('admin/messages.php', ['id' => $r['id'], 'k' => $kind ?: null, 's' => $st ?: null])) ?>"><?= e(str_limit($r['subject'], 80)) ?></a><div class="small mute"><?= e($r['tracking']) ?></div></td>
      <td class="small"><?= e(MESSAGE_KINDS[$r['kind']][0] ?? $r['kind']) ?></td>
      <td class="small mute"><?= $r['is_anonymous'] ? 'ไม่ประสงค์ออกนาม' : e($r['name'] ?: '—') ?></td>
      <td class="small mute nowrap"><?= e(thai_date($r['created_at'], 'short')) ?></td>
      <td><?= status_pill(message_state($r['status'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></section>
<?php if ($pg['pages'] > 1): ?><nav class="pager"><?php for ($i = 1; $i <= $pg['pages']; $i++): ?><?php if ($i === $pg['page']): ?><span class="on"><?= $i ?></span><?php else: ?><a href="<?= e(url('admin/messages.php', ['k' => $kind ?: null, 's' => $st ?: null, 'page' => $i])) ?>"><?= $i ?></a><?php endif; ?><?php endfor; ?></nav><?php endif; ?>
<?php admin_footer();
