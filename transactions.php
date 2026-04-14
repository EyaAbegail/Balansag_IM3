<?php
// transactions.php - CRUD operations with automatic balance updates
require_once 'config.php';

// Helper function to update account balance after transaction changes
function applyTransactionEffect($pdo, $account_id, $type, $amount) {
    if ($type == 'deposit') {
        $stmt = $pdo->prepare("UPDATE accounts SET balance = balance + :amount WHERE id = :id");
    } else {
        $stmt = $pdo->prepare("UPDATE accounts SET balance = balance - :amount WHERE id = :id");
    }
    $stmt->execute([':amount' => $amount, ':id' => $account_id]);
}

// Helper function to revert transaction effect
function revertTransactionEffect($pdo, $account_id, $type, $amount) {
    if ($type == 'deposit') {
        $stmt = $pdo->prepare("UPDATE accounts SET balance = balance - :amount WHERE id = :id");
    } else {
        $stmt = $pdo->prepare("UPDATE accounts SET balance = balance + :amount WHERE id = :id");
    }
    $stmt->execute([':amount' => $amount, ':id' => $account_id]);
}

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT account_id, transaction_type, amount FROM transactions WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $transaction = $stmt->fetch();
            if ($transaction) {
                revertTransactionEffect($pdo, $transaction['account_id'], $transaction['transaction_type'], $transaction['amount']);
                $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id");
                $stmt->execute([':id' => $id]);
            }
            $pdo->commit();
            setFlashMessage('success', 'Transaction deleted and balance updated!');
        } catch (PDOException $e) {
            $pdo->rollBack();
            setFlashMessage('danger', 'Error: ' . $e->getMessage());
        }
    }
    redirect('transactions.php');
}

// Handle CREATE/UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
    $account_id = filter_var($_POST['account_id'], FILTER_VALIDATE_INT);
    $transaction_type = $_POST['transaction_type'];
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
    $description = trim($_POST['description']);
    $reference_number = trim($_POST['reference_number']);
    
    $errors = [];
    if (!$account_id) $errors[] = "Account is required";
    if (!in_array($transaction_type, ['deposit', 'withdrawal'])) $errors[] = "Invalid transaction type";
    if (!$amount || $amount <= 0) $errors[] = "Valid amount greater than 0 is required";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            if ($id) {
                // UPDATE: revert old, apply new
                $stmt = $pdo->prepare("SELECT account_id, transaction_type, amount FROM transactions WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $old = $stmt->fetch();
                if ($old) {
                    // Revert old effect
                    revertTransactionEffect($pdo, $old['account_id'], $old['transaction_type'], $old['amount']);
                    // Check if new withdrawal is valid (if type is withdrawal)
                    if ($transaction_type == 'withdrawal') {
                        $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = :id");
                        $stmt->execute([':id' => $account_id]);
                        $current_balance = $stmt->fetch()['balance'];
                        if ($current_balance < $amount) {
                            throw new Exception("Insufficient balance for withdrawal. Available: $" . number_format($current_balance, 2));
                        }
                    }
                    // Apply new effect
                    applyTransactionEffect($pdo, $account_id, $transaction_type, $amount);
                    // Update transaction record
                    $stmt = $pdo->prepare("UPDATE transactions SET account_id = :account_id, transaction_type = :type, amount = :amount, description = :desc, reference_number = :ref WHERE id = :id");
                    $stmt->execute([':account_id' => $account_id, ':type' => $transaction_type, ':amount' => $amount, ':desc' => $description, ':ref' => $reference_number, ':id' => $id]);
                }
            } else {
                // CREATE new transaction
                if ($transaction_type == 'withdrawal') {
                    $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = :id");
                    $stmt->execute([':id' => $account_id]);
                    $current_balance = $stmt->fetch()['balance'];
                    if ($current_balance < $amount) {
                        throw new Exception("Insufficient balance for withdrawal. Available: $" . number_format($current_balance, 2));
                    }
                }
                applyTransactionEffect($pdo, $account_id, $transaction_type, $amount);
                $stmt = $pdo->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, reference_number) VALUES (:account_id, :type, :amount, :desc, :ref)");
                $stmt->execute([':account_id' => $account_id, ':type' => $transaction_type, ':amount' => $amount, ':desc' => $description, ':ref' => $reference_number]);
            }
            
            $pdo->commit();
            setFlashMessage('success', $id ? 'Transaction updated successfully!' : 'Transaction recorded successfully!');
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlashMessage('danger', $e->getMessage());
        } catch (PDOException $e) {
            $pdo->rollBack();
            setFlashMessage('danger', 'Database error: ' . $e->getMessage());
        }
    } else {
        setFlashMessage('danger', implode(', ', $errors));
    }
    redirect('transactions.php');
}

