<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;

/** Activity log: who did what and when (sign-ins, lead changes, content, settings, users). */
class Activity extends AdminController
{
    public function index()
    {
        $model  = new ActivityLogModel();
        $action = (string) $this->request->getGet('action');
        $admin  = (string) $this->request->getGet('admin');
        if ($action !== '' && preg_match('/^[a-z_]{1,60}$/', $action)) {
            $model->where('activity_logs.action', $action);
        }
        if (ctype_digit($admin)) {
            $model->where('activity_logs.admin_id', (int) $admin);
        }
        $rows = $model->select('activity_logs.*, admins.name AS admin_name')->join('admins', 'admins.id = activity_logs.admin_id', 'left')
            ->orderBy('activity_logs.id', 'DESC')->paginate(50);

        return $this->render('activity/index', [
            'rows'    => $rows,
            'pager'   => $model->pager,
            'actions' => array_column(db_connect()->table('activity_logs')->select('action')->distinct()->orderBy('action')->get()->getResultArray(), 'action'),
            'team'    => $this->teamMembers(),
            'action'  => $action,
            'admin'   => $admin,
        ], 'Activity log');
    }
}
