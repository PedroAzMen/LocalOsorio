<?php
require_once(rutaBase . 'php/conexion/conexion.php');

class model_cargar_select
{
    /**
     * Construye las <option> a partir de una consulta.
     * $atributos: columnas extra que se exponen como data-<columna> (ej. precio del servicio)
     */
    private static function opciones($sql, $campoId, $campoTexto, $atributos = array())
    {
        $mysqli = conexion::conectar();
        $filas = conexion::consultar($mysqli, $sql);
        $mysqli->close();

        if (count($filas) == 0) {
            return array('status' => '0');
        }
        $html = "";
        foreach ($filas as $fila) {
            $data = "";
            foreach ($atributos as $atributo) {
                $data .= ' data-' . $atributo . '="' . htmlspecialchars($fila[$atributo]) . '"';
            }
            $html .= '<option value="' . (int)$fila[$campoId] . '"' . $data . '>' . htmlspecialchars($fila[$campoTexto]) . '</option>';
        }
        return array('status' => '1', 'html' => $html);
    }

    public static function cargarTipoDocumento()
    {
        return self::opciones("SELECT id_tipo_documentos, CONCAT(abreviatura, ' - ', nombre) AS nombre FROM tipo_documentos ORDER BY id_tipo_documentos", 'id_tipo_documentos', 'nombre');
    }

    public static function cargarCategoriasServicios()
    {
        return self::opciones("SELECT id_categorias_servicios, nombre FROM categorias_servicios WHERE id_estados = 1 ORDER BY nombre", 'id_categorias_servicios', 'nombre');
    }

    public static function cargarServicios()
    {
        $sql = "SELECT S.id_servicios, CONCAT(S.nombre, ' (', C.nombre, ')') AS nombre, S.precio, S.duracion_minutos AS duracion
        FROM servicios S
        JOIN categorias_servicios C ON C.id_categorias_servicios = S.id_categorias_servicios
        WHERE S.id_estados = 1
        ORDER BY C.nombre, S.nombre";
        return self::opciones($sql, 'id_servicios', 'nombre', array('precio', 'duracion'));
    }

    public static function cargarProfesionales()
    {
        return self::opciones("SELECT id_profesionales, nombre, color FROM profesionales WHERE id_estados = 1 ORDER BY nombre", 'id_profesionales', 'nombre', array('color'));
    }

    public static function cargarMetodosPago()
    {
        return self::opciones("SELECT id_metodos_pago, nombre FROM metodos_pago WHERE id_estados = 1 ORDER BY id_metodos_pago", 'id_metodos_pago', 'nombre');
    }

    public static function cargarEstadosCitas()
    {
        return self::opciones("SELECT id_estados_citas, nombre, color FROM estados_citas ORDER BY id_estados_citas", 'id_estados_citas', 'nombre', array('color'));
    }

    public static function cargarRoles()
    {
        return self::opciones("SELECT id_roles, nombre FROM roles ORDER BY id_roles", 'id_roles', 'nombre');
    }

    public static function cargarSubModulos()
    {
        return self::opciones("SELECT id_submodulo, descripcion FROM submodulos WHERE id_estado = 1 ORDER BY id_modulo, id_submodulo", 'id_submodulo', 'descripcion');
    }

    // Busqueda para select2 remoto (formato {results: [{id, text}]})
    public static function buscarClientes($texto)
    {
        $mysqli = conexion::conectar();
        $like = '%' . $texto . '%';
        $sql = "SELECT id_clientes AS id,
        CONCAT(nombre, ' ', IFNULL(apellido, ''), ' - ', telefono, IF(documento IS NULL OR documento = '', '', CONCAT(' - ', documento))) AS text
        FROM clientes
        WHERE id_estados = 1
        AND (CONCAT(nombre, ' ', IFNULL(apellido, '')) LIKE ? OR documento LIKE ? OR telefono LIKE ?)
        ORDER BY nombre
        LIMIT 30";
        $filas = conexion::consultar($mysqli, $sql, "sss", array($like, $like, $like));
        $mysqli->close();
        return array('results' => $filas);
    }

    public static function clientePorId($id)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT id_clientes AS id, CONCAT(nombre, ' ', IFNULL(apellido, ''), ' - ', telefono) AS text
        FROM clientes WHERE id_clientes = ? AND id_estados = 1";
        $fila = conexion::consultarUno($mysqli, $sql, "i", array($id));
        $mysqli->close();
        return $fila ? array('status' => '1', 'cliente' => $fila) : array('status' => '2');
    }
}
