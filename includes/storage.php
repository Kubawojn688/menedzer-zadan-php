
<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

define('DATA_DIR', APP_ROOT . '/data');
define('TASKS_FILE', DATA_DIR . '/tasks.json');

function loadTasks(): array {
    if (!file_exists(TASKS_FILE)) {
        return [];
    }

    $content = file_get_contents(TASKS_FILE);
    $tasks = json_decode($content ?: '[]', true);

    return is_array($tasks) ? $tasks : [];
}

function saveTasks(array $tasks): bool {
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0755, true);
    }

    $json = json_encode(
        $tasks,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    return file_put_contents(TASKS_FILE, $json, LOCK_EX) !== false;
}
