// FILE: /app/models/Invoice.php
<?php

class Invoice extends Model {
    protected $table = 'invoices';

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function createInvoice($tenantId, $subscriptionId, $amount, $tax = 0) {
        $invoiceNumber = 'INV-' . strtoupper(uniqid());
        $total = $amount + $tax;

        $dueDate = new DateTime('now', new DateTimeZone('UTC'));
        $dueDate->modify('+7 days');

        $data = [
            'tenant_id' => $tenantId,
            'subscription_id' => $subscriptionId,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'tax' => $tax,
            'total' => $total,
            'status' => 'pending',
            'due_date' => $dueDate->format('Y-m-d H:i:s'),
        ];

        return $this->create($data);
    }

    public function markAsPaid($invoiceId) {
        return $this->update($invoiceId, [
            'status' => 'paid',
            'paid_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function getPendingInvoices($tenantId) {
        return $this->where(['tenant_id' => $tenantId, 'status' => 'pending'], 'due_date ASC');
    }
}
