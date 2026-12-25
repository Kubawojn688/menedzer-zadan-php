
<?php
session_start();

if (!isset($_SESSION['tasks'])) {
    $_SESSION['tasks'] = [
        ['id'=>1,'title'=>'Prepare project documentation','category'=>'Work','priority'=>'High','done'=>false],
        ['id'=>2,'title'=>'Design dashboard interface','category'=>'Design','priority'=>'Medium','done'=>true],
        ['id'=>3,'title'=>'Review project code','category'=>'Development','priority'=>'Low','done'=>false],
        ['id'=>4,'title'=>'Update project README','category'=>'Work','priority'=>'Medium','done'=>false]
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' && trim($_POST['title'] ?? '') !== '') {
        $_SESSION['tasks'][] = [
            'id'=>time(),
            'title'=>trim($_POST['title']),
            'category'=>$_POST['category'] ?? 'Work',
            'priority'=>$_POST['priority'] ?? 'Medium',
            'done'=>false
        ];
    }

    if ($action === 'toggle') {
        foreach ($_SESSION['tasks'] as &$task) {
            if ($task['id'] == ($_POST['id'] ?? 0)) {
                $task['done'] = !$task['done'];
            }
        }
        unset($task);
    }

    if ($action === 'delete') {
        $_SESSION['tasks'] = array_values(array_filter(
            $_SESSION['tasks'],
            fn($task) => $task['id'] != ($_POST['id'] ?? 0)
        ));
    }

    header('Location: index.php');
    exit;
}

