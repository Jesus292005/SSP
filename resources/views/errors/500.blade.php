{{-- 500: falla del sistema. Siempre pública: no consulta la sesión ni la base de datos (FR-050, FR-052). --}}
<x-pagina-error
    publica
    icono="alerta"
    titulo="Algo salió mal"
    texto="Ocurrió un error en el sistema y no pudimos completar lo que pediste. Inténtalo de nuevo en unos minutos; si sigue pasando, avisa a la administradora del programa."
    enlace-ruta="raiz"
    enlace-texto="Volver al inicio"
/>
