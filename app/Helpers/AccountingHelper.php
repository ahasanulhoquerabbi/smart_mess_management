<?php
/**
 * Accounting & Financial Engine Helper
 * Smart House & Mess Management System
 */

namespace App\Helpers;

use PDO;

class AccountingHelper {

    // Get or Create Monthly Cycle Record
    public static function getOrCreateCycle(int $houseId, string $accountingMonth): array {
        $db = Database::getInstance();
        $parts = explode('-', $accountingMonth);
        $year = (int)$parts[0];
        $month = (int)$parts[1];
        $monthName = FormatHelper::getBnMonth($month) . ' ' . FormatHelper::bnNum($year);

        $stmt = $db->prepare("SELECT * FROM monthly_cycles WHERE house_id = :hid AND year = :yr AND month = :mth");
        $stmt->execute([':hid' => $houseId, ':yr' => $year, ':mth' => $month]);
        $cycle = $stmt->fetch();

        if (!$cycle) {
            $insert = $db->prepare("INSERT INTO monthly_cycles (house_id, year, month, month_name, status, created_at) VALUES (:hid, :yr, :mth, :mname, 'open', NOW())");
            $insert->execute([':hid' => $houseId, ':yr' => $year, ':mth' => $month, ':mname' => $monthName]);

            $stmt->execute([':hid' => $houseId, ':yr' => $year, ':mth' => $month]);
            $cycle = $stmt->fetch();
        }

        return $cycle;
    }

    // Check if Month is Locked
    public static function isMonthLocked(int $houseId, string $accountingMonth): bool {
        $cycle = self::getOrCreateCycle($houseId, $accountingMonth);
        return ($cycle['status'] === 'locked');
    }

    // Check if House Has Unsettled Dues or Refunds
    public static function hasUnsettledBalances(int $houseId): bool {
        $db = Database::getInstance();
        $currentMonth = date('Y-m');

        $stmt = $db->prepare("SELECT COUNT(*) FROM member_monthly_balances WHERE house_id = :hid AND accounting_month = :mth AND ABS(final_balance) > 0.01");
        $stmt->execute([':hid' => $houseId, ':mth' => $currentMonth]);
        return ($stmt->fetchColumn() > 0);
    }

