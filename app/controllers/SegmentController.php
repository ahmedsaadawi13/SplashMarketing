// FILE: /app/controllers/SegmentController.php
<?php

class SegmentController extends Controller {
    private $segmentModel;

    public function __construct() {
        parent::__construct();
        $this->requireRole(['tenant_admin', 'marketer']);
        $this->segmentModel = new Segment();
    }

    public function index() {
        $segments = $this->segmentModel->getWithCounts($this->tenantId);

        $this->view('segments/index', [
            'title' => 'Segments',
            'segments' => $segments,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function create() {
        $this->view('segments/create', [
            'title' => 'Create Segment',
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function store() {
        $this->validateCSRF();

        $name = $this->sanitize($this->input('name'));
        $description = $this->sanitize($this->input('description'));
        $filterJson = $this->input('filter_json');

        if (!JSONHelper::isValid($filterJson)) {
            $_SESSION['error'] = 'Invalid filter JSON';
            $this->redirect('/segments/create');
        }

        $data = [
            'name' => $name,
            'description' => $description,
            'filter_json' => $filterJson,
            'is_active' => 1
        ];

        $segmentId = $this->segmentModel->createSegment($this->tenantId, $data);

        ActivityLogger::log('created', 'Segment created: ' . $name, 'segment', $segmentId);

        $_SESSION['success'] = 'Segment created successfully';
        $this->redirect('/segments');
    }

    public function edit($id) {
        $segment = $this->segmentModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$segment) {
            $_SESSION['error'] = 'Segment not found';
            $this->redirect('/segments');
        }

        $this->view('segments/edit', [
            'title' => 'Edit Segment',
            'segment' => $segment,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function update($id) {
        $this->validateCSRF();

        $segment = $this->segmentModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$segment) {
            $_SESSION['error'] = 'Segment not found';
            $this->redirect('/segments');
        }

        $name = $this->sanitize($this->input('name'));
        $description = $this->sanitize($this->input('description'));
        $filterJson = $this->input('filter_json');

        if (!JSONHelper::isValid($filterJson)) {
            $_SESSION['error'] = 'Invalid filter JSON';
            $this->redirect('/segments/edit/' . $id);
        }

        $data = [
            'name' => $name,
            'description' => $description,
            'filter_json' => $filterJson,
        ];

        $this->segmentModel->updateSegment($id, $data);

        ActivityLogger::log('updated', 'Segment updated: ' . $name, 'segment', $id);

        $_SESSION['success'] = 'Segment updated successfully';
        $this->redirect('/segments');
    }

    public function delete($id) {
        $segment = $this->segmentModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$segment) {
            $_SESSION['error'] = 'Segment not found';
            $this->redirect('/segments');
        }

        $this->segmentModel->delete($id);

        ActivityLogger::log('deleted', 'Segment deleted: ' . $segment['name'], 'segment', $id);

        $_SESSION['success'] = 'Segment deleted successfully';
        $this->redirect('/segments');
    }

    public function preview($id) {
        $segment = $this->segmentModel->findBy(['id' => $id, 'tenant_id' => $this->tenantId]);

        if (!$segment) {
            $this->json(['error' => 'Segment not found'], 404);
        }

        $segmentEngine = new SegmentEngine($this->tenantId);
        $contacts = $segmentEngine->getContactsBySegment($id);

        $this->json([
            'success' => true,
            'count' => count($contacts),
            'contacts' => array_slice($contacts, 0, 10)
        ]);
    }
}
