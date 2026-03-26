<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

$metric     = $_GET['metric'] ?? '';
$businessId = 2;
$year       = 2025;

function jsonError(string $message, int $status = 400): void {
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function fetchAllAssoc(mysqli_stmt $stmt): array {
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function getBusinessName(mysqli $conn, int $businessId): string {
    $stmt = $conn->prepare("SELECT business_name FROM Ia_Core_Business WHERE business_id = ? LIMIT 1");
    $stmt->bind_param('i', $businessId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['business_name'] ?? 'Gimnasio';
}

switch ($metric) {

    case 'dashboard_meta':
        echo json_encode([
            'business_name' => getBusinessName($conn, $businessId),
            'year'          => $year
        ], JSON_UNESCAPED_UNICODE);
        break;

    // TARJETA: Ingresos totales — kpi_id = 53
    case 'total_ingresos':
        $sql = "
            SELECT SUM(value) AS total_ingresos
            FROM Ia_Analytics_Kpi_Values
            WHERE business_id = ? AND kpi_id = 53
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        $row  = $rows[0] ?? [];
        echo json_encode([
            'year'           => $year,
            'total_ingresos' => (float)($row['total_ingresos'] ?? 0)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // TARJETA: Clientes activos — kpi_id = 59
    case 'clientes_activos':
        $sql = "
            SELECT SUM(value) AS clientes_activos
            FROM Ia_Analytics_Kpi_Values
            WHERE business_id = ? AND kpi_id = 59
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        $row  = $rows[0] ?? [];
        echo json_encode([
            'year'             => $year,
            'clientes_activos' => (float)($row['clientes_activos'] ?? 0)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // TARJETA: Nuevos clientes — kpi_id = 58
    case 'nuevos_clientes':
        $sql = "
            SELECT SUM(value) AS nuevos_clientes
            FROM Ia_Analytics_Kpi_Values
            WHERE business_id = ? AND kpi_id = 58
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        $row  = $rows[0] ?? [];
        echo json_encode([
            'year'            => $year,
            'nuevos_clientes' => (float)($row['nuevos_clientes'] ?? 0)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // TARJETA: Tasa de abandono — kpi_id = 62
    case 'tasa_abandono':
        $sql = "
            SELECT AVG(value) AS tasa_abandono
            FROM Ia_Analytics_Kpi_Values
            WHERE business_id = ? AND kpi_id = 62
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        $row  = $rows[0] ?? [];
        echo json_encode([
            'year'          => $year,
            'tasa_abandono' => (float)($row['tasa_abandono'] ?? 0)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO LÍNEA: Tendencia de ingresos — kpi_id = 53 — agrupado por mes
    case 'tendencia_ingresos':
        $sql = "
            SELECT
                DATE_FORMAT(t.date_value, '%Y-%m') AS fecha,
                SUM(v.value) AS ingresos
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id = 53
            GROUP BY DATE_FORMAT(t.date_value, '%Y-%m')
            ORDER BY DATE_FORMAT(t.date_value, '%Y-%m')
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        echo json_encode([
            'categories' => array_map(fn($r) => (string)$r['fecha'], $rows),
            'series'     => array_map(fn($r) => (float)$r['ingresos'], $rows)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO COLUMNAS: Clientes por mes — kpi_id = 58 — agrupado por mes
    case 'clientes_por_mes':
        $sql = "
            SELECT
                DATE_FORMAT(t.date_value, '%Y-%m') AS fecha,
                SUM(ROUND(v.value)) AS nuevos_clientes
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id = 58
            GROUP BY DATE_FORMAT(t.date_value, '%Y-%m')
            ORDER BY DATE_FORMAT(t.date_value, '%Y-%m')
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        echo json_encode([
            'categories' => array_map(fn($r) => (string)$r['fecha'], $rows),
            'series'     => array_map(fn($r) => (float)$r['nuevos_clientes'], $rows)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO COLUMNAS APILADAS: Activos vs Recurrentes — kpi_id = 59, 60 — agrupado por mes
    case 'activos_vs_recurrentes':
        $sql = "
            SELECT
                DATE_FORMAT(t.date_value, '%Y-%m') AS fecha,
                SUM(CASE WHEN v.kpi_id = 59 THEN v.value END) AS clientes_activos,
                SUM(CASE WHEN v.kpi_id = 60 THEN v.value END) AS clientes_recurrentes
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id IN (59, 60)
            GROUP BY DATE_FORMAT(t.date_value, '%Y-%m')
            ORDER BY DATE_FORMAT(t.date_value, '%Y-%m')
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        echo json_encode([
            'categories'           => array_map(fn($r) => (string)$r['fecha'], $rows),
            'clientes_activos'     => array_map(fn($r) => (float)($r['clientes_activos'] ?? 0), $rows),
            'clientes_recurrentes' => array_map(fn($r) => (float)($r['clientes_recurrentes'] ?? 0), $rows)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO ÁREA: Asistencia vs Faltas — kpi_id = 83, 84 — agrupado por mes
    case 'asistencia_vs_faltas':
        $sql = "
            SELECT
                DATE_FORMAT(t.date_value, '%Y-%m') AS fecha,
                SUM(CASE WHEN v.kpi_id = 83 THEN v.value END) AS asistencia,
                SUM(CASE WHEN v.kpi_id = 84 THEN v.value END) AS no_show
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id IN (83, 84)
            GROUP BY DATE_FORMAT(t.date_value, '%Y-%m')
            ORDER BY DATE_FORMAT(t.date_value, '%Y-%m')
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        echo json_encode([
            'categories' => array_map(fn($r) => (string)$r['fecha'], $rows),
            'asistencia' => array_map(fn($r) => (float)($r['asistencia'] ?? 0), $rows),
            'no_show'    => array_map(fn($r) => (float)($r['no_show'] ?? 0), $rows)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO COLUMNA + LÍNEA: Disponibilidad de capacidad vs Uso de capacidad — kpi_id = 90, 85 — agrupado por mes
    // 90 = Ocupación  |  85 = Uso de Capacidad
    case 'capacidad_vs_uso':
        $sql = "
            SELECT
                DATE_FORMAT(t.date_value, '%Y-%m') AS fecha,
                AVG(CASE WHEN v.kpi_id = 90 THEN v.value END) AS ocupacion,
                AVG(CASE WHEN v.kpi_id = 85 THEN v.value END) AS uso_capacidad
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id IN (90, 85)
            GROUP BY DATE_FORMAT(t.date_value, '%Y-%m')
            ORDER BY DATE_FORMAT(t.date_value, '%Y-%m')
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        echo json_encode([
            'categories'    => array_map(fn($r) => (string)$r['fecha'], $rows),
            'ocupacion'     => array_map(fn($r) => (float)($r['ocupacion'] ?? 0), $rows),
            'uso_capacidad' => array_map(fn($r) => (float)($r['uso_capacidad'] ?? 0), $rows)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO PIE: Eventos operativos vs digitales — kpi_id = 71, 66
    // 71 = Eventos Operativos  |  66 = Eventos Digitales
    case 'eventos_operativos_vs_digitales':
        $sql = "
            SELECT
                t.date_value AS fecha,
                SUM(CASE WHEN v.kpi_id = 71 THEN ROUND(v.value) END) AS eventos_operativos,
                SUM(CASE WHEN v.kpi_id = 66 THEN ROUND(v.value) END) AS eventos_digitales
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id IN (71, 66)
            GROUP BY t.date_value
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        $operativos = 0;
        $digitales  = 0;
        foreach ($rows as $r) {
            $operativos += (float)($r['eventos_operativos'] ?? 0);
            $digitales  += (float)($r['eventos_digitales'] ?? 0);
        }
        echo json_encode([
            'data' => [
                ['name' => 'Eventos operativos', 'y' => $operativos],
                ['name' => 'Eventos digitales',  'y' => $digitales]
            ]
        ], JSON_UNESCAPED_UNICODE);
        break;

    // GRÁFICO BARRAS: Ingreso promedio vs Costo adquisición — kpi_id = 87, 64 — agrupado por mes
    // 87 = Ingreso Promedio  |  64 = Costo Adquisición
    case 'ingreso_vs_costo':
        $sql = "
            SELECT
                DATE_FORMAT(t.date_value, '%Y-%m') AS fecha,
                AVG(CASE WHEN v.kpi_id = 87 THEN v.value END) AS ingreso_promedio,
                AVG(CASE WHEN v.kpi_id = 64 THEN v.value END) AS costo_adquisicion
            FROM Ia_Analytics_Kpi_Values v
            JOIN Ia_Analytics_Dim_Time t ON v.date_id = t.date_value
            WHERE v.business_id = ? AND v.kpi_id IN (87, 64)
            GROUP BY DATE_FORMAT(t.date_value, '%Y-%m')
            ORDER BY DATE_FORMAT(t.date_value, '%Y-%m')
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $businessId);
        $rows = fetchAllAssoc($stmt);
        echo json_encode([
            'categories'        => array_map(fn($r) => (string)$r['fecha'], $rows),
            'ingreso_promedio'  => array_map(fn($r) => (float)($r['ingreso_promedio'] ?? 0), $rows),
            'costo_adquisicion' => array_map(fn($r) => (float)($r['costo_adquisicion'] ?? 0), $rows)
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        jsonError('Métrica no válida', 404);
}