<?php
namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class Categories extends BaseApiController
{
    public function index()
    {
        $model = new CategoryModel();
        return $this->respond($model->findAll());
    }

    public function show($id = null)
    {
        $model = new CategoryModel();
        $data = $model->find((int)$id);
        if (!$data) return $this->failNotFound('Category not found');
        return $this->respond($data);
    }

    public function products($id)
    {
        $p = new ProductModel();
        $items = $p->where('category_id', (int)$id)->findAll();
        return $this->respond($items);
    }

    public function create()
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $data = $this->getRequestData();
        $rules = ['name' => 'required|min_length[2]'];
        if (!$this->validate($rules)) return $this->failValidationErrors($this->validator->getErrors());
        $data['slug'] = $data['slug'] ?? url_title($data['name'], '-', true);
        $m = new CategoryModel();
        $m->insert($data);
        return $this->respondCreated(['id' => $m->getInsertID()]);
    }

    public function update($id = null)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $data = $this->getRequestData();
        $m = new CategoryModel();
        if (!$m->find((int)$id)) return $this->failNotFound('Category not found');
        $m->update((int)$id, $data);
        return $this->respond(['message' => 'Updated']);
    }

    public function delete($id = null)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $m = new CategoryModel();
        if (!$m->find((int)$id)) return $this->failNotFound('Category not found');
        $m->delete((int)$id);
        return $this->respondDeleted(['message' => 'Deleted']);
    }
}
