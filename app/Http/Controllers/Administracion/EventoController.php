<?php

namespace App\Http\Controllers\Administracion;

use App\Acciones\AbrirInscripciones;
use App\Acciones\ContarInscripciones;
use App\Acciones\CrearEvento;
use App\Acciones\EditarEvento;
use App\Acciones\EliminarEvento;
use App\Acciones\ObtenerStaffAsignable;
use App\Enums\EstadoEvento;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administracion\EventoRequest;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * "Eventos" de la administradora y la suplente (007). La ruta exige el Gate acceder-como-rol y cada
 * acción, su método de EventoPolicy (contracts/rutas.md).
 */
class EventoController extends Controller
{
    private const FILTRO_INICIAL = 'proximos';

    public function index(Request $request, ContarInscripciones $contarInscripciones): View
    {
        $consultas = [
            'proximos' => ['texto' => 'Próximos y en curso', 'consulta' => Evento::query()->sinTerminar()],
            'finalizados' => ['texto' => 'Finalizados', 'consulta' => Evento::query()->finalizados()],
            'todos' => ['texto' => 'Todos', 'consulta' => Evento::query()],
        ];

        $filtro = $request->query('filtro');
        $filtro = is_string($filtro) && array_key_exists($filtro, $consultas) ? $filtro : self::FILTRO_INICIAL;

        $filtros = array_map(
            fn (array $opcion): array => ['texto' => $opcion['texto'], 'total' => $opcion['consulta']->count()],
            $consultas,
        );

        $eventos = $consultas[$filtro]['consulta']->withCount('staff')->ordenados()->get();

        return view('administracion.eventos.index', [
            'eventos' => $eventos,
            'inscripciones' => $contarInscripciones->ejecutar($eventos),
            'filtros' => $filtros,
            'filtroActual' => $filtro,
        ]);
    }

    public function crear(ObtenerStaffAsignable $obtenerStaffAsignable): View
    {
        return view('administracion.eventos.formulario', [
            'evento' => null,
            'staff' => $obtenerStaffAsignable->ejecutar(),
            'asignadas' => [],
        ]);
    }

    public function guardar(EventoRequest $request, CrearEvento $crearEvento): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $evento = $crearEvento->ejecutar($usuario, $request->datosDelEvento(), $request->staffElegido(), $request->debeAbrir());

        return redirect()->route('administracion.eventos.ver', $evento)->with('aviso', $request->debeAbrir()
            ? $this->avisoDeApertura()
            : ['tipo' => TipoAviso::Exito->value, 'titulo' => 'Evento guardado', 'texto' => 'Está en borrador: los padres no lo ven hasta que abras las inscripciones.']);
    }

    public function ver(Evento $evento, ContarInscripciones $contarInscripciones): View
    {
        $evento->load(['staff' => fn ($consulta) => $consulta->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombre')]);

        return view('administracion.eventos.ver', [
            'evento' => $evento,
            ...$contarInscripciones->ejecutar(collect([$evento]))[$evento->id],
        ]);
    }

    public function editar(Evento $evento, ObtenerStaffAsignable $obtenerStaffAsignable): View
    {
        return view('administracion.eventos.formulario', [
            'evento' => $evento,
            'staff' => $obtenerStaffAsignable->ejecutar(),
            'asignadas' => $evento->staff()->pluck('users.id')->all(),
        ]);
    }

    public function actualizar(EventoRequest $request, Evento $evento, EditarEvento $editarEvento): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $editarEvento->ejecutar($usuario, $evento, $request->datosDelEvento(), $request->staffElegido(), $request->debeAbrir());

        return redirect()->route('administracion.eventos.ver', $evento)->with('aviso', $request->debeAbrir()
            ? $this->avisoDeApertura()
            : ['tipo' => TipoAviso::Exito->value, 'titulo' => 'Cambios guardados', 'texto' => null]);
    }

    public function eliminar(Request $request, Evento $evento, EliminarEvento $eliminarEvento): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $eliminarEvento->ejecutar($usuario, $evento);

        return redirect()->route('administracion.eventos')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Evento eliminado',
            'texto' => null,
        ]);
    }

    /**
     * Si faltan datos, lleva a "Editar evento" con cada error en su campo.
     */
    public function abrirInscripciones(Request $request, Evento $evento, AbrirInscripciones $abrirInscripciones): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        try {
            $abrirInscripciones->ejecutar($usuario, $evento);
        } catch (ValidationException $faltanDatos) {
            return redirect()->route('administracion.eventos.editar', $evento)
                ->withErrors($faltanDatos->errors())
                ->with('aviso', [
                    'tipo' => TipoAviso::Advertencia->value,
                    'titulo' => 'Faltan datos para abrir inscripciones',
                    'texto' => 'Completa los campos marcados y vuelve a intentarlo.',
                ]);
        }

        return back()->with('aviso', $this->avisoDeApertura());
    }

    /**
     * @return array{tipo: string, titulo: string, texto: string}
     */
    private function avisoDeApertura(): array
    {
        return [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => EstadoEvento::InscripcionesAbiertas->etiqueta(),
            'texto' => 'Los padres ya pueden ver el evento. Les avisaremos por correo.',
        ];
    }
}
