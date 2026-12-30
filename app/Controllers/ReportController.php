<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Lookup;
use App\Models\UsageReport;
use App\Models\User;
use App\Services\LifecycleSweeper;
use App\Services\ReportService;
use App\Services\TimeUse;
use App\Validation;

/** Reports for the Administrator (FR-35 – FR-39, FR-56 – FR-58, UC-06). Each page can be exported as CSV. */
final class ReportController
{
    /** Comparison: booked against actual hours, and in use against out of use (FR-58). */
    public function index(): void
    {
        [$form, $errors] = $this->open();
        [$rows, $timeUse] = $errors === [] ? self::comparison($form) : [[], []];
        View::render('admin/reports', [
            'title' => 'Usage Reports', 'form' => $form, 'errors' => $errors,
            'rows'  => $rows, 'totals' => ReportService::totals($rows), 'timeUse' => $timeUse,
            'overdueNow' => $errors === [] ? UsageReport::overdueNow($form['from'], $form['to']) : [],
        ]);
    }

    public function csv(): void
    {
        $form = $this->openCsv('/admin/reports');
        [$rows, $timeUse] = self::comparison($form);
        [$headings, $lines] = ReportService::usageTable($rows, ucfirst($form['group']));
        if ($timeUse !== []) {
            $headings = [...$headings, ...ReportService::TIME_HEADINGS];
            $lines    = array_map(fn (array $line, array $time): array => [...$line, ...ReportService::timeCells($time)], $lines, $timeUse);
        }
        self::send("usage-by-{$form['group']}", $form, $headings, $lines);
    }

    /** Equipment analytics (FR-56). */
    public function equipment(): void
    {
        [$form, $errors] = $this->open();
        View::render('admin/report-equipment', [
            'title' => 'Equipment Report', 'form' => $form, 'errors' => $errors,
            'categories' => Lookup::categories(), 'items' => $errors === [] ? self::items($form) : [],
        ]);
    }

    public function equipmentCsv(): void
    {
        $form = $this->openCsv('/admin/reports/equipment');
        self::send('equipment', $form, ['Category', 'Equipment', 'Asset tag', 'Status now', 'Times used', ...ReportService::TIME_HEADINGS],
            array_map(fn (array $i): array => [$i['category'], $i['name'], $i['asset_tag'], ReportService::statusNow($i)[0], $i['times_used'], ...ReportService::timeCells($i['time'])],
                self::items($form)));
    }

    /** User analytics (FR-57). */
    public function users(): void
    {
        [$form, $errors] = $this->open();
        View::render('admin/report-users', [
            'title' => 'User Report', 'form' => $form, 'errors' => $errors,
            'users' => $errors === [] ? UsageReport::byUser($form['from'], $form['to']) : [],
        ]);
    }

    public function usersCsv(): void
    {
        $form = $this->openCsv('/admin/reports/users');
        self::send('users', $form, ['User', 'Email', 'Role', 'Times borrowed', 'Per week', 'Hours used', 'Overdue', 'Damages', 'No-shows'],
            array_map(fn (array $u): array => [$u['full_name'], $u['email'], ucfirst(strtolower($u['role_name'])), $u['borrowed'],
                number_format(ReportService::perWeek((int) $u['borrowed'], $form['from'], $form['to']), 1, '.', ''),
                number_format($u['actual_seconds'] / 3600, 2, '.', ''), $u['overdue'], $u['damages'], $u['no_shows']],
                UsageReport::byUser($form['from'], $form['to'])));
    }

    /** Everything one user borrowed (FR-57). */
    public function user(int $id): void
    {
        [$form, $errors] = $this->open();
        View::render('admin/report-user', [
            'title' => 'User Report', 'user' => User::findWithRole($id) ?? not_found(), 'form' => $form, 'errors' => $errors,
            'rows'  => $errors === [] ? UsageReport::ofUser($id, $form['from'], $form['to']) : [],
        ]);
    }

