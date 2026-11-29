{{-- Encabezado institucional para documentos PDF (dompdf) --}}
<table style="width:100%; border-collapse:collapse; border:none; margin-bottom:8px; border-bottom:2px solid #0c5899;">
    <tr>
        <td style="width:54px; border:none; padding:0 8px 6px 0; vertical-align:middle;"><img src="{{ public_path('img/logo-128.png') }}" style="width:46px; height:46px;" alt="Logotipo"></td>
        <td style="border:none; padding:0 0 6px 0; vertical-align:middle;">
            <div style="font-size:15px; font-weight:bold; color:#072f52;">Clínica Pediátrica</div>
            <div style="font-size:9px; color:#027c7a;">con Farmacia Integrada</div>
        </td>
        <td style="border:none; padding:0 0 6px 0; vertical-align:middle; text-align:right; font-size:9px; color:#64748b;">{{ $subtitulo ?? '' }}</td>
    </tr>
</table>
