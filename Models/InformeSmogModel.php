<?php
class InformeSmogModel extends Query
{
    public function obtenerClientes()
    {
        // Incluir clientes desactivados para conservar el historial.
        return $this->selectAll(
            "SELECT id_customer, nombre_cliente, estatus
             FROM customers ORDER BY nombre_cliente, id_customer"
        );
    }

    public function obtenerInforme(array $filtros)
    {
        // Solo SELECT. Un registro por certificado: el VIN puede repetirse.
        // El ultimo intento vinculado debe corresponder al VIN del certificado.
        // Las tablas tienen collations diferentes en el esquema actual.
        $sql = "SELECT c.cert_number AS cert_number,
                       IFNULL(c.vin, '') AS vin,
                       c.test_date AS fecha,
                       COALESCE(NULLIF(TRIM(cu.nombre_cliente), ''), 'Sin cliente asignado') AS cliente,
                       CASE
                           WHEN p.id IS NULL THEN 'sin_evidencia'
                           WHEN UPPER(COALESCE(p.datos_respuesta, '')) LIKE '%[TEST]%'
                             OR UPPER(COALESCE(p.fotos_respuesta, '')) LIKE '%[TEST]%' THEN 'prueba'
                           WHEN p.datos_status = 'success' AND p.fotos_status = 'success'
                             AND p.resultado = 'aprobado'
                             AND NULLIF(TRIM(p.datos_respuesta), '') IS NOT NULL
                             AND NULLIF(TRIM(p.fotos_respuesta), '') IS NOT NULL THEN 'validado'
                           WHEN p.datos_status = 'failed' OR p.fotos_status = 'failed'
                             OR p.resultado IN ('rechazado_datos', 'rechazado_fotos') THEN 'rechazado'
                           ELSE 'no_confirmado'
                       END AS estado_secomext
                FROM certificates c
                LEFT JOIN customers cu ON cu.id_customer = c.client_id
                LEFT JOIN cert_prevalidaciones p ON p.id = (
                    SELECT MAX(p2.id)
                    FROM cert_prevalidaciones p2
                    WHERE p2.cert_number = c.cert_number COLLATE utf8mb4_general_ci
                      AND p2.vin = c.vin COLLATE utf8mb4_general_ci
                )
                WHERE 1 = 1";
        $params = [];
        if ($filtros['inicio'] !== '') {
            $sql .= " AND c.test_date >= ?";
            $params[] = $filtros['inicio'];
        }
        if ($filtros['fin'] !== '') {
            $sql .= " AND c.test_date <= ?";
            $params[] = $filtros['fin'];
        }
        if ($filtros['cliente'] === 'sin_cliente') {
            $sql .= " AND (cu.id_customer IS NULL OR TRIM(cu.nombre_cliente) = '')";
        } elseif ($filtros['cliente'] !== '') {
            $sql .= " AND c.client_id = ?";
            $params[] = (int) $filtros['cliente'];
        }
        $sql .= " ORDER BY c.test_date DESC, c.cert_number DESC";
        $rows = $this->selectAll($sql, $params);
        if (!is_array($rows)) {
            return false;
        }
        foreach ($rows as &$row) {
            $row['validacion'] = $this->resolverValidacion($row['estado_secomext']);
            unset($row['estado_secomext']);
        }
        unset($row);
        return $rows;
    }

    // Punto de extension: agregar una fuente comprobable de CAAREM al
    // integrarla. No inferir CAAREM por ausencia de registros de Secomext.
    private function resolverValidacion(string $estado): string
    {
        $etiquetas = [
            'validado' => 'Secomext - Validado',
            'prueba' => 'Secomext - Prueba (no válida)',
            'rechazado' => 'Secomext - Rechazado',
            'no_confirmado' => 'Secomext - No confirmado',
            'sin_evidencia' => 'Sin evidencia de validación'
        ];
        return $etiquetas[$estado] ?? $etiquetas['sin_evidencia'];
    }
}
