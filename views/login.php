<?php /** @var bool $err */ ?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login | Dropbox</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" />
</head>

<body style="background:#f5f7fb">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="mb-3 text-center">Dropbox</h4>
                        <?php if($err): ?><div class="alert alert-danger">Invalid email or password.</div>
                        <?php endif; ?>
                        <form method="post" action="<?= htmlspecialchars(base_url(['action'=>'login'])) ?>">
                            <div class="mb-3"><label class="form-label">Email</label><input type="email"
                                    class="form-control" name="email" required></div>
                            <div class="mb-3"><label class="form-label">Password</label><input type="password"
                                    class="form-control" name="password" required></div>
                            <button class="btn btn-primary w-100">Login</button>
                        </form>
                    </div>
                </div>
                <p class="text-center text-muted mt-3 small">admin@example.com / admin123</p>
            </div>
        </div>
    </div>
</body>

</html>