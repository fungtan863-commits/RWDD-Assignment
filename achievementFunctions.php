<?php

function awardAchievements($conn, $accountId) {

    //Get the user roles
    $roleStmt = $conn->prepare(
        "SELECT r.role_name
         FROM account_roles ar
         JOIN roles r ON ar.role_id = r.role_id
         WHERE ar.account_id = ?"
    );

    $roleStmt->bind_param("i", $accountId);
    $roleStmt->execute();

    $roleResult = $roleStmt->get_result();

    $isDriver = false;
    $isCommuter = false;

    while ($role = $roleResult->fetch_assoc()) {
        if ($role['role_name'] == 'DRIVER') {
            $isDriver = true;
        }

        if ($role['role_name'] == 'STUDENT') {
            $isCommuter = true;
        }
    }

    $roleStmt->close();


    //Count completed and verified rides (First Carpool, Campus Regular)
    $stmt = $conn->prepare(
        "SELECT COUNT(DISTINCT rr.ride_id) AS total
         FROM ride_requests rr
         JOIN ride_verifications rv
           ON rr.ride_id = rv.ride_id
         WHERE (rr.commuter_account_id = ?
                OR rr.driver_account_id = ?)
           AND rr.ride_status = 'COMPLETED'
           AND rv.verification_status = 'VERIFIED'"
    );

    $stmt->bind_param("ii", $accountId, $accountId);
    $stmt->execute();

    $rides = $stmt->get_result()->fetch_assoc();
    $totalRides = (int)$rides['total'];
    $stmt->close();


    //Calculate total CO2 savings (Eco Starter, Carbon Crusher)
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(rv.co2_saved_kg), 0) AS total
         FROM ride_requests rr
         JOIN ride_verifications rv
           ON rr.ride_id = rv.ride_id
         WHERE (rr.commuter_account_id = ?
                OR rr.driver_account_id = ?)
           AND rr.ride_status = 'COMPLETED'
           AND rv.verification_status = 'VERIFIED'"
    );

    $stmt->bind_param("ii", $accountId, $accountId);
    $stmt->execute();

    $co2 = $stmt->get_result()->fetch_assoc();
    $totalCO2 = (float)$co2['total'];
    $stmt->close();


    //Count five-star driver rides (Top Driver)
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM (
             SELECT rr.ride_id
             FROM ride_requests rr
             JOIN ride_verifications rv
               ON rr.ride_id = rv.ride_id
             JOIN ride_reviews review
               ON rr.ride_id = review.ride_id
             WHERE rr.driver_account_id = ?
               AND rr.ride_status = 'COMPLETED'
               AND rv.verification_status = 'VERIFIED'
             GROUP BY rr.ride_id
             HAVING AVG(
                 CASE
                     WHEN review.reviewed_account_id = ?
                     THEN review.rating
                     ELSE NULL
                 END
             ) = 5
         ) AS five_star_rides"
    );

    $stmt->bind_param("ii", $accountId, $accountId);
    $stmt->execute();

    $fiveStar = $stmt->get_result()->fetch_assoc();
    $fiveStarRides = (int)$fiveStar['total'];
    $stmt->close();


    //Count early morning commuter rides (Early Bird Commuter)
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM ride_requests rr
         JOIN ride_verifications rv
           ON rr.ride_id = rv.ride_id
         WHERE rr.commuter_account_id = ?
           AND rr.ride_status = 'COMPLETED'
           AND rv.verification_status = 'VERIFIED'
           AND TIME(rr.requested_at) < '08:30:00'"
    );

    $stmt->bind_param("i", $accountId);
    $stmt->execute();

    $early = $stmt->get_result()->fetch_assoc();
    $earlyRides = (int)$early['total'];
    $stmt->close();


    //Count verified reports submitted by the user (Community Guardian)
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM ride_reports
         WHERE reporter_account_id = ?
           AND report_status = 'RESOLVED'"
    );

    $stmt->bind_param("i", $accountId);
    $stmt->execute();

    $reports = $stmt->get_result()->fetch_assoc();
    $totalReports = (int)$reports['total'];
    $stmt->close();


    //Get the largest passenger count in a completed ride (Full House Driver)
    $stmt = $conn->prepare(
        "SELECT COALESCE(MAX(rr.passenger_count), 0) AS total
         FROM ride_requests rr
         JOIN ride_verifications rv
           ON rr.ride_id = rv.ride_id
         WHERE rr.driver_account_id = ?
           AND rr.ride_status = 'COMPLETED'
           AND rv.verification_status = 'VERIFIED'"
    );

    $stmt->bind_param("i", $accountId);
    $stmt->execute();

    $passengers = $stmt->get_result()->fetch_assoc();
    $maxPassengers = (int)$passengers['total'];
    $stmt->close();


    //Calculate total green reward points (Green Ambassador)
    // Exclude just gotten achievement rewards to avoid circular awarding
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(points_change), 0) AS total
         FROM points_transactions
         WHERE account_id = ?
           AND transaction_type IN
           ('RIDE_REWARD', 'ADMIN_REWARD', 'VERIFIER_REWARD')"
    );

    $stmt->bind_param("i", $accountId);
    $stmt->execute();

    $points = $stmt->get_result()->fetch_assoc();
    $totalPoints = (int)$points['total'];
    $stmt->close();


    //Calculate consecutive weekday ride streak (Zero Solo Streak)
    $stmt = $conn->prepare(
        "SELECT DISTINCT DATE(rr.requested_at) AS ride_date
         FROM ride_requests rr
         JOIN ride_verifications rv
           ON rr.ride_id = rv.ride_id
         WHERE rr.commuter_account_id = ?
           AND rr.ride_status = 'COMPLETED'
           AND rv.verification_status = 'VERIFIED'
         ORDER BY ride_date"
    );

    $stmt->bind_param("i", $accountId);
    $stmt->execute();

    $dateResult = $stmt->get_result();

    $dates = [];

    while ($date = $dateResult->fetch_assoc()) {
        $dates[] = $date['ride_date'];
    }

    $stmt->close();

    $streakDays = 0;
    $currentStreak = 0;
    $previousDate = null;

    foreach ($dates as $date) {

        $day = new DateTime($date);

        //Ignore weekends
        if ($day->format('N') >= 6) {
            continue;
        }

        if ($previousDate === null) {
            $currentStreak = 1;
        } else {

            $nextDate = clone $previousDate;
            $nextDate->modify('+1 day');

            //Skip Saturday and Sunday
            if ($nextDate->format('N') == 6) {
                $nextDate->modify('+2 days');
            }

            if ($nextDate->format('Y-m-d') == $date) {
                $currentStreak++;
            } else {
                $currentStreak = 1;
            }
        }

        $streakDays = max($streakDays, $currentStreak);
        $previousDate = $day;
    }


    //Store user statistics
    $stats = [
        'RIDES_COMPLETED' => $totalRides,
        'CO2_SAVED_KG' => $totalCO2,
        'FIVE_STAR_RIDES' => $fiveStarRides,
        'EARLY_RIDES' => $earlyRides,
        'REPORTS_FILED' => $totalReports,
        'PASSENGERS_RIDE' => $maxPassengers,
        'STREAK_DAYS' => $streakDays,
        'TOTAL_POINTS' => $totalPoints
    ];


    //Get all achievements
    $stmt = $conn->prepare(
        "SELECT *
         FROM achievements"
    );

    $stmt->execute();
    $result = $stmt->get_result();

    $newAchievements = [];


    //Check each achievement
    while ($achievement = $result->fetch_assoc()) {

        $category = $achievement['achievement_category'];

        // Check role eligibility
        if ($category == 'DRIVER' && !$isDriver) {
            continue;
        }

        if ($category == 'COMMUTER' && !$isCommuter) {
            continue;
        }

        $type = $achievement['requirement_type'];
        $required = (float)$achievement['requirement_value'];

        if (!isset($stats[$type])) {
            continue;
        }

        //Check if the user meets the requirement
        if ($stats[$type] >= $required) {

            //Insert the achievement only once
            $insert = $conn->prepare(
                "INSERT IGNORE INTO user_achievements
                 (account_id, achievement_id, awarded_by,
                  award_method, awarded_at)
                 VALUES (?, ?, NULL, 'AUTOMATIC', NOW())"
            );

            $insert->bind_param(
                "ii",
                $accountId,
                $achievement['achievement_id']
            );

            $insert->execute();

            //Only award points if a new achievement was inserted
            if ($insert->affected_rows > 0) {

                $achievementId = (int)$achievement['achievement_id'];
                $rewardPoints = (int)$achievement['points_reward'];
                $achievementName = $achievement['achievement_name'];

                $pointsStmt = $conn->prepare(
                    "INSERT INTO points_transactions
                     (account_id, transaction_type, points_change,
                      description, source_type, source_id)
                     VALUES (?, 'ACHIEVEMENT_REWARD', ?,
                             ?, 'ACHIEVEMENT', ?)"
                );

                $pointsStmt->bind_param(
                    "iisi",
                    $accountId,
                    $rewardPoints,
                    $achievementName,
                    $achievementId
                );

                $pointsStmt->execute();
                $pointsStmt->close();

                $newAchievements[] = $achievementName;
            }

            $insert->close();
        }
    }

    $stmt->close();

    return $newAchievements;
}

?>
