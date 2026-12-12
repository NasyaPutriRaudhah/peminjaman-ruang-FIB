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
        $perPage = $this->request->getVar('per_page') ?? 1000;

        // Get the sorting parameters from the request
        $sortBy    = $this->request->getVar('sort_by') ?? 'surat_peminjaman_id';
        $sortOrder = $this->request->getVar('sort_order') ?? 'asc';

        // Perform sorting
        $this->model
            ->select("surat_peminjaman_id, nama_surat title, surat_peminjaman.status, surat_peminjaman.ketua_kegiatan,
            ruang.nama_ruang, users.nama AS nama_pemohon,
            DATE_FORMAT(tanggal_mulai_pinjam, '%d/%m/%Y') AS tanggal_kegiatan,
            TIME_FORMAT(jam_mulai_pinjam, '%H:%i') AS jam_mulai,
            TIME_FORMAT(jam_selesai_pinjam, '%H:%i') AS jam_selesai,
            CONCAT(DATE(tanggal_mulai_pinjam),'T',TIME(jam_mulai_pinjam)) start,
            CONCAT(DATE(tanggal_selesai_pinjam),'T',TIME(jam_selesai_pinjam)) end, user_id")
            ->join('surat_peminjaman_jadwal', 'surat_peminjaman.id = surat_peminjaman_jadwal.surat_peminjaman_id')
            ->join('ruang', 'ruang.id = surat_peminjaman_jadwal.ruang_id', 'left')
            ->join('users', 'users.id = surat_peminjaman.user_id', 'left')
            ->where('surat_peminjaman.status >=', 1)
            ->orderBy($sortBy, $sortOrder);

        // Get paginated results
        $jadwalData = $this->model->paginate($perPage, 'default', $page);

        // Create pagination links
        $pager = $this->model->pager;

        $data = [];
        foreach ($jadwalData as $i => $jadwal) {
            $isApproved = ((int) $jadwal->status === 2);
            $statusLabel = $isApproved ? 'Terverifikasi' : 'Menunggu Verifikasi';
            $pemilik = !empty($jadwal->ketua_kegiatan) ? $jadwal->ketua_kegiatan : ($jadwal->nama_pemohon ?? '-');
            $waktu = trim(($jadwal->tanggal_kegiatan ?? '') . ' ' . ($jadwal->jam_mulai ?? '') . ' - ' . ($jadwal->jam_selesai ?? ''));
            $data[] = [
                'id'              => $jadwal->surat_peminjaman_id,
                'title'           => $jadwal->title,
                'start'           => $jadwal->start,
                'end'             => $jadwal->end,
                'backgroundColor' => $isApproved ? '#28a745' : '#ffc107',
                'borderColor'     => $isApproved ? '#1e7e34' : '#d39e00',
                'textColor'       => $isApproved ? '#ffffff' : '#212529',
                'extendedProps'   => [
                    'status'           => (int) $jadwal->status,
                    'status_label'     => $statusLabel,
                    'nama_kegiatan'    => $jadwal->title,
                    'waktu_kegiatan'   => $waktu,
                    'pemilik_kegiatan' => $pemilik,
                    'ruang'            => $jadwal->nama_ruang ?? '',
                ],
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