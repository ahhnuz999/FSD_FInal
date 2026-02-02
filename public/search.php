<?php
require_once "../includes/auth_check.php";
require_once "../config/db.php";
include "../includes/header.php";

$search = "";
$result = null;

if (isset($_GET['search']) && trim($_GET['search']) !== "") {
    $search = trim($_GET['search']);

    $query = "
        SELECT 
            b.booking_id,
            r.room_number,
            r.room_type,
            o.full_name,
            o.email,
            b.check_in,
            b.check_out
        FROM bookings b
        JOIN rooms r ON b.room_id = r.room_id
        JOIN occupants o ON b.occupant_id = o.occupant_id
        WHERE r.room_number LIKE ?
           OR o.full_name LIKE ?
           OR r.room_type LIKE ?
        ORDER BY b.check_in DESC
    ";

    $stmt = $conn->prepare($query);
    $like = "%{$search}%";
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

} else {
    $query = "
        SELECT 
            b.booking_id,
            r.room_number,
            r.room_type,
            o.full_name,
            o.email,
            b.check_in,
            b.check_out
        FROM bookings b
        JOIN rooms r ON b.room_id = r.room_id
        JOIN occupants o ON b.occupant_id = o.occupant_id
        ORDER BY b.check_in DESC
    ";

    $result = $conn->query($query);
}
?>

<h2>🔍 Search Bookings</h2>

<div class="search-form">
    <form method="GET" id="searchForm">
        <input type="text" 
               name="search" 
               id="searchInput"
               placeholder="Search by room number, room type, or occupant name..."
               value="<?= htmlspecialchars($search) ?>"
               autocomplete="off">
        <button type="submit" class="btn">🔍 Search</button>
        <?php if (!empty($search)): ?>
            <a href="search.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
    
    <!-- Live search results dropdown -->
    <div id="liveSearchResults" style="display: none; position: absolute; background: white; border: 1px solid #ddd; border-radius: 5px; margin-top: 5px; max-height: 400px; overflow-y: auto; width: calc(100% - 40px); z-index: 1000; box-shadow: 0 4px 6px rgba(0,0,0,0.1);"></div>
</div>

<div id="searchResults">
<?php if ($result && $result->num_rows > 0): ?>
    <div class="message info">
        Found <strong><?= $result->num_rows ?></strong> booking(s) 
        <?= !empty($search) ? 'matching "' . htmlspecialchars($search) . '"' : '' ?>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Room Number</th>
                    <th>Room Type</th>
                    <th>Occupant</th>
                    <th>Email</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['room_number']) ?></strong></td>
                    <td><?= htmlspecialchars($row['room_type']) ?></td>
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= date('M d, Y', strtotime($row['check_in'])) ?></td>
                    <td><?= date('M d, Y', strtotime($row['check_out'])) ?></td>
                    <td>
                        <a href="edit_booking.php?id=<?= $row['booking_id'] ?>">✏️ Edit</a> |
                        <a href="delete_booking.php?id=<?= $row['booking_id'] ?>"
                           class="delete"
                           onclick="return confirm('Delete this booking?');">
                            🗑️ Delete
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <div class="icon">🔍</div>
        <p><?= !empty($search) ? 'No bookings found matching your search' : 'No bookings in the system yet' ?></p>
        <?php if (!empty($search)): ?>
            <a href="search.php" class="btn btn-secondary">Clear Search</a>
        <?php else: ?>
            <a href="add_booking.php" class="btn btn-success">Create Your First Booking</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>

<script>
// AJAX Live Search functionality
const searchInput = document.getElementById('searchInput');
const liveResults = document.getElementById('liveSearchResults');
let searchTimeout;

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();
    
    if (query.length < 2) {
        liveResults.style.display = 'none';
        return;
    }
    
    // Debounce search (wait 300ms after user stops typing)
    searchTimeout = setTimeout(() => {
        performLiveSearch(query);
    }, 300);
});

function performLiveSearch(query) {
    fetch('ajax_search.php?q=' + encodeURIComponent(query))
        .then(response => response.json())
        .then(data => {
            displayLiveResults(data);
        })
        .catch(error => {
            console.error('Search error:', error);
        });
}

function displayLiveResults(data) {
    if (data.count === 0) {
        liveResults.innerHTML = '<div style="padding: 15px; color: #999;">No results found</div>';
        liveResults.style.display = 'block';
        return;
    }
    
    let html = '<div style="padding: 10px; background: #f8f9fa; border-bottom: 1px solid #ddd; font-weight: bold;">Found ' + data.count + ' result(s)</div>';
    
    data.results.forEach(result => {
        const statusColors = {
            'confirmed': 'green',
            'pending': 'orange',
            'cancelled': 'red',
            'completed': 'blue'
        };
        const statusColor = statusColors[result.status] || 'gray';
        
        html += `
            <div style="padding: 12px; border-bottom: 1px solid #eee; cursor: pointer; transition: background 0.2s;" 
                 onmouseover="this.style.background='#f8f9fa'" 
                 onmouseout="this.style.background='white'"
                 onclick="window.location='edit_booking.php?id=${result.booking_id}'">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong style="color: #2c3e50;">🚪 ${result.room_number}</strong> 
                        <span style="color: #7f8c8d;">(${result.room_type})</span>
                        <br>
                        <span style="color: #34495e;">👤 ${result.occupant_name}</span>
                        <br>
                        <small style="color: #95a5a6;">📅 ${result.check_in} → ${result.check_out}</small>
                    </div>
                    <span style="padding: 4px 8px; background: ${statusColor}; color: white; border-radius: 3px; font-size: 11px;">
                        ${result.status.toUpperCase()}
                    </span>
                </div>
            </div>
        `;
    });
    
    liveResults.innerHTML = html;
    liveResults.style.display = 'block';
}

// Hide results when clicking outside
document.addEventListener('click', function(e) {
    if (!searchInput.contains(e.target) && !liveResults.contains(e.target)) {
        liveResults.style.display = 'none';
    }
});

// Show results when input is focused and has value
searchInput.addEventListener('focus', function() {
    if (this.value.trim().length >= 2) {
        performLiveSearch(this.value.trim());
    }
});
</script>

<?php include "../includes/footer.php"; ?>
