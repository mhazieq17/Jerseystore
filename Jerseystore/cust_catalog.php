<?php
// =========================================
// 1. SESSION & DATABASE CONNECTION
// =========================================
session_start();

// Security Check: Redirect to login if the user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "db_connect.php";

// Fetch the logged-in user's name for a personalized welcome
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user_data = $user_result->fetch_assoc();
$customer_name = $user_data ? htmlspecialchars($user_data['full_name']) : "Fan";
$user_query->close();

// =========================================
// 2. FETCH DATA FOR CATALOG & REVIEWS
// =========================================
// Fetch Jerseys
$sql = "SELECT * FROM jerseys ORDER BY created_at DESC";
$result = $conn->query($sql);

// Fetch Latest 3 Reviews
$reviews_sql = "
    SELECT r.jersey_name, r.comment, r.rating, r.created_at, u.full_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.user_id 
    ORDER BY r.created_at DESC 
    LIMIT 3";
$reviews_result = $conn->query($reviews_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Catalog | JerseyStore</title>
    <style>
        :root {
            --primary-dark: #111827;
            --accent-color: #f97316;
            --accent-hover: #ea580c;
            --text-main: #374151;
            --bg-light: #f3f4f6;
            --white: #ffffff;
            --border-color: #d1d5db;
        }

        body {
            background-color: var(--bg-light);
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-main);
        }

        header {
            background: var(--primary-dark);
            color: var(--white);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        header h1 span {
            color: var(--accent-color);
        }

        nav a {
            color: var(--white);
            margin-left: 25px;
            text-decoration: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            transition: color 0.3s ease;
        }

        nav a:hover, nav a.active {
            color: var(--accent-color);
        }

        .sub-header {
            background: #1f2937;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid var(--accent-color);
        }

        .sub-header h2 {
            margin: 0;
            font-size: 22px;
            color: var(--white);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sub-header .nav-btn {
            color: var(--white);
            margin-left: 15px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            transition: color 0.3s ease;
        }

        .sub-header .nav-btn:hover {
            color: var(--accent-color);
        }

        .logout-btn {
            background: #ef4444;
            padding: 8px 15px;
            border-radius: 6px;
            margin-left: 20px !important;
        }

        .logout-btn:hover {
            background: #dc2626 !important;
            color: var(--white) !important;
        }

        .welcome {
            text-align: center;
            margin: 40px 20px 20px;
            font-size: 18px;
            color: var(--primary-dark);
        }

        .welcome strong {
            color: var(--accent-color);
        }

        .search-bar {
            text-align: center;
            margin: 20px;
        }

        .search-bar input {
            padding: 12px 20px;
            width: 100%;
            max-width: 400px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .search-bar input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2);
        }

        .section-title {
            max-width: 1100px;
            margin: 40px auto 20px auto;
            padding: 0 20px;
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-dark);
            text-transform: uppercase;
            border-left: 5px solid var(--accent-color);
        }

        .catalog {
            max-width: 1100px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            padding: 0 20px 40px;
            justify-items: center;
        }

        .jersey-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 250px;
            overflow: hidden;
            text-align: center;
            padding-bottom: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .jersey-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        }

        .jersey-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background-color: #e5e7eb;
        }

        .jersey-card h4 {
            margin: 15px 10px 5px;
            font-size: 18px;
            color: var(--primary-dark);
        }

        .jersey-card .team {
            margin: 0;
            font-size: 14px;
            color: #6b7280;
            font-weight: 600;
        }

        .jersey-card .price {
            margin: 10px 0;
            font-size: 18px;
            font-weight: bold;
            color: var(--accent-color);
        }

        .jersey-card button {
            padding: 10px 20px;
            border: none;
            background: var(--primary-dark);
            color: var(--white);
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .jersey-card button:hover {
            background: var(--accent-color);
        }

        .no-data {
            grid-column: 1 / -1;
            text-align: center;
            font-size: 18px;
            color: var(--text-main);
            padding: 40px;
        }

        .reviews-wrapper {
            background-color: var(--white);
            padding: 50px 20px;
            margin-top: 40px;
            border-top: 1px solid var(--border-color);
        }

        .reviews-grid {
            max-width: 1100px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .review-card {
            background: var(--bg-light);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 4px solid var(--accent-color);
        }

        .stars {
            color: #fbbf24;
            font-size: 18px;
            margin-bottom: 10px;
            letter-spacing: 2px;
        }

        .review-text {
            font-style: italic;
            color: var(--text-main);
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .reviewer-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .reviewer-name {
            font-weight: bold;
            color: var(--primary-dark);
            font-size: 14px;
            text-transform: uppercase;
        }

        .reviewed-item {
            font-size: 12px;
            color: #6b7280;
            font-weight: bold;
        }

        footer {
            text-align: center;
            background: var(--primary-dark);
            color: var(--white);
            padding: 20px;
            font-size: 14px;
        }

        footer span {
            color: var(--accent-color);
            font-weight: bold;
        }
    </style>
</head>
<body>

    <header>
        <h1>Jersey<span>Store</span></h1>
        <nav>
            <a href="cust_catalog.php" class="active">Catalog</a>
        </nav>
    </header>

    <div class="sub-header">
        <h2>Player Dashboard</h2>
        <nav>
            <a href="cust_orders.php" class="nav-btn">My Orders</a>
            <a href="cust_profile.php" class="nav-btn">My Profile</a>
            <a href="logout.php" class="nav-btn logout-btn">Log Out</a>
        </nav>
    </div>

    <main>
        <div class="welcome">
            <p>Welcome back, <strong><?= $customer_name ?></strong>!</p>
            <p>Browse and grab your favorite gear, from <strong>Authentic Kits</strong> to <strong>Retro Classics</strong>.</p>
        </div>

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search by team, season, or name...">
        </div>

        <div class="section-title">Exclusive Member Access</div>
        
        <div class="catalog">
            <?php
            // =========================================
            // 3. GENERATE CARDS DYNAMICALLY
            // =========================================
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    
                    $price = number_format($row["price"], 2);
                    $imagePath = !empty($row["image"]) ? $row["image"] : 'default-jersey.jpg';
                    $teamName = !empty($row["team_name"]) ? $row["team_name"] : 'Unknown Team';
                    $season = !empty($row["season"]) ? $row["season"] : 'N/A';

                    echo '<div class="jersey-card">';
                    echo '    <img src="' . htmlspecialchars($imagePath) . '" alt="' . htmlspecialchars($row["name"]) . '">';
                    echo '    <h4>' . htmlspecialchars($row["name"]) . '</h4>';
                    echo '    <p class="team">' . htmlspecialchars($teamName) . ' | Season ' . htmlspecialchars($season) . '</p>';
                    echo '    <p class="price">RM ' . $price . '</p>';
                    
                    echo '    <a href="cust_checkout.php?jersey_id=' . $row['jersey_id'] . '&title=' . urlencode($row['name']) . '&price=' . $row['price'] . '">';
                    echo '        <button>Buy Now</button>';
                    echo '    </a>';
                    echo '</div>';
                }
            } else {
                echo '<p class="no-data">No jerseys available at the moment. Please check back later!</p>';
            }
            ?>
        </div>

        <div class="reviews-wrapper">
            <div class="section-title" style="margin-top: 0;">What Our Fans Say</div>
            <div class="reviews-grid">
                <?php
                if ($reviews_result && $reviews_result->num_rows > 0) {
                    while($rev = $reviews_result->fetch_assoc()) {
                        $rating = (int)$rev['rating'];
                        $stars_html = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                        
                        echo '<div class="review-card">';
                        echo '    <div class="stars">' . $stars_html . '</div>';
                        echo '    <p class="review-text">"' . htmlspecialchars($rev['comment']) . '"</p>';
                        echo '    <div class="reviewer-info">';
                        echo '        <span class="reviewer-name">- ' . htmlspecialchars($rev['full_name']) . '</span>';
                        echo '        <span class="reviewed-item">Purchased: ' . htmlspecialchars($rev['jersey_name']) . '</span>';
                        echo '    </div>';
                        echo '</div>';
                    }
                } else {
                    echo '<p class="no-data" style="grid-column: 1 / -1;">No reviews yet. Be the first to grab a kit and leave your thoughts!</p>';
                }
                
                $conn->close();
                ?>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. All rights reserved.</p>
    </footer>

    <script>
        // =========================================
        // 5. JAVASCRIPT SEARCH FILTER
        // =========================================
        document.getElementById("searchInput").addEventListener("keyup", function() {
            let filter = this.value.toLowerCase();
            let jerseys = document.querySelectorAll(".jersey-card");

            jerseys.forEach(function(jersey) {
                let title = jersey.querySelector("h4").textContent.toLowerCase();
                let teamInfo = jersey.querySelector(".team").textContent.toLowerCase();

                if (title.includes(filter) || teamInfo.includes(filter)) {
                    jersey.style.display = "block";
                } else {
                    jersey.style.display = "none";
                }
            });
        });
    </script>

</body>
</html>