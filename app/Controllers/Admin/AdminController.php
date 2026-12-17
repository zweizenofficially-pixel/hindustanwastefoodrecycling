<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Access;
use App\Models\ActivityLogModel;
use App\Models\AdminModel;
use CodeIgniter\Exceptions\PageNotFoundException;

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

    /** Back to the form with the validation errors and the old input. */
    protected function invalid(array $errors)
    {
        return redirect()->back()->withInput()->with('errors', $errors);
    }

    /** Insert or update website_settings rows; returns the keys that changed. */
    protected function saveSettings(string $group, array $values): array
    {
        $model   = new \App\Models\SettingModel();
        $changed = [];
        foreach ($values as $key => $value) {
            $row = $model->where('key', $key)->first();
            if ($row === null) {
                if ($value !== '') {
                    $model->insert(['group' => $group, 'key' => $key, 'value' => $value, 'is_secret' => 0]);
                    $changed[] = $key;
                }
            } elseif ((string) $row['value'] !== $value) {
                $model->update($row['id'], ['value' => $value]);
                $changed[] = $key;
            }
        }
        service('settings')->flush();

        return $changed;
    }

    protected function notFound(): PageNotFoundException
    {
        return PageNotFoundException::forPageNotFound();
    }

    /** Active admins for "assign to" lists: id => name. */
    protected function teamMembers(): array
    {
        return array_column((new AdminModel())->select('id, name')->where('status', 'active')->orderBy('name')->findAll(), 'name', 'id');
    }

    public static function log(string $action, string $description = '', ?string $subjectType = null, ?int $subjectId = null, ?int $adminId = null): void
    {
        (new ActivityLogModel())->insert([
            'admin_id'     => $adminId ?? ((int) session('admin_id') ?: null),
            'action'       => $action,
            'subject_type' => $subjectType,
            'subject_id'   => $subjectId,
            'description'  => mb_substr($description, 0, 255),
            'ip_address'   => service('request')->getIPAddress(),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }
}
