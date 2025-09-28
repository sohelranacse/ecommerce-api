<?php
namespace App\Controllers;

use App\Models\WishlistModel;

class Wishlist extends BaseApiController
{
    public function index()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $w = new WishlistModel();
        return $this->respond($w->where('user_id', $uid)->findAll());
    }

    public function add()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $data = $this->getRequestData();
        $pid = (int)($data['product_id'] ?? 0);
        if ($pid <= 0) return $this->failValidationErrors(['product_id' => 'required']);
        $w = new WishlistModel();
        $exists = $w->where(['user_id' => $uid, 'product_id' => $pid])->first();
        if (!$exists) $w->insert(['user_id' => $uid, 'product_id' => $pid]);
        return $this->respondCreated(['message' => 'Added to wishlist']);
    }

    public function remove($id)
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $w = new WishlistModel();
        $item = $w->find((int)$id);
        if (!$item || $item['user_id'] != $uid) return $this->failNotFound('Not found');
        $w->delete((int)$id);
        return $this->respondDeleted(['message' => 'Removed']);
    }
}
