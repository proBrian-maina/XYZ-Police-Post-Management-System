<?php
//  OFFICER DASHBOARD
// Retrieve and process occurrence records.

require_once "auth_check.php";

require_once "db_connection.php";
require_once "csrf.php";

$officer_name = $_SESSION["full_name"] ?? "Officer";

// Incident types required by the assessment.
$incident_types = [
    "Theft",
    "Assault",
    "Fraud",
    "Traffic Accident",
    "Missing Person",
    "Burglary"
];

// Retrieve all occurrence records from MySQL.
$sql = "SELECT id, ob_number, occurrence_date, occurrence_time,
               complainant_name, incident_type, description
        FROM occurrences
        ORDER BY id DESC";

$result = $conn->query($sql);

// Store all retrieved records in a PHP array.
$occurrences = [];

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $occurrences[] = $row;
    }

} else {

    error_log("Dashboard query failed: " . $conn->error);

    die("Unable to retrieve occurrence records. Please try again later.");
}

// Calculate the total number of occurrence records.
$total_occurrences = count($occurrences);

// Initialize each incident type to zero.
$incident_counts = array_fill_keys($incident_types, 0);

// Count the number of records for each incident type.
foreach ($occurrences as $occurrence) {
    $type = $occurrence["incident_type"];

    // Include an unexpected type safely if one exists in the database.
    if (!array_key_exists($type, $incident_counts)) {
        $incident_counts[$type] = 0;
    }

    $incident_counts[$type]++;
}

// Identify the most common incident type.
// More than one type may share the highest count.
$most_common = "No incidents recorded";
$highest_count = 0;

if ($total_occurrences > 0) {
    $highest_count = max($incident_counts);
    $most_common_types = [];

    foreach ($incident_counts as $type => $count) {
        if ($count === $highest_count) {
            $most_common_types[] = $type;
        }
    }

    $most_common = implode(", ", $most_common_types);
}

// DASHBOARD SEARCH AND INCIDENT FILTER
$search_keyword = trim($_GET["keyword"] ?? "");
$selected_type = trim($_GET["incident_type"] ?? "");

$display_occurrences = $occurrences;

$allowed_types = [
    "Theft",
    "Assault",
    "Fraud",
    "Traffic Accident",
    "Missing Person",
    "Burglary"
];

// Validate selected incident type.
if (
    $selected_type !== "" &&
    !in_array($selected_type, $allowed_types, true)
) {
    $selected_type = "";
}

