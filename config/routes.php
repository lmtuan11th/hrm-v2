<?php

/**
 * Routes configuration.
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * It's loaded within the context of `Application::routes()` method which
 * receives a `RouteBuilder` instance `$routes` as method argument.
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

/*
 * This file is loaded in the context of the `Application` class.
  * So you can use  `$this` to reference the application class instance
  * if required.
 */

return function (RouteBuilder $routes): void {
    /*
     * The default class to use for all routes
     *
     * The following route classes are supplied with CakePHP and are appropriate
     * to set as the default:
     *
     * - Route
     * - InflectedRoute
     * - DashedRoute
     *
     * If no call is made to `Router::defaultRouteClass()`, the class used is
     * `Route` (`Cake\Routing\Route\Route`)
     *
     * Note that `Route` does not do any inflections on URLs which will result in
     * inconsistently cased URLs when used with `{plugin}`, `{controller}` and
     * `{action}` markers.
     */
    $routes->setRouteClass(DashedRoute::class);

    $routes->prefix('Portal', function (RouteBuilder $builder): void {
        $builder->connect('/', ['controller' => 'Home', 'action' => 'index'], ['_name' => 'portal_home'])
            ->setMethods(['GET']);
        $builder->connect('/summary', ['controller' => 'Home', 'action' => 'summary'], ['_name' => 'portal_summary'])
            ->setMethods(['GET']);
        $builder->connect('/profile', ['controller' => 'MyProfile', 'action' => 'index'], ['_name' => 'portal_profile'])
            ->setMethods(['GET']);
        $builder->connect('/profile/summary', ['controller' => 'MyProfile', 'action' => 'summary'])
            ->setMethods(['GET']);
        $builder->connect('/contracts', ['controller' => 'MyContracts', 'action' => 'index'], ['_name' => 'portal_contracts'])
            ->setMethods(['GET']);
        $builder->connect('/contracts/list', ['controller' => 'MyContracts', 'action' => 'getList'])
            ->setMethods(['GET']);
        $builder->connect('/contracts/details/{id}', ['controller' => 'MyContracts', 'action' => 'details'], [
            '_name' => 'portal_contract_details',
            'pass' => ['id'],
            'id' => '[0-9]+',
        ])->setMethods(['GET']);
        $builder->connect('/contracts/details/{id}/data', ['controller' => 'MyContracts', 'action' => 'view'], [
            'pass' => ['id'],
            'id' => '[0-9]+',
        ])->setMethods(['GET']);
        $builder->connect('/work-schedules', ['controller' => 'MyAttendance', 'action' => 'schedules'], [
            '_name' => 'portal_work_schedule',
        ])->setMethods(['GET']);
        $builder->connect('/attendance-logs', ['controller' => 'MyAttendance', 'action' => 'logs'], [
            '_name' => 'portal_attendance_logs',
        ])->setMethods(['GET']);
        $builder->connect('/attendance', ['controller' => 'MyAttendance', 'action' => 'index'], [
            '_name' => 'portal_attendance',
        ])->setMethods(['GET']);
        $builder->connect('/duties', ['controller' => 'MyDuties', 'action' => 'index'], [
            '_name' => 'portal_duties',
        ])->setMethods(['GET']);
        $builder->connect('/overtimes', ['controller' => 'MyAttendance', 'action' => 'overtimes'], [
            '_name' => 'portal_overtime',
        ])->setMethods(['GET']);
    });

    $routes->scope('/', function (RouteBuilder $builder): void {
        /*
         * Here, we are connecting '/' (base path) to a controller called 'Pages',
         * its action called 'display', and we pass a param to select the view file
         * to use (in this case, templates/Pages/home.php)...
         */
        // $builder->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);
        $builder->connect('/', ['controller' => 'Dashboard', 'action' => 'index'], ['_name' => 'dashboard']);
        $builder->connect('/users/login', ['controller' => 'Users', 'action' => 'login'], ['_name' => 'login']);
        $builder->connect('/users/logout', ['controller' => 'Users', 'action' => 'logout'], ['_name' => 'logout']);

        /*
         * ...and connect the rest of 'Pages' controller's URLs.
         */
        $builder->connect('/pages/*', 'Pages::display');
        $builder->connect('/workdays', ['controller' => 'Workdays', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/efficiencies', ['controller' => 'Efficiencies', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/product-bonus-rates', ['controller' => 'ProductBonusRates', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/product-personals', ['controller' => 'ProductPersonals', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/product-analyses', ['controller' => 'ProductAnalyses', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-bonuses', ['controller' => 'PayrollBonuses', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/product-groups', ['controller' => 'ProductGroups', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-policies', ['controller' => 'PayrollPolicies', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-employee-profiles', ['controller' => 'PayrollEmployeeProfiles', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-dependents', ['controller' => 'PayrollDependents', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-period-confirmations', ['controller' => 'PayrollPeriodConfirmations', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payrolls', ['controller' => 'Payrolls', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/payroll-contexts', ['controller' => 'PayrollContexts', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-formulas', ['controller' => 'PayrollFormulas', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-groups', ['controller' => 'PayrollGroups', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/sal-grades', ['controller' => 'SalGrades', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/basic-salaries', ['controller' => 'BasicSalaries', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/insurance-salaries', ['controller' => 'InsuranceSalaries', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/employee-usual-allowances', ['controller' => 'EmployeeUsualAllowances', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/employee-unusual-allowances', ['controller' => 'EmployeeUnusualAllowances', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/payroll-tables', ['controller' => 'PayrollTables', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/sal-grade-types', ['controller' => 'SalGradeTypes', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/salary-ranks', ['controller' => 'SalaryRanks', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/salary-rank-details', ['controller' => 'SalaryRankDetails', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/usual-allowances', ['controller' => 'UsualAllowances', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/unusual-allowances', ['controller' => 'UnusualAllowances', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/product-group-types', ['controller' => 'ProductGroupTypes', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/products', ['controller' => 'Products', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/procedures', ['controller' => 'Procedures', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/overtime-types', ['controller' => 'OvertimeTypes', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/attendance-logs', ['controller' => 'AttendanceLogs', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/attendance-logs/sync-attendance-log', [
            'controller' => 'AttendanceLogs',
            'action' => 'syncAttendanceLog',
        ])->setMethods(['POST']);
        $builder->connect('/workdays/analyse', ['controller' => 'Workdays', 'action' => 'analyse'])->setMethods(['POST']);
        $hrReports = 'probation|birthdays|seniority|resignations|probation-contract-expiry|contract-expiry|employee-movements|workforce-structure|work-histories';
        $builder->connect('/reports/{report}', ['controller' => 'HrReports', 'action' => 'index'])
            ->setPatterns(['report' => $hrReports])->setPass(['report'])->setMethods(['GET']);
        foreach (['data', 'options', 'employees', 'export', 'detail'] as $endpoint) {
            $builder->connect('/reports/{report}/' . $endpoint, [
                'controller' => 'HrReports', 'action' => $endpoint,
            ])->setPatterns(['report' => $hrReports])->setPass(['report'])->setMethods(['GET']);
        }
        foreach (['summary', 'detail', 'insurance', 'tax', 'performance', 'payslips'] as $report) {
            $builder->connect('/reports/payroll-' . $report, [
                'controller' => 'PayrollReports', 'action' => $report,
            ])->setMethods(['GET']);
        }
        foreach (['data', 'options', 'employees', 'export'] as $endpoint) {
            $builder->connect('/reports/payroll-{report}/' . $endpoint, [
                'controller' => 'PayrollReports', 'action' => $endpoint,
            ])->setPatterns(['report' => 'summary|detail|insurance|tax|performance|payslips'])
                ->setPass(['report'])->setMethods(['GET']);
        }
        foreach (['slip' => 'slip', 'print' => 'printSlip'] as $path => $action) {
            $builder->connect('/reports/payroll-payslips/' . $path . '/{id}', [
                'controller' => 'PayrollReports', 'action' => $action,
            ])->setPatterns(['id' => '\d+'])->setPass(['id'])->setMethods(['GET']);
        }
        foreach (['overtime', 'leaves', 'duties'] as $report) {
            $builder->connect('/reports/attendance-' . $report, [
                'controller' => 'Reports',
                'action' => 'attendance' . ucfirst($report),
            ])->setMethods(['GET']);
        }
        foreach (['options', 'employees', 'data', 'detail', 'export'] as $endpoint) {
            $builder->connect('/reports/attendance-{report}/' . $endpoint, [
                'controller' => 'Reports',
                'action' => 'activity' . ucfirst($endpoint),
            ])->setPatterns(['report' => 'overtime|leaves|duties'])->setPass(['report'])->setMethods(['GET']);
        }
        $builder->connect('/reports/attendance-missing-logs', [
            'controller' => 'Reports',
            'action' => 'attendanceMissingLogs',
        ])->setMethods(['GET']);
        $builder->connect('/reports/attendance-late-early', [
            'controller' => 'Reports',
            'action' => 'attendanceLateEarly',
        ])->setMethods(['GET']);
        $builder->connect('/reports/attendance-in-out', [
            'controller' => 'Reports',
            'action' => 'attendanceInOut',
        ])->setMethods(['GET']);
        $builder->connect('/reports/attendance-timesheet', [
            'controller' => 'Reports',
            'action' => 'attendanceTimesheet',
        ])->setMethods(['GET']);
        $builder->connect('/leave-budgets', ['controller' => 'LeaveBudgets', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/leave-budgets/analyse', ['controller' => 'LeaveBudgets', 'action' => 'analyse'])
            ->setMethods(['POST']);
        $builder->connect('/attendances', ['controller' => 'Attendances', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/attendances/calculate', ['controller' => 'Attendances', 'action' => 'calculate'])
            ->setMethods(['POST']);
        $builder->connect('/pregnancies', ['controller' => 'Pregnancies', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/maternities', ['controller' => 'Maternities', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/business-trips', ['controller' => 'BusinessTrips', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/attendance-symbols', ['controller' => 'AttendanceSymbols', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/holidays', ['controller' => 'Holidays', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/work-histories', ['controller' => 'WorkHistories', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/employees/export-excel', ['controller' => 'Employees', 'action' => 'exportExcel'])
            ->setMethods(['GET']);
        $builder->connect('/employees/add', ['controller' => 'Employees', 'action' => 'saveNew'])
            ->setMethods(['POST']);
        $builder->connect('/employees/edit/{id}', ['controller' => 'Employees', 'action' => 'saveExisting'])
            ->setPass(['id'])
            ->setMethods(['PUT']);
        $builder->connect('/contracts/print/{id}', ['controller' => 'Contracts', 'action' => 'printContract'])
            ->setPass(['id'])->setPatterns(['id' => '[0-9]+'])->setMethods(['GET']);
        $builder->connect('/contract-types/preview/{contractType}', ['controller' => 'ContractTypes', 'action' => 'previewTemplate'])
            ->setPass(['contractType'])->setPatterns(['contractType' => '[A-Za-z0-9_]+'])->setMethods(['GET']);
        $builder->connect('/app-contracts/print/{id}', ['controller' => 'AppendixContracts', 'action' => 'printAppendix'])
            ->setPass(['id'])->setPatterns(['id' => '[0-9]+'])->setMethods(['GET']);
        $builder->connect('/app-contract-types/preview/{appContractType}', [
            'controller' => 'AppContractTypes', 'action' => 'previewTemplate',
        ])->setPass(['appContractType'])->setPatterns(['appContractType' => '[A-Za-z0-9_]+'])->setMethods(['GET']);
        $builder->connect('/contracts/add', ['controller' => 'Contracts', 'action' => 'saveNew'])
            ->setMethods(['POST']);
        $builder->connect('/contracts/edit/{id}', ['controller' => 'Contracts', 'action' => 'saveExisting'])
            ->setPass(['id'])
            ->setMethods(['PUT']);
        $builder->connect('/contracts/{contractId}/appendices', ['controller' => 'AppendixContracts', 'action' => 'getList'], [
            '_name' => 'contract-appendices',
        ])->setPass(['contractId'])->setPatterns(['contractId' => '[0-9]+'])->setMethods(['GET']);
        $builder->connect('/contracts/{contractId}/appendices', ['controller' => 'AppendixContracts', 'action' => 'add'])
            ->setPass(['contractId'])->setPatterns(['contractId' => '[0-9]+'])->setMethods(['POST']);
        foreach (['GET' => 'view', 'PUT' => 'edit', 'DELETE' => 'delete'] as $method => $action) {
            $builder->connect('/contracts/{contractId}/appendices/{id}', ['controller' => 'AppendixContracts', 'action' => $action])
                ->setPass(['contractId', 'id'])->setPatterns(['contractId' => '[0-9]+', 'id' => '[0-9]+'])->setMethods([$method]);
        }

        /*
         * Connect catchall routes for all controllers.
         *
         * The `fallbacks` method is a shortcut for
         *
         * ```
         * $builder->connect('/{controller}', ['action' => 'index']);
         * $builder->connect('/{controller}/{action}/*', []);
         * ```
         *
         * You can remove these routes once you've connected the
         * routes you want in your application.
         */
        $builder->fallbacks();
    });

    /*
     * If you need a different set of middleware or none at all,
     * open new scope and define routes there.
     *
     * ```
     * $routes->scope('/api', function (RouteBuilder $builder): void {
     *     // No $builder->applyMiddleware() here.
     *
     *     // Parse specified extensions from URLs
     *     // $builder->setExtensions(['json', 'xml']);
     *
     *     // Connect API actions here.
     * });
     * ```
     */
};
