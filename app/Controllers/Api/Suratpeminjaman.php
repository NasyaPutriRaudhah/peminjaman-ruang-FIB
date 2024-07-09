<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;

class Suratpeminjaman extends ResourceController
{
    protected $modelName = 'App\Models\SuratPeminjamanModel';
    protected $format = 'json';

    public function index()
    {
        $page    = $this->request->getVar('page') ?? 1;
        $perPage = $this->request->getVar('per_page') ?? 10;

        // Get the sorting parameters from the request
        $sortBy    = $this->request->getVar('sort_by') ?? 'surat_peminjaman_id';
        $sortOrder = $this->request->getVar('sort_order') ?? 'asc';

        // Perform sorting
        $this->model
            ->select("surat_peminjaman_id, nama_surat title, 
            CONCAT(DATE(tanggal_mulai_pinjam),'T',TIME(jam_mulai_pinjam)) start,
            CONCAT(DATE(tanggal_selesai_pinjam),'T',TIME(jam_selesai_pinjam)) end, user_id")
            ->join('surat_peminjaman_jadwal', 'surat_peminjaman.id = surat_peminjaman_jadwal.surat_peminjaman_id')
            //->join('ruang', 'ruang.id = surat_peminjaman_jadwal.ruang_id')
            ->orderBy($sortBy, $sortOrder);

        // Get paginated results
        $jadwalData = $this->model->paginate($perPage, 'default', $page);

        // Create pagination links
        $pager = $this->model->pager;

        $data = [];
        foreach ($jadwalData as $i => $jadwal) {
            $data[] = [
                'title' => $jadwal->title,
                'start' => $jadwal->start,
                'end'   => $jadwal->end,
            ];
        }

        // Prepare data to return
        $responseData = [
            'data'  => $data,
            'pager' => $pager->getDetails(),
        ];

        // return $this->respond($responseData);
        return $this->respond($data);
    }

    public function show($id = null)
    {
        //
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