if ($search_keyword !== "" || $selected_type !== "") {

    $search_sql = "
        SELECT id, ob_number, occurrence_date, occurrence_time,
               complainant_name, incident_type, description
        FROM occurrences
        WHERE 1=1
    ";

    $params = [];
    $types = "";

    if ($search_keyword !== "") {
        $search_sql .= "
            AND (
                ob_number LIKE ?
                OR complainant_name LIKE ?
                OR incident_type LIKE ?
                OR description LIKE ?
            )
        ";

        $search_term = "%" . $search_keyword . "%";

        $params = array_merge($params, [
            $search_term,
            $search_term,
            $search_term,
            $search_term
        ]);

        $types .= "ssss";
    }

    if ($selected_type !== "") {
        $search_sql .= " AND incident_type = ?";
        $params[] = $selected_type;
        $types .= "s";
    }

    $search_sql .= " ORDER BY id DESC";

    $search_stmt = $conn->prepare($search_sql);

    if (!$search_stmt) {
        error_log("Dashboard search preparation failed: " . $conn->error);
        die("Unable to search occurrence records.");
    }

    $search_stmt->bind_param($types, ...$params);

    if (!$search_stmt->execute()) {
        error_log("Dashboard search failed: " . $search_stmt->error);
        die("Unable to retrieve search results.");
    }

    $search_result = $search_stmt->get_result();
    $display_occurrences = [];

    while ($row = $search_result->fetch_assoc()) {
        $display_occurrences[] = $row;
    }

    $search_stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | XYZ Police Post</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-shell">
    <header class="topbar">
        <div>
            <h1>XYZ POLICE POST</h1>
            <p>Occurrence Book Management System</p>
        </div>
        <nav>
            <a href="homepage.php">Dashboard</a>
            <a href="record_occurrence.php">Record Occurrences</a>

           <form action="logout.php" method="POST">
    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
    >

    <button type="submit" class="nav-logout">
        Logout
    </button>
</form>
        </nav>
    </header>

    <main class="main-content">
        <section class="welcome-panel">
            <div>
                <p class="eyebrow">OFFICER DASHBOARD</p>
                <h2>Welcome, <?php echo htmlspecialchars($officer_name); ?></h2>
                <p>Manage and review occurrence records for XYZ Police Post.</p>
            </div>
            <a class="btn" href="record_occurrence.php">+ Record Occurrences</a>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Total Occurrences</span>
                <strong><?php echo $total_occurrences; ?></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Most Common Incident</span>
                <strong class="stat-text"><?php echo htmlspecialchars($most_common); ?></strong>
                <?php if ($total_occurrences > 0): ?>
                    <small><?php echo $highest_count; ?> record(s)</small>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div class="search-container">

    <h3>Search Occurrence Records</h3>

    <form method="GET" action="homepage.php" id="searchForm">

        <input
            type="search"
            id="searchInput"
            name="keyword"
            placeholder="Search OB Number, complainant, incident..."
            value="<?php echo htmlspecialchars($search_keyword, ENT_QUOTES, 'UTF-8'); ?>"
        >
        <select name="incident_type" id="incidentTypeFilter">
    <option value="">All Incident Types</option>

    <?php foreach ($allowed_types as $type): ?>
        <option value="<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>"
            <?php echo ($selected_type === $type) ? "selected" : ""; ?>>
            <?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>
        </option>
    <?php endforeach; ?>
</select>

        <button type="submit" class="btn">
            Search
        </button>

        <button type="button" class="btn btn-secondary" id="clearSearch">
            Clear
        </button>

    </form>

    <p id="searchStatus" class="muted" aria-live="polite">
        <?php echo count($display_occurrences); ?> record(s) displayed.
    </p>

</div>
            <div class="section-heading">
                <div>
                    <h2>Occurrences by Incident Type</h2>
                    <p class="muted">Number of records in each category.</p>
                </div>
            </div>

            <div class="incident-grid">
                <?php foreach ($incident_counts as $type => $count): ?>
                    <div class="incident-count">
                        <span><?php echo htmlspecialchars($type); ?></span>
                        <strong><?php echo $count; ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>All Occurrence Records</h2>
                    <p class="muted">Records retrieved from the occurrences table.</p>
                </div>
                <a class="btn btn-small" href="record_occurrence.php">Add Records</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>OB Number</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Complainant</th>
                            <th>Incident Type</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="occurrenceResults">

<?php if (!empty($display_occurrences)): ?>

    <?php foreach ($display_occurrences as $occurrence): ?>
                            <tr>
                                <td><?php echo (int)$occurrence["id"]; ?></td>
                                <td><?php echo htmlspecialchars($occurrence["ob_number"]); ?></td>
                                <td><?php echo htmlspecialchars($occurrence["occurrence_date"]); ?></td>
                                <td><?php echo htmlspecialchars(substr($occurrence["occurrence_time"], 0, 5)); ?></td>
                                <td><?php echo htmlspecialchars($occurrence["complainant_name"]); ?></td>
                                <td><?php echo htmlspecialchars($occurrence["incident_type"]); ?></td>
                                <td class="description-cell"><?php echo htmlspecialchars($occurrence["description"]); ?></td>
                                <td class="actions">
                                    <a href="edit.php?id=<?php echo (int)$occurrence["id"]; ?>">Edit</a>
                                    <a class="delete-link" href="delete.php?id=<?php echo (int)$occurrence["id"]; ?>">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-state">
                                No occurrence records have been entered yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"
     aria-label="Occurrence record pages"></div>
        </section>
    </main>

    <footer class="footer">
        &copy; 2026 XYZ Police Post - Occurrence Book Management System
    </footer>
</div>

<script>
const searchInput = document.getElementById("searchInput");
const searchForm = document.getElementById("searchForm");
const resultsBody = document.getElementById("occurrenceResults");
const searchStatus = document.getElementById("searchStatus");
const clearSearch = document.getElementById("clearSearch");
const pagination = document.getElementById("pagination");

const rowsPerPage = 10;
let currentPage = 1;

let searchTimer;
let activeRequest;

// Create a table cell safely.
function createCell(value, className = "") {

    const cell = document.createElement("td");

    cell.textContent = value ?? "";

    if (className) {
        cell.className = className;
    }

    return cell;
}


function applyPagination() {
    const rows = Array.from(resultsBody.querySelectorAll("tr"));

    // Handle the empty-results message.
    const isEmpty =
        rows.length === 1 &&
        rows[0].querySelector(".empty-state");

    if (isEmpty) {
        pagination.replaceChildren();
        pagination.hidden = true;
        return;
    }

    const totalPages = Math.ceil(rows.length / rowsPerPage);

    if (currentPage > totalPages) {
        currentPage = totalPages || 1;
    }

    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;

    rows.forEach((row, index) => {
        row.hidden = index < start || index >= end;
    });

    pagination.replaceChildren();

    if (totalPages <= 1) {
        pagination.hidden = true;
        return;
    }

    pagination.hidden = false;

    const previousButton = document.createElement("button");
    previousButton.type = "button";
    previousButton.className = "btn btn-secondary";
    previousButton.textContent = "Previous";
    previousButton.disabled = currentPage === 1;

    previousButton.addEventListener("click", function () {
        if (currentPage > 1) {
            currentPage--;
            applyPagination();
        }
    });

    const pageInfo = document.createElement("span");
    pageInfo.textContent =
        "Page " + currentPage + " of " + totalPages;

    const nextButton = document.createElement("button");
    nextButton.type = "button";
    nextButton.className = "btn btn-secondary";
    nextButton.textContent = "Next";
    nextButton.disabled = currentPage === totalPages;

    nextButton.addEventListener("click", function () {
        if (currentPage < totalPages) {
            currentPage++;
            applyPagination();
        }
    });

    pagination.appendChild(previousButton);
    pagination.appendChild(pageInfo);
    pagination.appendChild(nextButton);
}


// Display matching records.
function displayResults(records) {

    resultsBody.replaceChildren();

    if (records.length === 0) {

        const row = document.createElement("tr");
        const cell = document.createElement("td");

        cell.colSpan = 8;
        cell.className = "empty-state";
        cell.textContent = "No matching occurrence records found.";

        row.appendChild(cell);
        resultsBody.appendChild(row);

    } else {

        records.forEach(record => {

            const row = document.createElement("tr");

            row.appendChild(createCell(record.id));
            row.appendChild(createCell(record.ob_number));
            row.appendChild(createCell(record.occurrence_date));
            row.appendChild(createCell(
                (record.occurrence_time || "").substring(0, 5)
            ));
            row.appendChild(createCell(record.complainant_name));
            row.appendChild(createCell(record.incident_type));
            row.appendChild(createCell(
                record.description,
                "description-cell"
            ));

            const actions = document.createElement("td");
            actions.className = "actions";

            const editLink = document.createElement("a");
            editLink.textContent = "Edit";
            editLink.href = "edit.php?id=" + encodeURIComponent(record.id);

            const deleteLink = document.createElement("a");
            deleteLink.textContent = "Delete";
            deleteLink.className = "delete-link";
            deleteLink.href = "delete.php?id=" + encodeURIComponent(record.id);

            actions.appendChild(editLink);
            actions.appendChild(document.createTextNode(" "));
            actions.appendChild(deleteLink);

            row.appendChild(actions);

        });
    }

    searchStatus.textContent =
        records.length + " record(s) found.";

          resultsBody.appendChild(row);
            currentPage = 1;
             applyPagination();
}

// Perform live search.
async function performLiveSearch(keyword, incidentType) {
    if (activeRequest) activeRequest.abort();

    activeRequest = new AbortController();

    searchStatus.textContent = "Searching...";

    const params = new URLSearchParams({
        keyword: keyword,
        incident_type: incidentType
    });

    try {
        const response = await fetch(
            "search_occurrences.php?" + params.toString(),
            { signal: activeRequest.signal }
        );

        if (!response.ok) {
            throw new Error("Search request failed.");
        }

        const records = await response.json();

        if (!Array.isArray(records)) {
            throw new Error("Invalid search response.");
        }

        displayResults(records);

    } catch (error) {
        if (error.name !== "AbortError") {
            searchStatus.textContent =
                "Unable to search records. Please try again.";
        }
    }
}


// Listen for typing.
const incidentTypeFilter =
    document.getElementById("incidentTypeFilter");

function updateLiveSearch() {
    clearTimeout(searchTimer);

    const keyword = searchInput.value.trim();
    const incidentType = incidentTypeFilter.value;

    searchTimer = setTimeout(() => {
        performLiveSearch(keyword, incidentType);
    }, 300);
}

searchInput.addEventListener("input", updateLiveSearch);

incidentTypeFilter.addEventListener("change", updateLiveSearch);

// Clear search and restore all records.
clearSearch.addEventListener("click", function () {

    window.location.href = "homepage.php";

});
// Apply pagination to the records initially loaded by PHP.
applyPagination();
</script>

</body>
</html>
