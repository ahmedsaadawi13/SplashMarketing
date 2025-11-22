// FILE: /app/views/tracking/unsubscribe_confirm.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unsubscribe - SplashMarketing</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-container">
            <div class="auth-card">
                <h1>Unsubscribe</h1>
                <p>Are you sure you want to unsubscribe from our mailing list?</p>
                <p>You will no longer receive emails from us.</p>

                <form method="POST" action="/unsubscribe?contact=<?php echo $contact_id; ?>&campaign=<?php echo $campaign_id ?? ''; ?>" class="form">
                    <?php echo CSRFToken::field(); ?>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-danger">Yes, Unsubscribe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
