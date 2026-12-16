<?php

namespace App\Controllers;

use App\Models\RuangModel;

class Ruang extends BaseController
{
    public $ruang;

    function __construct()
    {
        helper('fungsi');
        // jadwal() dipakai form peminjaman oleh semua pengguna; selebihnya khusus pengelola.
        $method = service('router')->methodName();
        if ($method !== 'jadwal') {
            blockRoles(['mahasiswa', 'hima']);
        }
        $this->ruang = new RuangModel();
    }

    public function index()
    {
        $q        = (string) $this->request->getGet('q');
        $gedungId = (int) $this->request->getGet('gedung_id');

        $model = $this->ruang->like('nama_ruang', $q, 'both');
        if ($gedungId > 0) {
            $model = $model->where('gedung_id', $gedungId);
        }
        $rows = $model->orderBy('nama_ruang', 'ASC')->paginate(10);

        $gedungs = [];
        foreach ((new \App\Models\GedungModel())->orderBy('nama_gedung', 'ASC')->findAll() as $g) {
            $gedungs[$g->id] = $g->nama_gedung;
        }

        $data = [
            'rows'    => $rows,
            'pager'   => $this->ruang->pager,
            'gedungs' => $gedungs,
        ];
        return view('ruang/index', $data);
    }

    public function create()
    {
        $row  = new RuangModel();
        $data = [
            'action'  => 'store',
            'row'     => $row,
            'departemens' => (new \App\Models\DepartemenModel())->findAll(),
            'gedungs' => (new \App\Models\GedungModel())->findAll(),
            'request' => $this->request->getGet(),
        ];
        return view('ruang/form', $data);
    }

    public function store()
    {
        $data          = $this->request->getPost();
        $uploadedFiles = $this->request->getFiles();
        $images        = [];
        foreach ($uploadedFiles['images'] as $file) {
            if (!empty($file) && !empty($file->getFileName())) {
                $newName = $file->getRandomName();
                if (file_exists("upload/foto_ruang/$newName"))
                    unlink("upload/foto_ruang/$newName");
                $file->move('upload/foto_ruang', $newName);
                $images[] = $newName;
            }
        }
        if (count($images) > 0)
            $data['foto'] = json_encode($images);
        $this->ruang->insert($data);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        return $this->response->redirect(site_url('ruang'));
    }

    public function edit($id)
    {
        $row  = $this->ruang->where('id', $id)->first();
        $data = [
            'action'  => 'update',
            'row'     => $row,
            'departemens' => (new \App\Models\DepartemenModel())->findAll(),
            'gedungs' => (new \App\Models\GedungModel())->findAll(),
            'request' => $this->request->getGet(),
        ];
        return view('ruang/form', $data);
    }

    public function show($id)
    {
        $row = $this->ruang->where('id', $id)->first();
        if (!$row) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Ruang tidak ditemukan');
        }
        $data = [
            'row' => $row,
        ];
        return view('ruang/show', $data);
    }

    public function jadwal($id)
    {
        $row = $this->ruang->where('id', $id)->first();
        if (!$row) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Ruang tidak ditemukan');
        }

        $checkIn  = $this->request->getGet('checkInDate');
        $checkOut = $this->request->getGet('checkOutDate');
        $mulai    = $checkIn ? strtotime((string) $checkIn) : false;
        $selesai  = $checkOut ? strtotime((string) $checkOut) : false;

        // Sama seperti view `entry`: hanya surat yang sudah diajukan (status >= 1).
        $builder = \Config\Database::connect()
            ->table('surat_peminjaman_jadwal spj')
            ->select('spj.tanggal_mulai_pinjam, spj.tanggal_selesai_pinjam, spj.jam_mulai_pinjam, spj.jam_selesai_pinjam, sp.nama_surat, sp.status')
            ->join('surat_peminjaman sp', 'sp.id = spj.surat_peminjaman_id')
            ->where('spj.ruang_id', (int) $id)
            ->where('sp.status >=', 1)
            ->where('spj.tanggal_selesai_pinjam >=', $mulai ? date('Y-m-d', $mulai) : date('Y-m-d'));
        if ($selesai) {
            $builder->where('spj.tanggal_mulai_pinjam <=', date('Y-m-d', $selesai));
        }
        $jadwals = $builder
            ->orderBy('spj.tanggal_mulai_pinjam', 'ASC')
            ->orderBy('spj.jam_mulai_pinjam', 'ASC')
            ->limit(100)
            ->get()
            ->getResult();

        $data = [
            'row'            => $row,
            'jadwals'        => $jadwals,
            'check_in_date'  => $checkIn,
            'check_out_date' => $checkOut,
        ];
        return view('ruang/jadwal', $data);
    }

    public function update($id)
    {
        $data          = $this->request->getPost();
        $uploadedFiles = $this->request->getFiles();
        $images        = [];
        foreach ($uploadedFiles['images'] as $file) {
            if (!empty($file) && !empty($file->getFileName())) {
                $newName = $file->getRandomName();
                if (file_exists("upload/foto_ruang/$newName"))
                    unlink("upload/foto_ruang/$newName");
                $file->move('upload/foto_ruang', $newName);
                $images[] = $newName;
            }
        }
        if (count($images) > 0)
            $data['foto'] = json_encode($images);
        $this->ruang->update($id, $data);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        return $this->response->redirect(site_url('ruang') . "?page=" . $this->request->getGet('page'));
    }

    public function delete($id)
    {
        if (!session('logged_in'))
            return redirect()->to(base_url('auth'));
        $this->ruang->where('id', $id)->delete();
        session()->setFlashdata('success', 'Data berhasil terhapus');
        return $this->response->redirect(site_url('ruang'));
    }
}
