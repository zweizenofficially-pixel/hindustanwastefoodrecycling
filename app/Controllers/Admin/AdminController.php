<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Access;
use App\Models\ActivityLogModel;

/** Base for admin controllers behind the adminauth filter. Permissions are checked per route with "can:". */
abstract class AdminController extends BaseController
{
    protected function adminId(): int
    {
        return (int) session('admin_id');
    }

    protected function can(string $permission): bool
    {
        return Access::can($permission);
    }

    /** Renders admin/{view} inside the admin layout. */
    protected function render(string $view, array $data = [], string $title = ''): string
    {
        return view('admin/layout', [
            'title'   => $title,
            'content' => view('admin/' . $view, $data + ['title' => $title]),
        ]);
    }

    public static function log(string $action, string $description = '', ?string $subjectType = null, ?int $subjectId = null, ?int $adminId = null): void
    {
        (new ActivityLogModel())->insert([
            'admin_id'     => $adminId ?? ((int) session('admin_id') ?: null),
            'action'       => $action,
            'subject_type' => $subjectType,
            'subject_id'   => $subjectId,
            'description'  => mb_substr($description, 0, 500),
            'ip_address'   => service('request')->getIPAddress(),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }
}
