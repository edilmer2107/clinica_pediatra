<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manual de usuario integrado en el sistema.
 */
class AyudaController extends Controller
{
    public function manual(Request $request): View|RedirectResponse
    {
        if ($request->user()->esTutor()) {
            return redirect()->route('portal.ayuda');
        }

        return view('ayuda.manual');
    }

    public function pdf(Request $request): Response
    {
        abort_if($request->user()->esTutor(), 403);

        return Pdf::loadView('ayuda.pdf')->setPaper('a4')
            ->download('Manual_de_usuario_Clinica_Pediatrica_v'.config('clinica.version').'.pdf');
    }

    public function portal(): View
    {
        return view('portal.ayuda');
    }
}