// Get transaction for editing
$editTransaction = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $editTransaction = $stmt->fetch();
    }
}

// Get all transactions with account and customer info
$stmt = $pdo->query("
    SELECT t.*, a.account_number, c.name as customer_name 
    FROM transactions t 
    JOIN accounts a ON t.account_id = a.id 
    JOIN customers c ON a.customer_id = c.id 
    ORDER BY t.created_at DESC
");
$transactions = $stmt->fetchAll();

// Get active accounts for dropdown
$accountsStmt = $pdo->query("
    SELECT a.id, a.account_number, c.name as customer_name 
    FROM accounts a 
    JOIN customers c ON a.customer_id = c.id 
    WHERE a.status = 'active'
    ORDER BY c.name
");
$accounts = $accountsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Bank Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-university me-2"></i>Bank Management System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="customers.php">Customers</a></li>
                    <li class="nav-item"><a class="nav-link" href="accounts.php">Accounts</a></li>
                    <li class="nav-item"><a class="nav-link active" href="transactions.php">Transactions</a></li>
                    <li class="nav-item"><a class="nav-link" href="loans.php">Loans</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-exchange-alt me-2"></i>Transaction Management</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transactionModal" onclick="resetForm()">
                    <i class="fas fa-plus me-2"></i>New Transaction
                </button>
            </div>
        </div>
        
        <div class="card shadow">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Account</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Reference</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td><?php echo h($transaction['id']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($transaction['created_at'])); ?></td>
                                <td><?php echo h($transaction['customer_name']); ?></td>
                                <td><code><?php echo h($transaction['account_number']); ?></code></td>
                                <td>
                                    <span class="badge bg-<?php echo $transaction['transaction_type'] == 'deposit' ? 'success' : 'danger'; ?>">
                                        <i class="fas fa-<?php echo $transaction['transaction_type'] == 'deposit' ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php echo ucfirst($transaction['transaction_type']); ?>
                                    </span>
                                </td>
                                <td>$<?php echo number_format($transaction['amount'], 2); ?></td>
                                <td><?php echo h(substr($transaction['description'], 0, 30)) ?: '-'; ?></td>
                                <td><small><?php echo h($transaction['reference_number']) ?: '-'; ?></small></td>
                                <td>
                                    <a href="?edit=<?php echo $transaction['id']; ?>" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#transactionModal" onclick="editTransaction(<?php echo htmlspecialchars(json_encode($transaction)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $transaction['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deleting this transaction will reverse its effect on account balance. Continue?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($transactions)): ?>
                            <tr><td colspan="9" class="text-center">No transactions found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i><span id="modalTitle">New Transaction</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="transactionId">
                        <div class="mb-3">
                            <label class="form-label">Account</label>
                            <select name="account_id" id="account_id" class="form-select" required>
                                <option value="">Select Account</option>
                                <?php foreach ($accounts as $account): ?>
                                <option value="<?php echo $account['id']; ?>"><?php echo h($account['customer_name'] . ' - ' . $account['account_number']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Transaction Type</label>
                            <select name="transaction_type" id="transaction_type" class="form-select" required>
                                <option value="deposit">Deposit</option>
                                <option value="withdrawal">Withdrawal</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount ($)</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reference Number</label>
                            <input type="text" name="reference_number" id="reference_number" class="form-control" placeholder="Optional">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'New Transaction';
            document.getElementById('transactionId').value = '';
            document.getElementById('account_id').value = '';
            document.getElementById('transaction_type').value = 'deposit';
            document.getElementById('amount').value = '';
            document.getElementById('description').value = '';
            document.getElementById('reference_number').value = '';
        }
        
        function editTransaction(transaction) {
            document.getElementById('modalTitle').innerText = 'Edit Transaction';
            document.getElementById('transactionId').value = transaction.id;
            document.getElementById('account_id').value = transaction.account_id;
            document.getElementById('transaction_type').value = transaction.transaction_type;
            document.getElementById('amount').value = transaction.amount;
            document.getElementById('description').value = transaction.description || '';
            document.getElementById('reference_number').value = transaction.reference_number || '';
        }
        
        <?php if ($editTransaction): ?>
        document.addEventListener('DOMContentLoaded', function() {
            editTransaction(<?php echo json_encode($editTransaction); ?>);
            var myModal = new bootstrap.Modal(document.getElementById('transactionModal'));
            myModal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>