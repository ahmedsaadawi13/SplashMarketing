// FILE: /app/controllers/TemplateController.php
<?php

class TemplateController extends Controller {
    private $templateModel;

    public function __construct() {
        parent::__construct();
        $this->requireRole(['tenant_admin', 'marketer']);
        $this->templateModel = new Template();
    }

    public function index() {
        $templates = $this->templateModel->getByTenant($this->tenantId);

        $this->view('templates/index', [
            'title' => 'Templates',
            'templates' => $templates,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function create() {
        $this->view('templates/create', [
            'title' => 'Create Template',
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function store() {
        $this->validateCSRF();

        $data = [
            'name' => $this->sanitize($this->input('name')),
            'type' => $this->sanitize($this->input('type')),
            'subject' => $this->sanitize($this->input('subject')),
            'body_html' => $this->input('body_html'),
            'body_text' => $this->input('body_text'),
        ];

        if ($data['type'] === 'email' && empty($data['subject'])) {
            $_SESSION['error'] = 'Subject is required for email templates';
            $this->redirect('/templates/create');
        }

        $templateId = $this->templateModel->createTemplate($this->tenantId, $this->userId, $data);

        ActivityLogger::log('created', 'Template created: ' . $data['name'], 'template', $templateId);

        $_SESSION['success'] = 'Template created successfully';
        $this->redirect('/templates');
    }

    public function edit($id) {
        $template = $this->templateModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$template) {
            $_SESSION['error'] = 'Template not found';
            $this->redirect('/templates');
        }

        $this->view('templates/edit', [
            'title' => 'Edit Template',
            'template' => $template,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function update($id) {
        $this->validateCSRF();

        $template = $this->templateModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$template) {
            $_SESSION['error'] = 'Template not found';
            $this->redirect('/templates');
        }

        $data = [
            'name' => $this->sanitize($this->input('name')),
            'subject' => $this->sanitize($this->input('subject')),
            'body_html' => $this->input('body_html'),
            'body_text' => $this->input('body_text'),
        ];

        $this->templateModel->update($id, $data);

        ActivityLogger::log('updated', 'Template updated: ' . $data['name'], 'template', $id);

        $_SESSION['success'] = 'Template updated successfully';
        $this->redirect('/templates');
    }

    public function delete($id) {
        $template = $this->templateModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$template) {
            $_SESSION['error'] = 'Template not found';
            $this->redirect('/templates');
        }

        $this->templateModel->delete($id);

        ActivityLogger::log('deleted', 'Template deleted: ' . $template['name'], 'template', $id);

        $_SESSION['success'] = 'Template deleted successfully';
        $this->redirect('/templates');
    }

    public function preview($id) {
        $template = $this->templateModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$template) {
            $_SESSION['error'] = 'Template not found';
            $this->redirect('/templates');
        }

        $sampleContact = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'phone' => '+1234567890'
        ];

        $renderedContent = TemplateRenderer::render($template, $sampleContact);
        $renderedSubject = TemplateRenderer::renderSubject($template['subject'] ?? '', $sampleContact);

        $this->view('templates/preview', [
            'title' => 'Preview Template',
            'template' => $template,
            'rendered_subject' => $renderedSubject,
            'rendered_content' => $renderedContent
        ]);
    }
}
