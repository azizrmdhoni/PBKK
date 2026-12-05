<!doctype html><html lang="id"><meta charset="utf-8"><style>
@page { margin: 32px; } body { font: 11px DejaVu Sans, sans-serif; color: #182a40; }
.brand { color: #2563eb; font-weight: bold; font-size: 17px; } h1 { color: #123b72; margin: 8px 0; }
p { color: #475569; } table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { border: 1px solid #dbe4ef; padding: 8px; text-align: left; word-wrap: break-word; vertical-align: top; }
th { background: #123b72; color: white; } tr:nth-child(even) td { background: #f1f5f9; } thead { display: table-header-group; }
</style><body>
<span class="brand">Tiketin</span><h1><?= esc($title) ?></h1><p>Periode <?= esc(id_date($filters['from'], true)) ?> – <?= esc(id_date($filters['to'], true)) ?></p>
<table><thead><tr><?php foreach ($report['columns'] as $column): ?><th><?= esc($column) ?></th><?php endforeach ?></tr></thead>
<tbody><?php if (!$report['rows']): ?><tr><td colspan="<?= count($report['columns']) ?>">Tidak ada data pada periode ini.</td></tr><?php endif ?>
<?php foreach ($report['rows'] as $row): ?><tr><?php foreach ($row as $value): ?><td><?= esc($value) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table>
</body></html>
