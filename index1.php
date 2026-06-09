<?php
session_start();

// Database configuration - update these values as needed for your environment.
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_voting_system');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

$page = $_GET['page'] ?? '';
$errors = [];
$success = '';
$view = 'login';
$loggedIn = isset($_SESSION['username']);

function redirect($target)
{
    header('Location: ' . $target);
    exit;
}

if ($page === 'logout') {
    $_SESSION = [];
    session_destroy();
    redirect('index.php');
}

if ($page === 'register') {
    $view = 'register';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($username === '') {
            $errors[] = 'Username is required.';
        }
        if ($password === '') {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($password !== $confirm_password) {
            $errors[] = 'Password and confirmation do not match.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM voters WHERE username = ?');
            $stmt->execute([$username]);

            if ($stmt->fetch()) {
                $errors[] = 'That username is already taken. Please choose a different one.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO voters (username, password_hash, created_at) VALUES (?, ?, NOW())');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                $success = 'Account created successfully. You can now log in.';
            }
        }
    }
} elseif ($page === 'login') {
    $view = 'login';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $errors[] = 'Username and password are required.';
        } else {
            $stmt = $pdo->prepare('SELECT id, password_hash FROM voters WHERE username = ?');
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['username'] = $username;
                redirect('index.php?page=welcome');
            }

            $errors[] = 'Invalid username or password.';
        }
    }
} elseif (!$loggedIn) {
    $view = 'login';
} elseif ($page === 'welcome') {
    $view = 'welcome';
} elseif ($page === 'ballot') {
    $view = 'ballot';
    $username = $_SESSION['username'];

    $stmt = $pdo->prepare('SELECT id FROM voters WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION = [];
        session_destroy();
        redirect('index.php?page=login');
    }

    $user_id = $user['id'];
    $alreadyVoted = false;
    $votedCandidate = null;

    $stmt = $pdo->prepare('SELECT votes.id AS vote_id, candidates.name AS candidate_name
        FROM votes
        JOIN candidates ON votes.candidate_id = candidates.id
        WHERE votes.voter_id = ?');
    $stmt->execute([$user_id]);
    $existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingVote) {
        $alreadyVoted = true;
        $votedCandidate = $existingVote['candidate_name'];
    }

    $stmt = $pdo->query('SELECT id, name, party FROM candidates ORDER BY id ASC');
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyVoted) {
        $candidate_id = $_POST['candidate'] ?? '';

        if ($candidate_id === '') {
            $errors[] = 'Please select a candidate before submitting your vote.';
        } else {
            $stmt = $pdo->prepare('SELECT id, name FROM candidates WHERE id = ?');
            $stmt->execute([$candidate_id]);
            $candidate = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$candidate) {
                $errors[] = 'Selected candidate is not valid.';
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM votes WHERE voter_id = ?');
            $stmt->execute([$user_id]);
            if ($stmt->fetch()) {
                $errors[] = 'You have already voted.';
                $alreadyVoted = true;
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('INSERT INTO votes (voter_id, candidate_id, voted_at) VALUES (?, ?, NOW())');
            $stmt->execute([$user_id, $candidate_id]);
            $success = 'Your vote has been recorded successfully.';
            $alreadyVoted = true;
            $votedCandidate = $candidate['name'];
        }
    }
} else {
    // Unknown page: default to login or welcome.
    $view = $loggedIn ? 'welcome' : 'login';
}

