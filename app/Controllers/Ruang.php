<?php

namespace App\Controllers;

use App\Models\RuangModel;

class Ruang extends BaseController
{
    public $ruang;

    function __construct()
    {
        $this->ruang = new RuangModel();
    }

    public function index()
    {
        $rows = $this->ruang
            ->like('nama_ruang', '%' . $this->request->getGet('q') . '%', 'both')
            ->paginate(10);
        $data = [
            'rows'  => $rows,
            'pager' => $this->ruang->pager,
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
        $row  = $this->ruang->where('id', $id)->first();
        $data = [
            'row' => $row,
        ];
        return view('ruang/show', $data);
    }

    public function jadwal($id)
    {
        $row  = $this->ruang->where('id', $id)->first();
        $data = [
            'row'            => $row,
            'check_in_date'  => $this->request->getGet('checkInDate'),
            'check_out_date' => $this->request->getGet('checkOutDate'),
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
