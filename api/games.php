<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$csv_path = __DIR__ . '/../data/games.csv';

// Leer CSV a array asociativo
function leerCSV($path) {
    $rows = [];
    if (($file = fopen($path, 'r')) !== false) {
        $headers = fgetcsv($file);
        while (($data = fgetcsv($file)) !== false) {
            $rows[] = array_combine($headers, $data);
        }
        fclose($file);
    }
    return $rows;
}

// Guardar array en CSV
function guardarCSV($path, $rows) {
    if (($file = fopen($path, 'w')) !== false) {
        fputcsv($file, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($file, $row);
        }
        fclose($file);
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$games = leerCSV($csv_path);

switch ($method) {
    // 🔹 GET: obtener lista o buscar por característica
    case 'GET':
        if (isset($_GET['feature'])) {
            $feature = strtolower($_GET['feature']);
            $result = array_filter($games, function ($j) use ($feature) {
                return strpos(strtolower($j['features']), $feature) !== false;
            });
            echo json_encode(array_values($result));
        } else {
            echo json_encode($games);
        }
        break;

    // 🔹 POST: agregar nuevo juego
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['name'])) {
            echo json_encode(["error" => "Datos inválidos"]);
            exit;
        }

        $last_id = end($games)['id'] ?? 0;
        $nuevo = [
            "id" => $last_id + 1,
            "name" => $data['name'],
            "features" => $data['features'],
            "year" => $data['year'],
            "genre" => $data['genre']
        ];
        $games[] = $nuevo;
        guardarCSV($csv_path, $games);
        echo json_encode(["message" => "Juego agregado exitosamente"]);
        break;

    // 🔹 PUT: actualizar juego existente
    case 'PUT':
        parse_str($_SERVER['QUERY_STRING'], $query);
        $id = $query['id'] ?? null;
        if (!$id) { echo json_encode(["error" => "ID requerido"]); exit; }

        $data = json_decode(file_get_contents('php://input'), true);
        $actualizado = false;

        foreach ($games as &$juego) {
            if ($juego['id'] == $id) {
                $juego['name'] = $data['name'] ?? $juego['name'];
                $juego['features'] = $data['features'] ?? $juego['features'];
                $juego['year'] = $data['year'] ?? $juego['year'];
                $juego['genre'] = $data['genre'] ?? $juego['genre'];
                $actualizado = true;
                break;
            }
        }

        if ($actualizado) {
            guardarCSV($csv_path, $games);
            echo json_encode(["message" => "Juego actualizado exitosamente"]);
        } else {
            echo json_encode(["error" => "Juego no encontrado"]);
        }
        break;

    // 🔹 DELETE: eliminar juego
    case 'DELETE':
        parse_str($_SERVER['QUERY_STRING'], $query);
        $id = $query['id'] ?? null;
        if (!$id) { echo json_encode(["error" => "ID requerido"]); exit; }

        $nueva_lista = array_filter($games, fn($j) => $j['id'] != $id);
        guardarCSV($csv_path, array_values($nueva_lista));
        echo json_encode(["message" => "Juego eliminado exitosamente"]);
        break;

    default:
        echo json_encode(["error" => "Método no soportado"]);
        break;
}
?>
