
<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/storage.php';
require_once __DIR__ . '/includes/security.php';

session_start();

$tasks = loadTasks();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Work');
        $priority = $_POST['priority'] ?? 'Medium';

        $allowedCategories = [
            'Work', 'Development', 'Design', 'Personal'
        ];

        $allowedPriorities = ['Low', 'Medium', 'High'];

        if ($title === '' || strlen($title) > 150) {
            $error = 'Task title must contain 1–150 characters.';
        } elseif (!in_array($category, $allowedCategories, true)) {
            $error = 'Invalid category.';
        } elseif (!in_array($priority, $allowedPriorities, true)) {
            $error = 'Invalid priority.';
        } else {
            $tasks[] = [
                'id' => bin2hex(random_bytes(8)),
                'title' => $title,
                'category' => $category,
                'priority' => $priority,
                'done' => false
            ];

            saveTasks($tasks);
            header('Location: index.php');
            exit;
        }
    }

    if ($action === 'toggle' || $action === 'delete') {
        $id = $_POST['id'] ?? '';
        $index = findTaskIndex($tasks, $id);

        if ($index !== null) {
            if ($action === 'toggle') {
                $tasks[$index]['done'] = !$tasks[$index]['done'];
            } else {
                array_splice($tasks, $index, 1);
            }

            saveTasks($tasks);
        }

        header('Location: index.php');
        exit;
    }
}

