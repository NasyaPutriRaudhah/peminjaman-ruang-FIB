<?php

namespace App\Controllers;

use App\Models\SuratTugasModel;
use App\Models\DetailNomorSuratModel;
use App\Models\NomorSuratModel;
use App\Models\DepartemenModel;
use App\Models\ValidasiModel;
use Dompdf\Dompdf;
use chillerlan\QRCode\{QRCode, QROptions};
use App\Models\TodoModel;
use App\Models\UserModel;
use App\Models\PegawaiModel;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use ZipArchive;

class Surattugas extends SuratController
{
    private $pjs;
    private $st;

    // Dieksekusi di semua function
    function __construct()
    {
        $this->st = new SuratTugasModel();
        $pjs      = [];
    }

    //Ketika tampilan awal menu surat tugas
    public function index($count = false)
    {
        // Dismiss Notifikasi
        $db = \Config\Database::connect();
        $userId = session('id');
        $db->query("UPDATE notifications SET status = 1 WHERE notification_type = 'surat_tugas' AND user_id = ?", [$userId]);

        $data          = $this->request->getGet();
        $q             = $data['q'] ?? '';
        $status        = $data['status'] ?? '';
        $departemen_id = $data['departemen_id'] ?? '';
        $sort_column   = $data['sort_column'] ?? 'created_at';
        $sort_order    = $data['sort_order'] ?? 'desc';

        $jenis_user      = session('jenis_user');
        $id              = session('id');
        $pegawai_id      = session('pegawai_id');
        $gol_verifikator = session('gol_verifikator');

        $this->st->select('surat_tugas.*, users.nama, dp.kepala_pegawai_id, dp.sekretaris_pegawai_id, p.departemen departemen_pengusul, date(NOW()) <= tanggal_kegiatan_mulai OR file_pertanggungjawaban IS NOT NULL as dalam_periode')
            ->join('users', 'surat_tugas.user_id = users.id')
            ->join('pegawais', 'surat_tugas.penandatangan_pegawai_id = pegawais.user_id', 'left')
            ->join('pegawais AS p', 'surat_tugas.user_id = p.user_id', 'left')
            ->join('departemen', 'surat_tugas.departemen_pegawai_id = departemen.kepala_pegawai_id', 'left')
            ->join('departemen AS dp', 'p.departemen_id = dp.id', 'left');

        if ($data['submit'] ?? '' == 'download') {
            $this->st->join('validasi', 'surat_tugas.id = validasi.id');
        }

        // Bangunlah kondisi dinamis untuk query.
        $conditions = [];

        if ($id !== null) {
            $conditions[] = "surat_tugas.user_id = " . $db->escape($id);
            $conditions[] = "JSON_CONTAINS(shares, CONCAT('[', " . $db->escape($id) . ", ']')) AND status = 5";
            $conditions[] = $db->escape($id) . " IN('11', '287') AND kategori = 'Bidang Akademik dan Kemahasiswaan' AND verifikasi_verifikator >= 1";
            $conditions[] = $db->escape($id) . " IN('10', '73') AND kategori != 'Bidang Akademik dan Kemahasiswaan' AND verifikasi_verifikator >= 1";
            $conditions[] = $db->escape($id) . " IN('9', '113') AND verifikasi_verifikator >= 2";
        }
        // Menampilkan seluruh surat tugas ke user tertentu
        if ($jenis_user !== null) {
            $conditions[] = $db->escape($jenis_user) . " IN('admin')";
            if ($gol_verifikator !== null) {
                $conditions[] = $db->escape($jenis_user) . " IN('verifikator') AND " . $db->escape($gol_verifikator) . " = departemen.id";
            }
            
            if ($pegawai_id !== null) {
                $conditions[] = $db->escape($jenis_user) . " IN('dekan', 'wadek') AND status >= 2 AND penandatangan_pegawai_id = " . $db->escape($pegawai_id);
                $conditions[] = $db->escape($jenis_user) . " IN('departemen') AND status = 3 AND departemen_pegawai_id = " . $db->escape($pegawai_id);
            }
        }

        if ($pegawai_id !== null) {
            $conditions[] = $db->escape($pegawai_id) . " = dp.kepala_pegawai_id OR " . $db->escape($pegawai_id) . " = dp.sekretaris_pegawai_id";
        }

        if (!empty($conditions)) {
            $this->st->where("(" . implode(' OR ', $conditions) . ")");
        }

        if (!empty($q)) {
            $this->st->where("CONCAT(nama_surat, nama, tabel) LIKE '%" . $db->escapeLikeString($q) . "%'");
        }

        if (!empty($status)) {
            $this->st->where("status LIKE '%" . $db->escapeLikeString($status) . "%'");
        }

        if (in_array($jenis_user, ['admin']) && !empty($departemen_id)) {
            $this->st->where("p.departemen_id", $departemen_id);
        }

        if ($jenis_user === 'dekan' || $jenis_user === 'wadek') {
            $this->st->orderBy('status', 'asc');
        }

        $this->st->orderBy($sort_column, $sort_order);

        if ($data['submit'] ?? '' == 'download') {
            $ids = [];
            foreach ($this->st
                ->where('tanggal_pengajuan >=', $data['dateStart'])
                ->where('tanggal_pengajuan <=', $data['dateEnd'])
                ->findAll() as $i => $row) {
                $ids[] = $row->id;
            }
            return json_encode($ids);
        }

        if ($count) {
            echo $this->st->countAllResults();
            exit;
        }

        $rows = $this->st->paginate(20);

        $data = [
            'rows' => $rows,
            'pager' => $this->st->pager,
            'jenis_user' => $jenis_user,
            'user_id' => $id,
            'pegawai_id' => $pegawai_id,
            'gol_verifikator' => $gol_verifikator,
            'q' => $q,
            'status' => $status,
            'departemen_id' => $departemen_id,
            'sort_column' => $sort_column,
            'sort_order' => $sort_order,
            'preview_id' => $data['preview_id'] ?? null,
        ];
        return view('surat-tugas/index', $data);
    }
    
    
    

