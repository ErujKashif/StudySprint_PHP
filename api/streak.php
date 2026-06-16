<?php

$user_id = $_SESSION['user_id'];

$today = date("Y-m-d");

$check = $conn->query("
    SELECT * FROM streaks
    WHERE user_id = $user_id
");

if ($check->num_rows == 0) {

    $conn->query("
        INSERT INTO streaks(user_id, streak_count, last_active)
        VALUES($user_id, 1, '$today')
    ");

    echo "<h1>1 Day 🔥</h1>";

} else {

    $row = $check->fetch_assoc();

    $last = $row['last_active'];
    $streak = $row['streak_count'];

    if ($last != $today) {

        $newStreak = $streak + 1;

        $conn->query("
            UPDATE streaks
            SET streak_count = $newStreak,
            last_active = '$today'
            WHERE user_id = $user_id
        ");

        echo "<h1>$newStreak Days 🔥</h1>";

    } else {

        echo "<h1>$streak Days 🔥</h1>";
    }
}
?>