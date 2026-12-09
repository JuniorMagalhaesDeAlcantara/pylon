<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina ?? 'Relatório - Pylon') ?></title>
<style>
@page{size:A4;margin:12mm}
*{box-sizing:border-box}
html{-webkit-print-color-adjust:exact;print-color-adjust:exact}
body{margin:0;font:12px/1.4 Arial,Helvetica,sans-serif;color:#1E2A44;background:#e9edf3}
.tools{display:flex;gap:10px;justify-content:center;padding:14px;position:sticky;top:0;background:#e9edf3;z-index:5}
.tools a,.tools button{font:bold 14px Arial;padding:10px 18px;border-radius:10px;border:1px solid #2B6FDE;background:#fff;color:#1D4FA8;text-decoration:none;cursor:pointer}
.tools button{background:#2B6FDE;color:#fff}
.folha{max-width:210mm;margin:0 auto 20px;background:#fff;padding:12mm}
h1{font-size:19px;margin:0}
h2{font-size:14px;text-transform:uppercase;letter-spacing:.04em;margin:18px 0 8px;padding:4px 0;border-bottom:2px solid #2B6FDE;color:#1D4FA8}
h3{font-size:13px;margin:14px 0 6px}
h4{font-size:12px;margin:0 0 6px}
.topo{display:flex;justify-content:space-between;gap:12px;align-items:flex-end;border-bottom:2px solid #1E2A44;padding-bottom:8px}
.topo .dir{text-align:right;color:#475569}
.meta{margin:8px 0 0;color:#475569}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:10px 0}
.kpi{border:1px solid #cbd5e1;border-radius:8px;padding:8px;text-align:center;break-inside:avoid}
.kpi b{display:block;font-size:20px;line-height:1.1}.kpi span{font-size:10.5px;color:#475569}
.kpi.verde{background:#DDF7EE}.kpi.verm{background:#FFE6E2}.kpi.amar{background:#FFF4D1}
.graf-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px;margin:8px 0}
.graf{border:1px solid #cbd5e1;border-radius:8px;padding:8px;break-inside:avoid}
.rosca{display:flex;align-items:center;gap:10px}
.legenda{list-style:none;margin:0;padding:0;flex:1;font-size:11px}
.legenda li{display:flex;align-items:center;gap:6px;padding:2px 0}
.legenda i{flex:none;width:10px;height:10px;border-radius:3px}.legenda span{flex:1}.legenda em{font-style:normal;color:#64748B;width:32px;text-align:right}
table{width:100%;border-collapse:collapse;margin:4px 0 10px;font-size:11px}
th,td{border:1px solid #cbd5e1;padding:3px 5px;text-align:left;vertical-align:top}
th{background:#E6F0FF;font-size:10.5px}
thead{display:table-header-group}
tr{break-inside:avoid}
td.n,th.n{text-align:center;white-space:nowrap}
td.obs{white-space:pre-line;overflow-wrap:anywhere}
.ruim{color:#C03A2D;font-weight:bold}.bom{color:#0B7A5D;font-weight:bold}
.vazio{color:#64748B;font-style:italic;margin:4px 0 10px}
.nova{break-before:page}
.rodape{margin-top:14px;font-size:10px;color:#475569;border-top:1px solid #cbd5e1;padding-top:6px}
@media(max-width:600px){.folha{padding:14px}.kpis{grid-template-columns:repeat(2,1fr)}.graf-grid{grid-template-columns:1fr}table{display:block;overflow-x:auto}}
@media print{body{background:#fff}.tools{display:none}.folha{max-width:none;margin:0;padding:0}}
</style>
</head>
<body>
<div class="tools">
    <a href="<?= e($voltar ?? url('relatorios')) ?>">‹ Voltar</a>
    <button type="button" onclick="window.print()">Imprimir / salvar em PDF</button>
</div>
<?= $content ?>
</body>
</html>
