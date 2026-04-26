<?php
require_once '../config.php'; requireAdmin(); require_once 'includes/admin_layout.php';

// Handle delete
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $id=intval($_POST['id']??0);
    if($id && $id !== intval($_SESSION['user_id'])){
        $pdo->prepare("DELETE FROM users WHERE id=? AND role!='admin'")->execute([$id]);
        setFlash('success','User removed.');
    } else {
        setFlash('danger','Cannot delete yourself or an admin.');
    }
    header('Location: users.php'); exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD']==='POST' && in_array($_POST['action']??'', ['add','edit'])) {
    $id = intval($_POST['id']??0);
    $username = trim($_POST['username']??'');
    $password = $_POST['password']??'';
    $full_name = trim($_POST['full_name']??'');
    $email = trim($_POST['email']??'');
    $role = $_POST['role']??'customer';
    
    if ($username && $full_name && $email && ($id || $password)) {
        if ($_POST['action'] === 'add') {
            // Check if username already exists
            $check = $pdo->prepare("SELECT id FROM users WHERE username=?");
            $check->execute([$username]);
            if ($check->fetch()) {
                setFlash('danger','Username "'.$username.'" already exists. Please choose a different username.');
            } else {
                $pdo->prepare("INSERT INTO users (username,password,full_name,email,role) VALUES (?,?,?,?,?)")
                    ->execute([$username, $password, $full_name, $email, $role]);
                setFlash('success','User created successfully.');
            }
        } else {
            $sql = "UPDATE users SET username=?, full_name=?, email=?, role=?";
            $params = [$username, $full_name, $email, $role];
            if ($password) {
                $sql .= ", password=?";
                $params[] = $password;
            }
            $sql .= " WHERE id=?";
            $params[] = $id;
            $pdo->prepare($sql)->execute($params);
            setFlash('success','User updated successfully.');
        }
    } else {
        setFlash('danger','Please fill all required fields.');
    }
    header('Location: users.php'); exit;
}

$users=$pdo->query("SELECT * FROM users ORDER BY role, created_at DESC")->fetchAll();
open_admin_layout('users.php','Users — ChimeWorks Admin'); admin_flash();
?>
<h1 style="font-family:'Poppins',sans-serif;font-weight:800;font-size:1.8rem;color:var(--text)"><i class="bi bi-person-gear" style="color:var(--primary)"></i> Users</h1>
<p style="color:var(--text-muted)"><?=count($users)?> registered user(s)</p>

<div class="mb-3">
  <button class="btn btn-cw" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()"><i class="bi bi-person-plus"></i> Add User</button>
</div>

<div class="table-responsive cw-table rounded">
  <table class="table mb-0">
    <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Joined</th><th></th></tr></thead>
    <tbody>
      <?php foreach($users as $u): ?>
        <tr>
          <td><?=$u['id']?></td>
          <td class="fw-800"><?=clean($u['full_name'])?></td>
          <td><code><?=clean($u['username'])?></code></td>
          <td><?=clean($u['email']??'—')?></td>
          <td>
            <?php $role = $u['role'] ?? 'customer'; ?>
            <span class="badge bg-<?=match($role){'admin'=>'danger','staff'=>'warning',default=>'info'}?>"><?=ucfirst($role)?></span>
          </td>
          <td><?=date('M d, Y',strtotime($u['created_at']))?></td>
          <td>
            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#userModal" 
                    onclick='editUser(<?=json_encode($u)?>)' title="Edit"><i class="bi bi-pencil"></i></button>
            <?php if($u['id']!==intval($_SESSION['user_id']) && $u['role']!=='admin'): ?>
              <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user permanently?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?=$u['id']?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:var(--radius);">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-800" id="modalTitle">Add User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="action" id="formAction" value="add">
          <input type="hidden" name="id" id="userId" value="0">
          <div class="mb-3">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" id="fullName" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Username *</label>
            <input type="text" name="username" id="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email *</label>
            <input type="email" name="email" id="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password <?= $u['id'] ?? 0 ? '' : '*' ?></label>
            <input type="password" name="password" id="password" class="form-control" <?= !($u['id'] ?? 0) ? 'required' : '' ?>>
            <small class="text-muted" id="passwordHelp">Leave blank to keep current password when editing</small>
          </div>
          <div class="mb-3">
            <label class="form-label">Role *</label>
            <select name="role" id="role" class="form-select" required>
              <option value="customer">Customer</option>
              <option value="staff">Staff</option>
              <option value="admin">Administrator</option>
            </select>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-cw">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function resetForm() {
  document.getElementById('modalTitle').textContent = 'Add User';
  document.getElementById('formAction').value = 'add';
  document.getElementById('userId').value = '0';
  document.getElementById('fullName').value = '';
  document.getElementById('username').value = '';
  document.getElementById('email').value = '';
  document.getElementById('password').value = '';
  document.getElementById('password').required = true;
  document.getElementById('passwordHelp').style.display = 'none';
  document.getElementById('role').value = 'customer';
}

function editUser(user) {
  document.getElementById('modalTitle').textContent = 'Edit User';
  document.getElementById('formAction').value = 'edit';
  document.getElementById('userId').value = user.id;
  document.getElementById('fullName').value = user.full_name;
  document.getElementById('username').value = user.username;
  document.getElementById('email').value = user.email;
  document.getElementById('password').value = '';
  document.getElementById('password').required = false;
  document.getElementById('passwordHelp').style.display = 'block';
  document.getElementById('role').value = user.role;
}
</script>

<?php close_admin_layout(); ?>
