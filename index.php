<?php

require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard-card {
            transition: transform 0.3s;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .navbar-brand {
            font-weight: bold;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-university me-2"></i>Bank Management System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="customers.php">Customers</a></li>
                    <li class="nav-item"><a class="nav-link" href="accounts.php">Accounts</a></li>
                    <li class="nav-item"><a class="nav-link" href="transactions.php">Transactions</a></li>
                    <li class="nav-item"><a class="nav-link" href="loans.php">Loans</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>
        
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="display-5">Dashboard</h1>
                <p class="text-muted">Welcome to the Bank Account Management System</p>
            </div>
        </div>

        <?php
        // Get statistics
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM customers");
        $totalCustomers = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM accounts");
        $totalAccounts = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM transactions WHERE transaction_type='deposit'");
        $totalDeposits = $stmt->fetch()['total'] ?? 0;
        
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM transactions WHERE transaction_type='withdrawal'");
        $totalWithdrawals = $stmt->fetch()['total'] ?? 0;
        
        $stmt = $pdo->query("SELECT SUM(outstanding_balance) as total FROM loans WHERE status != 'paid'");
        $totalLoansOutstanding = $stmt->fetch()['total'] ?? 0;
        ?>
        
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="stats-card text-center">
                    <i class="fas fa-users fa-3x mb-2"></i>
                    <h3><?php echo $totalCustomers; ?></h3>
                    <p>Total Customers</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card text-center" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-credit-card fa-3x mb-2"></i>
                    <h3><?php echo $totalAccounts; ?></h3>
                    <p>Total Accounts</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card text-center" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-chart-line fa-3x mb-2"></i>
                    <h3>$<?php echo number_format($totalDeposits - $totalWithdrawals, 2); ?></h3>
                    <p>Total Balance</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card text-center" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-hand-holding-usd fa-3x mb-2"></i>
                    <h3>$<?php echo number_format($totalLoansOutstanding, 2); ?></h3>
                    <p>Outstanding Loans</p>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                        <h5 class="card-title">Manage Customers</h5>
                        <p class="card-text">Add, edit, or remove customer information</p>
                        <a href="customers.php" class="btn btn-primary">Go to Customers</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-wallet fa-3x text-success mb-3"></i>
                        <h5 class="card-title">Manage Accounts</h5>
                        <p class="card-text">Open new accounts or update existing ones</p>
                        <a href="accounts.php" class="btn btn-success">Go to Accounts</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-exchange-alt fa-3x text-info mb-3"></i>
                        <h5 class="card-title">Transactions</h5>
                        <p class="card-text">Record deposits, withdrawals, and view history</p>
                        <a href="transactions.php" class="btn btn-info">Go to Transactions</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-file-invoice-dollar fa-3x text-warning mb-3"></i>
                        <h5 class="card-title">Loans</h5>
                        <p class="card-text">Manage customer loans and payments</p>
                        <a href="loans.php" class="btn btn-warning">Go to Loans</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>