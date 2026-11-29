<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Manual de usuario</title>
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; }
h1 { font-size: 20px; color: #072f52; margin: 0; } .sub { color: #64748b; }
h2 { font-size: 15px; color: #1a5a9b; margin: 16px 0 6px; border-top: 1px solid #ccc; padding-top: 6px; }
h3 { font-size: 12px; margin: 10px 0 4px; }
table { width: 100%; border-collapse: collapse; margin: 6px 0; } th, td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: left; vertical-align: top; } th { background: #e6eef7; }
figure { margin: 8px 0; text-align: center; page-break-inside: avoid; } figure img { width: 88%; border: 1px solid #ccc; }
figcaption { font-size: 9px; color: #64748b; font-style: italic; }
.aviso { background: #fef3c7; border: 1px solid #fcd34d; padding: 5px 8px; }
.indice { background: #eef7ff; padding: 6px 10px; } .indice a { color: #1a5a9b; text-decoration: none; }
.ok { color: #047857; } .adv { color: #b45309; } .err { color: #b91c1c; }
</style></head>
<body>@include('partials.pdf-encabezado', ['subtitulo' => 'Manual de usuario · versión '.config('clinica.version')])@include('ayuda._contenido', ['pdf' => true])</body></html>
