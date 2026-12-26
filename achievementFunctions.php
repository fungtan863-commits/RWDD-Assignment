<?php

function awardAchievements($conn, $accountId, $role, $stats) {

    $awarded = [];

    // Get achievements available for this user's role
    $stmt = $conn->prepare(
        "SELECT achievement_id, achievement_name,
                requirement_type, requirement_value
         FROM achievements
         WHERE achievement_category = 'BOTH' OR acheivement_category = ? "
    );

    //Gets string from either driver or commuter for the category
    $stmt->bind_param("s", $role);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($achievement = $result->fetch_assoc()) {

        $type = $achievement['requirement_type'];
        $required = (float)$achievement['requirement_value'];

        // Check whether the user meets the requirement
        if (isset($stats[$type]) && $stats[$type] >= $required) {

            // Award only if the user has not received it before
            $insert = $conn->prepare(
                "INSERT IGNORE INTO user_achievements
                 (account_id, achievement_id, awarded_at)
                 VALUES (?, ?, NOW())"
            );

            $insert->bind_param(
                "ii",
                $accountId,
                $achievement(achievement_id)
            );

            $insert->execute();

            // Only report achievements newly inserted
            if ($insert->affected_rows > 0) {
                $awarded[] = $achievement['achievement_name'];
            }

            $insert->close();
        }
    }

    $stmt->close();

    return $awarded;
}

?>