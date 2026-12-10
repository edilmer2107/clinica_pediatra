<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; background:#f1f5f9; padding:24px; color:#1e293b;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border-radius:12px; padding:24px;">
        <table role="presentation" style="border-collapse:collapse; margin-bottom:16px;"><tr>
            <td style="padding-right:10px;"><img src="{{ asset('img/logo-128.png') }}" width="48" height="48" alt="Clínica Pediátrica" style="display:block;"></td>
            <td><div style="font-size:18px; font-weight:bold; color:#072f52;">Clínica Pediátrica</div><div style="font-size:12px; color:#027c7a;">con Farmacia Integrada</div></td>
        </tr></table>
        <p style="white-space:pre-line;">{{ $mensaje }}</p>
        @if ($urlVideollamada)
            <p><a href="{{ $urlVideollamada }}" style="display:inline-block; background:#029a98; color:#fff; padding:12px 18px; border-radius:8px; text-decoration:none; font-weight:bold;">Unirse a la videollamada</a></p>
            <p style="font-size:12px; color:#64748b;">Si el botón no funciona, copie este enlace en su navegador: {{ $urlVideollamada }}</p>
        @endif
        @if ($urlAccion)
            <p><a href="{{ $urlAccion }}" style="display:inline-block; background:#0c5899; color:#fff; padding:10px 16px; border-radius:8px; text-decoration:none;">Ver en el portal de tutores</a></p>
        @endif
        <p style="font-size:12px; color:#64748b;">Este es un mensaje automático. No responda a este correo.</p>
    </div>
    @if ($urlSeguimiento)
        <img src="{{ $urlSeguimiento }}" width="1" height="1" alt="" style="display:none;">
    @endif
</body>
</html>
