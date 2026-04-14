<?php
// accounts.php - CRUD operations for accounts
require_once 'config.php';

// Helper function to generate unique account number
function generateAccountNumber($pdo) {
    do {
        $account_number = 'ACC' . str_pad(random_int(1, 99999999), 8, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE account_number = :acc_no");
        $stmt->execute([':acc_no' => $account_number]);
    } while ($stmt->fetch());
    return $account_number;
}

// Handle DELETE request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM accounts WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlashMessage('success', 'Account deleted successfully!');
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Error deleting account: ' . $e->getMessage());
        }
    }
    redirect('accounts.php');
}

// Handle CREATE/UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
    $customer_id = filter_var($_POST['customer_id'], FILTER_VALIDATE_INT);
    $account_type = $_POST['account_type'];
    $status = $_POST['status'];
    
    $errors = [];
    if (!$customer_id) $errors[] = "Customer is required";
    if (!in_array($account_type, ['savings', 'checking'])) $errors[] = "Invalid account type";
    
    if (empty($errors)) {
        try {
            if ($id) {
                // UPDATE - don't update balance here
                $stmt = $pdo->prepare("UPDATE accounts SET customer_id = :customer_id, account_type = :account_type, status = :status WHERE id = :id");
                $stmt->execute([':customer_id' => $customer_id, ':account_type' => $account_type, ':status' => $status, ':id' => $id]);
                setFlashMessage('success', 'Account updated successfully!');
            } else {
                // CREATE
                $account_number = generateAccountNumber($pdo);
                $stmt = $pdo->prepare("INSERT INTO accounts (customer_id, account_number, account_type, status, balance) VALUES (:customer_id, :acc_no, :type, :status, 0.00)");
                $stmt->execute([':customer_id' => $customer_id, ':acc_no' => $account_number, ':type' => $account_type, ':status' => $status]);
                setFlashMessage('success', 'Account created successfully! Account Number: ' . $account_number);
            }
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Error: ' . $e->getMessage());
        }
    } else {
        setFlashMessage('danger', implode(', ', $errors));
    }
    redirect('accounts.php');
}

// Get account for editing
$editAccount = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $editAccount = $stmt->fetch();
    }
}

// Get all accounts with customer names
$stmt = $pdo->query("
    SELECT a.*, c.name as customer_name 
    FROM accounts a 
    JOIN customers c ON a.customer_id = c.id 
    ORDER BY a.created_at DESC
");
$accounts = $stmt->fetchAll();

// Get customers for dropdown
$customersStmt = $pdo->query("SELECT id, name FROM customers ORDER BY name");
$customers = $customersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounts - Bank Management System</title>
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
                    <li class="nav-item"><a class="nav-link active" href="accounts.php">Accounts</a></li>
                    <li class="nav-item"><a class="nav-link" href="transactions.php">Transactions</a></li>
                    <li class="nav-item"><a class="nav-link" href="loans.php">Loans</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-credit-card me-2"></i>Account Management</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#accountModal" onclick="resetForm()">
                    <i class="fas fa-plus me-2"></i>Open New Account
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
                                <th>Account Number</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accounts as $account): ?>
                            <tr>
                                <td><?php echo h($account['id']); ?></td>
                                <td><code><?php echo h($account['account_number']); ?></code></td>
                                <td><?php echo h($account['customer_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $account['account_type'] == 'savings' ? 'info' : 'primary'; ?>">
                                        <?php echo ucfirst($account['account_type']); ?>
                                    </span>
                                </td>
                                <td>$<?php echo number_format($account['balance'], 2); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $account['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($account['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($account['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $account['id']; ?>" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#accountModal" onclick="editAccount(<?php echo htmlspecialchars(json_encode($account)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $account['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this account? All transactions will also be deleted!')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($accounts)): ?>
                            <tr><td colspan="8" class="text-center">No accounts found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Account Modal -->
    <div class="modal fade" id="accountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-wallet me-2"></i><span id="modalTitle">Open New Account</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="accountId">
                        <div class="mb-3">
                            <label class="form-label">Customer</label>
                            <select name="customer_id" id="customer_id" class="form-select" required>
                                <option value="">Select Customer</option>
                                <?php foreach ($customers as $customer): ?>
                                <option value="<?php echo $customer['id']; ?>"><?php echo h($customer['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Type</label>
                            <select name="account_type" id="account_type" class="form-select" required>
                                <option value="savings">Savings</option>
                                <option value="checking">Checking</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>New accounts start with $0.00 balance. Use transactions to deposit money.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'Open New Account';
            document.getElementById('accountId').value = '';
            document.getElementById('customer_id').value = '';
            document.getElementById('account_type').value = 'savings';
            document.getElementById('status').value = 'active';
        }
        
        function editAccount(account) {
            document.getElementById('modalTitle').innerText = 'Edit Account';
            document.getElementById('accountId').value = account.id;
            document.getElementById('customer_id').value = account.customer_id;
            document.getElementById('account_type').value = account.account_type;
            document.getElementById('status').value = account.status;
        }
        
        <?php if ($editAccount): ?>
        document.addEventListener('DOMContentLoaded', function() {
            editAccount(<?php echo json_encode($editAccount); ?>);
            var myModal = new bootstrap.Modal(document.getElementById('accountModal'));
            myModal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>