<?php

declare(strict_types=1);

/**
 * Permission catalogue and the default role matrix.
 * Super Administrator always receives every permission.
 */
return [
    'groups' => [
        'Users & access' => [
            'users.view' => 'View staff and user accounts',
            'users.create' => 'Create staff accounts',
            'users.update' => 'Update staff accounts and roles',
            'users.suspend' => 'Suspend or reactivate accounts',
            'users.delete' => 'Delete user accounts',
            'roles.view' => 'View roles and permissions',
            'roles.manage' => 'Create, update, and delete roles',
        ],
        'Catalogue' => [
            'products.view' => 'View products',
            'products.create' => 'Create products',
            'products.update' => 'Update products and reviews',
            'products.delete' => 'Delete products',
            'categories.manage' => 'Manage categories',
            'availability.manage' => 'Change food availability',
        ],
        'Orders' => [
            'orders.view' => 'View all orders',
            'orders.create' => 'Create counter orders',
            'orders.update' => 'Update order details and status',
            'orders.cancel' => 'Cancel orders',
            'orders.assign' => 'Assign delivery personnel',
            'kitchen.update' => 'Update kitchen preparation status',
            'receipts.print' => 'Print receipts',
        ],
        'Delivery' => [
            'delivery.view_assigned' => 'View assigned deliveries only',
            'delivery.update' => 'Update assigned delivery status',
        ],
        'Customers' => [
            'customers.view' => 'View customer profiles and history',
        ],
        'Payments' => [
            'payments.view' => 'View payments',
            'payments.confirm' => 'Confirm payments received',
            'payments.refund' => 'Mark payments refunded',
        ],
        'Marketing' => [
            'promotions.manage' => 'Manage coupons and promotions',
        ],
        'Insights' => [
            'reports.view' => 'View and export reports',
            'audit.view' => 'View audit logs',
        ],
        'Settings' => [
            'settings.manage' => 'Manage business and delivery settings',
            'settings.system' => 'Manage protected system, mail, and payment settings',
        ],
    ],
    'roles' => [
        'super_admin' => [
            'name' => 'Super Administrator',
            'description' => 'Full system access, including administrators and protected settings.',
            'system' => true,
            'permissions' => '*',
        ],
        'administrator' => [
            'name' => 'Administrator',
            'description' => 'Runs the store. Cannot manage super administrators or protected system settings.',
            'system' => true,
            'permissions' => [
                'users.view', 'users.create', 'users.update', 'users.suspend',
                'products.view', 'products.create', 'products.update', 'products.delete',
                'categories.manage', 'availability.manage',
                'orders.view', 'orders.create', 'orders.update', 'orders.cancel', 'orders.assign',
                'kitchen.update', 'receipts.print',
                'delivery.view_assigned', 'delivery.update',
                'customers.view',
                'payments.view', 'payments.confirm', 'payments.refund',
                'promotions.manage', 'reports.view', 'settings.manage',
            ],
        ],
        'kitchen_manager' => [
            'name' => 'Kitchen Manager',
            'description' => 'Confirms orders and updates preparation. No financial or system access.',
            'system' => true,
            'permissions' => [
                'products.view', 'availability.manage', 'orders.view', 'kitchen.update',
            ],
        ],
        'cashier' => [
            'name' => 'Cashier',
            'description' => 'Creates orders, confirms payments, and prints receipts.',
            'system' => true,
            'permissions' => [
                'orders.view', 'orders.create', 'orders.update', 'orders.cancel',
                'payments.view', 'payments.confirm', 'customers.view', 'receipts.print',
            ],
        ],
        'delivery' => [
            'name' => 'Delivery Personnel',
            'description' => 'Sees only assigned deliveries and can update their status.',
            'system' => true,
            'permissions' => [
                'delivery.view_assigned', 'delivery.update',
            ],
        ],
        'customer' => [
            'name' => 'Customer',
            'description' => 'Browses the menu, orders, and manages their own account.',
            'system' => true,
            'permissions' => [],
        ],
    ],
];
