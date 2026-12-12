<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;

class Ruang extends ResourceController
{
    protected $modelName = 'App\Models\RuangModel';
    protected $format = 'json';

    public function index()
    {
        $page    = $this->request->getVar('page') ?? 1;
        $perPage = $this->request->getVar('per_page') ?? 200;

        // Get the sorting parameters from the request
        $sortBy    = $this->request->getVar('sort_by') ?? 'nama_ruang';
        $sortOrder = $this->request->getVar('sort_order') ?? 'asc';

        $q        = trim((string) ($this->request->getVar('q') ?? ''));
        $gedungId = $this->request->getVar('gedung_id');

        if ($gedungId !== null && $gedungId !== '') {
            $this->model->where('gedung_id', $gedungId);
        }

        if ($q !== '') {
            $this->model->groupStart()
                ->like('nama_ruang', $q)
                ->orLike('lokasi', $q)
                ->orLike('catatan', $q)
                ->orLike('fasilitas', $q);
            if ($this->model->db->fieldExists('kode_ruang', 'ruang')) {
                $this->model->orLike('kode_ruang', $q)->orLike('kode_internal', $q);
            }
            $this->model->groupEnd();
        }

        // Perform sorting
        $this->model->orderBy($sortBy, $sortOrder);

        // Get paginated results
        $ruangData = $this->model->paginate($perPage, 'default', $page);

        // Create pagination links
        $pager = $this->model->pager;

        // Prepare data to return
        $responseData = [
            'data'  => $ruangData,
            'pager' => $pager->getDetails(),
        ];

        return $this->respond($responseData);
    }

    public function show($id = null)
    {
        $ruangData    = $this->model->where('id', $id)->first();
        $responseData = [
            'data' => $ruangData,
        ];
        return $this->respond($responseData);
    }

    public function new()
    {
        //
    }

    public function create()
    {
        //
    }

    public function edit($id = null)
    {
        //
    }

    public function update($id = null)
    {
        //
    }

    public function delete($id = null)
    {
        //
    }
}