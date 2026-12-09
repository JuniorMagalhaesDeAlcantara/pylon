<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ocorrência - Pylon</title>
<style>
@page{size:A4;margin:14mm}
*{box-sizing:border-box}
body{margin:0;font:13px/1.45 Arial,Helvetica,sans-serif;color:#000;background:#e9edf3}
.tools{display:flex;gap:10px;justify-content:center;padding:14px}
.tools a,.tools button{font:bold 14px Arial;padding:10px 18px;border-radius:10px;border:1px solid #2B6FDE;background:#fff;color:#1D4FA8;text-decoration:none;cursor:pointer}
.tools button{background:#2B6FDE;color:#fff}
.folha{max-width:210mm;margin:0 auto 20px;background:#fff;padding:14mm}
h1{font-size:17px;margin:0}h2{font-size:13px;text-transform:uppercase;border-bottom:1px solid #000;margin:12px 0 6px;padding-bottom:2px}
.topo{display:flex;justify-content:space-between;gap:12px;border-bottom:2px solid #000;padding-bottom:8px}
.topo div:last-child{text-align:right}
.dados{display:grid;grid-template-columns:1fr 1fr;gap:4px 18px;margin-top:10px}
.texto{white-space:pre-line;overflow-wrap:anywhere;margin:0}
.fotos{display:flex;gap:8px}.fotos img{width:32%;height:40mm;object-fit:contain;border:1px solid #999}
.ciente{margin-bottom:8px;break-inside:avoid}.ciente img{display:block;height:18mm;max-width:80mm;object-fit:contain}
.assinar{break-inside:avoid}
.linha{border-bottom:1px solid #000;height:7mm}
.campos{display:flex;gap:16px;margin-top:6mm}.campos div{flex:1;border-top:1px solid #000;padding-top:2px;font-size:11px;text-align:center}
.rodape{margin-top:14px;font-size:10px;color:#444}
@media(max-width:600px){.folha{padding:16px}.dados{grid-template-columns:1fr}}
@media print{body{background:#fff}.tools{display:none}.folha{max-width:none;margin:0;padding:0}}
</style>
</head>
<body>
<?= $content ?>
</body>
</html>
