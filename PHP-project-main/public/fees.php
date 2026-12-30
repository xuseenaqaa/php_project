<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/modules.php';
require __DIR__ . '/../app/academic-services.php';

requireLogin($user);
$isAdmin = $user['role'] === 'Admin';
if ($isAdmin) {
    installAcademicServices();
}
if (!academicServicesReady()) {
    workspaceStart('Tuition and payments', $user, 'fees');
    echo '<p class="alert warning">Tuition records are awaiting setup by the registrar.</p>';
    workspaceEnd();
    exit;
}

$student = $isAdmin ? positiveId(value($_GET, 'student')) : academicStudent((int) $user['id']);
$invoiceId = positiveId(value($_GET, 'invoice'));
$selectedInvoice = $invoiceId ? query('SELECT * FROM fee_invoices WHERE id = ? AND student_id = ?', [$invoiceId, $student])->fetch() : null;
$students = $isAdmin ? query("SELECT id, CONCAT(student_no, ' — ', first_name, ' ', last_name) AS caption
    FROM students ORDER BY student_no")->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$fee = $student ? query("SELECT s.student_no, CONCAT_WS(' ', s.first_name, s.last_name) AS student_name,
    d.name AS department, f.id AS faculty_id, f.name AS faculty, f.semester_fee FROM students s
    LEFT JOIN departments d ON d.id = s.department_id
    LEFT JOIN faculty_departments fd ON fd.department_id = s.department_id
    LEFT JOIN faculties f ON f.id = fd.faculty_id WHERE s.id = ?", [$student])->fetch() : null;
$studentFields = [
    'academic_year' => field('Academic year', 'year', 9),
    'semester' => selectField('Semester', academicSemesters()),
];
$paymentFields = [
    'amount' => field('Amount (USD)', 'money', 11),
    'paid_on' => field('Payment date', 'date'),
    'method' => selectField('Payment method', ['Cash', 'Mobile money', 'Bank transfer']),
    'reference' => field('Receipt or transaction reference', 'text', 80),
];
$invoiceForm = ['academic_year' => currentAcademicYear(), 'semester' => 'Semester 1'];
$paymentForm = ['paid_on' => date('Y-m-d')];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin($user);
    requireCsrf();
    $action = value($_POST, 'action');
    try {
        if ($action === 'invoice' && $student) {
            [$invoiceForm, $errors] = formValues($studentFields, $_POST);
            if (!$errors) {
                $result = query('INSERT INTO fee_invoices (student_id, faculty_id, academic_year, semester, amount)
                    SELECT s.id, f.id, ?, ?, f.semester_fee FROM students s
                    JOIN faculty_departments fd ON fd.department_id = s.department_id
                    JOIN faculties f ON f.id = fd.faculty_id
                    WHERE s.id = ? AND f.semester_fee IS NOT NULL', [
                        $invoiceForm['academic_year'], $invoiceForm['semester'], $student,
                    ]);
                if ($result->rowCount() !== 1) {
                    throw new DomainException('Assign this student’s department to a faculty and set its semester fee first.');
                }
                $id = (int) db()->lastInsertId();
                flash('Semester invoice created.');
                redirect(url('fees.php', ['student' => $student, 'invoice' => $id]));
            }
        } elseif ($action === 'payment' && $selectedInvoice) {
            [$paymentForm, $errors] = formValues($paymentFields, $_POST);
            if (!$errors && (moneyCents($paymentForm['amount']) < 1 || $paymentForm['paid_on'] > date('Y-m-d'))) {
                $errors[] = 'Enter a positive amount and a payment date no later than today.';
            }
            if (!$errors) {
                db()->beginTransaction();
                $locked = query('SELECT amount FROM fee_invoices WHERE id = ? AND student_id = ? FOR UPDATE', [$invoiceId, $student])->fetch();
                $paid = query('SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE invoice_id = ?', [$invoiceId])->fetchColumn();
                if (!$locked || moneyCents($paymentForm['amount']) > moneyCents($locked['amount']) - moneyCents($paid)) {
                    throw new DomainException('The payment exceeds the remaining balance.');
                }
                query('INSERT INTO fee_payments (invoice_id, amount, reference, method, paid_on, recorded_by)
                    VALUES (?, ?, ?, ?, ?, ?)', [$invoiceId, $paymentForm['amount'], $paymentForm['reference'],
                        $paymentForm['method'], $paymentForm['paid_on'], $user['id']]);
                db()->commit();
                flash('Payment recorded.');
                redirect(url('fees.php', ['student' => $student, 'invoice' => $invoiceId]));
            }
        } else {
            notFound();
        }
    } catch (DomainException $exception) {
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        $errors[] = (int) ($exception->errorInfo[1] ?? 0) === 1062
            ? ($action === 'invoice' ? 'This student already has an invoice for that semester.' : 'That payment reference has already been recorded.')
            : databaseError($exception);
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

$invoices = $student ? query('SELECT i.*, f.name AS faculty,
    (SELECT COALESCE(SUM(p.amount), 0) FROM fee_payments p WHERE p.invoice_id = i.id) AS paid
    FROM fee_invoices i JOIN faculties f ON f.id = i.faculty_id
    WHERE i.student_id = ? ORDER BY i.academic_year DESC, i.semester DESC', [$student])->fetchAll() : [];
$receipts = $selectedInvoice ? query('SELECT reference, amount, paid_on, method FROM fee_payments
    WHERE invoice_id = ? ORDER BY paid_on DESC, id DESC', [$invoiceId])->fetchAll() : [];
$outstanding = $selectedInvoice ? moneyCents($selectedInvoice['amount'])
    - array_sum(array_map(static fn (array $payment): int => moneyCents($payment['amount']), $receipts)) : 0;
$totalBilled = 0;
$totalPaid = 0;
foreach ($invoices as $invoice) {
    $totalBilled += moneyCents($invoice['amount']);
    $totalPaid += moneyCents($invoice['paid']);
}

workspaceStart('Tuition and payments', $user, 'fees');
?>
<div class="page-heading">
    <div><h1><?= $isAdmin ? 'Student tuition and payments' : 'My tuition and payments' ?></h1>
        <p><?= $isAdmin ? 'Choose a student to view their balance, issue an invoice or record a payment.' : 'Check what you owe and view your payment receipts. Amounts are in USD.' ?></p>
    </div>
    <?php if ($isAdmin): ?><a class="button subtle" href="manage.php?module=faculties">Manage faculty fees</a><?php endif; ?>
</div>
<?php showErrors($errors); ?>
<?php if ($isAdmin): ?>
    <section class="card edit-card dashboard-section">
        <form method="get" class="tuition-student-picker">
            <label for="fee-student">Select a student</label>
            <select id="fee-student" name="student" required>
                <option value="">Choose a student</option>
                <?php foreach ($students as $id => $caption): ?>
                    <option value="<?= e($id) ?>"<?= (int) $id === $student ? ' selected' : '' ?>><?= e($caption) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="button" type="submit">View student account</button>
        </form>
    </section>
<?php endif; ?>
<?php if (!$student && $isAdmin): ?>
    <p class="alert">Select a student above to view their tuition account.</p>
<?php elseif (!$student): ?>
    <p class="alert warning">Ask the registrar to link your portal account to your student record.</p>
<?php elseif (!$fee): ?>
    <p class="alert warning">This student record could not be found.</p>
<?php else: ?>
    <section class="card tuition-overview dashboard-section" aria-labelledby="tuition-account">
        <h2 id="tuition-account"><?= e($fee['student_name']) ?></h2>
        <p class="tuition-account-meta"><?= e($fee['student_no']) ?><?php if ($fee['department']): ?> · <?= e($fee['department']) ?><?php endif; ?></p>
        <dl class="tuition-account-facts">
            <div><dt>Faculty</dt><dd><?= e($fee['faculty'] ?? 'Not assigned') ?></dd></div>
            <div><dt>Current fee per semester</dt><dd><?= $fee['semester_fee'] !== null ? e(usd($fee['semester_fee'])) : 'Fee not set' ?></dd></div>
        </dl>
        <?php if ($invoices): ?>
            <dl class="tuition-totals" aria-label="Totals across issued invoices in USD">
                <div><dt>Total billed</dt><dd><?= e('$' . number_format($totalBilled / 100, 2)) ?></dd></div>
                <div><dt>Payments recorded</dt><dd><?= e('$' . number_format($totalPaid / 100, 2)) ?></dd></div>
                <div class="tuition-balance"><dt>Remaining balance</dt><dd><?= e('$' . number_format(($totalBilled - $totalPaid) / 100, 2)) ?></dd></div>
            </dl>
        <?php endif; ?>
    </section>
    <?php if ($isAdmin): ?>
        <section class="card edit-card dashboard-section">
            <h2>Create a semester invoice</h2>
            <?php if ($fee['semester_fee'] !== null): ?>
                <p>The invoice will charge <?= e(usd($fee['semester_fee'])) ?> for the selected semester.</p>
                <form method="post" action="<?= e(url('fees.php', ['student' => $student])) ?>">
                    <?= csrfField() ?><input type="hidden" name="action" value="invoice">
                    <div class="form-grid"><?php showFields($studentFields, $invoiceForm, $errors); ?></div>
                    <div class="form-actions"><button class="button" type="submit">Create invoice</button></div>
                </form>
            <?php else: ?>
                <div class="tuition-blocker">
                    <?php if (!$fee['department']): ?>
                        <p>Assign a department to this student before issuing an invoice.</p>
                        <a class="button subtle" href="manage.php?module=students">Manage students</a>
                    <?php elseif (!$fee['faculty_id']): ?>
                        <p><?= e($fee['department']) ?> needs a faculty assignment before you can issue an invoice.</p>
                        <a class="button subtle" href="manage.php?module=faculty_departments">Assign department to a faculty</a>
                    <?php else: ?>
                        <p>Set the semester fee for <?= e($fee['faculty']) ?> before issuing an invoice.</p>
                        <a class="button subtle" href="manage.php?module=faculties">Set the faculty fee</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <section class="card list-card dashboard-section">
        <div class="section-heading"><h2>Semester invoices</h2></div>
        <?php if ($invoices): ?>
            <div class="tuition-invoices">
                <?php foreach ($invoices as $invoice):
                    $balance = moneyCents($invoice['amount']) - moneyCents($invoice['paid']);
                    $status = $balance <= 0 ? 'Paid' : (moneyCents($invoice['paid']) > 0 ? 'Partially paid' : 'Unpaid');
                    $invoiceUrl = url('fees.php', ['invoice' => $invoice['id']] + ($isAdmin ? ['student' => $student] : []));
                ?>
                    <article class="tuition-invoice">
                        <div class="tuition-invoice-heading">
                            <div><h3><?= e($invoice['semester'] . ' · ' . $invoice['academic_year']) ?></h3><p><?= e($invoice['faculty']) ?></p></div>
                            <span class="pill<?= $status === 'Paid' ? ' good' : '' ?>"><?= e($status) ?></span>
                        </div>
                        <dl class="tuition-invoice-amounts">
                            <div><dt>Invoice amount</dt><dd><?= e(usd($invoice['amount'])) ?></dd></div>
                            <div><dt>Paid</dt><dd><?= e(usd($invoice['paid'])) ?></dd></div>
                            <div><dt>Balance</dt><dd><?= e('$' . number_format($balance / 100, 2)) ?></dd></div>
                        </dl>
                        <div class="tuition-invoice-actions">
                            <?php if ($isAdmin && $balance > 0): ?><a class="button small" href="<?= e($invoiceUrl) ?>#record-payment">Record payment</a><?php endif; ?>
                            <a href="<?= e($invoiceUrl) ?>#receipts"><?= moneyCents($invoice['paid']) > 0 ? 'View receipts' : 'Payment history' ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?><p class="empty"><?= $isAdmin ? 'No invoices have been issued for this student.' : 'The registrar has not issued any tuition invoices for your account yet.' ?></p><?php endif; ?>
    </section>
    <?php if (!$isAdmin && $invoices && $totalBilled > $totalPaid): ?>
        <p class="alert">Contact the university finance office for payment instructions. Your receipt appears here after the office records the payment.</p>
    <?php endif; ?>
<?php endif; ?>
<?php if ($selectedInvoice): ?>
    <section class="card list-card dashboard-section" id="receipts">
        <div class="section-heading"><h2>Receipts for <?= e($selectedInvoice['academic_year'] . ' · ' . $selectedInvoice['semester']) ?></h2></div>
        <?php if ($receipts): ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Receipt history"><table>
                <thead><tr><th scope="col">Date</th><th scope="col">Method</th><th scope="col">Reference</th><th scope="col">Amount</th></tr></thead>
                <tbody><?php foreach ($receipts as $receipt): ?>
                    <tr><td><?= e($receipt['paid_on']) ?></td><td><?= e($receipt['method']) ?></td><td><?= e($receipt['reference']) ?></td><td><?= e(usd($receipt['amount'])) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php else: ?><p class="empty">No payments have been recorded for this invoice.</p><?php endif; ?>
    </section>
    <?php if ($isAdmin && $outstanding > 0): ?>
        <section class="card edit-card dashboard-section" id="record-payment" tabindex="-1">
            <h2>Record a payment</h2><p>Outstanding balance: <?= e('$' . number_format($outstanding / 100, 2)) ?></p>
            <form method="post" action="<?= e(url('fees.php', ['student' => $student, 'invoice' => $invoiceId])) ?>">
                <?= csrfField() ?><input type="hidden" name="action" value="payment">
                <div class="form-grid"><?php showFields($paymentFields, $paymentForm, $errors); ?></div>
                <div class="form-actions"><button class="button" type="submit">Record payment</button></div>
            </form>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php workspaceEnd(); ?>
