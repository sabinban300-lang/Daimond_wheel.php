
<?php
require_once "config.php";

$prizes = [
    25,
    50,
    100,
    500,
    1000,
    'TRY AGAIN',
    'WEEKLY 440',
    'MONTHLY 2500'
];

// SPIN API
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'spin') {

    header('Content-Type: application/json');

    if (!isset($_SESSION['csrf']) ||
        !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid request']);
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $uid = trim($_POST['uid'] ?? '');

    if ($name === '' || strlen($name) > 100 ||
        $uid === '' || strlen($uid) > 100) {
        echo json_encode(['error' => 'Enter valid name and UID']);
        exit;
    }

    try {

        // Count previous normal spins for this UID
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM spin_records
            WHERE uid = :uid AND session_id = 2
        ");

        $stmt->execute([':uid' => $uid]);

        $spinNumber = (int)$stmt->fetchColumn() + 1;

        // Fixed spin results
        if ($spinNumber === 1) {
            $winningIndex = 0;
        }
        elseif ($spinNumber >= 2 && $spinNumber <= 5) {
            $winningIndex = 5;
        }
        elseif ($spinNumber === 6) {
            $winningIndex = 1;
        }
        elseif ($spinNumber === 7 || $spinNumber === 8) {
            $winningIndex = 5;
        }
        elseif ($spinNumber === 9) {
            $winningIndex = 2;
        }
        elseif ($spinNumber >= 10 && $spinNumber <= 19) {
            $winningIndex = 5;
        }
        elseif ($spinNumber === 20) {
            $winningIndex = 4;
        }
        else {
            // After 20 spins, all 8 wheel sections are available
            $winningIndex = random_int(0, 7);
        }

        $prize = $prizes[$winningIndex];

        // Diamond reward
        $rewardValues = [
            0 => 25,
            1 => 50,
            2 => 100,
            3 => 500,
            4 => 1000,
            5 => 0,
            6 => 440,
            7 => 2500
        ];

        $diamonds = $rewardValues[$winningIndex];

        // Save result in database
        $stmt = $pdo->prepare("
            INSERT INTO spin_records
            (player_name, uid, diamonds, session_id, bundle)
            VALUES (:name, :uid, :diamonds, 2, NULL)
        ");

        $stmt->execute([
            ':name' => $name,
            ':uid' => $uid,
            ':diamonds' => $diamonds
        ]);

        echo json_encode([
            'success' => true,
            'name' => $name,
            'uid' => $uid,
            'prize' => $prize,
            'diamonds' => $diamonds,
            'winningIndex' => $winningIndex,
            'spinNumber' => $spinNumber
        ]);

    } catch (PDOException $e) {

        http_response_code(500);
        echo json_encode([
            'error' => 'Database save failed'
        ]);

    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Diamond Spin Wheel</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    background: linear-gradient(135deg, #090d25, #20275c);
    color: white;
    font-family: Arial, sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
}

.container {
    width: 100%;
    max-width: 460px;
    text-align: center;
    background: #151c40;
    padding: 25px 15px;
    border-radius: 20px;
    box-shadow: 0 10px 35px #0008;
}

h1 {
    color: #ffd54a;
}

input {
    width: 100%;
    padding: 14px;
    border: 2px solid #5665a5;
    border-radius: 10px;
    font-size: 16px;
    margin-bottom: 12px;
}

.wheel-area {
    position: relative;
    width: 340px;
    height: 340px;
    max-width: 100%;
    margin: 25px auto;
}

#wheel {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 8px solid #ffd54a;
    position: relative;

    background: conic-gradient(
        #e83e8c 0deg 45deg,
        #286de0 45deg 90deg,
        #16a085 90deg 135deg,
        #ed8b20 135deg 180deg,
        #863ee8 180deg 225deg,
        #e74c3c 225deg 270deg,
        #009688 270deg 315deg,
        #9c27b0 315deg 360deg
    );

    transition: transform 5s cubic-bezier(.12,.75,.15,1);
    box-shadow: 0 0 20px #ffd54a88;
}

.prize {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 78px;
    text-align: center;
    font-weight: bold;
    font-size: 12px;
    color: white;
    text-shadow: 1px 2px 4px black;

    transform:
        translate(-50%, -50%)
        rotate(var(--angle))
        translateY(-119px)
        rotate(calc(-1 * var(--angle)));
}

.pointer {
    position: absolute;
    z-index: 5;
    top: -13px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 18px solid transparent;
    border-right: 18px solid transparent;
    border-top: 35px solid #ffd54a;
}

.center {
    position: absolute;
    z-index: 4;
    width: 65px;
    height: 65px;
    background: #ffd54a;
    color: #151c40;
    border: 5px solid white;
    border-radius: 50%;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: bold;
}

button {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(90deg, #ffd54a, #ff9f1c);
    color: #151c40;
    font-size: 19px;
    font-weight: bold;
    cursor: pointer;
}

button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

#result {
    margin-top: 20px;
    font-size: 19px;
    color: #ffd54a;
    font-weight: bold;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.note {
    font-size: 13px;
    color: #b9c2ed;
}

</style>
</head>

<body>

<div class="container">

    <h1>💎 Diamond Spin</h1>

    <p>Enter Player Details</p>

    <input type="text" id="name"
           placeholder="Enter Player Name" maxlength="100">

    <input type="text" id="uid"
           placeholder="Enter Game UID" maxlength="100">

    <div class="wheel-area">

        <div class="pointer"></div>

        <div id="wheel">

            <div class="prize" style="--angle:22.5deg">25 💎</div>
            <div class="prize" style="--angle:67.5deg">50 💎</div>
            <div class="prize" style="--angle:112.5deg">100 💎</div>
            <div class="prize" style="--angle:157.5deg">500 💎</div>
            <div class="prize" style="--angle:202.5deg">1000 💎</div>
            <div class="prize" style="--angle:247.5deg">TRY AGAIN</div>
            <div class="prize" style="--angle:292.5deg">WEEKLY </div>
            <div class="prize" style="--angle:337.5deg">MONTHLY </div>

        </div>

        <div class="center">SPIN</div>

    </div>

    <button id="spinBtn" onclick="spinWheel()">
        🎯 SPIN NOW
    </button>

    <div id="result"></div>

    <p class="note">
        Good luck! 💎
    </p>

</div>

<script>

let rotation = 0;
let spinning = false;

const wheel = document.getElementById("wheel");
const button = document.getElementById("spinBtn");
const result = document.getElementById("result");

async function spinWheel() {

    if (spinning) return;

    const name = document.getElementById("name").value.trim();
    const uid = document.getElementById("uid").value.trim();

    if (!name || !uid) {
        alert("Please enter Player Name and UID!");
        return;
    }

    spinning = true;
    button.disabled = true;
    result.textContent = "Spinning...";

    try {

        const formData = new FormData();

        formData.append("action", "spin");
        formData.append("name", name);
        formData.append("uid", uid);

        formData.append(
            "csrf",
            <?php echo json_encode($_SESSION['csrf']); ?>
        );

        const response = await fetch("index.php", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.error || "Spin failed");
        }

        const winningIndex = Number(data.winningIndex);

        // Eight equal sections
        const centerAngle = 22.5 + (winningIndex * 45);

        const currentAngle = rotation % 360;

        const targetAngle =
            (360 - centerAngle - currentAngle + 360) % 360;

        rotation += 1800 + targetAngle;

        wheel.style.transform = `rotate(${rotation}deg)`;

        setTimeout(() => {

            if (data.prize === "TRY AGAIN") {

                result.innerHTML =
                    "😃 TRY AGAIN!<br>No Diamonds Won.";

            } else {

                result.innerHTML =
                    "🎉 Congratulations!<br>" +
                    "Player: " + escapeHTML(data.name) +
                    "<br>UID: " + escapeHTML(data.uid) +
                    "<br>Spin Number: " + data.spinNumber +
                    "<br>" + escapeHTML(data.prize) +
                    "<br>💎 " + data.diamonds + " Diamonds Won!";

            }

            spinning = false;
            button.disabled = false;

        }, 5200);

    } catch (error) {

        result.textContent = error.message;
        spinning = false;
        button.disabled = false;

    }

}

function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, function(char) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];

    });

}

</script>

</body>
</html>
