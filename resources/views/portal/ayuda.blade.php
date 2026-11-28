@extends('layouts.portal')
@section('title', 'Ayuda')

@section('content')
@include('ayuda._estilos')
<div class="card"><div class="card-body manual">
    <h1>Guía del portal de tutores</h1>
    <p class="sub">Cómo consultar la información de sus hijos en la Clínica Pediátrica.</p>

    <h2>1. Ingresar al portal</h2>
    <ol>
        <li>Abra la dirección del sistema e ingrese el correo y la contraseña que le entregó la clínica.</li>
        <li>Si se equivoca 5 veces, espere 5 minutos antes de volver a intentarlo.</li>
        <li>Al terminar, pulse <strong>Cerrar sesión</strong>, sobre todo si usa un equipo compartido.</li>
    </ol>

    <h2>2. Mis hijos</h2>
    <p>En la página principal verá a todos los niños vinculados a su cuenta, con su próxima cita, su último control de peso y talla, y el estado de sus vacunas:</p>
    <ul>
        <li><span class="ok">Al día</span>: todas las vacunas correspondientes a su edad fueron aplicadas.</li>
        <li><span class="adv">Pendiente / próxima</span>: hay vacunas que corresponden ahora o en los próximos días.</li>
        <li><span class="err">Vencida</span>: una vacuna no se aplicó a tiempo; acuda a la clínica.</li>
    </ul>
    <figure><img src="{{ asset('manual/portal.jpg') }}" alt="Portal de tutores"><figcaption>Página «Mis hijos».</figcaption></figure>

    <h2>3. Información de cada hijo</h2>
    <p>Pulse sobre el nombre de su hijo para ver:</p>
    <ul>
        <li><strong>Gráficas de crecimiento:</strong> la línea azul es su hijo; las líneas de colores son los percentiles de la Organización Mundial de la Salud (P3, P50 y P97). Consulte a su pediatra para interpretarlas.</li>
        <li><strong>Calendario de vacunas:</strong> vacunas aplicadas, pendientes, próximas y vencidas con sus fechas.</li>
        <li><strong>Recetas:</strong> pulse «Descargar PDF» para obtener la receta. Si dice «Lista para retiro», puede recogerla en la farmacia de la clínica con su DNI.</li>
        <li><strong>Resultados:</strong> pulse «Ver» o «PDF». Los valores fuera de rango aparecen resaltados.</li>
        <li><strong>Historial de consultas:</strong> fecha, médico, diagnóstico e indicaciones.</li>
    </ul>

    <h2>4. Mensajes que recibirá</h2>
    <p>Si autorizó las notificaciones, la clínica le enviará por correo y SMS: recordatorios de citas (el día anterior), avisos de vacunas vencidas, recetas listas para retiro y resultados disponibles. Los mensajes incluyen un enlace al portal.</p>

    <h2>5. Privacidad</h2>
    <p>Solo usted y el personal autorizado de la clínica pueden ver la información de sus hijos (Ley N.° 29733). Usted únicamente puede ver a los niños vinculados a su cuenta. Para vincular a otro hijo o actualizar sus datos, acérquese a recepción.</p>

    <h2>6. Citas</h2>
    <p>Las citas se agendan, cancelan o reprograman en recepción o por teléfono, hasta <strong>24 horas antes</strong>. En las citas por telemedicina recibirá un enlace de videollamada.</p>
</div></div>
@endsection