function htmlEscape($value)
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Voting System</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #1f3b73, #2a75d4); color: #222; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .container { width: min(520px, 92vw); padding: 24px; }
        .card { background: #ffffffee; border-radius: 16px; padding: 28px; box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12); }
        h1, h2 { margin: 0 0 18px; color: #11214d; }
        p { margin: 0 0 18px; line-height: 1.6; }
        label { display: block; margin: 16px 0 8px; font-weight: 600; }
        input[type="text"], input[type="password"] { width: 100%; padding: 12px 14px; border: 1px solid #c7d1e8; border-radius: 10px; font-size: 1rem; }
        button, .button { width: 100%; padding: 14px 18px; border: none; border-radius: 10px; background: #1f3b73; color: #fff; font-size: 1rem; cursor: pointer; margin-top: 20px; text-decoration: none; display: inline-block; text-align: center; }
        .button-secondary { background: #4a6ed9; }
        button:hover, .button:hover { opacity: 0.95; }
        .alert { border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; }
        .alert-error { background: #ffe1e1; border: 1px solid #f5a6a6; color: #841b1b; }
        .alert-success { background: #e9f7e9; border: 1px solid #8dd88d; color: #1f5f20; }
        .small-text { margin-top: 16px; font-size: 0.95rem; }
        a { color: #1f3b73; }
        .candidate-list { display: grid; gap: 14px; margin-top: 16px; }
        .candidate-option { position: relative; display: flex; align-items: center; padding: 18px 20px; border: 2px solid transparent; border-radius: 16px; background: #f7f9ff; cursor: pointer; transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease; }
        .candidate-option:hover { background: #eef4ff; transform: translateY(-1px); }
        .candidate-option input { position: absolute; opacity: 0; pointer-events: none; }
        .candidate-option input:checked + span { border-radius: 14px; background: rgba(31, 59, 115, 0.08); border: 1px solid #1f3b73; }
        .candidate-option span { display: flex; flex-direction: column; width: 100%; }
        .candidate-option small { color: #4a6ed9; margin-top: 4px; }
        @media (max-width: 480px) { .card { padding: 20px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if ($view === 'login'): ?>
                <h1>Online Voting System</h1>
                <h2>Log In</h2>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlEscape($error); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" action="index.php?page=login" onsubmit="return validateLogin();">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <button type="submit">Log In</button>
                </form>
                <p class="small-text">New voter? <a href="index.php?page=register">Create account</a>.</p>
            <?php elseif ($view === 'register'): ?>
                <h1>Online Voting System</h1>
                <h2>Create New Account</h2>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlEscape($error); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlEscape($success); ?></div>
                <?php endif; ?>
                <form method="post" action="index.php?page=register" onsubmit="return validateRegister();">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlEscape($_POST['username'] ?? ''); ?>" required>
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <button type="submit">Create Account</button>
                </form>
                <p class="small-text">Already have an account? <a href="index.php?page=login">Log in here</a>.</p>
            <?php elseif ($view === 'welcome'): ?>
                <h1>Welcome, <?php echo htmlEscape($_SESSION['username']); ?>!</h1>
                <p>You have successfully logged in. Use the button below to go to the voting page.</p>
                <a class="button" href="index.php?page=ballot">Go to Ballot</a>
                <a class="button button-secondary" href="index.php?page=logout">Log Out</a>
            <?php elseif ($view === 'ballot'): ?>
                <h1>Online Voting System</h1>
                <h2>Cast Your Vote</h2>
                <p>Hello, <?php echo htmlEscape($username); ?>. Please choose the leader you want from the buttons below and submit your vote.</p>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlEscape($error); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlEscape($success); ?></div>
                <?php endif; ?>
                <?php if ($alreadyVoted): ?>
                    <div class="alert alert-success">You have already voted for <strong><?php echo htmlEscape($votedCandidate); ?></strong>.</div>
                <?php else: ?>
                    <form method="post" action="index.php?page=ballot" onsubmit="return validateVote();">
                        <div class="candidate-list">
                            <?php foreach ($candidates as $candidate): ?>
                                <label class="candidate-option">
                                    <input type="radio" name="candidate" value="<?php echo htmlEscape($candidate['id']); ?>">
                                    <span>
                                        <strong><?php echo htmlEscape($candidate['name']); ?></strong>
                                        <small><?php echo htmlEscape($candidate['party']); ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit">Submit Vote</button>
                    </form>
                <?php endif; ?>
                <p class="small-text"><a href="index.php?page=welcome">Back to dashboard</a> | <a href="index.php?page=logout">Log Out</a></p>
            <?php endif; ?>
        </div>
    </div>
    <script>
        function validateLogin() {
            var username = document.getElementById('username').value.trim();
            var password = document.getElementById('password').value;
            if (!username || !password) {
                alert('Both username and password are required.');
                return false;
            }
            return true;
        }
        function validateRegister() {
            var username = document.getElementById('username').value.trim();
            var password = document.getElementById('password').value;
            var confirm = document.getElementById('confirm_password').value;
            var errors = [];
            if (!username) { errors.push('Username is required.'); }
            if (password.length < 6) { errors.push('Password must be at least 6 characters.'); }
            if (password !== confirm) { errors.push('Password and confirmation do not match.'); }
            if (errors.length > 0) { alert(errors.join('\n')); return false; }
            return true;
        }
        function validateVote() {
            var radios = document.querySelectorAll('input[name="candidate"]');
            for (var i = 0; i < radios.length; i++) {
                if (radios[i].checked) {
                    return true;
                }
            }
            alert('Please select a candidate before submitting.');
            return false;
        }
    </script>
</body>
</html>
