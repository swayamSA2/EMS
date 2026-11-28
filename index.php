<?php
// Public landing page
require_once "auth_check.php";
require_once "db.php";

$page_title = "Event Management System - Home";

// Fetch the next three upcoming events ordered by start date
$conn = get_connection();
$sql = "SELECT id, title, category, image_path, description, venue, start_date, end_date 
        FROM events 
        WHERE (is_deleted = 0 OR is_deleted IS NULL) AND start_date > CURRENT_DATE 
        ORDER BY start_date ASC, id ASC 
        LIMIT 3";
$ps = $conn->prepare($sql);
$ps->execute();
$rs = $ps->get_result();

include_once "navbar.php";
?>

<main class="container py-4">
    <!-- 2. Hero Section -->
    <section id="home" class="hero-section text-center">
        <h1 class="display-5 fw-bold text-primary">BookMyEvent</h1>
        <p class="lead text-secondary my-3">
            Discover, explore, and register for exciting college events, workshops, and competitions all in one place.
        </p>
        <a href="#events" class="btn btn-primary btn-lg mt-2">View Upcoming Events</a>
    </section>

    <!-- 3. Upcoming Events Section -->
    <section id="events" class="my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h3 fw-bold">Upcoming Events</h2>
        </div>

        <?php if ($rs->num_rows === 0): ?>
            <div class="alert alert-info">No upcoming events at the moment.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($event = $rs->fetch_assoc()): 
                    // Use uploaded image if available, otherwise determine relevant fallback image
                    if (!empty($event['image_path']) && file_exists(__DIR__ . '/' . $event['image_path'])) {
                        $img_url = $event['image_path'];
                        $img_alt = $event['title'];
                    } else {
                        $title_lower = strtolower($event['title'] . ' ' . ($event['category'] ?? ''));
                        if (strpos($title_lower, 'hackathon') !== false || strpos($title_lower, 'code') !== false || strpos($title_lower, 'programming') !== false) {
                            $img_url = "https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=600&q=80";
                            $img_alt = "Hackathon and coding event";
                        } elseif (strpos($title_lower, 'symposium') !== false || strpos($title_lower, 'science') !== false || strpos($title_lower, 'conference') !== false) {
                            $img_url = "https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&w=600&q=80";
                            $img_alt = "Symposium and academic conference";
                        } elseif (strpos($title_lower, 'workshop') !== false || strpos($title_lower, 'web') !== false || strpos($title_lower, 'ai') !== false) {
                            $img_url = "https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=600&q=80";
                            $img_alt = "Workshop and hands-on session";
                        } elseif (strpos($title_lower, 'alumni') !== false || strpos($title_lower, 'network') !== false || strpos($title_lower, 'cultural') !== false) {
                            $img_url = "https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=600&q=80";
                            $img_alt = "Networking and cultural event";
                        } else {
                            $fallback_images = [
                                "https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=600&q=80",
                                "https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=80",
                                "https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=600&q=80"
                            ];
                            $img_url = $fallback_images[(int)$event['id'] % count($fallback_images)];
                            $img_alt = $event['title'];
                        }
                    }
                ?>
                    <div class="col-12 col-md-4">
                        <div class="card h-100 shadow-sm border-0 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($img_url); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($img_alt); ?>" loading="lazy">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-primary fw-bold"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <p class="card-text text-muted mb-2">
                                    <strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?>
                                </p>
                                <p class="card-text text-muted mb-3">
                                    <strong>Date:</strong> 
                                    <?php 
                                    if ($event['start_date'] === $event['end_date']) {
                                        echo htmlspecialchars($event['start_date']);
                                    } else {
                                        echo htmlspecialchars($event['start_date'] . ' to ' . $event['end_date']);
                                    }
                                    ?>
                                </p>
                                <div class="mt-auto">
                                    <a href="event_details.php?id=<?php echo (int)$event['id']; ?>" class="btn btn-outline-primary w-100">About Event</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 4. Contact Us Section -->
    <section id="contact" class="my-5 p-4 bg-white rounded border">
        <h2 class="h3 fw-bold mb-3">Contact Us</h2>
        <p class="text-secondary">
            Want to host an event? Contact our organising team.
        </p>
        <ul class="list-unstyled mb-0">
            <!-- PLACEHOLDER REPLACEMENT POINT: Replace official organising contact details below -->
            <li class="mb-2">
                <strong>Email:</strong> 
                <a href="mailto:events@college.edu">events@college.edu</a>
            </li>
            <li>
                <strong>Phone:</strong> 
                <span>+1 (555) 019-2834</span>
            </li>
        </ul>
    </section>
</main>

<?php 
$conn->close();
include_once "footer.php"; 
?>
