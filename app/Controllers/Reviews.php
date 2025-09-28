<?php
namespace App\Controllers;

use App\Models\ReviewModel;

class Reviews extends BaseApiController
{
    public function create()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $data = $this->getRequestData();
        $rules = [
            'product_id' => 'required|is_natural_no_zero',
            'rating' => 'required|greater_than_equal_to[1]|less_than_equal_to[5]'
        ];
        if (!$this->validate($rules)) return $this->failValidationErrors($this->validator->getErrors());
        $r = new ReviewModel();
        $r->insert([
            'user_id' => $uid,
            'product_id' => (int)$data['product_id'],
            'rating' => (int)$data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);
        return $this->respondCreated(['id' => $r->getInsertID()]);
    }

    public function listByProduct($productId)
    {
        $r = new ReviewModel();
        return $this->respond($r->where('product_id', (int)$productId)->orderBy('id', 'DESC')->findAll());
    }

    public function delete($id = null)
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $r = new ReviewModel();
        $review = $r->find((int)$id);
        if (!$review) return $this->failNotFound('Review not found');
        if ($review['user_id'] != $uid) {
            $admin = $this->requireAdmin();
            if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin; // will be 403
        }
        $r->delete((int)$id);
        return $this->respondDeleted(['message' => 'Deleted']);
    }
}
