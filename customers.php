<?php
// customers.php - CRUD operations for customers
require_once 'config.php';

// Handle DELETE request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM customers WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlashMessage('success', 'Customer deleted successfully!');
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Error deleting customer: ' . $e->getMessage());
        }
    }
    redirect('customers.php');
}

// Handle CREATE/UPDATE (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $dob = $_POST['dob'];
    
    $errors = [];
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($phone)) $errors[] = "Phone is required";
    if (empty($address)) $errors[] = "Address is required";
    if (empty($dob)) $errors[] = "Date of birth is required";
    
    if (empty($errors)) {
        try {
            if ($id) {
                // UPDATE
                $stmt = $pdo->prepare("UPDATE customers SET name = :name, email = :email, phone = :phone, address = :address, dob = :dob WHERE id = :id");
                $stmt->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':address' => $address, ':dob' => $dob, ':id' => $id]);
                setFlashMessage('success', 'Customer updated successfully!');
            } else {
                // CREATE
                $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, address, dob) VALUES (:name, :email, :phone, :address, :dob)");
                $stmt->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':address' => $address, ':dob' => $dob]);
                setFlashMessage('success', 'Customer created successfully!');
            }
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                setFlashMessage('danger', 'Email already exists!');
            } else {
                setFlashMessage('danger', 'Error: ' . $e->getMessage());
            }
        }
    } else {
        setFlashMessage('danger', implode(', ', $errors));
    }
    redirect('customers.php');
}

// Get customer data for editing
$editCustomer = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $editCustomer = $stmt->fetch();
    }
}

// Get all customers for listing
$stmt = $pdo->query("SELECT * FROM customers ORDER BY created_at DESC");
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Bank Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .table-hover tbody tr:hover { background-color: #f8f9fa; cursor: pointer; }
        .modal-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-edit { color: #ffc107; }
        .btn-delete { color: #dc3545; }
    </style>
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
                    <li class="nav-item"><a class="nav-link active" href="customers.php">Customers</a></li>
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
            <div class="col-md-6">
                <h2><i class="fas fa-users me-2"></i>Customer Management</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal" onclick="resetForm()">
                    <i class="fas fa-plus me-2"></i>Add New Customer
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
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Date of Birth</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo h($customer['id']); ?></td>
                                <td><?php echo h($customer['name']); ?></td>
                                <td><?php echo h($customer['email']); ?></td>
                                <td><?php echo h($customer['phone']); ?></td>
                                <td><?php echo h(substr($customer['address'], 0, 30)) . (strlen($customer['address']) > 30 ? '...' : ''); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($customer['dob'])); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($customer['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $customer['id']; ?>" class="btn btn-sm btn-edit" data-bs-toggle="modal" data-bs-target="#customerModal" onclick="editCustomer(<?php echo htmlspecialchars(json_encode($customer)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this customer? This will also delete all related accounts, transactions, and loans!')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($customers)): ?>
                            <tr><td colspan="8" class="text-center">No customers found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Customer Modal -->
    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user me-2"></i><span id="modalTitle">Add Customer</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="customerId">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" id="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="dob" id="dob" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'Add Customer';
            document.getElementById('customerId').value = '';
            document.getElementById('name').value = '';
            document.getElementById('email').value = '';
            document.getElementById('phone').value = '';
            document.getElementById('address').value = '';
            document.getElementById('dob').value = '';
        }
        
        function editCustomer(customer) {
            document.getElementById('modalTitle').innerText = 'Edit Customer';
            document.getElementById('customerId').value = customer.id;
            document.getElementById('name').value = customer.name;
            document.getElementById('email').value = customer.email;
            document.getElementById('phone').value = customer.phone;
            document.getElementById('address').value = customer.address;
            document.getElementById('dob').value = customer.dob;
        }
        
        <?php if ($editCustomer): ?>
        document.addEventListener('DOMContentLoaded', function() {
            editCustomer(<?php echo json_encode($editCustomer); ?>);
            var myModal = new bootstrap.Modal(document.getElementById('customerModal'));
            myModal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>