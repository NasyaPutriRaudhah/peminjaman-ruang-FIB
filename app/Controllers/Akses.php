<?php

namespace App\Controllers;

use App\Models\AksesModel;

class Akses extends BaseController
{
    public $akses;

    function __construct()
    {
        $this->akses = new AksesModel();
    }

    public function index()
    {
        $data = $this->request->getGet();
        $akses    = $data['akses'] ?? '';
        $rows = $this->akses
            ->select("akses.id, akses, akses.user_id, IFNULL(nama_publikasi, user.nama) nama, IFNULL(nama_prodi, '') nama_prodi")
            ->join('user', 'user.id = akses.user_id', 'left')
            ->join('pegawai', 'user.pegawai_id = pegawai.id', 'left')
            ->join('prodi', 'akses.prodi_id = prodi.id', 'left')
            ->where('akses', $akses)
            ->paginate(10);
        $data = [
            'rows'  => $rows,
            'pager' => $this->akses->pager,
        ];
        return view('akses/index', $data);
    }

    public function create()
    {
        $row  = new AksesModel();
        $data = [
            'action' => 'store',
            'row'    => $row,
        ];
        return view('akses/form', $data);
    }

    public function store()
    {
        $data = $this->request->getPost();
        $this->akses->insert($data);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        return $this->response->redirect(site_url('akses'));
    }

    public function edit($id)
    {
        $row  = $this->akses->where('id', $id)->first();
        $data = [
            'action' => 'update',
            'row'    => $row,
        ];
        return view('akses/form', $data);
    }

    public function update($id)
    {
        $data = $this->request->getPost();
        $this->akses->update($id, $data);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        return $this->response->redirect(site_url('akses'));
    }

    public function delete($id)
    {
        if (!session('logged_in'))
            return redirect()->to(base_url('auth'));
        $this->akses->where('id', $id)->delete();
        session()->setFlashdata('success', 'Data berhasil terhapus');
        return $this->response->redirect(site_url('akses'));
    }
}
