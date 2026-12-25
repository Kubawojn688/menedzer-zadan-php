
<?php

function escape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function getTaskStats($tasks) {
    $total = count($tasks);

    $completed = count(array_filter(
        $tasks,
        fn($task) => $task['done'] === true
    ));

    $pending = $total - $completed;

    $progress = $total > 0
        ? round(($completed / $total) * 100)
        : 0;

    return [
        'total' => $total,
        'completed' => $completed,
        'pending' => $pending,
        'progress' => $progress
    ];
}

function findTaskIndex($tasks, $id) {
    foreach ($tasks as $index => $task) {
        if ((string)$task['id'] === (string)$id) {
            return $index;
        }
    }

    return null;
}
