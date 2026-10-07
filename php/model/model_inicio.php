<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');

class ModelInicio
{
    public static function indicadores()
    {
        $mysqli = conexion::conectar();
        $hoy = date('Y-m-d');
        $inicioMes = date('Y-m-01');

        $citasHoy = conexion::consultarUno($mysqli, "SELECT
        COUNT(*) AS total,
        SUM(id_estados_citas IN (1, 2)) AS pendientes,
        SUM(id_estados_citas = 3) AS atendidas
        FROM citas WHERE fecha_inicio >= ? AND fecha_inicio < DATE_ADD(?, INTERVAL 1 DAY)", "ss", array($hoy, $hoy));

        $sqlVentas = "SELECT COUNT(*) AS cantidad, IFNULL(SUM(total), 0) AS total
        FROM facturas WHERE id_estados = 1 AND fecha >= ? AND fecha < DATE_ADD(?, INTERVAL 1 DAY)";
        $ventasHoy = conexion::consultarUno($mysqli, $sqlVentas, "ss", array($hoy, $hoy));
        $ventasMes = conexion::consultarUno($mysqli, $sqlVentas, "ss", array($inicioMes, $hoy));

        $clientes = conexion::consultarUno($mysqli, "SELECT COUNT(*) AS total, SUM(fecha_creacion >= ?) AS nuevos_mes FROM clientes WHERE id_estados = 1", "s", array($inicioMes));

        $agendaHoy = conexion::consultar($mysqli, "SELECT C.id_citas, C.fecha_inicio, C.fecha_fin,
        CONCAT(CL.nombre, ' ', IFNULL(CL.apellido, '')) AS cliente, CL.telefono,
        P.nombre AS profesional, P.color, EC.nombre AS estado, EC.color AS color_estado,
        GROUP_CONCAT(S.nombre ORDER BY S.nombre SEPARATOR ', ') AS servicios
        FROM citas C
        JOIN clientes CL ON CL.id_clientes = C.id_clientes
        JOIN profesionales P ON P.id_profesionales = C.id_profesionales
        JOIN estados_citas EC ON EC.id_estados_citas = C.id_estados_citas
        LEFT JOIN citas_has_servicios CS ON CS.id_citas = C.id_citas
        LEFT JOIN servicios S ON S.id_servicios = CS.id_servicios
        WHERE C.fecha_inicio >= ? AND C.fecha_inicio < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY C.id_citas
        ORDER BY C.fecha_inicio", "ss", array($hoy, $hoy));

        // Cumpleaños de los proximos 7 dias (para felicitar / promociones)
        $cumpleanios = conexion::consultar($mysqli, "SELECT CONCAT(nombre, ' ', IFNULL(apellido, '')) AS cliente, telefono, fecha_nacimiento,
        DATEDIFF(DATE_ADD(fecha_nacimiento, INTERVAL (YEAR(?) - YEAR(fecha_nacimiento) + IF(DATE_FORMAT(fecha_nacimiento, '%m%d') < DATE_FORMAT(?, '%m%d'), 1, 0)) YEAR), ?) AS dias
        FROM clientes
        WHERE id_estados = 1 AND fecha_nacimiento IS NOT NULL
        HAVING dias <= 7
        ORDER BY dias
        LIMIT 15", "sss", array($hoy, $hoy, $hoy));

        $topServicios = conexion::consultar($mysqli, "SELECT FD.descripcion AS servicio, SUM(FD.cantidad) AS cantidad, SUM(FD.valor_total) AS total
        FROM facturas_detalle FD
        JOIN facturas F ON F.id_facturas = FD.id_facturas
        WHERE F.id_estados = 1 AND F.fecha >= ? AND F.fecha < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY FD.id_servicios, FD.id_productos, FD.descripcion
        ORDER BY total DESC
        LIMIT 5", "ss", array($inicioMes, $hoy));

        $stockBajo = conexion::consultar($mysqli, "SELECT nombre, stock, stock_minimo
        FROM productos
        WHERE id_estados = 1 AND stock <= stock_minimo
        ORDER BY stock, nombre
        LIMIT 15");

        $mysqli->close();
        return array(
            'stockBajo' => $stockBajo,
            'status' => '1',
            'citasHoy' => $citasHoy,
            'ventasHoy' => $ventasHoy,
            'ventasMes' => $ventasMes,
            'clientes' => $clientes,
            'agendaHoy' => $agendaHoy,
            'cumpleanios' => $cumpleanios,
            'topServicios' => $topServicios,
        );
    }
}