    public function downloadfile($id, $dir)
    {
        $row = (new ValidasiModel())
            ->join('surat_tugas', 'validasi.id = surat_tugas.id')
            ->where('validasi.id', $id)
            ->first();
        $this->topdf($row->id, buatTempDir($dir));
        return true;
    }

/*    public function downloadzip($dir)
    {
        // COMPRESS SURAT-SURAT KE ZIP
        $dir         = "upload/temp/$dir";
        $zip         = new ZipArchive();
        $zipFileName = "$dir/" . date('Y-M-d_h-i-s') . ".zip";
        $zip->open($zipFileName, ZipArchive::CREATE);
        $filesToZip = array_filter(scandir($dir), function ($file) use ($dir) {
            return is_file("$dir/$file");
        });
        foreach ($filesToZip as $file) {
            $zip->addFile("$dir/$file", basename($file));
        }
        $zip->close();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . date('Y-M-d_h-i-s') . '.zip"');
        readfile($zipFileName);
        hapusFolder($dir);
        exit;
    }
*/
    //Proses input data surat baru
    public function create()
    {
        $row                    = new SuratTugasModel();
        $row->tanggal_pengajuan = date('Y-m-d');
        $row->tembusan          = [];
        $row->tanggal_kegiatan  = [];
        $data                   = [
            'action' => 'store',
            'row' => $row,
            'details' => [],
            'nama_penandatangan' => null,
            'pjs' => $this->pjs,
            'departemens' => (new DepartemenModel)->join('pegawais', 'pegawais.id = departemen.kepala_pegawai_id')->where('departemen.id', '5')->get()->getResult(),
        ];
        return view('surat-tugas/form', $data);
    }

