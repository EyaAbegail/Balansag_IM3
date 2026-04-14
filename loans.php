<?php
// loans.php - CRUD operations for loans
require_once 'config.php';

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM loans WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlashMessage('success', 'Loan deleted successfully!');
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Error: ' . $e->getMessage());
        }
    }
    redirect('loans.php');
}

// Handle CREATE/UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
    $customer_id = filter_var($_POST['customer_id'], FILTER_VALIDATE_INT);
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
    $interest_rate = filter_var($_POST['interest_rate'], FILTER_VALIDATE_FLOAT);
    $status = $_POST['status'];
    $outstanding_balance = filter_var($_POST['outstanding_balance'], FILTER_VALIDATE_FLOAT);
    
    $errors = [];
    if (!$customer_id) $errors[] = "Customer is required";
    if (!$amount || $amount <= 0) $errors[] = "Valid loan amount is required";
    if (!$interest_rate || $interest_rate < 0) $errors[] = "Valid interest rate is required";
    if (!in_array($status, ['pending', 'approved', 'rejected', 'paid'])) $errors[] = "Invalid status";
    if ($outstanding_balance === false || $outstanding_balance < 0) $errors[] = "Valid outstanding balance is required";
    
    if (empty($errors)) {
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE loans SET customer_id = :customer_id, amount = :amount, interest_rate = :rate, status = :status, outstanding_balance = :balance WHERE id = :id");
                $stmt->execute([':customer_id' => $customer_id, ':amount' => $amount, ':rate' => $interest_rate, ':status' => $status, ':balance' => $outstanding_balance, ':id' => $id]);
                setFlashMessage('success', 'Loan updated successfully!');
            } else {
                $stmt = $pdo->prepare("INSERT INTO loans (customer_id, amount, interest_rate, status, outstanding_balance) VALUES (:customer_id, :amount, :rate, :status, :balance)");
                $stmt->execute([':customer_id' => $customer_id, ':amount' => $amount, ':rate' => $interest_rate, ':status' => $status, ':balance' => $outstanding_balance]);
                setFlashMessage('success', 'Loan created successfully!');
            }
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Error: ' . $e->getMessage());
        }
    } else {
        setFlashMessage('danger', implode(', ', $errors));
    }
    redirect('loans.php');
}

// Get loan for editing
$editLoan = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM loans WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $editLoan = $stmt->fetch();
    }
}

// Get all loans with customer names
$stmt = $pdo->query("
    SELECT l.*, c.name as customer_name, c.email as customer_email 
    FROM loans l 
    JOIN customers c ON l.customer_id = c.id 
    ORDER BY l.created_at DESC
");
$loans = $stmt->fetchAll();

// Get customers for dropdown
$customersStmt = $pdo->query("SELECT id, name FROM customers ORDER BY name");
$customers = $customersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans - Bank Management System</title>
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
                    <li class="nav-item"><a class="nav-link" href="transactions.php">Transactions</a></li>
                    <li class="nav-item"><a class="nav-link active" href="loans.php">Loans</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-hand-holding-usd me-2"></i>Loan Management</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#loanModal" onclick="resetForm()">
                    <i class="fas fa-plus me-2"></i>Add New Loan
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
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Interest Rate</th>
                                <th>Outstanding Balance</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): ?>
                            <tr>
                                <td><?php echo h($loan['id']); ?></td>
                                <td><?php echo h($loan['customer_name']); ?></td>
                                <td>$<?php echo number_format($loan['amount'], 2); ?></td>
                                <td><?php echo h($loan['interest_rate']); ?>%</td>
                                <td>$<?php echo number_format($loan['outstanding_balance'], 2); ?></td>
                                <td>
                                    <?php
                                    $badgeClass = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'paid' => 'info'
                                    ][$loan['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $badgeClass; ?>">
                                        <?php echo ucfirst($loan['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($loan['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $loan['id']; ?>" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#loanModal" onclick="editLoan(<?php echo htmlspecialchars(json_encode($loan)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $loan['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this loan record?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($loans)): ?>
                            <tr><td colspan="8" class="text-center">No loans found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Loan Modal -->
    <div class="modal fade" id="loanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title text-dark"><i class="fas fa-file-invoice-dollar me-2"></i><span id="modalTitle">Add New Loan</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="loanId">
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
                            <label class="form-label">Loan Amount ($)</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Interest Rate (%)</label>
                            <input type="number" step="0.01" name="interest_rate" id="interest_rate" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="paid">Paid</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Outstanding Balance ($)</label>
                            <input type="number" step="0.01" name="outstanding_balance" id="outstanding_balance" class="form-control" required>
                            <small class="text-muted">Usually same as loan amount initially</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Loan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'Add New Loan';
            document.getElementById('loanId').value = '';
            document.getElementById('customer_id').value = '';
            document.getElementById('amount').value = '';
            document.getElementById('interest_rate').value = '';
            document.getElementById('status').value = 'pending';
            document.getElementById('outstanding_balance').value = '';
        }
        
        function editLoan(loan) {
            document.getElementById('modalTitle').innerText = 'Edit Loan';
            document.getElementById('loanId').value = loan.id;
            document.getElementById('customer_id').value = loan.customer_id;
            document.getElementById('amount').value = loan.amount;
            document.getElementById('interest_rate').value = loan.interest_rate;
            document.getElementById('status').value = loan.status;
            document.getElementById('outstanding_balance').value = loan.outstanding_balance;
        }
        
        <?php if ($editLoan): ?>
        document.addEventListener('DOMContentLoaded', function() {
            editLoan(<?php echo json_encode($editLoan); ?>);
            var myModal = new bootstrap.Modal(document.getElementById('loanModal'));
            myModal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>