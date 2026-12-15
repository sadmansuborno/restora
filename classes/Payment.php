<?php
/*
 * classes/Payment.php
 * Records how an order is paid: cash at the restaurant or bKash (FR-9).
 *
 * Design pattern: STRATEGY
 * Each way of paying is its own class with the same functions
 * (PaymentStrategy). PaymentProcessor holds one of them and just calls it,
 * so it does not need any "if cash ... else if bKash ..." code inside.
 * To add a new method later (e.g. Nagad), we write one new class.
 *
 *   $payment = new PaymentProcessor(new BkashPayment());
 *   $error   = $payment->check($_POST);          // "" means OK
 *   $payment->save($orderId, $total, $_POST);
 *
 * bKash runs in test (sandbox) mode: no real money moves. The customer
 * types a bKash number and a transaction ID, and we record them (see 1.4
 * "Out of scope" in the proposal).
 */

require_once __DIR__ . "/../config/Database.php";

// Every payment method must have these functions
interface PaymentStrategy
{
    // Name shown on the website, e.g. "Cash at restaurant"
    public function getLabel();

    // Checks the form. Returns "" if OK, or an error message.
    public function check($form);

    // Saves the payment row for an order
    public function save($orderId, $amount, $form);
}


// Strategy 1: pay with cash at the restaurant
class CashPayment implements PaymentStrategy
{
    public function getLabel()
    {
        return "Cash at restaurant";
    }

    public function check($form)
    {
        // Nothing to type in for cash
        return "";
    }

    public function save($orderId, $amount, $form)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Unpaid for now. CashPaymentObserver marks it paid when the order is completed.
        $stmt = $db->prepare("INSERT INTO payments (order_id, method, amount, status)
                              VALUES (?, 'cash', ?, 'unpaid')");
        $stmt->bind_param("id", $orderId, $amount);
        return $stmt->execute();
    }
}


// Strategy 2: pay with bKash (test mode)
class BkashPayment implements PaymentStrategy
{
    public function getLabel()
    {
        return "bKash";
    }

    public function check($form)
    {
        $number = trim($form['bkash_number'] ?? "");
        $trxId  = strtoupper(trim($form['bkash_trx'] ?? ""));

        // bKash numbers are Bangladeshi mobile numbers, e.g. 01712345678
        if (!preg_match("/^01[3-9][0-9]{8}$/", $number)) {
            return "Please enter your bKash number, e.g. 01712345678.";
        }
        // bKash transaction IDs are 8 to 10 letters and numbers, e.g. 9BK4XT27QA
        if (!preg_match("/^[A-Z0-9]{8,10}$/", $trxId)) {
            return "Please enter the bKash transaction ID (8 to 10 letters and numbers).";
        }
        return "";
    }

    public function save($orderId, $amount, $form)
    {
        $trxId = strtoupper(trim($form['bkash_trx'] ?? ""));

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Paid straight away (test mode: we trust the transaction ID)
        $stmt = $db->prepare("INSERT INTO payments (order_id, method, amount, status, transaction_id, paid_at)
                              VALUES (?, 'bkash', ?, 'paid', ?, NOW())");
        $stmt->bind_param("ids", $orderId, $amount, $trxId);
        return $stmt->execute();
    }
}


// The "context": uses whichever strategy it was given
class PaymentProcessor
{
    private $strategy;

    public function __construct(PaymentStrategy $strategy)
    {
        $this->strategy = $strategy;
    }

    // Swap to another payment method
    public function setStrategy(PaymentStrategy $strategy)
    {
        $this->strategy = $strategy;
    }

    public function getLabel()
    {
        return $this->strategy->getLabel();
    }

    public function check($form)
    {
        return $this->strategy->check($form);
    }

    public function save($orderId, $amount, $form)
    {
        return $this->strategy->save($orderId, $amount, $form);
    }
}
