<?php
namespace App\Controllers;

use App\Models\BrandModel;
use App\Models\ProductModel;

class Brands extends BaseApiController
{
    public function index()
    {
        $m = new BrandModel();
        return $this->respond($m->findAll());
    }

    public function show($id = null)
    {
        $m = new BrandModel();
        $row = $m->find((int)$id);
        if (!$row) return $this->failNotFound('Brand not found');
        return $this->respond($row);
    }

    public function products($id)
    {
        $p = new ProductModel();
        $items = $p->where('brand_id', (int)$id)->findAll();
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
        $m = new BrandModel();
        $m->insert($data);
        return $this->respondCreated(['id' => $m->getInsertID()]);
    }

    public function update($id = null)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $data = $this->getRequestData();
        $m = new BrandModel();
        if (!$m->find((int)$id)) return $this->failNotFound('Brand not found');
        $m->update((int)$id, $data);
        return $this->respond(['message' => 'Updated']);
    }

    public function delete($id = null)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $m = new BrandModel();
        if (!$m->find((int)$id)) return $this->failNotFound('Brand not found');
        $m->delete((int)$id);
        return $this->respondDeleted(['message' => 'Deleted']);
    }
}