    // Calculate Meal Rate & Update Monthly Cycle Summary
    public static function calculateAndSyncMonthlyCycle(int $houseId, string $accountingMonth): array {
        $db = Database::getInstance();
        $parts = explode('-', $accountingMonth);
        $year = (int)$parts[0];
        $month = (int)$parts[1];

        // 1. Total Meals in month
        $stmtMeals = $db->prepare("SELECT SUM(total_meal) as total_meals FROM meal_entries WHERE house_id = :hid AND DATE_FORMAT(meal_date, '%Y-%m') = :mth");
        $stmtMeals->execute([':hid' => $houseId, ':mth' => $accountingMonth]);
        $totalMeals = (float)($stmtMeals->fetch()['total_meals'] ?? 0);

        // 2. Total Bazar Expenses in month
        $stmtBazar = $db->prepare("SELECT SUM(e.amount) as total_bazar
                                   FROM expenses e
                                   JOIN expense_categories c ON e.category_id = c.id
                                   WHERE e.house_id = :hid AND e.accounting_month = :mth AND e.status = 'active' AND c.type = 'bazar'");
        $stmtBazar->execute([':hid' => $houseId, ':mth' => $accountingMonth]);
        $totalBazar = (float)($stmtBazar->fetch()['total_bazar'] ?? 0);

        // 3. Total General Expenses in month
        $stmtGen = $db->prepare("SELECT SUM(e.amount) as total_gen
                                 FROM expenses e
                                 JOIN expense_categories c ON e.category_id = c.id
                                 WHERE e.house_id = :hid AND e.accounting_month = :mth AND e.status = 'active' AND c.type = 'general'");
        $stmtGen->execute([':hid' => $houseId, ':mth' => $accountingMonth]);
        $totalGeneral = (float)($stmtGen->fetch()['total_gen'] ?? 0);

        // 4. Total Extra Expenses in month
        $stmtExtra = $db->prepare("SELECT SUM(total_amount) as total_extra FROM extra_expenses WHERE house_id = :hid AND accounting_month = :mth AND status = 'active'");
        $stmtExtra->execute([':hid' => $houseId, ':mth' => $accountingMonth]);
        $totalExtra = (float)($stmtExtra->fetch()['total_extra'] ?? 0);

        // 5. Total Deposits in month
        $stmtDep = $db->prepare("SELECT SUM(amount) as total_dep FROM deposits WHERE house_id = :hid AND accounting_month = :mth AND status = 'active'");
        $stmtDep->execute([':hid' => $houseId, ':mth' => $accountingMonth]);
        $totalDeposits = (float)($stmtDep->fetch()['total_dep'] ?? 0);

        // Meal Rate Formula = Total Bazar Expense / Total Meals
        $mealRate = ($totalMeals > 0) ? ($totalBazar / $totalMeals) : 0.0000;

        // Update Monthly Cycle
        $update = $db->prepare("UPDATE monthly_cycles
                                SET total_meals = :tmeals,
                                    total_bazar_expense = :tbazar,
                                    total_general_expense = :tgen,
                                    total_extra_expense = :textra,
                                    total_deposits = :tdep,
                                    calculated_meal_rate = :mrate
                                WHERE house_id = :hid AND year = :yr AND month = :mth");
        $update->execute([
            ':tmeals' => $totalMeals,
            ':tbazar' => $totalBazar,
            ':tgen' => $totalGeneral,
            ':textra' => $totalExtra,
            ':tdep' => $totalDeposits,
            ':mrate' => $mealRate,
            ':hid' => $houseId,
            ':yr' => $year,
            ':mth' => $month
        ]);

        // Sync Member Monthly Balances
        self::recalculateMemberBalances($houseId, $accountingMonth, $mealRate);

        return [
            'total_meals' => $totalMeals,
            'total_bazar' => $totalBazar,
            'total_general' => $totalGeneral,
            'total_extra' => $totalExtra,
            'total_deposits' => $totalDeposits,
            'meal_rate' => $mealRate
        ];
    }

    // Recalculate Member Monthly Balances & Carry Forward
    public static function recalculateMemberBalances(int $houseId, string $accountingMonth, float $mealRate): void {
        $db = Database::getInstance();

        // Previous month string
        $time = strtotime($accountingMonth . '-01');
        $prevMonth = date('Y-m', strtotime('-1 month', $time));

        // Get all members for this house
        $stmtMembers = $db->prepare("SELECT id, opening_balance, joining_date, leaving_date FROM users WHERE house_id = :hid AND role_id = :rid");
        $stmtMembers->execute([':hid' => $houseId, ':rid' => ROLE_MEMBER]);
        $members = $stmtMembers->fetchAll();

        foreach ($members as $mem) {
            $userId = (int)$mem['id'];

            // 1. Previous Month Balance
            $stmtPrev = $db->prepare("SELECT final_balance FROM member_monthly_balances WHERE house_id = :hid AND user_id = :uid AND accounting_month = :pmth");
            $stmtPrev->execute([':hid' => $houseId, ':uid' => $userId, ':pmth' => $prevMonth]);
            $prevRow = $stmtPrev->fetch();

            if ($prevRow) {
                $prevBalance = (float)$prevRow['final_balance'];
            } else {
                $prevBalance = (float)$mem['opening_balance'];
            }

            // 2. Member Meals in month
            $stmtMemMeals = $db->prepare("SELECT SUM(total_meal) as mmeals FROM meal_entries WHERE house_id = :hid AND user_id = :uid AND DATE_FORMAT(meal_date, '%Y-%m') = :mth");
            $stmtMemMeals->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $accountingMonth]);
            $memMeals = (float)($stmtMemMeals->fetch()['mmeals'] ?? 0);

            $mealCost = round($memMeals * $mealRate, 2);

            // 3. Member Extra Expenses
            $stmtMemExtra = $db->prepare("SELECT SUM(eem.assigned_amount) as mem_extra
                                          FROM extra_expense_members eem
                                          JOIN extra_expenses ee ON eem.extra_expense_id = ee.id
                                          WHERE ee.house_id = :hid AND eem.user_id = :uid AND ee.accounting_month = :mth AND ee.status = 'active'");
            $stmtMemExtra->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $accountingMonth]);
            $extraCost = (float)($stmtMemExtra->fetch()['mem_extra'] ?? 0);

            // 4. Total Cost
            $totalCost = $mealCost + $extraCost;

            // 5. Total Member Deposit & Settlements in month
            $stmtMemDep = $db->prepare("SELECT SUM(amount) as mem_dep FROM deposits WHERE house_id = :hid AND user_id = :uid AND accounting_month = :mth AND status = 'active'");
            $stmtMemDep->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $accountingMonth]);
            $totalDeposit = (float)($stmtMemDep->fetch()['mem_dep'] ?? 0);

