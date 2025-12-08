<?php

namespace App\Controllers;

use App\Models\SuratTugasModel;
use App\Models\BimbinganTAModel;
use App\Models\SemesterModel;
use App\Models\PejabatModel;
use App\Models\PenandatanganModel;
use App\Models\ProgramStudiModel;
use App\Models\MahasiswaModel;
use App\Models\PegawaiLuarModel;
use App\Models\PegawaiModel;
use App\Models\DetailNomorSuratModel;
use App\Models\NomorSuratModel;
use App\Models\DepartemenModel;
use App\Models\ValidasiModel;
use Dompdf\Dompdf;
use chillerlan\QRCode\{QRCode, QROptions};
use App\Models\TodoModel;
use App\Models\UserModel;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use ZipArchive;
use PhpOffice\PhpWord\TemplateProcessor;
use IntlDateFormatter;

class BimbinganTA extends SuratController
{
    private $pjs;
    private $st;

    // Dieksekusi di semua function
    function __construct()
    {
        $this->st = new BimbinganTAModel();
        $pjs      = [];
    }

    //Ketika tampilan awal menu surat tugas
    public function index($count = false)
    {
        // Dismiss Notifikasi
        $db = \Config\Database::connect();
        $userId = session('id');
        $db->query("UPDATE notifications SET status = 1 WHERE notification_type = 'bimbinganTA' AND user_id = ?", [$userId]);

        $data          = $this->request->getGet();
        $q             = $data['q'] ?? '';
        $status        = $data['status'] ?? '';
        $prodi_id       = $data['prodi_id'] ?? '';
        $angkatan       = $data['angkatan'] ?? '';
        $sort_column   = $data['sort_column'] ?? 'created_at';
        $sort_order    = $data['sort_order'] ?? 'desc';

        $jenis_user      = session('jenis_user');
        $id              = session('id');
        $user_id = session('id');
        $pegawai_id      = session('pegawai_id');
        $gol_verifikator = session('gol_verifikator');

        $this->st->select('pendadaran.*, mahasiswa.nama, mahasiswa.nim,
                        program_studi.prodiNamaSingkat, 
                        dps1.nama_publikasi as dps1, 
                        dps2.nama_publikasi as dps2,
                        dps3.nama_publikasi as dps3,
                        ketua.nama_publikasi as ketua,
                        penguji1.nama_publikasi as penguji1,
                        penguji2.nama_publikasi as penguji2,
                        penandatangan.jabatanSingkatan, pengaju.nama_publikasi as pengaju')
                        ->join('mahasiswa', 'mahasiswa.user_id = pendadaran.mhsNiu')
                        ->join('program_studi', 'program_studi.id = mahasiswa.program_studi_id')
                        ->join('pegawais as dps1', 'dps1.nip = pendadaran.dps', 'left')
                        ->join('pegawais as dps2', 'dps2.nip = pendadaran.dps2', 'left')
                        ->join('pegawais as dps3', 'dps3.nip = pendadaran.dps3', 'left')
                        ->join('pegawais as ketua', 'ketua.nip = pendadaran.ketua', 'left')
                        ->join('pegawais as penguji1', 'penguji1.nip = pendadaran.penguji1', 'left')
                        ->join('pegawais as penguji2', 'penguji2.nip = pendadaran.penguji2', 'left')
                        ->join('pegawais as pengaju', 'pengaju.user_id = pendadaran.createdUser')
                        ->join('pegawais as ttd', 'ttd.nip = pendadaran.pejabatNip', 'left')
                        ->join('penandatangan', 'penandatangan.pegawai_id = ttd.id', 'left')
                        ;

        // Bangunlah kondisi dinamis untuk query.
        $conditions = [];

        $this->st->where("CONCAT(mahasiswa.nama, pendadaran.mhsNiu) LIKE '%$q%'");
        if (!empty($prodi_id)) {
            $this->st->where("mahasiswa.program_studi_id", $prodi_id);
        }

        if (!empty($angkatan)) {
            $this->st->where("mahasiswa.angkatan", $angkatan);
        }


        $this->st->orderBy($sort_column, $sort_order);


        if ($count) {
            echo $this->st->countAllResults();
            exit;
        }

        $rows = $this->st->paginate(100);

        $data = [
            'rows' => $rows,
            'pager' => $this->st->pager,
            'jenis_user' => $jenis_user,
            'user_id' => $id,
            'pegawai_id' => $pegawai_id,
            'gol_verifikator' => $gol_verifikator,
            'q' => $q,
            'status' => $status,
            'prodi_id' => $prodi_id,
            'sort_column' => $sort_column,
            'sort_order' => $sort_order,
            'preview_id' => $data['preview_id'] ?? null,
        ];
        return view('bimbingan-ta/index', $data);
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
        $bimbinganta_model = (new BimbinganTAModel)
            ->join('pendadaran', 'mahasiswa.user_id = pendadaran.niu');
        $mahasiswa_model = (new MahasiswaModel)
            ->select('mahasiswa.user_id, mahasiswa.nama, mahasiswa.nim, program_studi.prodiNamaSingkat')
            ->join('program_studi', 'mahasiswa.program_studi_id = program_studi.id')
            ->where('status_akhir', 'AKTIF', '')
            ->orderBy('nama', 'ASC')
            ->findAll();
        $dosen_model = (new PegawaiModel)
            ->select('id, nip, nama_publikasi')
            ->where('kategori_staff', 'Dosen')
            ->orderBy('nama_publikasi', 'asc')
            ->findAll();
        $dosen_luar_model = (new PegawaiLuarModel)
            ->select('id, nama_publikasi')
            ->where('departemen_id', 4)
            ->orderBy('nama_publikasi', 'asc')
            ->findAll();
        $dosen = array_merge($dosen_model, $dosen_luar_model);

        $semester_model = (new SemesterModel)
            -> select ('semId, semJenis, semTahun')
            -> orderBy('semId', 'desc')
            -> findAll();

        $pejabat_model = (new PejabatModel)
            -> select ('idPejabat,NIP,jabatanSingkatan,namaPejabat')
            -> orderBy('idPejabat', 'asc')
            -> findAll();

        $penandatangan_model = (new PenandatanganModel)
            -> select ('nip,kode, pegawai_id, nama_penandatangan')
            ->join('pegawais', 'penandatangan.pegawai_id = pegawais.id')
            -> orderBy('kode', 'asc')
            -> findAll();


        $bimbinganta_model->tanggal_ujian = date('Y-m-d');

        $bimbinganta_model->tembusan = [];
        $data = [
            'action' => 'store',
            'row' => $bimbinganta_model,
            'mahasiswa' => $mahasiswa_model,
            'semester' => $semester_model,
            'pejabat' => $pejabat_model,
            'penandatangan' => $penandatangan_model,
            'dosen' => $dosen
        ];

            return view('bimbingan-ta/form', $data);
    }

    //Proses menyimpan hasil inputan data baru ke database
    public function store()
    {
        $data = $this->request->getPost();
        $this->st->insert($data);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        return $this->response->redirect(site_url('bimbinganTA'));
    }

    //Proses edit data surat baru
    public function edit($id)
    {
        $row = (new BimbinganTAModel)->where('idPendadaran', $id)->first();
        $db                    = \Config\Database::connect();

        $mahasiswa_model = (new MahasiswaModel)
            ->select('mahasiswa.user_id, mahasiswa.nama, mahasiswa.nim, program_studi.prodiNamaSingkat')
            ->join('program_studi', 'mahasiswa.program_studi_id = program_studi.id')
            ->where('status_akhir', 'AKTIF', '')
            ->orderBy('nama', 'ASC')
            ->findAll();

        $dosen_model = (new PegawaiModel)
            ->select('id, nip, nama_publikasi')
            ->where('kategori_staff', 'Dosen')
            ->orderBy('nama_publikasi', 'asc')
            ->findAll();
        $dosen_luar_model = (new PegawaiLuarModel)
            ->select('id, nama_publikasi')
            ->where('departemen_id', 4)
            ->orderBy('nama_publikasi', 'asc')
            ->findAll();
        $dosen = array_merge($dosen_model, $dosen_luar_model);

        $semester_model = (new SemesterModel)
            -> select ('semId, semJenis, semTahun')
            -> orderBy('semId', 'desc')
            -> findAll();

        $penandatangan_model = (new PenandatanganModel)
            -> select ('nip,kode, pegawai_id, nama_penandatangan')
            ->join('pegawais', 'penandatangan.pegawai_id = pegawais.id')
            -> orderBy('kode', 'asc')
            -> findAll();


        // $nama_penandatangan = $db->query("SELECT nama_publikasi nama FROM pegawais WHERE id=$row->penandatangan_pegawai_id")->getResult()[0]->nama;
        $data = [
            'action' => 'update',
            'row' => $row,
            'pjs' => $this->pjs,
            'mahasiswa' => $mahasiswa_model,
            'dosen' => $dosen,
            'semester' => $semester_model,
            'penandatangan' => $penandatangan_model,
            'pejabat' => (new \App\Models\PejabatModel())->findAll(),
            // 'nama_penandatangan' => $nama_penandatangan,
            // 'tembusans' => json_decode($row->tembusan),
        ];
        return view('bimbingan-ta/form', $data);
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
        $this->st->update($id, $data);
        session()->setFlashdata('success', 'Data berhasil disimpan');
        return $this->response->redirect(site_url('bimbinganTA'));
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
        $this->st->where('idPendadaran', $id)->delete();
        session()->setFlashdata('success', 'Data berhasil terhapus');
        return $this->response->redirect(site_url('bimbinganTA'));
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
        return view('bimbingan-ta/upload', ['id' => $id]);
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
        return view('bimbingan-ta/share', $data);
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

        // instantiate and use the dompdf class
        $dompdf  = new Dompdf();
        $d       = "Untuk cek validasi surat, silakah buka alamat berikut:\nhttps://fib.ugm.ac.id/validasi-surat/\n\nKode surat: " . $id;
        $qr      = (new QRCode)->render($d);
        $qr_note = "<br><i><b>Dokumen ini telah ditandatangani secara elektronik. Verifikasi keabsahan dokumen dapat dilakukan dengan scan QR code berikut.</b></i>";

        // load HTML content
        $db = \Config\Database::connect();

        $data['row'] = $db->query("SELECT pendadaran.*, mahasiswa.nama, mahasiswa.nim, program_studi.nama as prodiNama, program_studi.jenjang, 
        dps1.nama_publikasi as namaDps1, dps1.golongan as golDps1, dps1.jabatan as jabDps1, dps1.pangkat as pangkatDps1,
        dps2.nama_publikasi as namaDps2, dps2.golongan as golDps2, dps2.jabatan as jabDps2, dps2.pangkat as pangkatDps2,
        dps3.nama_publikasi as namaDps3, dps3.golongan as golDps3, dps3.jabatan as jabDps3, dps3.pangkat as pangkatDps3,
        ketua.nama_publikasi as namaKetua, ketua.golongan as golKetua, ketua.jabatan as jabKetua,
        penguji1.nama_publikasi as namapenguji1, penguji1.golongan as golpenguji1, penguji1.jabatan as jabpenguji1,
        penguji2.nama_publikasi as namapenguji2, penguji2.golongan as golpenguji2, penguji2.jabatan as jabpenguji2,
        penandatangan.nama_penandatangan as jabatanLengkap, ttd.nama_publikasi as penandatanganNama
        FROM pendadaran
        JOIN mahasiswa ON mahasiswa.user_id = pendadaran.mhsNiu
        JOIN program_studi ON program_studi.id = mahasiswa.program_studi_id
        LEFT JOIN pegawais as dps1 ON dps1.nip = pendadaran.dps
        LEFT JOIN pegawais as dps2 ON dps2.nip = pendadaran.dps2
        LEFT JOIN pegawais as dps3 ON dps3.nip = pendadaran.dps3
        LEFT JOIN pegawais as ketua ON ketua.nip = pendadaran.ketua
        LEFT JOIN pegawais as penguji1 ON penguji1.nip = pendadaran.penguji1
        LEFT JOIN pegawais as penguji2 ON penguji2.nip = pendadaran.penguji2
        JOIN pegawais as ttd ON ttd.nip = pendadaran.pejabatNip
        JOIN penandatangan ON penandatangan.pegawai_id = ttd.id
        WHERE pendadaran.idPendadaran = '$id'")->getResult()[0];


        $filename = 'BimbinganTA-'.$data['row']->nama;


        $dompdf->getOptions()->setChroot(FCPATH);


        // return view('bimbingan-ta/print', $data);
        // exit;

        $dompdf->loadHtml(view('bimbingan-ta/print', $data));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Sekali tervalidasi tidak akan bisa dirubah lagi
        // if ($data['row']->status == 3 && !(new \App\Models\ValidasiModel())->find($id)) {
        //     dd([$id, $dompdf->output()]);
        //     (new \App\Models\ValidasiModel())->insert(['id' => $id, 'pdf' => $dompdf->output()]);
        // }

        // Jika sudah pernah divalidasi, maka akan menghapus data lama dan mengganti dengan data baru

        // $output = $dompdf->output();
        // file_put_contents("upload/surat_tugas/" . $id . ".pdf", $output);          
        // return $this->response->redirect(site_url('surattugas'));

        if (is_string($save) && strlen($save) > 0) {
            $output        = $dompdf->output();
            $date          = new \DateTime($data['row']->tglSurat);
            $formattedDate = $date->format('Y-m-d');
            $fileName      = strlen($data['row']->judul) > 45 ? substr($data['row']->judul, 0, 45) . '...' : $data['row']->judul;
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



    public function topdfUndangan($id, $save = false)
    {

        // instantiate and use the dompdf class
        $dompdf  = new Dompdf();
        $d       = "Untuk cek validasi surat, silakah buka alamat berikut:\nhttps://fib.ugm.ac.id/validasi-surat/\n\nKode surat: " . $id;
        $qr      = (new QRCode)->render($d);
        $qr_note = "<br><i><b>Dokumen ini telah ditandatangani secara elektronik. Verifikasi keabsahan dokumen dapat dilakukan dengan scan QR code berikut.</b></i>";

        // load HTML content
        $db = \Config\Database::connect();

        $data['row'] = $db->query("SELECT pendadaran.*, mahasiswa.nama, mahasiswa.nim, program_studi.nama as prodiNama, program_studi.jenjang, program_studi.prodiKetua,program_studi.prodiKode, 
        dps1.nama_publikasi as namaDps1, dps1.golongan as golDps1, dps1.jabatan as jabDps1, dps1.pangkat as pangkatDps1,
        dps2.nama_publikasi as namaDps2, dps2.golongan as golDps2, dps2.jabatan as jabDps2, dps2.pangkat as pangkatDps2,
        dps3.nama_publikasi as namaDps3, dps3.golongan as golDps3, dps3.jabatan as jabDps3, dps3.pangkat as pangkatDps3,
        ketua.nama_publikasi as namaKetua, ketua.golongan as golKetua, ketua.jabatan as jabKetua,
        penguji1.nama_publikasi as namapenguji1, penguji1.golongan as golpenguji1, penguji1.jabatan as jabpenguji1,
        penguji2.nama_publikasi as namapenguji2, penguji2.golongan as golpenguji2, penguji2.jabatan as jabpenguji2,
        kaprodi.nama_publikasi as namaKaprodi, 
        penandatangan.nama_penandatangan as jabatanLengkap, ttd.nama_publikasi as penandatanganNama
        FROM pendadaran
        JOIN mahasiswa ON mahasiswa.user_id = pendadaran.mhsNiu
        JOIN program_studi ON program_studi.id = mahasiswa.program_studi_id
        LEFT JOIN pegawais as dps1 ON dps1.nip = pendadaran.dps
        LEFT JOIN pegawais as dps2 ON dps2.nip = pendadaran.dps2
        LEFT JOIN pegawais as dps3 ON dps3.nip = pendadaran.dps3
        LEFT JOIN pegawais as ketua ON ketua.nip = pendadaran.ketua
        LEFT JOIN pegawais as penguji1 ON penguji1.nip = pendadaran.penguji1
        LEFT JOIN pegawais as penguji2 ON penguji2.nip = pendadaran.penguji2
        LEFT JOIN pegawais as kaprodi ON kaprodi.nip = program_studi.prodiKetua
        JOIN pegawais as ttd ON ttd.nip = pendadaran.pejabatNip
        JOIN penandatangan ON penandatangan.pegawai_id = ttd.id
        WHERE pendadaran.idPendadaran = '$id'")->getResult()[0];


        $filename = 'UndanganPendadaran-'.$data['row']->nama;


        $dompdf->getOptions()->setChroot(FCPATH);


        // return view('bimbingan-ta/print', $data);
        // exit;

        $dompdf->loadHtml(view('bimbingan-ta/printUndangan', $data));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Sekali tervalidasi tidak akan bisa dirubah lagi
        // if ($data['row']->status == 3 && !(new \App\Models\ValidasiModel())->find($id)) {
        //     dd([$id, $dompdf->output()]);
        //     (new \App\Models\ValidasiModel())->insert(['id' => $id, 'pdf' => $dompdf->output()]);
        // }

        // Jika sudah pernah divalidasi, maka akan menghapus data lama dan mengganti dengan data baru

        // $output = $dompdf->output();
        // file_put_contents("upload/surat_tugas/" . $id . ".pdf", $output);          
        // return $this->response->redirect(site_url('surattugas'));

        if (is_string($save) && strlen($save) > 0) {
            $output        = $dompdf->output();
            $date          = new \DateTime($data['row']->tglSurat);
            $formattedDate = $date->format('Y-m-d');
            $fileName      = strlen($data['row']->judul) > 45 ? substr($data['row']->judul, 0, 45) . '...' : $data['row']->judul;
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

        public function topdfPenilaian($id, $save = false)
    {

        $db = \Config\Database::connect();

        $data['row'] = $db->query("SELECT pendadaran.*, mahasiswa.nama, mahasiswa.nim, program_studi.nama as prodiNama, program_studi.jenjang, program_studi.prodiKetua,program_studi.prodiKode, 
        dps1.nama_publikasi as namaDps1, dps1.golongan as golDps1, dps1.jabatan as jabDps1, dps1.pangkat as pangkatDps1,
        dps2.nama_publikasi as namaDps2, dps2.golongan as golDps2, dps2.jabatan as jabDps2, dps2.pangkat as pangkatDps2,
        dps3.nama_publikasi as namaDps3, dps3.golongan as golDps3, dps3.jabatan as jabDps3, dps3.pangkat as pangkatDps3,
        ketua.nama_publikasi as namaKetua, ketua.golongan as golKetua, ketua.jabatan as jabKetua,
        penguji1.nama_publikasi as namapenguji1, penguji1.golongan as golpenguji1, penguji1.jabatan as jabpenguji1,
        penguji2.nama_publikasi as namapenguji2, penguji2.golongan as golpenguji2, penguji2.jabatan as jabpenguji2,
        kaprodi.nama_publikasi as namaKaprodi, 
        penandatangan.nama_penandatangan as jabatanLengkap, ttd.nama_publikasi as penandatanganNama
        FROM pendadaran
        JOIN mahasiswa ON mahasiswa.user_id = pendadaran.mhsNiu
        JOIN program_studi ON program_studi.id = mahasiswa.program_studi_id
        LEFT JOIN pegawais as dps1 ON dps1.nip = pendadaran.dps
        LEFT JOIN pegawais as dps2 ON dps2.nip = pendadaran.dps2
        LEFT JOIN pegawais as dps3 ON dps3.nip = pendadaran.dps3
        LEFT JOIN pegawais as ketua ON ketua.nip = pendadaran.ketua
        LEFT JOIN pegawais as penguji1 ON penguji1.nip = pendadaran.penguji1
        LEFT JOIN pegawais as penguji2 ON penguji2.nip = pendadaran.penguji2
        LEFT JOIN pegawais as kaprodi ON kaprodi.nip = program_studi.prodiKetua
        JOIN pegawais as ttd ON ttd.nip = pendadaran.pejabatNip
        JOIN penandatangan ON penandatangan.pegawai_id = ttd.id
        WHERE pendadaran.idPendadaran = '$id'")->getResult()[0];


       $filename = 'Undangan/FormPenilaianUjian-'.$data['row']->nama;


if (in_array($data['row']->prodiNama, ['Pariwisata','Arkeologi' ])) 
    { 
    $templatePath = 'templates/penilaianUjianTAPariwisata.docx'; // Replace with the actual path

}

elseif (in_array($data['row']->prodiNama, ['Antropologi Budaya' ])) 
    {
    $templatePath = 'templates/penilaianUjianTAAntropologi.docx'; // Replace with the actual path
        }

elseif (in_array($data['row']->prodiNama, ['Sejarah' ])) 
    {
    $templatePath = 'templates/penilaianUjianTASejarah.docx'; // Replace with the actual path
        }

elseif (in_array($data['row']->prodiNama, ['Sastra Inggris' ])) 
    {
    $templatePath = 'templates/undanganPenilaianUjianTAInggris.docx'; // Replace with the actual path
        }


else {
    $templatePath = 'templates/undanganPenilaianUjianTAUmum.docx'; // Replace with the actual path
        }

    $templateProcessor = new TemplateProcessor($templatePath);

//label jenis TA
    $jenjang = $data['row']->jenjang;
if ($jenjang == 'S1') {
    $jenjang = "S-1";
    $jenisTA = "tugas akhir/ skripsi";
}
else if ($jenjang == 'S2') {
    $jenjang = "S-2";
    $jenisTA = "tesis";
}
else if ($jenjang == 'S3') {
    $jenjang = "S-3";
    $jenisTA = "disertasi";
}



//nama label penguji 2 antara Sekretaris atau Pembimbing
if (in_array($data['row']->prodiNama, ['Antropologi Budaya', 'Bahasa dan Kebudayaan Korea', 'Bahasa, Sastra, dan Budaya Jawa', 'Arkeologi' ])) 
    { 
        $labelPenguji2 = "Sekretaris";
        $penguji2 = $data['row']->namaDps1;
        $labelPenguji3 = "Penguji Utama";
                            }

elseif (in_array($data['row']->prodiNama, ['Pariwisata' ])) 
    { 
        $labelPenguji2 = "Sekretaris";
        $penguji2 = $data['row']->namapenguji2;
        $labelPenguji3 = "Penguji Utama";
                            }
                            
elseif (in_array($data['row']->prodiNama, ['Bahasa dan Kebudayaan Jepang' ])) 
    { 
        $labelPenguji2 = "Sekretaris";
        $penguji2 = $data['row']->namaDps1;
        $labelPenguji3 = "Anggota";
                            }

elseif (in_array($data['row']->prodiNama, ['Sastra Arab' ])) 
    { 
        $labelPenguji2 = "Anggota 1";
        $penguji2 = $data['row']->namaDps1;
        $labelPenguji3 = "Anggota 2";
                            }

                            
else  //untuk Prodi selain itu (Sejarah, Sastra Inggris, 'Bahasa dan Sastra Prancis')
        {
        $labelPenguji2 = "Pembimbing ".ucwords(($jenisTA ?? ''));
        $penguji2 = $data['row']->namaDps1;
        $labelPenguji3 = "Penguji Utama";
        }




//set hari Indonesia

$hari = array ( 1 =>    'Senin',
			'Selasa',
			'Rabu',
			'Kamis',
			'Jumat',
			'Sabtu',
			'Minggu'
		);
$num = date('N', strtotime($data['row']->tglPendadaran));
$hariIndonesia = $hari[$num];

$formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
$tglPendadaran=$formatter->format(strtotime($data['row']->tglPendadaran));
$tglSurat=$formatter->format(strtotime($data['row']->tglSurat));


$ruang = $data['row']->ruang;

if ($ruang != "ONLINE"  || $ruang != "DARING") 
{
	$ruang = "di ".$ruang;
}
else 
{
	$ruang = "secara daring";
}


    // Or using setValues()
    $data = [
        'NAMA' => $data['row']->nama,
        'nmrSurat2' => $data['row']->nmrSurat2,
        'jenjang' => $jenjang,
        'jenisTA' => ucwords($jenisTA),
        'jenisTA2' => $jenisTA,
        'namaKetua' => $data['row']->namaKetua,
        'penguji2' => $penguji2,
        'labelPenguji2' => $labelPenguji2,
        'labelPenguji3' => $labelPenguji3,
        'namapenguji1' => $data['row']->namapenguji1,
        'nim' => $data['row']->nim,
        'prodiNama' => $data['row']->prodiNama,
        'prodiNamaKapital' => strtoupper($data['row']->prodiNama),
        'judul' => $data['row']->judul,
        'hariPendadaran' => $hariIndonesia,
        'tglPendadaran' => $tglPendadaran,
        'waktuAwal' => $data['row']->waktuAwal,
        'waktuAkhir' => $data['row']->waktuAkhir,
        'ruang' => $data['row']->ruang,
        'tglSurat' => $tglSurat,
        'namaKaprodi' => $data['row']->namaKaprodi,
        'prodiKetua' => $data['row']->prodiKetua,
    ];
    $templateProcessor->setValues($data);

     
header("Content-Disposition: attachment; filename=" .$filename.'.docx'); // Forces download
 ob_clean();
  $templateProcessor->saveAs('php://output');
exit;
  

/*
$phpWord = new \PhpOffice\PhpWord\PhpWord();
$section = $phpWord->addSection();
    $section->addText(
        '"Learn from yesterday, live for today, hope for tomorrow. '
            . 'The important thing is not to stop questioning." '
            . '(Albert Einstein)'
    );
    $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');


    // Set headers for download
header("Cache-Control: public");
header("Content-Description: File Transfer");
header("Content-Disposition: attachment; filename=" .'satu.docx'); // Forces download
header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document"); // Correct MIME type for docx
header("Content-Transfer-Encoding: binary");

// Output the file to the browser
$objWriter->save("php://output");
exit; // Stop script execution after sending the file

*/



        //$document = file_get_contents("templates/undangan.rtf");
   /*     // instantiate and use the dompdf class
        $dompdf  = new Dompdf();
        $d       = "Untuk cek validasi surat, silakah buka alamat berikut:\nhttps://fib.ugm.ac.id/validasi-surat/\n\nKode surat: " . $id;
        $qr      = (new QRCode)->render($d);
        $qr_note = "<br><i><b>Dokumen ini telah ditandatangani secara elektronik. Verifikasi keabsahan dokumen dapat dilakukan dengan scan QR code berikut.</b></i>";

        // load HTML content
        $db = \Config\Database::connect();

        $data['row'] = $db->query("SELECT pendadaran.*, mahasiswa.nama, mahasiswa.nim, program_studi.nama as prodiNama, program_studi.jenjang, program_studi.prodiKetua,program_studi.prodiKode, 
        dps1.nama_publikasi as namaDps1, dps1.golongan as golDps1, dps1.jabatan as jabDps1, dps1.pangkat as pangkatDps1,
        dps2.nama_publikasi as namaDps2, dps2.golongan as golDps2, dps2.jabatan as jabDps2, dps2.pangkat as pangkatDps2,
        dps3.nama_publikasi as namaDps3, dps3.golongan as golDps3, dps3.jabatan as jabDps3, dps3.pangkat as pangkatDps3,
        ketua.nama_publikasi as namaKetua, ketua.golongan as golKetua, ketua.jabatan as jabKetua,
        penguji1.nama_publikasi as namapenguji1, penguji1.golongan as golpenguji1, penguji1.jabatan as jabpenguji1,
        penguji2.nama_publikasi as namapenguji2, penguji2.golongan as golpenguji2, penguji2.jabatan as jabpenguji2,
        kaprodi.nama_publikasi as namaKaprodi, 
        penandatangan.nama_penandatangan as jabatanLengkap, ttd.nama_publikasi as penandatanganNama
        FROM pendadaran
        JOIN mahasiswa ON mahasiswa.user_id = pendadaran.mhsNiu
        JOIN program_studi ON program_studi.id = mahasiswa.program_studi_id
        LEFT JOIN pegawais as dps1 ON dps1.nip = pendadaran.dps
        LEFT JOIN pegawais as dps2 ON dps2.nip = pendadaran.dps2
        LEFT JOIN pegawais as dps3 ON dps3.nip = pendadaran.dps3
        LEFT JOIN pegawais as ketua ON ketua.nip = pendadaran.ketua
        LEFT JOIN pegawais as penguji1 ON penguji1.nip = pendadaran.penguji1
        LEFT JOIN pegawais as penguji2 ON penguji2.nip = pendadaran.penguji2
        LEFT JOIN pegawais as kaprodi ON kaprodi.nip = program_studi.prodiKetua
        JOIN pegawais as ttd ON ttd.nip = pendadaran.pejabatNip
        JOIN penandatangan ON penandatangan.pegawai_id = ttd.id
        WHERE pendadaran.idPendadaran = '$id'")->getResult()[0];


        $filename = 'FormPenilaianTA-'.$data['row']->nama;


        $dompdf->getOptions()->setChroot(FCPATH);


        // return view('bimbingan-ta/print', $data);
        // exit;

        $dompdf->loadHtml(view('bimbingan-ta/printPenilaian', $data));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Sekali tervalidasi tidak akan bisa dirubah lagi
        // if ($data['row']->status == 3 && !(new \App\Models\ValidasiModel())->find($id)) {
        //     dd([$id, $dompdf->output()]);
        //     (new \App\Models\ValidasiModel())->insert(['id' => $id, 'pdf' => $dompdf->output()]);
        // }

        // Jika sudah pernah divalidasi, maka akan menghapus data lama dan mengganti dengan data baru

        // $output = $dompdf->output();
        // file_put_contents("upload/surat_tugas/" . $id . ".pdf", $output);          
        // return $this->response->redirect(site_url('surattugas'));

        if (is_string($save) && strlen($save) > 0) {
            $output        = $dompdf->output();
            $date          = new \DateTime($data['row']->tglSurat);
            $formattedDate = $date->format('Y-m-d');
            $fileName      = strlen($data['row']->judul) > 45 ? substr($data['row']->judul, 0, 45) . '...' : $data['row']->judul;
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

      */  



    }


}