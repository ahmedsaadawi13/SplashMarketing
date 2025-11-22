// FILE: /app/controllers/ListController.php
<?php

class ListController extends Controller {
    private $listModel;

    public function __construct() {
        parent::__construct();
        $this->requireRole(['tenant_admin', 'marketer']);
        $this->listModel = new ContactList();
    }

    public function index() {
        $lists = $this->listModel->getWithCounts($this->tenantId);

        $this->view('lists/index', [
            'title' => 'Mailing Lists',
            'lists' => $lists,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function create() {
        $this->view('lists/create', [
            'title' => 'Create List',
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function store() {
        $this->validateCSRF();

        $quotaChecker = new QuotaChecker($this->tenantId);
        $check = $quotaChecker->canAddList();

        if (!$check['allowed']) {
            $_SESSION['error'] = $check['message'];
            $this->redirect('/lists/create');
        }

        $data = [
            'name' => $this->sanitize($this->input('name')),
            'description' => $this->sanitize($this->input('description')),
        ];

        $listId = $this->listModel->createList($this->tenantId, $data);

        ActivityLogger::log('created', 'List created: ' . $data['name'], 'list', $listId);

        $_SESSION['success'] = 'List created successfully';
        $this->redirect('/lists');
    }

    public function view($id) {
        $list = $this->listModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $_SESSION['error'] = 'List not found';
            $this->redirect('/lists');
        }

        $contacts = $this->listModel->getContactsByList($id, $this->tenantId);
        $contactModel = new Contact();
        $allContacts = $contactModel->getByTenant($this->tenantId);

        $this->view('lists/view', [
            'title' => 'View List',
            'list' => $list,
            'contacts' => $contacts,
            'all_contacts' => $allContacts,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function edit($id) {
        $list = $this->listModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $_SESSION['error'] = 'List not found';
            $this->redirect('/lists');
        }

        $this->view('lists/edit', [
            'title' => 'Edit List',
            'list' => $list,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function update($id) {
        $this->validateCSRF();

        $list = $this->listModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $_SESSION['error'] = 'List not found';
            $this->redirect('/lists');
        }

        $data = [
            'name' => $this->sanitize($this->input('name')),
            'description' => $this->sanitize($this->input('description')),
        ];

        $this->listModel->update($id, $data);

        ActivityLogger::log('updated', 'List updated: ' . $data['name'], 'list', $id);

        $_SESSION['success'] = 'List updated successfully';
        $this->redirect('/lists');
    }

    public function delete($id) {
        $list = $this->listModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $_SESSION['error'] = 'List not found';
            $this->redirect('/lists');
        }

        $this->listModel->delete($id);

        ActivityLogger::log('deleted', 'List deleted: ' . $list['name'], 'list', $id);

        $_SESSION['success'] = 'List deleted successfully';
        $this->redirect('/lists');
    }

    public function addContact($id) {
        $this->validateCSRF();

        $list = $this->listModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $_SESSION['error'] = 'List not found';
            $this->redirect('/lists');
        }

        $contactId = $this->input('contact_id');

        $this->listModel->addContactToList($id, $contactId, $this->tenantId);

        $_SESSION['success'] = 'Contact added to list';
        $this->redirect('/lists/view/' . $id);
    }

    public function removeContact($id, $contactId) {
        $list = $this->listModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$list) {
            $_SESSION['error'] = 'List not found';
            $this->redirect('/lists');
        }

        $this->listModel->removeContactFromList($id, $contactId);

        $_SESSION['success'] = 'Contact removed from list';
        $this->redirect('/lists/view/' . $id);
    }
}
