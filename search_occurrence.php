
<?php
// ============================================
// XYZ POLICE POST
// LIVE OCCURRENCE SEARCH
// ============================================

require_once "auth_check.php";

require_once "db_connection.php";

// Accept the search keyword.

$keyword = trim($_GET["keyword"] ?? "");
$selected_type = trim($_GET["incident_type"] ?? "");

$allowed_types = [
    "Theft",
    "Assault",
    "Fraud",
    "Traffic Accident",
    "Missing Person",
    "Burglary"
];

if (
    strlen($keyword) > 100 ||
    (
        $selected_type !== "" &&
        !in_array($selected_type, $allowed_types, true)
    )
) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid search parameters."]);
    exit();
}

$sql = "
    SELECT id, ob_number, occurrence_date, occurrence_time,
           complainant_name, incident_type, description
    FROM occurrences
    WHERE 1=1
";

$params = [];
$types = "";

if ($keyword !== "") {
    $sql .= "
        AND (
            ob_number LIKE ?
            OR complainant_name LIKE ?
            OR incident_type LIKE ?
            OR description LIKE ?
        )
    ";

    $search_term = "%" . $keyword . "%";

    $params = [
        $search_term,
        $search_term,
        $search_term,
        $search_term
    ];

    $types .= "ssss";
}

if ($selected_type !== "") {
    $sql .= " AND incident_type = ?";
    $params[] = $selected_type;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log("Live search preparation failed: " . $conn->error);
    http_response_code(500);
    echo json_encode(["error" => "Unable to search records."]);
    exit();
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$search_term = "%" . $keyword . "%";

$stmt->bind_param(
    "ssss",
    $search_term,
    $search_term,
    $search_term,
    $search_term
);

if (!$stmt->execute()) {
    error_log("Live search execution failed: " . $stmt->error);
    http_response_code(500);
    echo json_encode(["error" => "Unable to search records."]);
    $stmt->close();
    exit();
}

$result = $stmt->get_result();

$occurrences = [];

while ($row = $result->fetch_assoc()) {
    $occurrences[] = $row;
}

$stmt->close();

// Return matching records as JSON.
echo json_encode(
    $occurrences,
    JSON_INVALID_UTF8_SUBSTITUTE
);

?>
