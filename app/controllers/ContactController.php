// FILE: /app/controllers/ContactController.php
<?php

class ContactController extends Controller {
    private $contactModel;

    public function __construct() {
        parent::__construct();
        $this->requireRole(['tenant_admin', 'marketer']);
        $this->contactModel = new Contact();
    }

    public function index() {
        $contacts = $this->contactModel->getByTenant($this->tenantId);

        $this->view('contacts/index', [
            'title' => 'Contacts',
            'contacts' => $contacts,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function create() {
        $this->view('contacts/create', [
            'title' => 'Add Contact',
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function store() {
        $this->validateCSRF();

        $quotaChecker = new QuotaChecker($this->tenantId);
        $check = $quotaChecker->canAddContacts(1);

        if (!$check['allowed']) {
            $_SESSION['error'] = $check['message'];
            $this->redirect('/contacts/create');
        }

        $data = [
            'email' => $this->sanitize($this->input('email')),
            'first_name' => $this->sanitize($this->input('first_name')),
            'last_name' => $this->sanitize($this->input('last_name')),
            'phone' => $this->sanitize($this->input('phone')),
            'status' => 'active'
        ];

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Invalid email address';
            $this->redirect('/contacts/create');
        }

        $result = $this->contactModel->createContact($this->tenantId, $data);

        if ($result['success']) {
            $quotaChecker->incrementContactCount(1);
            ActivityLogger::log('created', 'Contact created', 'contact', $result['contact_id']);

            $_SESSION['success'] = 'Contact created successfully';
            $this->redirect('/contacts');
        } else {
            $_SESSION['error'] = $result['message'];
            $this->redirect('/contacts/create');
        }
    }

    public function edit($id) {
        $contact = $this->contactModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$contact) {
            $_SESSION['error'] = 'Contact not found';
            $this->redirect('/contacts');
        }

        $this->view('contacts/edit', [
            'title' => 'Edit Contact',
            'contact' => $contact,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function update($id) {
        $this->validateCSRF();

        $contact = $this->contactModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$contact) {
            $_SESSION['error'] = 'Contact not found';
            $this->redirect('/contacts');
        }

        $data = [
            'first_name' => $this->sanitize($this->input('first_name')),
            'last_name' => $this->sanitize($this->input('last_name')),
            'phone' => $this->sanitize($this->input('phone')),
        ];

        $this->contactModel->update($id, $data);

        ActivityLogger::log('updated', 'Contact updated', 'contact', $id);

        $_SESSION['success'] = 'Contact updated successfully';
        $this->redirect('/contacts');
    }

    public function delete($id) {
        $contact = $this->contactModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$contact) {
            $_SESSION['error'] = 'Contact not found';
            $this->redirect('/contacts');
        }

        $this->contactModel->delete($id);

        ActivityLogger::log('deleted', 'Contact deleted', 'contact', $id);

        $_SESSION['success'] = 'Contact deleted successfully';
        $this->redirect('/contacts');
    }

    public function import() {
        $listModel = new ContactList();
        $lists = $listModel->getByTenant($this->tenantId);

        $this->view('contacts/import', [
            'title' => 'Import Contacts',
            'lists' => $lists,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function processImport() {
        $this->validateCSRF();

        $file = Request::file('csv_file');
        $listId = $this->input('list_id');

        if (!$file) {
            $_SESSION['error'] = 'Please select a CSV file';
            $this->redirect('/contacts/import');
        }

        $uploader = new FileUpload($file, '/storage/uploads/imports');

        if (!$uploader->validate()) {
            $_SESSION['error'] = implode(', ', $uploader->getErrors());
            $this->redirect('/contacts/import');
        }

        $filename = $uploader->upload();

        if (!$filename) {
            $_SESSION['error'] = 'File upload failed';
            $this->redirect('/contacts/import');
        }

        $filePath = __DIR__ . '/../../storage/uploads/imports/' . $filename;

        $quotaChecker = new QuotaChecker($this->tenantId);

        $results = $this->contactModel->importFromCSV($this->tenantId, $filePath, $listId);

        if ($results['added'] > 0) {
            $quotaChecker->incrementContactCount($results['added']);
        }

        ActivityLogger::log('imported', "Imported {$results['added']} contacts", 'contact', null);

        $_SESSION['success'] = "Import complete: {$results['added']} added, {$results['duplicate']} duplicates, {$results['invalid']} invalid";
        $this->redirect('/contacts');
    }

    public function export() {
        $contacts = $this->contactModel->getByTenant($this->tenantId);

        $filename = 'contacts_export_' . date('Y-m-d_His') . '.csv';
        $filepath = __DIR__ . '/../../storage/uploads/' . $filename;

        $handle = fopen($filepath, 'w');
        fputcsv($handle, ['Email', 'First Name', 'Last Name', 'Phone', 'Status', 'Subscribed At']);

        foreach ($contacts as $contact) {
            fputcsv($handle, [
                $contact['email'],
                $contact['first_name'],
                $contact['last_name'],
                $contact['phone'],
                $contact['status'],
                $contact['subscribed_at']
            ]);
        }

        fclose($handle);

        ActivityLogger::log('exported', 'Contacts exported', 'contact', null);

        Response::download($filepath, $filename);
    }
}