$tasks = $_SESSION['tasks'];
$total = count($tasks);
$completed = count(array_filter($tasks, fn($t) => $t['done']));
$pending = $total - $completed;
$progress = $total ? round($completed / $total * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TaskFlow — Dashboard</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,Arial,sans-serif;background:#f5f6fa;color:#202438}
button,input,select{font:inherit}
.app{display:flex;min-height:100vh}
.sidebar{width:245px;background:#171b2e;color:white;padding:30px 20px;flex-shrink:0}
.logo{font-size:25px;font-weight:800;margin-bottom:50px}
.logo span{color:#8273ff}
.nav-label{color:#858ba4;font-size:11px;text-transform:uppercase;letter-spacing:1.5px;margin:25px 10px 12px}
.nav-item{padding:13px 15px;border-radius:10px;color:#aeb3c9;margin:5px 0;font-size:14px}
.nav-item.active{background:#39335f;color:white}
.main{flex:1;padding:35px 45px;min-width:0}
.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:35px;gap:15px}
.top h1{font-size:26px}
.date{color:#9298aa;font-size:13px;margin-top:7px}
.avatar{background:#dedaff;color:#6255c7;width:42px;height:42px;border-radius:50%;display:grid;place-items:center;font-weight:bold}
.welcome{margin-bottom:28px}
.welcome h2{font-size:23px;margin-bottom:8px}
.welcome p{color:#9298aa;font-size:14px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:25px}
.stat,.panel{background:white;border:1px solid #eceef4;border-radius:15px;padding:22px}
.stat-label{font-size:13px;color:#9298aa}
.stat-number{font-size:30px;font-weight:750;margin:12px 0 5px}
.stat-small{font-size:12px;color:#9298aa}
.progress-panel{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:25px}
.progress-info h3{font-size:16px;margin-bottom:8px}
.progress-info p{font-size:13px;color:#9298aa}
.progress-bar{height:8px;background:#eeeef5;border-radius:20px;margin-top:15px;overflow:hidden}
.progress-fill{height:100%;background:#7667ed;border-radius:20px}
.progress-value{font-size:25px;font-weight:bold;color:#7566e8}
.tasks-header{display:flex;justify-content:space-between;align-items:center;margin:25px 0 17px;gap:12px}
.tasks-header h2{font-size:19px}
.controls{display:flex;gap:10px;flex-wrap:wrap}
.controls input,.controls select,.form input,.form select{border:1px solid #e6e8ef;border-radius:9px;padding:11px;background:white;outline:none}
.controls input:focus,.form input:focus{border-color:#8273ff}
.task{background:white;border:1px solid #eceef4;border-radius:12px;padding:17px;margin-bottom:11px;display:flex;align-items:center;gap:14px}
.check{width:21px;height:21px;accent-color:#7769eb;cursor:pointer}
.task-info{flex:1;min-width:0}
.task-title{font-size:14px;font-weight:650;overflow-wrap:anywhere}
.task.done .task-title{text-decoration:line-through;color:#a4a8b5}
.task-meta{display:flex;gap:8px;margin-top:9px;flex-wrap:wrap}
.tag{font-size:11px;padding:5px 9px;border-radius:20px;background:#f1f0ff;color:#7163d8}
.priority{background:#fff0eb;color:#dc795b}
.priority.Low{background:#e9f8ef;color:#398c60}
.priority.Medium{background:#fff7e6;color:#b38b36}
.delete{border:0;background:#fff0f0;color:#d76b6b;padding:8px 11px;border-radius:8px;cursor:pointer}
.add-btn{border:0;background:#7567e8;color:white;padding:12px 18px;border-radius:9px;cursor:pointer;font-weight:600}
.form{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:20px}
.form input{flex:1;min-width:150px}
.empty{text-align:center;padding:35px;color:#9298aa;background:white;border-radius:12px}
@media(max-width:850px){.sidebar{width:190px}.main{padding:25px 20px}}
@media(max-width:600px){.sidebar{display:none}.main{padding:22px 15px}.stats{grid-template-columns:1fr}.top h1{font-size:22px}.tasks-header{align-items:flex-start;flex-direction:column}.progress-panel{padding:17px}}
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
    <h2>Welcome back! 👋</h2>
    <p>Here's what's happening with your projects today.</p>
</section>

<section class="stats">
    <div class="stat">
        <div class="stat-label">Total Tasks</div>
        <div class="stat-number"><?= $total ?></div>
        <div class="stat-small">All your tasks</div>
    </div>
    <div class="stat">
        <div class="stat-label">Completed</div>
        <div class="stat-number"><?= $completed ?></div>
        <div class="stat-small">Successfully finished</div>
    </div>
    <div class="stat">
        <div class="stat-label">In Progress</div>
        <div class="stat-number"><?= $pending ?></div>
        <div class="stat-small">Still to be completed</div>
    </div>
</section>

<section class="panel progress-panel">
    <div class="progress-info" style="flex:1">
        <h3>Overall Progress</h3>
        <p>Keep going! Every task brings you closer to your goals.</p>
        <div class="progress-bar">
            <div class="progress-fill" style="width:<?= $progress ?>%"></div>
        </div>
    </div>
    <div class="progress-value"><?= $progress ?>%</div>
</section>

<div class="tasks-header">
    <h2>My Tasks</h2>
    <button class="add-btn" onclick="document.getElementById('new-task').focus()">+ Add Task</button>
</div>

<form method="POST" class="form">
    <input type="hidden" name="action" value="add">
    <input id="new-task" name="title" placeholder="Enter a new task..." required maxlength="150">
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
    <button class="add-btn">Create</button>
</form>

<div class="controls">
    <input type="search" id="search" placeholder="Search tasks...">
    <select id="filter">
        <option value="all">All tasks</option>
        <option value="pending">In progress</option>
        <option value="completed">Completed</option>
    </select>
</div>

<div style="margin-top:17px">
<?php foreach ($tasks as $task): ?>
<div class="task <?= $task['done'] ? 'done' : '' ?>"
     data-title="<?= htmlspecialchars(strtolower($task['title']), ENT_QUOTES, 'UTF-8') ?>"
     data-status="<?= $task['done'] ? 'completed' : 'pending' ?>">
    <form method="POST">
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="<?= $task['id'] ?>">
        <input class="check" type="checkbox" <?= $task['done'] ? 'checked' : '' ?> onchange="this.form.submit()">
    </form>
    <div class="task-info">
        <div class="task-title"><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></div>
        <div class="task-meta">
            <span class="tag"><?= htmlspecialchars($task['category'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="tag priority <?= htmlspecialchars($task['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($task['priority'], ENT_QUOTES, 'UTF-8') ?> priority</span>
        </div>
    </div>
    <form method="POST" onsubmit="return confirm('Delete this task?')">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $task['id'] ?>">
        <button class="delete">✕</button>
    </form>
</div>
<?php endforeach; ?>
</div>
</main>
</div>
<script>
document.getElementById('date').textContent =
    new Date().toLocaleDateString('en-US',{
        weekday:'long',year:'numeric',month:'long',day:'numeric'
    });

const search = document.getElementById('search');
const filter = document.getElementById('filter');

function filterTasks(){
    const query = search.value.toLowerCase();
    const status = filter.value;

    document.querySelectorAll('.task').forEach(task => {
        const matchesText = task.dataset.title.includes(query);
        const matchesStatus = status === 'all' || task.dataset.status === status;
        task.style.display = matchesText && matchesStatus ? 'flex' : 'none';
    });
}

search.addEventListener('input',filterTasks);
filter.addEventListener('change',filterTasks);
</script>
</body>
</html>
