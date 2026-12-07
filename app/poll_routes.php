<?php
/** Moothold Forum — Poll Routes
 * 
 * Route GET /t/{id}/new-count?after=N : thread id from $params['id']; N=(int)$_GET['after']; if user_can('view_forum') is false -> moothold_json_exit(403,['error'=>'Forbidden']); if thread missing (select 'threads' by id) -> 404 JSON; count rows of table `posts` with thread_id == id AND id > N AND (approval is empty or != 'pending') AND not hidden (look at how app/Core/Database.php getPosts() or forum_routes.php decide visibility: grep -n "hidden" forum_routes.php app/Core/Database.php | head; reuse that same condition in PHP on the selected rows). Return moothold_json_exit(200,['count'=>int,'last_id'=>int max post id of the thread]). Send header 'Cache-Control: no-store'.
 */
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/Database.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Database;
use Moothold\Core\Router;

Router::get('/t/{id}/new-count', function ($params = []) {
    $id = (int)($params['id'] ?? 0);
    $after = (int)($_GET['after'] ?? 0);

    // Check if user can view forum
    if (!user_can('view_forum')) {
        moothold_json_exit(403, ['error' => 'Forbidden']);
    }

    // Check if thread exists
    $db = Database::getInstance();
    $thread = $db->select('threads', [], ['id' => $id]);
    if (empty($thread)) {
        moothold_json_exit(404, []);
    }

    // Select all posts for the thread
    $all = $db->select('posts', [], ['thread_id' => $id]);

    // Filter valid posts: id > $after, approval not pending, not hidden
    $validPosts = [];
    foreach ($all as $p) {
        if ((int)$p['id'] > $after && (empty($p['approval']) || $p['approval'] !== 'pending') && empty($p['hidden'])) {
            $validPosts[] = $p;
        }
    }

    $count = count($validPosts);
    $lastId = $validPosts ? max(array_column($validPosts, 'id')) : 0;

    // Set cache control header
    header('Cache-Control: no-store');

    moothold_json_exit(200, ['count' => $count, 'last_id' => $lastId]);
});