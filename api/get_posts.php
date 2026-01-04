<?php
// api/get_posts.php
header('Content-Type: application/json');

// Include your existing DB connection
require_once 'db.php';

try {
    // 1. Fetch latest posts from the database
    $stmt = $pdo->query("SELECT author, content, created_at FROM posts ORDER BY created_at DESC LIMIT 15");
    $rawPosts = $stmt->fetchAll();

    $posts = [];

    foreach ($rawPosts as $row) {
        // 2. Format the timestamp to a readable format (e.g., "Jan 3, 1:15 pm")
        $formattedTime = date("M j, g:i a", strtotime($row['created_at']));
        
        // 3. Match the structure expected by your ScholarApp.renderPosts()
        $posts[] = [
            "author"  => $row['author'],
            "content" => $row['content'],
            "time"    => $formattedTime
        ];
    }

    // 4. Return the successful response
    echo json_encode([
        "success" => true,
        "posts"   => $posts
    ]);

} catch (Exception $e) {
    // Return error if something goes wrong
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to fetch posts: " . $e->getMessage()
    ]);
}
?>