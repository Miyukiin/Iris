<?php
// esc() turns characters like < into harmless text. Use it on everything a
// person typed, always.
$date  = static fn (?string $d): string => $d === null ? '' : (new DateTimeImmutable($d))->format('j M Y');
$power = static fn (?float $v): string => $v === null ? '' : ($v == 0 ? '0.00' : sprintf('%+.2f', $v));
$plain = static fn (int|float|null $v): string => $v === null ? '' : (string) $v;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Vision history</title>
<style>
    @page { margin: 18mm 16mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1d1838; }
    h1 { font-size: 20pt; margin: 0; }
    h2 { font-size: 13pt; margin: 0 0 1mm; }
    .meta { color: #5d5878; margin: 0 0 8mm; }
    .visit { margin-bottom: 9mm; page-break-inside: avoid; }
    table { width: 100%; border-collapse: collapse; margin: 3mm 0; page-break-inside: avoid; }
    th, td { text-align: left; padding: 1.6mm 2mm; border-bottom: 0.3mm solid #d9d5ea; }
    th { font-size: 8pt; background: #efedf8; }
    p { margin: 1.5mm 0; }
</style>
</head>
<body>
<h1>Vision history</h1>
<p class="meta"><?= esc($user['display_name']) ?> · exported <?= $date(gmdate('Y-m-d')) ?></p>

<?php if ($records === []): ?><p>No visits recorded yet.</p><?php endif ?>

<?php foreach ($records as $r): ?>
<div class="visit">
    <h2><?= $date($r['visit_date']) ?></h2>
    <p><?= esc(implode(' · ', array_filter([$r['clinic'], $r['doctor']]))) ?></p>

    <?php foreach (['glasses' => 'Glasses', 'contacts' => 'Contact lenses'] as $type => $title): ?>
        <?php $lines = array_filter($r['prescriptions'], static fn (array $l): bool => $l['lens_type'] === $type) ?>
        <?php if ($lines === []) { continue; } ?>
        <table>
            <tr>
                <th><?= $title ?></th><th>Sphere</th><th>Cylinder</th><th>Axis</th><th>Add</th>
                <?php if ($type === 'glasses'): ?><th>Prism</th><th>PD</th><?php else: ?><th>Base curve</th><th>Diameter</th><th>Brand</th><?php endif ?>
            </tr>
            <?php foreach ($lines as $l): ?>
            <tr>
                <td><?= $l['eye'] === 'OD' ? 'Right (OD)' : 'Left (OS)' ?></td>
                <td><?= $power($l['sphere']) ?></td>
                <td><?= $power($l['cylinder']) ?></td>
                <td><?= $plain($l['axis']) ?></td>
                <td><?= $power($l['add_power']) ?></td>
                <?php if ($type === 'glasses'): ?>
                <td><?= $plain($l['prism']) ?> <?= esc($l['base'] ?? '') ?></td><td><?= $plain($l['pd']) ?></td>
                <?php else: ?>
                <td><?= $plain($l['base_curve']) ?></td><td><?= $plain($l['diameter']) ?></td><td><?= esc($l['brand'] ?? '') ?></td>
                <?php endif ?>
            </tr>
            <?php endforeach ?>
        </table>
    <?php endforeach ?>

    <?php foreach ($r['eyewear'] as $e): ?>
    <p><b><?= $e['type'] === 'glasses' ? 'Glasses' : 'Contacts' ?>:</b>
        <?= esc(implode(' · ', array_filter([$e['brand_model'], $e['shop'], $date($e['purchase_date']), $e['cost'] === null ? '' : number_format($e['cost'], 2)]))) ?></p>
    <?php endforeach ?>
    <?php if ($r['notes'] !== null): ?><p><?= nl2br(esc($r['notes'])) ?></p><?php endif ?>
    <?php if ($r['next_exam_due'] !== null): ?><p><b>Next exam due:</b> <?= $date($r['next_exam_due']) ?></p><?php endif ?>
    <?php if ($r['attachments'] !== []): ?><p><b>Scans on file:</b> <?= esc(implode(', ', array_column($r['attachments'], 'original_name'))) ?></p><?php endif ?>
</div>
<?php endforeach ?>
</body>
</html>