    public function userCsv(int $id): void
    {
        $form = $this->openCsv("/admin/reports/users/$id");
        User::findWithRole($id) ?? not_found();
        $yes  = fn (int $flag): string => $flag ? 'Yes' : '';
        self::send("user-$id", $form,
            ['Equipment', 'Asset tag', 'Booked from', 'Booked to', 'Collected', 'Returned', 'Condition at collection', 'Note', 'Condition at return', 'Note', 'Overdue', 'Damage', 'No-show'],
            array_map(function (array $r) use ($yes): array {
                $used = $r['check_in_at'] !== null;
                return [$r['equipment_name'], $r['asset_tag'], $r['start_time'], $r['end_time'], $r['check_in_at'], $r['check_out_at'],
                    $used ? condition_text($r['condition_out']) : '', $r['note_out'], $r['check_out_at'] ? condition_text($r['condition_in']) : '', $r['note_in'],
                    $yes($r['overdue']), $yes($r['damaged']), $yes((int) ($r['status'] === 'NO_SHOW'))];
            }, UsageReport::ofUser($id, $form['from'], $form['to'])));
    }

    // ------------------------------------------------------------------ helpers

    /**
     * The choices from the address, or the last 30 days when the page is first opened.
     * @return array{0: array, 1: array} [form, errors]
     */
    private function open(): array
    {
        Auth::requireRole('ADMIN');
        LifecycleSweeper::run();   // so that no-shows are up to date
        [$form, $errors] = Validation::reportRange($_GET + ['from' => date('Y-m-d', strtotime('-29 days')), 'to' => date('Y-m-d')]);
        $category = $_GET['category'] ?? '';
        $form['category'] = is_string($category) && isset(Lookup::categories()[(int) $category]) ? (int) $category : 0;
        if ($errors !== []) {
            http_response_code(422);
        }
        return [$form, $errors];
    }

    /** The same for a CSV file. When the choices are wrong, the page at $path shows why. */
    private function openCsv(string $path): array
    {
        [$form, $errors] = $this->open();
        if ($errors !== []) {
            http_response_code(302);
            redirect("$path?" . http_build_query($form));
        }
        return $form;
    }

    /** @return array{0: array, 1: array} booked and actual hours, and for the same rows how the lab hours were spent (not by role) */
    private static function comparison(array $form): array
    {
        ['from' => $from, 'to' => $to, 'group' => $group] = $form;
        if ($group === 'role') {
            return [UsageReport::byRole($from, $to), []];
        }
        $timeUse = self::timeUse(UsageReport::equipment($from, $to), $form);
        if ($group === 'equipment') {
            $rows = UsageReport::byEquipment($from, $to);
            return [$rows, array_map(fn (array $row): array => ['label' => $row['label']] + TimeUse::sum($timeUse[$row['equipment_id']]), $rows)];
        }
        return [ReportService::byPeriod(UsageReport::byDay($from, $to), $from, $to, $group), ReportService::timeUseByPeriod($timeUse, $from, $to, $group)];
    }

    /** The items of the equipment report, with their lab hours in 'time'. */
    private static function items(array $form): array
    {
        $items   = UsageReport::equipment($form['from'], $form['to'], $form['category']);
        $timeUse = self::timeUse($items, $form);
        $items   = array_map(fn (array $item): array => $item + ['time' => TimeUse::sum($timeUse[$item['equipment_id']])], $items);
        // an item that was already retired before the period has nothing to show
        return array_values(array_filter($items, fn (array $i): bool => $i['status'] !== 'RETIRED' || $i['time']['lab'] > 0 || $i['times_used'] > 0));
    }

    private static function timeUse(array $items, array $form): array
    {
        return ReportService::timeUse($items, UsageReport::statusHistory(), UsageReport::sessions($form['from'], $form['to']), $form['from'], $form['to'], time());
    }

    private static function send(string $name, array $form, array $headings, array $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"lers-$name-{$form['from']}-to-{$form['to']}.csv\"");
        echo ReportService::csv($headings, $rows);
    }
}
