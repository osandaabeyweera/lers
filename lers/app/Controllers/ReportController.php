<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\UsageReport;
use App\Services\LifecycleSweeper;
use App\Services\ReportService;
use App\Validation;

/** Usage reports for the Administrator (FR-35 – FR-39, UC-06). */
final class ReportController
{
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        [$form, $errors] = self::form();
        $rows = $notCheckedOut = [];
        if ($errors === []) {
            $rows          = self::rows($form);
            $notCheckedOut = UsageReport::notCheckedOut($form['from'], $form['to']);
        } else {
            http_response_code(422);
        }
        View::render('admin/reports', [
            'title' => 'Usage Reports', 'form' => $form, 'errors' => $errors,
            'rows'  => $rows, 'totals' => ReportService::totals($rows), 'notCheckedOut' => $notCheckedOut,
        ]);
    }

    /** The displayed report as a file. */
    public function csv(): void
    {
        Auth::requireRole('ADMIN');
        [$form, $errors] = self::form();
        if ($errors !== []) {
            redirect('/admin/reports?' . http_build_query($form));   // that page shows what is wrong
        }
        $csv = ReportService::csv(self::rows($form), ucfirst($form['group']));
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"lers-usage-by-{$form['group']}-{$form['from']}-to-{$form['to']}.csv\"");
        echo $csv;
    }

    /** The choices from the address, or the last 30 days by equipment when the page is first opened. */
    private static function form(): array
    {
        return Validation::reportRange($_GET + ['from' => date('Y-m-d', strtotime('-29 days')), 'to' => date('Y-m-d')]);
    }

    private static function rows(array $form): array
    {
        LifecycleSweeper::run();   // so that no-shows are up to date
        return $form['group'] === 'role'
            ? UsageReport::byRole($form['from'], $form['to'])
            : UsageReport::byEquipment($form['from'], $form['to']);
    }
}