    //Proses menyimpan hasil inputan data baru ke database
    public function store()
    {
        // $id = substr(md5(date('YmdHis')), 0, 6);
        $id         = (new \Hidehalo\Nanoid\Client())->formattedId(getenv('NANOID_ALPHABET'), 16);
        $data       = $this->request->getPost();
        $data['id'] = $id;
        //if (isset($data['no_surat'])) $data['no_surat'] = $this->create_no_surat(base64_encode($data['no_surat']));

        if (!empty($data['tembusan'])) {
            $shares = [];
            foreach ($data['tembusan'] as $val) {
                $p = (new PegawaiModel())->where('nama_publikasi', $val)->first();
                if (!empty($p))
                    $shares[] = (int) $p->user_id;
            }
            $data['tembusan'] = json_encode($data['tembusan']);
            $data['shares']   = json_encode($shares, JSON_NUMERIC_CHECK);
        }

        //$data['tembusan'] = json_encode($data['tembusan'] ?? []);
        $data['tanggal_kegiatan'] = $data['tanggal_kegiatan'] ?? [];
        sort($data['tanggal_kegiatan']);
        if (count($data['tanggal_kegiatan']) > 0)
            $data['tanggal_kegiatan_mulai'] = $data['tanggal_kegiatan'][0];
        if (count($data['tanggal_kegiatan']) > 0)
            $data['tanggal_kegiatan_selesai'] = $data['tanggal_kegiatan'][count($data['tanggal_kegiatan']) - 1];
        $data['tanggal_kegiatan'] = json_encode($data['tanggal_kegiatan'] ?? []);
        $data['user_id']          = session()->get('id');
        if (in_array(session('nama_departemen'), ['Fakultas', 'Tata Usaha', 'Akademik', 'Keuangan', 'Kepegawaian'])) {
            $data['verifikasi_departemen'] = 1;
        }
        if (in_array(session('id'), ['4', '5', '6', '7', '8', '91', '95', '158', '196', '241', '304', '340', '352', '385'])) {
            $data['verifikasi_departemen'] = 1;
        } else {
            $db = \Config\Database::connect();
            $d  = (new DepartemenModel())->like('nama_departemen', session('nama_departemen'))->first();
            foreach ([$d->kepala_pegawai_id, $d->sekretaris_pegawai_id] as $ids) {
                if (!empty($ids)) {
                    $p = (new PegawaiModel())->where('id', $ids)->first();
                    $db->query("INSERT INTO notifications
                        select null, users.id, 'surat_tugas', 'surat', '0', now(), now() from users 
                        join pegawais on pegawais.user_id = users.id 
                        where pegawais.departemen = '" . session('nama_departemen') . "'");
                    $data_todo = [
                        'tugas' => '',
                        'deadline' => '',
                        'status_tugas' => '',
                        'pemberi_tugas_user_id' => session('id'),
                        'user_id' => $p->user_id,
                        'link' => 'https://fmipaugm.id/surattugas?preview_id=' . $id . '#'
                    ];
                    (new TodoModel())->insert($data_todo);

                    if ($data['status'] == 1) {
                        $pesan       = $data['nama_surat'];
                        $notifTokens = (new \App\Models\NotificationTokenModel())->where('user_id', $p->user_id)->findAll();
                        foreach ($notifTokens as $notifToken) {
                            try {
                                $factory   = (new Factory)->withServiceAccount('/var/www/surat/fmipa-8a1b4-firebase-adminsdk-g8rl3-a81c70c820.json');
                                $messaging = $factory->createMessaging();
                                $message   = CloudMessage::withTarget('token', $notifToken->fcmtoken)
                                    ->withNotification(Notification::create('Ada surat tugas baru!', $pesan))
                                    ->withData(['user_id' => $p->user_id]);
                                $messaging->send($message);
                            } catch (\Throwable $t) {
                                (new \App\Models\NotificationTokenModel())->where('fcmtoken', $notifToken->fcmtoken)->delete();
                                continue;
                            }
                        }
                    }
                }
            }
        }
        $this->st->insert($data);
        $this->upload_dasar_penerbitan($id);

        $db = \Config\Database::connect();
        $db->query("INSERT INTO notifications
            select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
            where jenis_user IN('verifikator')
        ");

        $this->topdf($id, true);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        if ($data['status'] == 'preview')
            session()->setFlashdata('preview', $id);
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses edit data surat baru
    public function edit($id)
    {
        $row                   = (new SuratTugasModel)->where('id', $id)->first();
        $row->tembusan         = json_decode($row->tembusan);
        $row->tanggal_kegiatan = json_decode($row->tanggal_kegiatan ?? '');
        $db                    = \Config\Database::connect();
        // $nama_penandatangan = $db->query("SELECT nama_publikasi nama FROM pegawais WHERE id=$row->penandatangan_pegawai_id")->getResult()[0]->nama;
        $data = [
            'action' => 'update',
            'row' => $row,
            // 'nama_penandatangan' => $nama_penandatangan,
            // 'tembusans' => json_decode($row->tembusan),
            'pjs' => $this->pjs,
            'departemens' => (new DepartemenModel)->join('pegawais', 'pegawais.id = departemen.kepala_pegawai_id')->where('departemen.id', '5')->get()->getResult(),
        ];
        return view('surat-tugas/form', $data);
    }

    public function send_notif($user_id, $msg)
    {
        $data['pemberi_tugas_user_id'] = session('id');
        if (empty($data['user_ids']))
            $data['user_ids'][] = $user_id;
        foreach ($data['user_ids'] as $val) {
            $data['user_id'] = $val;
            $data['tugas']   = $msg;
            (new TodoModel())->insert($data);
        }

        $notifTokens = (new \App\Models\NotificationTokenModel())->where('user_id', $data['user_id'])->findAll();
        foreach ($notifTokens as $notifToken) {
            try {
                $factory   = (new Factory)->withServiceAccount('/var/www/surat/fmipa-8a1b4-firebase-adminsdk-g8rl3-a81c70c820.json');
                $messaging = $factory->createMessaging();
                $message   = CloudMessage::withTarget('token', $notifToken->fcmtoken)
                    ->withNotification(Notification::create('Anda memiliki tugas baru!', $msg))
                    ->withData(['user_id' => $data['user_id']]);
                $messaging->send($message);
            } catch (\Throwable $t) {
                (new \App\Models\NotificationTokenModel())->where('fcmtoken', $notifToken->fcmtoken)->delete();
                continue;
            }
        }
    }

    public function update($id)
    {
        $data = $this->request->getPost();
        //if (array_key_exists('tembusan', $data)) {
        if (!empty($data['tembusan'])) {
            $tembusan = [];
            foreach ($data['tembusan'] as $val) {
                if (!empty($val))
                    $tembusan[] = $val;
            }
            $data['tembusan'] = json_encode($tembusan);
        } else {
            //$data['tembusan'] = '[]';
        }
        //}
        if (!empty($data['tanggal_kegiatan'])) {
            $data['tanggal_kegiatan'] = $data['tanggal_kegiatan'] ?? [];
            sort($data['tanggal_kegiatan']);
            if (count($data['tanggal_kegiatan']) > 0)
                $data['tanggal_kegiatan_mulai'] = $data['tanggal_kegiatan'][0];
            if (count($data['tanggal_kegiatan']) > 0)
                $data['tanggal_kegiatan_selesai'] = $data['tanggal_kegiatan'][count($data['tanggal_kegiatan']) - 1];
            $data['tanggal_kegiatan'] = json_encode($data['tanggal_kegiatan']);
        }
        if (isset($data['status'])) {
            if ($data['status'] != 'preview' && $data['status'] != -1) {
                // if (session('jenis_user') == 'verifikator' && $data['status'] == 2) {
                if (in_array(session('id'), ['364', '365', '393', '398', '427']) && $data['status'] == 2) {
                    $data['verifikasi_verifikator'] = 1;
                }
                /*if (session('jenis_user') == 'departemen' && $data['status'] == 2) {
                    $data['verifikasi_departemen'] = 1;
                }*/
                if (in_array(session('id'),['10', '11', '73', '287']) && $data['status'] == 2 /*&& $data['verifikasi_verifikator'] == 1 */ ){
                    $data['verifikasi_verifikator'] = 2;
                }
                if (in_array(session('id'),['9', '113']) && $data['status'] == 2 /*&& $data['verifikasi_verifikator'] == 2*/){
                    $data['verifikasi_verifikator'] = 3;
                }
                if (!(in_array(session('jenis_user'), ['wadek', 'dekan']) && $data['status'] == 3)) {
                    $data['status'] = 1;
                }
            }
        }
        $this->st->update($id, $data);
        $st = $this->st->find($id);
        //UPDATE Value Verifikasi
        if ($st->verifikasi_verifikator == 1 && (!in_array($st->status, [-1, 3]))) {
            $data['status'] = 2;
            $this->st->update($id, ['status' => $data['status']]);
        }
        if ($st->verifikasi_verifikator == 2 && (!in_array($st->status, [-1, 3]))) {
            $data['status'] = 2;
            $this->st->update($id, ['status' => $data['status']]);
        }
        if ($st->verifikasi_verifikator == 3 && (!in_array($st->status, [-1, 3]))) {
            $data['status'] = 2;
            $this->st->update($id, ['status' => $data['status']]);
        }
        if ($st->status == 3  && $st->verifikasi_verifikator == 3){
            $data['verifikasi_verifikator'] = 4;
            $this->st->update($id, ['verifikasi_verifikator' => $data['verifikasi_verifikator']]);
        }
        $this->create_no_surat($id);

        $row = $this->st
            ->join('users', 'surat_tugas.user_id = users.id')
            ->where('surat_tugas.id', $id)->first();
        $db  = \Config\Database::connect();
        if (isset($data['status'])) {
            switch ($data['status']) {
                case -1:
                    $this->st->update($id, ['status' => $row->status + $data['status']]);
                    // $this->delete($id);
                    break;
                case 1:
                    // $db->query("INSERT INTO notifications
                    //     select null, users.id, 'surat_tugas', 'surat', '0', now(), now() from users 
                    //     join pegawais on pegawais.user_id = users.id 
                    //     where pegawais.id = " . ($row->penandatangan_pegawai_id ?? "''"));
                    $pegawai = (new \App\Models\PegawaiModel())->find($row->penandatangan_pegawai_id ?? '');
                    break;
                case 2:
                    $db->query("INSERT INTO notifications
                        select null, users.id, 'surat_tugas', 'surat', '0', now(), now() from users 
                        join pegawais on pegawais.user_id = users.id 
                        where pegawais.id = " . ($row->penandatangan_pegawai_id ?? "''"));
                    $pegawai = (new \App\Models\PegawaiModel())->find($row->penandatangan_pegawai_id ?? '');
                    if ($pegawai) {
                        $msg = 'Anda harus menandatangani surat tugas ' . $st->nama_surat;
                        $this->send_notif($pegawai->user_id, $msg);
                        $email = \Config\Services::email();
                        $email->setFrom('noreply-fib@ugm.ac.id', 'FIBUGM');
                        $user = (new \App\Models\UserModel())->find($pegawai->user_id ?? '');
                        $email->setTo($user->username);
                        $email->setSubject('Verifikasi Surat Baru');
                        $email->setMessage('Surat <a href="' . base_url("surattugas") . "?preview_id=$id" . '">' . $row->nama_surat . '</a> menunggu verifikasi anda.');
                        if (!$email->send())
                            echo $email->printDebugger(['headers']);
                    }
                    break;
                case 3:
                    $arr = explode('/', $row->no_surat);
                    $arr_klasifikasi = explode('.', $arr[4]);
                    $kode_perihal = $arr_klasifikasi[0];
                    array_shift($arr_klasifikasi);
                    $kode_klasifikasi = implode('.', $arr_klasifikasi);
                    $id_detail = date('ymdHis'); //substr(md5(date('YmdHis')), 0, 6);
                    (new DetailNomorSuratModel())->insert([
                        'id' => $id_detail,
                        'no_surat' => $row->no_surat,
                        'perihal' => $row->nama_surat,
                        'penandatangan' => $arr[2],
                        'pengolah' => $arr[3],
                        'kode_perihal' => $kode_perihal,
                        'klasifikasi_surat' => $kode_klasifikasi,
                        'tanggal_surat' => $row->tanggal_pengajuan,
                        'tujuan_surat' => "Surat Tugas",
                        'sifat_surat' => "1",
                        'user_id' => $row->user_id
                    ]);
                    $db->query("INSERT INTO notifications
                        select null, users.id, 'surat_tugas', 'surat', '0', now(), now() from users 
                        where users.id = " . ($row->user_id ?? "''"));
                    $email = \Config\Services::email();
                    $email->setFrom('noreply-fib@ugm.ac.id', 'FIBUGM');
                    $email->setTo($row->username);
                    $email->setSubject('Verifikasi Surat Baru');
                    $email->setMessage('Surat <a href="' . base_url("surattugas") . "?preview_id=$id" . '">' . $row->nama_surat . '</a> sudah terverifikasi.');
                    if (!$email->send())
                        echo $email->printDebugger(['headers']);
                    break;
                default:
                    break;
            }
        }
        $this->topdf($id, true);
        $this->upload_dasar_penerbitan($id);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        if (isset($data['status'])) {
            if ($data['status'] == 'preview')
                session()->setFlashdata('preview', $id);
        }
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses update komentar
    public function updatekomentar($id)
    {
        $model = new SuratTugasModel();
        $data  = [
            'komentar' => $this->request->getVar('komentar'),
        ];
        $model->update($id, $data);
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses delete data surat
    public function delete($id)
    {
        if (!session('logged_in'))
            return redirect()->to(base_url('auth'));
        (new SuratTugasModel)->where('id', $id)->delete();
        if (file_exists(FCPATH . "upload/surat_tugas/$id.pdf"))
            unlink(FCPATH . "upload/surat_tugas/$id.pdf");
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses buat nomor surat
    public function create_no_surat($id)
    {
        $row = $this->st->where('id', $id)->first();
        if ($row->status == 3) {
            $arr              = explode('/', $row->no_surat);
            $kode_klasifikasi = $arr[count($arr) - 2];
            $r                = (new NomorSuratModel())->where('kode_klasifikasi', $kode_klasifikasi)->first();
            $increment        = $r->nomor;
            $no_surat         = $increment . $row->no_surat;
            $this->st->update($id, ['no_surat' => $no_surat]);
            // (new NomorSuratModel())->update($r->id, ['nomor' => ++$increment]);
            $db = \Config\Database::connect();
            $db->query("UPDATE no_surat SET nomor = " . (++$increment));
        }
    }

    //Proses set status
    public function status($id, $status)
    {
        $model = new SuratTugasModel();
        $model->update($id, ['status' => $status]);
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses set status
    public function verification($id, $jenis_user)
    {
        $row              = (new SuratTugasModel)->where('id', $id)->first();
        $is_kadep         = (bool) (new \App\Models\PegawaiModel())->where('id', $row->departemen_pegawai_id)->where('user_id', session('id'))->countAllResults();
        $is_penandatangan = (bool) (new \App\Models\PegawaiModel())->where('id', $row->penandatangan_pegawai_id)->where('user_id', session('id'))->countAllResults();

        $model = new SuratTugasModel();
        if ($jenis_user == 'verifikator') {
            $model->update($id, ['verifikasi_verifikator' => 1, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where id IN('10', '11', '73','287')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        }if ($id == '10') {
            $model->update($id, ['verifikasi_verifikator' => 2, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where id IN('9', '113')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        }if ($id == '11') {
            $model->update($id, ['verifikasi_verifikator' => 2, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where id IN('9', '113')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        }if ($id == '73') {
            $model->update($id, ['verifikasi_verifikator' => 2, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where id IN('9', '113')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        }if ($id == '287') {
            $model->update($id, ['verifikasi_verifikator' => 2, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where id IN('9', '113')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        }if ($id == '9') {
            $model->update($id, ['verifikasi_verifikator' => 3, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where jenis_user IN('dekan', 'wadek', 'wadek1', 'wadek2', 'wadek3', 'wadek4')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        }if ($id == '113') {
            $model->update($id, ['verifikasi_verifikator' => 3, 'status' => 2]);
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                select null, id, 'surat_tugas', 'surat', '0', now(), now() from users 
                where jenis_user IN('dekan', 'wadek', 'wadek1', 'wadek2', 'wadek3', 'wadek4')
            ");
            session()->setFlashdata('success', 'Berkas berhasil disetujui');
        } elseif ($is_penandatangan) {
            $model->update($id, ['status' => 3]); 
            return $this->response->redirect(site_url("pdf/generate/$id/0/1"));
        }
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses cetak data surat
    public function print()
    {
        $db                  = \Config\Database::connect();
        $data['surat_tugas'] = $db->query("SELECT
        nama, nomor, pangkat
        FROM users
        JOIN surat_tugas ON user_id=users.id")->getResult();
        return view('pdf/generate', $data);
    }

    //Proses kirim email
    public function send_email($to)
    {
        $email = \Config\Services::email();

        $email->setFrom('noreply-fib@ugm.ac.id', 'Your Name');
        $email->setTo($to);
        $email->setCC('another@another-example.com');
        $email->setBCC('them@their-example.com');

        $email->setSubject('Email Test');
        $email->setMessage('Testing the email class.');

        $email->send();
        // var_dump($email);
    }

    //Proses upload data surat
    public function upload($id)
    {
        return view('surat-tugas/upload', ['id' => $id]);
    }

    public function uploads($id)
    {
        if (!empty($this->request->getFile('berkas')->getFilename())) {
            if (file_exists("upload/pertanggungjawaban_surat_tugas/$id.pdf"))
                unlink("upload/pertanggungjawaban_surat_tugas/$id.pdf");
            $file = $this->request->getFile('berkas');
            $file->move('upload/pertanggungjawaban_surat_tugas', $id . '.pdf');
        }
        session()->setFlashdata('success', 'Berkas berhasil diupload');
        return $this->response->redirect(site_url('surattugas'));
    }

    // public function uploads($id)
    // {
    //     $db = \Config\Database::connect();
    //     $result = $db->query("SELECT file_pertanggungjawaban, date(NOW()) BETWEEN tanggal_kegiatan_mulai AND tanggal_kegiatan_selesai as dalam_periode FROM surat_tugas WHERE id = '$id'")->getResult();

    //     $old_name = $result[0]->file_pertanggungjawaban;
    //     if (file_exists("upload/pertanggungjawaban_surat_tugas/$old_name.pdf")) unlink("upload/pertanggungjawaban_surat_tugas/$old_name.pdf");

    //     $file = $this->request->getFile('berkas');
    //     $name = hash_file('ripemd160', $file);
    //     $file->move('upload/pertanggungjawaban_surat_tugas',  $name . '.pdf');

    //     (new SuratTugasModel())->update($id, ['file_pertanggungjawaban' => $name . '.pdf']);
    //     session()->setFlashdata('success', 'Berkas berhasil diupload');
    //     return $this->response->redirect(site_url('surattugas'));
    // }

    //Proses bagikan surat tugas
    public function share($id)
    {
        $db    = \Config\Database::connect();
        $users = $db->query("SELECT id, nama as name FROM users ORDER BY nama")->getResult();
        for ($i = 0; $i < count($users); $i++)
            $users[$i]->id = (int) $users[$i]->id;
        $row  = (new SuratTugasModel)->where('id', $id)->first();
        $data = [
            'row' => $row,
            'users' => json_encode($users),
        ];
        return view('surat-tugas/share', $data);
    }

    //Proses simpan bagikan surat
    public function saveshare($id)
    {
        $shares = $this->request->getVar('shares');
        for ($i = 0; $i < count($shares); $i++)
            $shares[$i] = (int) $shares[$i];
        foreach ($shares as $share) {
            $db = \Config\Database::connect();
            $db->query("INSERT INTO notifications
                        select null, users.id, 'surat_tugas', 'surat', '0', now(), now() from users 
                        where users.id = " . ($share ?? "''"));
        }
        $model = new SuratTugasModel();
        $model->update($id, ['shares' => json_encode($shares)]);
        session()->setFlashdata('success', 'Alhamdulillah.. Surat berhasil dibagikan!');
        return $this->response->redirect(site_url('surattugas'));
    }

    //Proses upload dasar penerbitan
    public function upload_dasar_penerbitan($id)
    {
        if (!empty($this->request->getFile('berkas')) && !empty($this->request->getFile('berkas')->getFileName())) {
            if (file_exists("upload/dasar_penerbitan_surat_tugas/$id.pdf"))
                unlink("upload/dasar_penerbitan_surat_tugas/$id.pdf");
            $file = $this->request->getFile('berkas');
            $file->move('upload/dasar_penerbitan_surat_tugas', $id . '.pdf');
        }
    }

    public function topdf($id, $save = false)
    {
        $filename = date('y-m-d_H.i.s') . '-surat_tugas';

        // instantiate and use the dompdf class
        $dompdf  = new Dompdf();
        $d       = "Untuk cek validasi surat, silakah buka alamat berikut:\nhttps://fib.ugm.ac.id/validasi-surat/\n\nKode surat: " . $id;
        $qr      = (new QRCode)->render($d);
        $qr_note = "<br><i><b>Dokumen ini telah ditandatangani secara elektronik. Verifikasi keabsahan dokumen dapat dilakukan dengan scan QR code berikut.</b></i>";

        // load HTML content
        $db = \Config\Database::connect();

        $data['row'] = $db->query("SELECT
        no_surat, nama, nomor, pegawais.pangkat, tanggal_pengajuan,tanggal_kegiatan_mulai, tanggal_kegiatan_selesai, tanggal_kegiatan,
        nama_surat, lokasi_kegiatan, status,
        pegawais.nip nip, tabel, tembusan, paragraf_baru
        FROM users
        JOIN pegawais ON users.id = pegawais.user_id
        JOIN surat_tugas ON surat_tugas.user_id=pegawais.user_id
        WHERE surat_tugas.id = '$id'")->getResult()[0];

        $data['penandatangan'] = $db->query("SELECT 
        pegawais.id id, nama_publikasi nama, pegawais.nip nip, prodi, departemen, pegawais.pangkat pangkat, golongan, jabatan, penandatangan.nama_penandatangan label
        FROM surat_tugas 
        JOIN pegawais ON surat_tugas.penandatangan_pegawai_id = pegawais.id
        JOIN penandatangan ON pegawais.id = penandatangan.pegawai_id
        WHERE surat_tugas.id = '$id'")->getResult();

        if (count($data['penandatangan']) > 0) {
            $data['penandatangan'] = $data['penandatangan'][0];
        } else {
            $data['penandatangan'] = [];
        }

        $data['row']->tanggal_kegiatan = json_decode($data['row']->tanggal_kegiatan) ?? [];

        $data['qr']       = $data['row']->status == 3 ? $qr : '';
        $data['qr_note']  = $data['row']->status == 3 ? $qr_note : '';
        $data['anggotas'] = [];

        $dompdf->getOptions()->setChroot(FCPATH);


        // return view('surat-tugas/print', $data);
        // exit;

        $dompdf->loadHtml(view('surat-tugas/print', $data));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Sekali tervalidasi tidak akan bisa dirubah lagi
        // if ($data['row']->status == 3 && !(new \App\Models\ValidasiModel())->find($id)) {
        //     dd([$id, $dompdf->output()]);
        //     (new \App\Models\ValidasiModel())->insert(['id' => $id, 'pdf' => $dompdf->output()]);
        // }

        // Jika sudah pernah divalidasi, maka akan menghapus data lama dan mengganti dengan data baru
        if ($data['row']->status == 3) {
            (new \App\Models\ValidasiModel())->delete($id);
            (new \App\Models\ValidasiModel())->insert(['id' => $id, 'pdf' => $dompdf->output()]);
        }

        // $output = $dompdf->output();
        // file_put_contents("upload/surat_tugas/" . $id . ".pdf", $output);          
        // return $this->response->redirect(site_url('surattugas'));

        if (is_string($save) && strlen($save) > 0) {
            $output        = $dompdf->output();
            $date          = new \DateTime($data['row']->tanggal_pengajuan);
            $formattedDate = $date->format('Y-m-d');
            $fileName      = strlen($data['row']->nama_surat) > 45 ? substr($data['row']->nama_surat, 0, 45) . '...' : $data['row']->nama_surat;
            $fileName      = $formattedDate . ' ' . toFileCompatible($fileName);
            file_put_contents("$save/$fileName.pdf", $output);
        }

        if ($save) {
            // file_put_contents("upload/surat_tugas/$id.pdf", $dompdf->output());
            // file_put_contents("validasi/$id.pdf", $dompdf->output());
        } else {
            $dompdf->stream("$filename.pdf", ['Attachment' => 0]);
            exit;
        }
    }
}