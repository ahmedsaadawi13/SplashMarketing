// FILE: /app/models/Payment.php
<?php

class Payment extends Model {
    protected $table = 'payments';

    public function createPayment($invoiceId, $tenantId, $amount, $paymentMethod = 'credit_card') {
        $transactionId = 'TXN-' . strtoupper(uniqid());

        $data = [
            'invoice_id' => $invoiceId,
            'tenant_id' => $tenantId,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'transaction_id' => $transactionId,
            'status' => 'completed',
        ];

        $paymentId = $this->create($data);

        $invoiceModel = new Invoice();
        $invoiceModel->markAsPaid($invoiceId);

        return $paymentId;
    }

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function getByInvoice($invoiceId) {
        return $this->where(['invoice_id' => $invoiceId], 'created_at DESC');
    }
}
