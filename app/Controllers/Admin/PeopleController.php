<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\UserService;
use RuntimeException;

final class PeopleController extends Controller
{
    public function customers(Request $request, array $params = []): void
    {
        authorize('customers.view');
        $q = $request->string('q');
        $sql = "SELECT u.* FROM users u
                INNER JOIN user_roles ur ON ur.user_id = u.id
                INNER JOIN roles r ON r.id = ur.role_id
                WHERE r.slug = 'customer'";
        $paramsSql = [];
        if ($q !== '') {
            $sql .= ' AND (u.email LIKE :q1 OR u.first_name LIKE :q2 OR u.phone LIKE :q3)';
            $like = '%' . $q . '%';
            $paramsSql = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        $sql .= ' ORDER BY u.created_at DESC LIMIT 100';
        View::render('admin/customers', ['title' => 'Customers', 'customers' => Database::fetchAll($sql, $paramsSql), 'q' => $q], 'layouts/admin');
    }

    public function customer(Request $request, array $params): void
    {
        authorize('customers.view');
        $user = Database::fetch('SELECT * FROM users WHERE id = :id', ['id' => (int) $params['id']]);
        if (!$user) {
            abort(404, 'Customer not found.');
        }
        $user['roles'] = AccessService::loadRoles((int) $user['id']);
        $orders = Database::fetchAll('SELECT * FROM orders WHERE user_id = :id ORDER BY created_at DESC', ['id' => (int) $user['id']]);
        View::render('admin/customer', ['title' => $user['first_name'] . ' ' . $user['last_name'], 'customer' => $user, 'orders' => $orders], 'layouts/admin');
    }

    public function status(Request $request, array $params): void
    {
        authorize('users.suspend');
        try {
            AccessService::setStatus((int) $params['id'], $request->string('status'));
            Session::flash('success', 'Account status updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        back();
    }

    public function staff(Request $request, array $params = []): void
    {
        authorize('users.view');
        $rows = Database::fetchAll(
            "SELECT u.*, GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS role_names
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.slug <> 'customer'
             GROUP BY u.id
             ORDER BY u.first_name"
        );
        View::render('admin/staff', [
            'title' => 'Staff',
            'staff' => $rows,
            'roles' => Database::fetchAll('SELECT * FROM roles ORDER BY name'),
        ], 'layouts/admin');
    }

    public function storeStaff(Request $request, array $params = []): void
    {
        authorize('users.create');
        $data = $this->validate($request, [
            'first_name' => 'required|name',
            'last_name' => 'required|name',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'password' => 'required|password',
        ]);
        try {
            if (Database::fetch('SELECT id FROM users WHERE email = :email', ['email' => strtolower($data['email'])])) {
                throw new RuntimeException('That email is already registered.');
            }
            $id = Database::insert('users', [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'status' => 'active',
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);
            $roles = array_map('intval', (array) $request->input('roles', []));
            if ($roles === []) {
                UserService::attachRole($id, 'cashier', Auth::id());
            } else {
                AccessService::syncRoles($id, $roles);
            }
            AuditService::log('staff.create', 'user', $id);
            Session::flash('success', 'Staff account created.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/admin/staff');
    }

    public function syncRoles(Request $request, array $params): void
    {
        authorize('users.update');
        try {
            AccessService::syncRoles((int) $params['id'], array_map('intval', (array) $request->input('roles', [])));
            Session::flash('success', 'Roles updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/admin/staff');
    }

    public function roles(Request $request, array $params = []): void
    {
        if (!Auth::can('roles.view') && !Auth::can('roles.manage')) {
            abort(403, 'You cannot view roles.');
        }
        $catalogue = require base_path('config/permissions.php');
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY id');
        foreach ($roles as &$role) {
            $role['permission_ids'] = array_map('intval', array_column(Database::fetchAll(
                'SELECT permission_id FROM role_permissions WHERE role_id = :id',
                ['id' => (int) $role['id']]
            ), 'permission_id'));
        }
        View::render('admin/roles', [
            'title' => 'Roles',
            'roles' => $roles,
            'permissions' => Database::fetchAll('SELECT * FROM permissions ORDER BY group_name, name'),
            'catalogue' => $catalogue,
        ], 'layouts/admin');
    }

    public function saveRole(Request $request, array $params = []): void
    {
        authorize('roles.manage');
        $name = $request->string('name');
        if ($name === '') {
            Session::flash('error', 'Role name is required.');
            redirect('/admin/roles');
        }
        $id = $request->int('id');
        $slug = $id ? null : unique_slug('roles', slugify($name));
        if ($id) {
            $role = Database::fetch('SELECT * FROM roles WHERE id = :id', ['id' => $id]);
            if (!$role) {
                abort(404, 'Role not found.');
            }
            if ($role['slug'] !== 'super_admin') {
                Database::update('roles', ['name' => $name, 'description' => $request->string('description')], 'id = :id', ['id' => $id]);
            }
        } else {
            $id = Database::insert('roles', [
                'name' => $name,
                'slug' => $slug,
                'description' => $request->string('description'),
                'is_system' => 0,
            ]);
        }
        $role = Database::fetch('SELECT * FROM roles WHERE id = :id', ['id' => $id]);
        $permissionIds = array_map('intval', (array) $request->input('permissions', []));
        if ($role['slug'] === 'super_admin') {
            $permissionIds = array_map('intval', array_column(Database::fetchAll('SELECT id FROM permissions'), 'id'));
        }
        Database::delete('role_permissions', 'role_id = :id', ['id' => $id]);
        foreach ($permissionIds as $permissionId) {
            Database::insert('role_permissions', ['role_id' => $id, 'permission_id' => $permissionId]);
        }
        AuditService::log('role.save', 'role', $id);
        Session::flash('success', 'Role saved. The super administrator role always keeps every permission.');
        redirect('/admin/roles');
    }

    public function deleteRole(Request $request, array $params): void
    {
        authorize('roles.manage');
        $role = Database::fetch('SELECT * FROM roles WHERE id = :id', ['id' => (int) $params['id']]);
        if (!$role || (int) $role['is_system'] === 1) {
            Session::flash('error', 'System roles cannot be deleted.');
            redirect('/admin/roles');
        }
        $used = Database::fetch('SELECT COUNT(*) AS total FROM user_roles WHERE role_id = :id', ['id' => (int) $role['id']]);
        if ((int) $used['total'] > 0) {
            Session::flash('error', 'Remove this role from staff before deleting it.');
            redirect('/admin/roles');
        }
        Database::delete('roles', 'id = :id', ['id' => (int) $role['id']]);
        AuditService::log('role.delete', 'role', (int) $role['id']);
        Session::flash('success', 'Role deleted.');
        redirect('/admin/roles');
    }
}