$stats = getTaskStats($tasks);
$csrfToken = generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= escape(APP_NAME) ?> — Dashboard</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>
body{background:#f5f6fa;color:#202438}
.app{display:flex;min-height:100vh}
.sidebar{width:245px;background:#171b2e;color:white;padding:30px 20px}
.logo{font-size:25px;font-weight:800;margin-bottom:50px}
.logo span{color:#8273ff}
.nav-label{color:#858ba4;font-size:11px;text-transform:uppercase;letter-spacing:1.5px;margin:25px 10px 12px}
.nav-item{padding:13px 15px;border-radius:10px;color:#aeb3c9;margin:5px 0;font-size:14px}
.nav-item.active{background:#39335f;color:white}
.main{flex:1;padding:35px 45px;min-width:0}
.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:35px}
.date{color:#9298aa;font-size:13px;margin-top:7px}
.avatar{background:#dedaff;color:#6255c7;width:42px;height:42px;border-radius:50%;display:grid;place-items:center;font-weight:bold}
.welcome{margin-bottom:28px}
.welcome p,.stat-label,.stat-small{color:#9298aa}
.welcome p{font-size:14px;margin-top:8px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:25px}
.stat,.panel{background:white;border:1px solid #eceef4;border-radius:15px;padding:22px}
.stat-number{font-size:30px;font-weight:750;margin:12px 0 5px}
.stat-label,.stat-small{font-size:13px}
.progress-panel{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:25px}
.progress-info{flex:1}
.progress-info p{font-size:13px;color:#9298aa;margin-top:8px}
.progress-bar{height:8px;background:#eeeef5;border-radius:20px;margin-top:15px;overflow:hidden}
.progress-fill{height:100%;background:#7567e8;border-radius:20px}
.progress-value{font-size:25px;font-weight:bold;color:#7567e8}
.tasks-header{display:flex;justify-content:space-between;align-items:center;margin:25px 0 17px}
.controls,.form{display:flex;gap:10px;flex-wrap:wrap}
.controls{margin-bottom:17px}
.controls input,.controls select,.form input,.form select{border:1px solid #e6e8ef;border-radius:9px;padding:11px;background:white;outline:none}
.form input{flex:1;min-width:150px}
.add-btn{border:0;background:#7567e8;color:white;padding:12px 18px;border-radius:9px;font-weight:600;cursor:pointer}
.task{background:white;border:1px solid #eceef4;border-radius:12px;padding:17px;margin-bottom:11px;display:flex;align-items:center;gap:14px}
.task-info{flex:1;min-width:0}
.task-title{font-size:14px;font-weight:650;overflow-wrap:anywhere}
.task.done .task-title{text-decoration:line-through;color:#a4a8b5}
.task-meta{display:flex;gap:8px;margin-top:9px;flex-wrap:wrap}
.tag{font-size:11px;padding:5px 9px;border-radius:20px;background:#f1f0ff;color:#7163d8}
.priority{background:#fff0eb;color:#dc795b}
.priority.Low{background:#e9f8ef;color:#398c60}
.priority.Medium{background:#fff7e6;color:#b38b36}
.check{width:20px;height:20px;accent-color:#7567e8}
.delete{border:0;background:#fff0f0;color:#d76b6b;padding:8px 11px;border-radius:8px;cursor:pointer}
.error{background:#fff0f0;color:#bd4545;padding:12px;border-radius:9px;margin:15px 0}
@media(max-width:850px){.sidebar{width:190px}.main{padding:25px 20px}}
@media(max-width:600px){.sidebar{display:none}.main{padding:22px 15px}.stats{grid-template-columns:1fr}.progress-panel{padding:17px}.tasks-header{align-items:flex-start;gap:12px;flex-direction:column}}
</style>
</head>

<body>
<div class="app">

<aside class="sidebar">
    <div class="logo">Task<span>Flow.</span></div>
    <div class="nav-label">Workspace</div>
    <div class="nav-item active">▦ &nbsp; Dashboard</div>
    <div class="nav-item">✓ &nbsp; My Tasks</div>
    <div class="nav-item">◷ &nbsp; Upcoming</div>
    <div class="nav-label">General</div>
    <div class="nav-item">⚙ &nbsp; Settings</div>
    <div class="nav-item">? &nbsp; Help Center</div>
</aside>

<main class="main">

<header class="top">
    <div>
        <h1>Dashboard</h1>
        <div class="date" id="date"></div>
    </div>
    <div class="avatar">TF</div>
</header>

<section class="welcome">
    <h2>Welcome to TaskFlow!</h2>
    <p>Organize your work and stay productive.</p>
</section>

<section class="stats">
    <div class="stat">
        <div class="stat-label">Total Tasks</div>
        <div class="stat-number"><?= $stats['total'] ?></div>
        <div class="stat-small">All your tasks</div>
    </div>

    <div class="stat">
        <div class="stat-label">Completed</div>
        <div class="stat-number"><?= $stats['completed'] ?></div>
        <div class="stat-small">Successfully finished</div>
    </div>

    <div class="stat">
        <div class="stat-label">In Progress</div>
        <div class="stat-number"><?= $stats['pending'] ?></div>
        <div class="stat-small">Still to be completed</div>
    </div>
</section>

<section class="panel progress-panel">
    <div class="progress-info">
        <h3>Overall Progress</h3>
        <p>Keep going! Every task brings you closer to your goals.</p>
        <div class="progress-bar">
            <div class="progress-fill"
                 style="width:<?= $stats['progress'] ?>%"></div>
        </div>
    </div>
    <div class="progress-value"><?= $stats['progress'] ?>%</div>
</section>

<div class="tasks-header">
    <h2>My Tasks</h2>
    <button class="add-btn" onclick="document.getElementById('new-task').focus()">
        + Add Task
    </button>
</div>

<?php if ($error !== ''): ?>
    <div class="error"><?= escape($error) ?></div>
<?php endif; ?>

<form method="POST" class="form">
    <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
    <input type="hidden" name="action" value="add">

    <input id="new-task" name="title"
           placeholder="Enter a new task..." required maxlength="150">

    <select name="category">
        <option>Work</option>
        <option>Development</option>
        <option>Design</option>
        <option>Personal</option>
    </select>

    <select name="priority">
        <option>Low</option>
        <option selected>Medium</option>
        <option>High</option>
    </select>

    <button class="add-btn" type="submit">Create</button>
</form>

<div class="controls">
    <input type="search" id="search" placeholder="Search tasks...">

    <select id="filter">
        <option value="all">All tasks</option>
        <option value="pending">In progress</option>
        <option value="completed">Completed</option>
    </select>
</div>

<?php foreach ($tasks as $task): ?>
<div class="task <?= $task['done'] ? 'done' : '' ?>"
     data-title="<?= escape(strtolower($task['title'])) ?>"
     data-status="<?= $task['done'] ? 'completed' : 'pending' ?>">

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="<?= escape($task['id']) ?>">

        <input class="check" type="checkbox"
               <?= $task['done'] ? 'checked' : '' ?>
               onchange="this.form.submit()">
    </form>

    <div class="task-info">
        <div class="task-title"><?= escape($task['title']) ?></div>

        <div class="task-meta">
            <span class="tag"><?= escape($task['category']) ?></span>
            <span class="tag priority <?= escape($task['priority']) ?>">
                <?= escape($task['priority']) ?> priority
            </span>
        </div>
    </div>

    <form method="POST" onsubmit="return confirm('Delete this task?')">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= escape($task['id']) ?>">
        <button class="delete" type="submit">✕</button>
    </form>
</div>
<?php endforeach; ?>

</main>
</div>

<script src="assets/js/script.js"></script>

</body>
</html>