            // Add due_paid settlements
            $stmtDuePaid = $db->prepare("SELECT SUM(amount) as due_paid FROM due_settlements WHERE house_id = :hid AND user_id = :uid AND accounting_month = :mth AND type = 'due_paid'");
            $stmtDuePaid->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $accountingMonth]);
            $duePaid = (float)($stmtDuePaid->fetch()['due_paid'] ?? 0);

            // Subtract refund_paid settlements
            $stmtRefund = $db->prepare("SELECT SUM(amount) as refund_paid FROM due_settlements WHERE house_id = :hid AND user_id = :uid AND accounting_month = :mth AND type = 'refund_paid'");
            $stmtRefund->execute([':hid' => $houseId, ':uid' => $userId, ':mth' => $accountingMonth]);
            $refundPaid = (float)($stmtRefund->fetch()['refund_paid'] ?? 0);

            $totalDeposit = $totalDeposit + $duePaid - $refundPaid;

            // 6. Final Balance = Deposit - Total Cost + Previous Balance
            $finalBalance = $totalDeposit - $totalCost + $prevBalance;

            // Upsert into member_monthly_balances
            $upsert = $db->prepare("INSERT INTO member_monthly_balances
                (house_id, user_id, accounting_month, total_meals, meal_cost, extra_expense_cost, other_cost, total_cost, total_deposit, previous_balance, final_balance, updated_at)
                VALUES (:hid, :uid, :mth, :tmeals, :mcost, :excost, 0.00, :tcost, :tdep, :pbal, :fbal, NOW())
                ON DUPLICATE KEY UPDATE
                total_meals = VALUES(total_meals),
                meal_cost = VALUES(meal_cost),
                extra_expense_cost = VALUES(extra_expense_cost),
                total_cost = VALUES(total_cost),
                total_deposit = VALUES(total_deposit),
                previous_balance = VALUES(previous_balance),
                final_balance = VALUES(final_balance),
                updated_at = NOW()");

            $upsert->execute([
                ':hid' => $houseId,
                ':uid' => $userId,
                ':mth' => $accountingMonth,
                ':tmeals' => $memMeals,
                ':mcost' => $mealCost,
                ':excost' => $extraCost,
                ':tcost' => $totalCost,
                ':tdep' => $totalDeposit,
                ':pbal' => $prevBalance,
                ':fbal' => $finalBalance
            ]);
        }
    }

    // Get Cash Book Summary (Opening Cash + Cash In - Cash Out)
    public static function getCashBookSummary(int $houseId): array {
        $db = Database::getInstance();

        // House Opening Cash Balance
        $stmtHouse = $db->prepare("SELECT opening_cash_balance FROM houses WHERE id = :hid");
        $stmtHouse->execute([':hid' => $houseId]);
        $openingCash = (float)($stmtHouse->fetch()['opening_cash_balance'] ?? 0);

        // Total Cash In
        $stmtIn = $db->prepare("SELECT SUM(amount) as cash_in FROM cash_transactions WHERE house_id = :hid AND type = 'cash_in'");
        $stmtIn->execute([':hid' => $houseId]);
        $cashIn = (float)($stmtIn->fetch()['cash_in'] ?? 0);

        // Total Cash Out
        $stmtOut = $db->prepare("SELECT SUM(amount) as cash_out FROM cash_transactions WHERE house_id = :hid AND type = 'cash_out'");
        $stmtOut->execute([':hid' => $houseId]);
        $cashOut = (float)($stmtOut->fetch()['cash_out'] ?? 0);

        $currentCash = $openingCash + $cashIn - $cashOut;

        return [
            'opening_cash' => $openingCash,
            'total_cash_in' => $cashIn,
            'total_cash_out' => $cashOut,
            'current_cash' => $currentCash
        ];
    }
}
