<?php

namespace App\Controllers;

use App\Models\DepartemenModel;
use App\Models\NomorSuratModel;
use App\Models\JabatanModel;
use App\Models\PegawaiModel;
use App\Models\VerifikatorPeminjamanModel;
use App\Models\PenandatanganModel;
use App\Models\SuratPeminjamanJadwalModel;
use App\Models\SuratPeminjamanModel;
use App\Models\TodoModel;
use App\Models\ValidasiModel;
use chillerlan\QRCode\QRCode;
use Dompdf\Dompdf;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use CodeIgniter\Database\RawSql;

class Suratpeminjaman extends BaseController
{
    public $surat_peminjaman;
    public $jadwal;
    public $verifikator_users;
    public $penandatangan;
    public $validasi;

    function __construct()
    {
        $this->surat_peminjaman = new SuratPeminjamanModel();
        $this->jadwal           = new SuratPeminjamanJadwalModel();
        $this->penandatangan = new PenandatanganModel();
        $this->validasi = new ValidasiModel();

        $this->verifikator_users = (new VerifikatorPeminjamanModel())
            ->select('users.id, users.username, verifikator_peminjaman.departemen_id, users.nama, verifikator_peminjaman.pegawai_id, verifikator_peminjaman.golongan')
            ->join('users', 'verifikator_peminjaman.user_id = users.id')
            ->orderBy('verifikator_peminjaman.golongan', 'ASC')
            ->findAll();
    }

    protected function getCurrentVerifikator()
    {
        $userId = (int) session('id');
        foreach ($this->verifikator_users as $user) {
            if ((int) $user->id === $userId) {
                return $user;
            }
        }
        return null;
    }

    protected function getNextVerifikator($currentGolongan)
    {
        $nextGolongan = (int) $currentGolongan + 1;
        foreach ($this->verifikator_users as $user) {
            if ((int) $user->golongan === $nextGolongan) {
                return $user;
            }
        }
        return null;
    }

    protected function getVerifikatorLevelLabel($golongan): string
    {
        $labels = [
            1 => 'Verifikator 1 (Admin)',
            2 => 'Verifikator 2 (KSKU)',
            3 => 'Verifikator 3 (KKA)',
            4 => 'Verifikator 4 (Wakil Dekan 1)',
            5 => 'Verifikator 5 (Dekan)',
        ];
        return $labels[(int) $golongan] ?? 'Verifikator';
    }

    protected function recordVerifikasiLog(string $suratId, string $aksi, ?int $targetPegawaiId = null, ?string $catatan = null): void
    {
        $currentVerifikator = $this->getCurrentVerifikator();
        $logModel = new \App\Models\SuratPeminjamanVerifikasiModel();
        $logModel->insert([
            'surat_peminjaman_id' => $suratId,
            'user_id'             => (int) session('id'),
            'pegawai_id'          => (int) (session('pegawai_id') ?: ($currentVerifikator->pegawai_id ?? 0)),
            'golongan'            => (int) ($currentVerifikator->golongan ?? 1),
            'aksi'                => $aksi,
            'target_pegawai_id'   => $targetPegawaiId,
            'catatan'             => $catatan,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
    }

    public function mrbs($path)
    {
        $path = str_replace('|', '/', $path);
        $GLOBALS['mrbs_current_page'] = $path;
        include APPPATH . "Libraries/MRBS/$path";
        exit;
    }

    // public function mrbs()
    // {
    //     // Path to the external website folder
    //     $path = ROOTPATH . 'public/mrbs/web/index.php';

    //     // Ensure the file exists before including
    //     if (file_exists($path)) {
    //         include $path;
    //     } else {
    //         throw new \CodeIgniter\Exceptions\PageNotFoundException("The page you are looking for does not exist.");
    //     }
    // }

    public function mrbsview()
    {
        $GLOBALS['mrbs_current_page'] = 'index.php';
        include APPPATH . '/Libraries/MRBS/index.php';
        exit;
    }

    private function generateSuratId(): string
    {
        $alphabet = getenv('NANOID_ALPHABET') ?: '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        return (new \Hidehalo\Nanoid\Client())->formattedId($alphabet, 16);
    }

    public function index()
    {
        $data        = $this->request->getGet();
        $q           = $data['q'] ?? '';
        $gedung_filter = $data['gedung_filter'] ?? '';
        $pemilik_filter = $data['pemilik_filter'] ?? '';
        $status_filter = $data['status_filter'] ?? '';
        $sort_column = $data['sort_column'] ?? 'surat_peminjaman.created_at';
        $sort_order  = $data['sort_order'] ?? 'desc';
        $perPage     = $data['perPage'] ?? 10;

        $jenis_user = session('jenis_user');
        $pegawai_id = session('pegawai_id');
        
        $currentVerifikatorData = null;
        foreach ($this->verifikator_users as $user) {
            if ($user->id == session('id')) {
                $currentVerifikatorData = $user;
                break;
            }
        }
        $departemen_id = $currentVerifikatorData ? $currentVerifikatorData->departemen_id : null;

        $gedung_id = \App\Libraries\PeminjamanGedung::idsForDepartemen($departemen_id);

        $this->surat_peminjaman
            ->select("
                surat_peminjaman.id,
                surat_peminjaman.no_surat,
                surat_peminjaman.nama_surat,
                surat_peminjaman.tipe,
                surat_peminjaman.no_kontak,
                surat_peminjaman.surat_pengajuan,
                surat_peminjaman.perlu_surat_jawaban,
                surat_peminjaman.biaya_total,
                surat_peminjaman.verifikasi_verifikator,
                surat_peminjaman.verifikasi_departemen,
                surat_peminjaman.komentar,
                surat_peminjaman.status,
                surat_peminjaman.user_id,
                surat_peminjaman.tembusan_ids,
                surat_peminjaman.ketua_kegiatan,
                surat_peminjaman.tanggal_surat,
                surat_peminjaman.no_surat_jawaban,
                surat_peminjaman.perihal,
                surat_peminjaman.fasilitas_tambahan,
                surat_peminjaman.created_at,
                surat_peminjaman.updated_at,
                p.departemen AS departemen_pengusul,
                dp.kepala_pegawai_id,
                dp.sekretaris_pegawai_id
            ")
            ->join('pegawais AS p', 'surat_peminjaman.user_id = p.user_id', 'left')
            ->join('departemen AS dp', 'p.departemen_id = dp.id', 'left');

        if ($q !== '') {
            $this->surat_peminjaman->like('surat_peminjaman.nama_surat', $q);
        }

        if (!empty($gedung_filter)) {
            $gedungEscaped = $this->surat_peminjaman->db->escape($gedung_filter);
            $this->surat_peminjaman->where("EXISTS (
                SELECT 1 FROM surat_peminjaman_jadwal j
                INNER JOIN ruang ON j.ruang_id = ruang.id
                WHERE j.surat_peminjaman_id = surat_peminjaman.id
                  AND ruang.gedung_id = {$gedungEscaped}
            )", null, false);
        }
        if (!empty($pemilik_filter)) {
            $this->surat_peminjaman->where('surat_peminjaman.tipe', $pemilik_filter);
        }
        if ($status_filter !== '') {
            $this->surat_peminjaman->where('surat_peminjaman.status', $status_filter);
        }

        $currentVerifikator = $currentVerifikatorData;
        $isHighLevelVerifikator = $currentVerifikator && $currentVerifikator->golongan > 1;

        // Cek apakah user adalah verifikator dengan golongan tinggi
        if ($isHighLevelVerifikator) {
            $pegawai_id = $currentVerifikator->pegawai_id;
            $uid = (int) session('id');

            $this->surat_peminjaman->where("(surat_peminjaman.user_id = '{$uid}' OR 
                    (tembusan_ids IS NOT NULL AND 
                    JSON_CONTAINS(tembusan_ids, '\"" . $pegawai_id . "\"')) OR
                    EXISTS (SELECT 1 FROM surat_peminjaman_verifikasi spv WHERE spv.surat_peminjaman_id = surat_peminjaman.id AND spv.user_id = {$uid}))");
        }

        $orderBySql = "CASE
            WHEN surat_peminjaman.status = 0 THEN 1
            WHEN surat_peminjaman.status = 1 THEN 2
            WHEN surat_peminjaman.status = 5 THEN 3
            WHEN surat_peminjaman.status = 2 THEN 4
            WHEN surat_peminjaman.status = -2 THEN 5
            ELSE 6
        END ASC, surat_peminjaman.created_at DESC";
        $this->surat_peminjaman->orderBy($orderBySql, '', false);

        $rows = $this->surat_peminjaman->paginate($perPage);

        $distinctTahunSemester = [];

        // Get all gedung for mapping and dropdown
        $gedungModel = new \App\Models\GedungModel();
        $listGedung = $gedungModel->findAll();

        $data = [
            'rows'          => $rows,
            'pager'         => $this->surat_peminjaman->pager,
            'jenis_user'    => $jenis_user,
            'pegawai_id'    => $pegawai_id,
            'q'             => $q,
            'perPage'       => $perPage,
            'sort_column'   => $sort_column,
            'sort_order'    => $sort_order,
            'verifikators'  => $this->verifikator_users,
            'isVerifikator' => $currentVerifikator !== null,
            'currentVerifikator' => $currentVerifikator,
            'nextVerifikator' => $currentVerifikator ? $this->getNextVerifikator($currentVerifikator->golongan) : null,
            'departemen_id' => $departemen_id,
            'gedung_ids'    => $gedung_id,
            'gedung_filter' => $gedung_filter,
            'pemilik_filter' => $pemilik_filter,
            'status_filter' => $status_filter,
            'listGedung'    => $listGedung,
            'preview_id'    => isset($data['preview_id']) ? $data['preview_id'] : null,
            'distinctTahunSemester' => $distinctTahunSemester,
        ];
        return view('surat-peminjaman/index', $data);
    }

    public function dashboard()
    {
        if (!session('logged_in')) {
            return redirect()->to(site_url('auth'));
        }

        $currentVerifikator = $this->getCurrentVerifikator();
        if (!$currentVerifikator) {
            return view('errors/html/error_403');
        }

        $db = \Config\Database::connect();
        $myPegawaiId = (int) $currentVerifikator->pegawai_id;
        $myUserId    = (int) $currentVerifikator->id;
        $myGolongan  = (int) $currentVerifikator->golongan;
        $nextVerifikator = $this->getNextVerifikator($myGolongan);

        // Build 5-stage verification pipeline counts
        $pipeline = [];
        foreach ($this->verifikator_users as $v) {
            $g = (int) $v->golongan;
            $pid = (int) $v->pegawai_id;
            if ($g === 1) {
                $pendingCount = (int) $db->table('surat_peminjaman')
                    ->whereIn('status', [1, 5])
                    ->where("(tembusan_ids IS NULL OR tembusan_ids = '' OR tembusan_ids = '[]')", null, false)
                    ->where('(verifikasi_verifikator IS NULL OR verifikasi_verifikator = 0)', null, false)
                    ->countAllResults();
            } else {
                $pendingCount = (int) $db->table('surat_peminjaman')
                    ->whereIn('status', [1, 5])
                    ->where("tembusan_ids IS NOT NULL AND JSON_CONTAINS(tembusan_ids, '\"{$pid}\"')", null, false)
                    ->countAllResults();
            }

            $pipeline[] = (object) [
                'golongan'      => $g,
                'label'         => $this->getVerifikatorLevelLabel($g),
                'nama'          => $v->nama,
                'username'      => $v->username,
                'pegawai_id'    => $pid,
                'pending_count' => $pendingCount,
                'is_current'    => $g === $myGolongan,
            ];
        }

        // Antrian surat yang sedang menunggu verifikasi dari verifikator yang login
        $antrianModel = new SuratPeminjamanModel();
        $antrianModel->select('surat_peminjaman.*, u.nama AS nama_pemohon, u.username AS email_pemohon')
            ->join('users u', 'u.id = surat_peminjaman.user_id', 'left')
            ->whereIn('surat_peminjaman.status', [1, 5]);

        if ($myGolongan === 1) {
            $antrianModel->where("(surat_peminjaman.tembusan_ids IS NULL OR surat_peminjaman.tembusan_ids = '' OR surat_peminjaman.tembusan_ids = '[]')", null, false)
                ->where('(surat_peminjaman.verifikasi_verifikator IS NULL OR surat_peminjaman.verifikasi_verifikator = 0)', null, false);
        } else {
            $antrianModel->where("surat_peminjaman.tembusan_ids IS NOT NULL AND JSON_CONTAINS(surat_peminjaman.tembusan_ids, '\"{$myPegawaiId}\"')", null, false);
        }

        $antrian = $antrianModel->orderBy('surat_peminjaman.created_at', 'DESC')->findAll();

        // Statistik personal verifikator
        $diteruskanCount = (int) $db->table('surat_peminjaman_verifikasi')
            ->select('COUNT(DISTINCT surat_peminjaman_id) AS cnt')
            ->where('user_id', $myUserId)
            ->where('aksi', 'teruskan')
            ->get()->getRow()->cnt;

        $disetujuiLogCount = (int) $db->table('surat_peminjaman_verifikasi')
            ->select('COUNT(DISTINCT surat_peminjaman_id) AS cnt')
            ->where('user_id', $myUserId)
            ->whereIn('aksi', ['setujui', 'setujui_tanpa_nomor'])
            ->get()->getRow()->cnt;

        $disetujuiDirectCount = (int) $db->table('surat_peminjaman')
            ->where('status', 2)
            ->where('verifikasi_verifikator', $myPegawaiId)
            ->countAllResults();

        $ditolakLogCount = (int) $db->table('surat_peminjaman_verifikasi')
            ->select('COUNT(DISTINCT surat_peminjaman_id) AS cnt')
            ->where('user_id', $myUserId)
            ->where('aksi', 'tolak')
            ->get()->getRow()->cnt;

        $ditolakDirectCount = (int) $db->table('surat_peminjaman')
            ->where('status', -2)
            ->where('verifikasi_verifikator', $myPegawaiId)
            ->countAllResults();

        $stats = [
            'perlu_verifikasi' => count($antrian),
            'diteruskan'       => $diteruskanCount,
            'disetujui'        => max($disetujuiLogCount, $disetujuiDirectCount),
            'ditolak'          => max($ditolakLogCount, $ditolakDirectCount),
        ];

        // Riwayat aktivitas verifikator ini
        $riwayat = $db->table('surat_peminjaman_verifikasi spv')
            ->select('spv.*, sp.nama_surat, sp.no_surat, sp.status AS status_surat, tu.nama AS nama_target, tu.username AS email_target')
            ->join('surat_peminjaman sp', 'sp.id = spv.surat_peminjaman_id', 'left')
            ->join('pegawais tp', 'tp.id = spv.target_pegawai_id', 'left')
            ->join('users tu', 'tu.id = tp.user_id', 'left')
            ->where('spv.user_id', $myUserId)
            ->orderBy('spv.created_at', 'DESC')
            ->orderBy('spv.id', 'DESC')
            ->limit(15)
            ->get()->getResult();

        // Global summary for Chart.js
        $globalCounts = [
            'baru'       => (int) $db->table('surat_peminjaman')->where('status', 1)->countAllResults(),
            'pembayaran' => (int) $db->table('surat_peminjaman')->where('status', 5)->countAllResults(),
            'disetujui'  => (int) $db->table('surat_peminjaman')->where('status', 2)->countAllResults(),
            'ditolak'    => (int) $db->table('surat_peminjaman')->where('status', -2)->countAllResults(),
        ];

        $gedungModel = new \App\Models\GedungModel();

        return view('surat-peminjaman/dashboard', [
            'currentVerifikator' => $currentVerifikator,
            'levelLabel'         => $this->getVerifikatorLevelLabel($myGolongan),
            'nextVerifikator'    => $nextVerifikator,
            'nextLevelLabel'     => $nextVerifikator ? $this->getVerifikatorLevelLabel($nextVerifikator->golongan) : null,
            'verifikators'       => $this->verifikator_users,
            'pipeline'           => $pipeline,
            'antrian'            => $antrian,
            'stats'              => $stats,
            'riwayat'            => $riwayat,
            'globalCounts'       => $globalCounts,
            'listGedung'         => $gedungModel->findAll(),
            'departemen_id'      => $currentVerifikator->departemen_id,
            'gedung_ids'         => \App\Libraries\PeminjamanGedung::idsForDepartemen($currentVerifikator->departemen_id),
        ]);
    }

    public function data()
    {
        $data = $this->surat_peminjaman
            ->where('aktif', 1)
            ->like('surat_peminjaman', $this->request->getGet('q') ?? '')
            ->findAll(10);
        return $this->response->setJSON($data);
    }

    public function create()
    {
        $row                        = new SuratPeminjamanModel();
        $row->perlu_surat_jawaban   = 1;
        $jadwals = [];

        $blocksParam = $this->request->getGet('blocks');
        $blocks = [];
        if (!empty($blocksParam)) {
            $decodedBlocks = json_decode((string) $blocksParam, true);
            if (is_array($decodedBlocks)) {
                $blocks = $decodedBlocks;
            }
        } else {
            $ruangId = $this->request->getGet('ruang_id');
            $tanggalMulai = $this->request->getGet('tanggal_mulai');
            $jamMulai = $this->request->getGet('jam_mulai');
            $tanggalSelesai = $this->request->getGet('tanggal_selesai') ?: $tanggalMulai;
            $jamSelesai = $this->request->getGet('jam_selesai');
            if ($ruangId && $tanggalMulai && $jamMulai && $jamSelesai) {
                $blocks[] = [
                    'ruang_id'        => $ruangId,
                    'tanggal_mulai'   => $tanggalMulai,
                    'jam_mulai'       => $jamMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                    'jam_selesai'     => $jamSelesai,
                ];
            }
        }

        if (!empty($blocks)) {
            $db = \Config\Database::connect();
            foreach ($blocks as $blk) {
                $ruangId = $blk['ruang_id'] ?? null;
                $tanggalMulai = $blk['tanggal_mulai'] ?? null;
                $jamMulai = $blk['jam_mulai'] ?? null;
                $tanggalSelesai = ($blk['tanggal_selesai'] ?? null) ?: $tanggalMulai;
                $jamSelesai = $blk['jam_selesai'] ?? null;
                if (!$ruangId || !$tanggalMulai || !$jamMulai || !$jamSelesai) {
                    continue;
                }
                if (strlen($jamMulai) === 5) $jamMulai .= ':00';
                if (strlen($jamSelesai) === 5) $jamSelesai .= ':00';
                $ruangRow = $db->table('ruang')
                    ->select('ruang.id, ruang.nama_ruang, gedung.nama_gedung')
                    ->join('gedung', 'gedung.id = ruang.gedung_id', 'left')
                    ->where('ruang.id', $ruangId)
                    ->get()->getRow();
                if ($ruangRow) {
                    $jadwal = new \stdClass();
                    $jadwal->ruang = (object) ['id' => $ruangRow->id];
                    $jadwal->nama_gedung = $ruangRow->nama_gedung ?? '';
                    $jadwal->nama_ruang = $ruangRow->nama_ruang ?? '';
                    $jadwal->tanggal_mulai_pinjam = $tanggalMulai . ' ' . $jamMulai;
                    $jadwal->tanggal_selesai_pinjam = $tanggalSelesai . ' ' . $jamSelesai;
                    $jadwal->jam_mulai_pinjam = $jamMulai;
                    $jadwal->jam_selesai_pinjam = $jamSelesai;
                    $jadwal->repeat_id = null;
                    $jadwal->rep_type = 0;
                    $jadwal->rep_opt = '0000000';
                    $jadwal->end_date = 0;
                    $jadwal->rep_interval = 1;
                    $jadwal->month_absolute = '';
                    $jadwal->month_relative = '';
                    $jadwals[] = $jadwal;
                }
            }
        }

        $data                 = [
            'action'    => 'store',
            'row'       => $row,
            'jadwals'   => $jadwals,
            'isVerifikator' => in_array(session('id'), array_column($this->verifikator_users, 'id')),
        ];
        return view('surat-peminjaman/form', $data);
    }

    public function store()
    {
        $data            = $this->request->getPost();
        $id              = $this->generateSuratId();
        $data['id']      = $id;
        $data['user_id'] = session('id');
        // Kolom verifikasi dan status akhir tidak boleh ditentukan pengaju.
        unset($data['verifikasi_verifikator'], $data['verifikasi_departemen']);
        if (isset($data['status']) && $data['status'] !== 'preview') {
            $data['status'] = 1;
        }



        // $db = \Config\Database::connect();
        // $d  = (new DepartemenModel())->like('nama_departemen', session('nama_departemen'))->first();
        // if ($d) {
        //     foreach ([$d->kepala_pegawai_id, $d->sekretaris_pegawai_id] as $ids) {
        //         if (!empty($ids)) {
        //             $p = (new PegawaiModel())->where('id', $ids)->first();
        //             $db->query("INSERT INTO notifications
        //             select null, users.id, 'surat_peminjaman', 'surat', '0', now(), now() from users 
        //             join pegawais on pegawais.user_id = users.id 
        //             where pegawais.departemen = '" . session('nama_departemen') . "'");
        //             $data_todo = [
        //                 'tugas'                 => '',
        //                 'deadline'              => '',
        //                 'status_tugas'          => '',
        //                 'pemberi_tugas_user_id' => session('id'),
        //                 'user_id'               => $p->user_id,
        //                 'link'                  => site_url('suratpeminjaman?preview_id=' . $id . '#'),
        //             ];
        //             (new TodoModel())->insert($data_todo);

        //             if ($data['status'] == 1) {
        //                 $pesan       = $data['nama_surat'];
        //                 $notifTokens = (new \App\Models\NotificationTokenModel())->where('user_id', $p->user_id)->findAll();
        //                 foreach ($notifTokens as $notifToken) {
        //                     try {
        //                         $factory   = (new Factory)->withServiceAccount('/var/www/surat/fmipa-8a1b4-firebase-adminsdk-g8rl3-a81c70c820.json');
        //                         $messaging = $factory->createMessaging();
        //                         $message   = CloudMessage::withTarget('token', $notifToken->fcmtoken)
        //                             ->withNotification(Notification::create('Ada surat peminjaman baru!', $pesan))
        //                             ->withData(['user_id' => $p->user_id]);
        //                         $messaging->send($message);
        //                     } catch (\Throwable $t) {
        //                         (new \App\Models\NotificationTokenModel())->where('fcmtoken', $notifToken->fcmtoken)->delete();
        //                         continue;
        //                     }
        //                 }
        //             }
        //         }
        //     }
        // }

        #

        $file = $this->request->getFile('surat_pengajuan');
        if ($file && $file->isValid()) {
            $data['surat_pengajuan'] = file_get_contents($file->getTempName());
        }

        $this->surat_peminjaman->insert($data);
        $repeat = [];
        $next_jadwal_id = ($this->jadwal->selectMax('id')->first()->id ?? 0) + 1;
        $db = \Config\Database::connect();
        $allBookings = [];
        if (!empty($data['ruang_id']) && is_array($data['ruang_id'])) {
            foreach ($data['ruang_id'] as $i => $ruang_id) {
                $next_jadwal_id += $i;
                $start_time = new \DateTime($data['tanggal_mulai_pinjam'][$i]);
                $end_time = new \DateTime($data['tanggal_selesai_pinjam'][$i]);
                $rep_opt = $data['rep_opt'][$i];
                $end_date = new \DateTime($data['rep_end_date'][$i]);
                $rep_interval = $data['rep_interval'][$i];
                $rep_type = $data['rep_type'][$i];
                $bookings = $this->generatebooking([
                    'id' => $id,
                    'ruang_id' => $ruang_id,
                    'tanggal_mulai_pinjam' => $data['tanggal_mulai_pinjam'][$i],
                    'tanggal_selesai_pinjam' => $data['tanggal_selesai_pinjam'][$i],
                    'rep_opt' => $data['rep_opt'][$i],
                    'rep_end_date' => $data['rep_end_date'][$i],
                    'rep_interval' => $data['rep_interval'][$i],
                    'rep_type' => $data['rep_type'][$i],
                    'repeat_id' => $next_jadwal_id,
                    'month_absolute' => $data['month_absolute'][$i] ?? '',
                    'month_relative' => $data['month_relative'][$i] ?? '',
                ]);

                if (!empty($bookings)) {
                    $allBookings = array_merge($allBookings, $bookings);
                }

                if ($rep_type != 0) {
                    $repeat = [
                        'id'  => $next_jadwal_id,
                        'start_time' => strtotime($data['tanggal_mulai_pinjam'][$i]),
                        'end_time' => strtotime($data['tanggal_selesai_pinjam'][$i]),
                        'rep_type' => $rep_type,
                        'end_date' => strtotime($data['rep_end_date'][$i]),
                        'rep_opt' => $rep_opt,
                        'room_id' => $ruang_id,
                        'name' => $data['nama_surat'],
                        'rep_interval' => $rep_interval,
                        'month_absolute' => $data['month_absolute'][$i] ?? '',
                        'month_relative' => $data['month_relative'][$i] ?? '',
                    ];
                    $db->table('mrbs_repeat')->insert($repeat + ['type' => 'I']);
                }
            }

            foreach ($allBookings as $booking) {
                try {
                    $this->jadwal->insert($booking);
                } catch (\Exception $e) {
                    log_message('error', 'Failed to insert booking: ' . $e->getMessage());
                }
            }

            $ruangData = $db->query("SELECT gedung_id, departemen_id FROM ruang WHERE id = ?", [$ruang_id])->getRow();

            $departemenIds = [];
            if (!empty($ruangData->departemen_id)) {
                $departemenIds[] = (int) $ruangData->departemen_id;
            }
            $departemenIds[] = 5;
            $departemenIds[] = 11;
            $departemenIds = array_values(array_unique($departemenIds));

            if (!empty($departemenIds)) {
                $departemenIdList = implode(',', $departemenIds);
                $db->query("INSERT INTO notifications
            (id, user_id, notification_type, notification_message, status, created_at)
            SELECT null, users.id, 'surat_peminjaman',  ?, '0', now()
            FROM users 
            JOIN verifikator_peminjaman ON users.id = verifikator_peminjaman.user_id
            WHERE verifikator_peminjaman.departemen_id IN (?)
            AND verifikator_peminjaman.golongan < 2", [$id, $departemenIdList]);
            }
        }

        session()->setFlashdata('success', 'Data berhasil disimpan');
        // if ($data['status'] == 'preview')
        //     session()->setFlashdata('preview', $id);
        $redirectUrl = $this->request->getPost('redirect_to') === 'dashboard'
            ? site_url('suratpeminjaman/dashboard')
            : site_url('suratpeminjaman?tab=tabel');
        return $this->response->redirect($redirectUrl);
    }

    public function edit($id)
    {
        $row = $this->surat_peminjaman
            ->where('surat_peminjaman.id', $id)
            ->first();
        $isStaf = in_array(session('jenis_user'), ['admin', 'verifikator', 'departemen', 'wadek', 'dekan'])
            || in_array(session('id'), array_column($this->verifikator_users, 'id'));
        if (!$isStaf && !$this->bolehUbahSendiri($row)) {
            return $this->tolakAkses();
        }
        $jadwals = (new SuratPeminjamanJadwalModel())
            ->join('ruang', 'surat_peminjaman_jadwal.ruang_id = ruang.id')
            ->join('gedung', 'ruang.gedung_id = gedung.id')
            ->join('mrbs_repeat', 'surat_peminjaman_jadwal.repeat_id = mrbs_repeat.id', 'left')
            ->where('surat_peminjaman_id', $id)
            ->orderBy('tanggal_mulai_pinjam', 'ASC')
            ->orderBy('jam_mulai_pinjam', 'ASC')
            ->findAll();
        log_message('debug', 'Found ' . count($jadwals) . ' jadwal records for surat_peminjaman_id: ' . $id);

        $data = [
            'action'     => 'update',
            'row'        => $row,
            'isVerifikator' => in_array(session('id'), array_column($this->verifikator_users, 'id')),
            'jadwals'    => $jadwals,
        ];
        return view('surat-peminjaman/form', $data);
    }

    public function update($id)
    {
        $data = $this->request->getPost();
        unset($data['id'], $data['user_id']);

        $surat = $this->surat_peminjaman->find($id);
        $isStaf = in_array(session('jenis_user'), ['admin', 'verifikator', 'departemen', 'wadek', 'dekan'])
            || in_array(session('id'), array_column($this->verifikator_users, 'id'));
        if (!$isStaf) {
            // Pengaju hanya boleh mengubah surat miliknya yang belum diverifikasi.
            if (!$this->bolehUbahSendiri($surat) || ($data['status'] ?? '') == -1) {
                return $this->tolakAkses();
            }
            unset($data['verifikasi_verifikator'], $data['verifikasi_departemen']);
        }
        if (isset($data['status'])) {
            if ($data['status'] != 'preview' && $data['status'] != -1) {
                if (in_array(session('id'), array_column($this->verifikator_users, 'id')) && $data['status'] == 2) {
                    $data['verifikasi_verifikator'] = session('pegawai_id');
                }
                if (!(in_array(session('jenis_user'), ['wadek', 'dekan']) && $data['status'] == 3)) {
                    $data['status'] = 1;
                }
            }
        }

        $existingStatus = (int) ($this->surat_peminjaman->find($id)->status ?? 0);
        if ($existingStatus === -2 && isset($data['status']) && (int) $data['status'] === 1) {
            $data['verifikasi_verifikator'] = 0;
            $data['tembusan_ids']          = null;
        }

        $file = $this->request->getFile('surat_pengajuan');
        if ($file && $file->isValid()) {
            $data['surat_pengajuan'] = file_get_contents($file->getTempName());
        }

        $this->surat_peminjaman->update($id, $data);

        $jadwals = (new SuratPeminjamanJadwalModel())
            ->join('ruang', 'surat_peminjaman_jadwal.ruang_id = ruang.id')
            ->where('surat_peminjaman_id', $id)
            ->orderBy('tanggal_mulai_pinjam', 'ASC')
            ->orderBy('jam_mulai_pinjam', 'ASC')
            ->findAll();

        if (isset($data['ruang_id']) && !empty($data['ruang_id'])) {
            $jadwal = [];
            $repeat = [];
            $allBookings = [];
            $next_jadwal_id = ($this->jadwal->selectMax('id')->first()->id ?? 0) + 1;
            $db = \Config\Database::connect();
            foreach ($data['ruang_id'] as $i => $ruang_id) {
                $next_jadwal_id += $i;
                $jadwal[] = [
                    'surat_peminjaman_id' => $id,
                    'ruang_id' => $ruang_id,
                    // 'tanggal_mulai_pinjam' => $data['tanggal_mulai_pinjam'][$i] . ' ' . $data['jam_mulai_pinjam'][$i],
                    // 'tanggal_selesai_pinjam' => $data['tanggal_mulai_pinjam'][$i] . ' ' . $data['jam_selesai_pinjam'][$i],
                    'tanggal_mulai_pinjam' => $data['tanggal_mulai_pinjam'][$i],
                    'tanggal_selesai_pinjam' => $data['tanggal_selesai_pinjam'][$i],
                    'jam_mulai_pinjam' => $data['jam_mulai_pinjam'][$i],
                    'jam_selesai_pinjam' => $data['jam_selesai_pinjam'][$i],
                    'repeat_id' => $next_jadwal_id,
                ];

                $start_time = new \DateTime($data['tanggal_mulai_pinjam'][$i]);
                $end_time = new \DateTime($data['tanggal_selesai_pinjam'][$i]);
                $rep_opt = $data['rep_opt'][$i];
                $end_date = new \DateTime($data['rep_end_date'][$i]);
                $rep_interval = $data['rep_interval'][$i];
                $rep_type = $data['rep_type'][$i];
                $bookings = $this->generatebooking([
                    'id' => $id,
                    'ruang_id' => $ruang_id,
                    'tanggal_mulai_pinjam' => $data['tanggal_mulai_pinjam'][$i],
                    'tanggal_selesai_pinjam' => $data['tanggal_selesai_pinjam'][$i],
                    'rep_opt' => $data['rep_opt'][$i],
                    'rep_end_date' => $data['rep_end_date'][$i],
                    'rep_interval' => $data['rep_interval'][$i],
                    'rep_type' => $data['rep_type'][$i],
                    'repeat_id' => $next_jadwal_id,
                    'month_absolute' => $data['month_absolute'][$i] ?? '',
                    'month_relative' => $data['month_relative'][$i] ?? '',
                ]);
                if ($rep_type != 0) {
                    $repeat = [
                        'id'  => $next_jadwal_id,
                        'start_time' => strtotime($data['tanggal_mulai_pinjam'][$i]),
                        'end_time' => strtotime($data['tanggal_selesai_pinjam'][$i]),
                        'rep_type' => $data['rep_type'][$i],
                        'end_date' => strtotime($data['rep_end_date'][$i]),
                        'rep_opt' => $data['rep_opt'][$i],
                        'room_id' => $ruang_id,
                        'name' => $data['nama_surat'],
                        'rep_interval' => $data['rep_interval'][$i],
                        'month_absolute' => $data['month_absolute'][$i] ?? '',
                        'month_relative' => $data['month_relative'][$i] ?? '',
                    ];
                    $db->query("DELETE FROM mrbs_repeat WHERE id IN (SELECT repeat_id FROM surat_peminjaman_jadwal WHERE surat_peminjaman_id = ?)", [$id]);
                    $db->table('mrbs_repeat')->insert($repeat + ['type' => 'I']);
                }
                if (!empty($bookings)) {
                    $allBookings = array_merge($allBookings, $bookings);
                }
            }
            if (!empty($allBookings)) {
                // Delete ALL existing reservations for this surat_peminjaman
                $this->jadwal->where('surat_peminjaman_id', $id)->delete();

                // Insert ALL new reservations (both existing ones that were re-selected + new ones)
                $this->jadwal->insertBatch($allBookings);
            }
        }

        $row = $this->surat_peminjaman
            ->join('users', 'surat_peminjaman.user_id = users.id')
            ->where('surat_peminjaman.id', $id)->first();
        // if ($row->verifikasi_verifikator ?? 0 != 0 && $row->verifikasi_departemen ?? 0 != 0 && (!in_array($row->surat_peminjamanatus, [-1, 3]))) {
        if (isset($data['status']) && (int)$data['status'] !== -1 && $row->verifikasi_verifikator ?? 0 != 0 && (!in_array($row->status, [-1, -2, 3]))) {
            $data['status'] = 2;
            $this->surat_peminjaman->update($id, ['status' => $data['status']]);
        }

        $db = \Config\Database::connect();
        if (isset($data['status'])) {
            switch ((int)$data['status']) {
                case -1:
                    // $this->surat_peminjaman->update($id, ['status' => $row->status + $data['status']]);
                    $this->surat_peminjaman->update($id, ['status' => -2]); // Status Ditolak
                    $db->query("UPDATE notifications SET status = 1 WHERE notification_message = ?", [$id]);
                    $this->surat_peminjaman->update($id, ['verifikasi_verifikator' => session('pegawai_id')]);
                    $this->recordVerifikasiLog($id, 'tolak', null, $data['komentar'] ?? null);

                    $validasi = (new ValidasiModel())->where('id', $id)->first();
                    if ($validasi) {
                        (new ValidasiModel())->delete($id);
                    }

                    // Send email notification for declined
                    $user = (new \App\Models\UserModel())->find($row->id);
                    if ($user && !empty($user->username)) {
                        try {
                            $email = \Config\Services::email();
                            $email->setFrom('noreply-mipa@ugm.ac.id', 'FMIPAUGM');
                            $email->setTo($user->username);
                            $email->setMailType('html');
                            $email->setSubject('[PENTING/IMPORTANT] Peminjaman Ruang Ditolak: ' . $row->nama_surat);
                            $email->setMessage('<html><body style="font-family: Arial, sans-serif; line-height: 1.6;">'
                                . 'Peminjaman ruang untuk kegiatan <b>' . $row->nama_surat . '</b> telah <b>DITOLAK</b>.' . ($row->komentar ? ' Dengan alasan: <b>' . $row->komentar : '') . '</b>.'
                                . '<br>Silakan cek sistem untuk detail lebih lanjut.' . '</body></html>');
                            $email->send();
                        } catch (\Throwable $e) {
                            log_message('error', 'Email decline error: ' . $e->getMessage());
                        }
                    }
                    break;
                case 1:
                    $pegawai = (new PegawaiModel())->find($row->penandatangan_pegawai_id ?? '');
                    break;
                case 2:
                    // Case 2 ini berarti surat sudah diverifikasi oleh verifikator
                    $db->query("UPDATE notifications SET status = 1 WHERE notification_message = ?", [$id]);
                    $nomorSuratModel = new \App\Models\NomorSuratModel();
                    $nomorSurat = $nomorSuratModel->generateNomorSuratPeminjaman(session('pegawai_id'), session('nama_departemen'));

                    $perihal = 'Peminjaman Ruang';
                    if (!empty($jadwals) && \App\Libraries\PeminjamanGedung::isKendaraanDinas($jadwals[0]->gedung_id ?? 0)) {
                        $perihal = 'Peminjaman Kendaraan Dinas';
                    }

                    $detailNomorSuratModel = new \App\Models\DetailNomorSuratModel();
                    $detailNomorSuratModel->saveDetailNomorSuratPeminjaman(
                        $nomorSurat,
                        $row->id,
                        $perihal
                    );

                    $this->surat_peminjaman->update($id, [
                        'no_surat_jawaban' => $nomorSurat,
                    ]);
                    $this->recordVerifikasiLog($id, 'setujui', null, $data['komentar'] ?? null);

                    // Send email notification for approved
                    $user = (new \App\Models\UserModel())->find($row->id);
                    if ($user && !empty($user->username)) {
                        try {
                            $email = \Config\Services::email();
                            $email->setFrom('noreply-mipa@ugm.ac.id', 'FMIPAUGM');
                            $email->setTo($user->username);
                            $email->setMailType('html');
                            $email->setSubject('[PENTING/IMPORTANT] Peminjaman Disetujui: ' . $row->nama_surat);
                            $email->setMessage('<html><body style="font-family: Arial, sans-serif; line-height: 1.6;">'
                                . 'Peminjaman untuk kegiatan <b>' . $row->nama_surat . '</b> telah <b>DISETUJUI</b>.' . ($row->komentar ? ' Dengan catatan: <b>' . $row->komentar : '') . '</b>.'
                                . '<br>Silakan cek sistem untuk detail lebih lanjut.' . '</body></html>');
                            $email->send();
                        } catch (\Throwable $e) {
                            log_message('error', 'Email approve error: ' . $e->getMessage());
                        }
                    }
                    $this->topdf($id, false, true);
                    break;
                // case 3:
                //     $arr = explode('/', $row->no_surat);
                //     $arr_klasifikasi = explode('.', $arr[4]);
                //     $kode_perihal = $arr_klasifikasi[0];
                //     array_shift($arr_klasifikasi);
                //     $kode_klasifikasi = implode('.', $arr_klasifikasi);
                //     $id_detail = date('ymdHis'); //substr(md5(date('YmdHis')), 0, 6);
                // (new DetailNomorSuratModel())->insert([
                //     'id'                => $id_detail,
                //     'no_surat'          => $row->no_surat,
                //     'perihal'           => $row->nama_surat,
                //     'penandatangan'     => $arr[2],
                //     'pengolah'          => $arr[3],
                //     'kode_perihal'      => $kode_perihal,
                //     'klasifikasi_surat' => $kode_klasifikasi,
                //     'tanggal_surat'     => $row->tanggal_pengajuan,
                //     'tujuan_surat'      => "Surat Tugas",
                //     'sifat_surat'       => "1",
                //     'user_id'           => $row->user_id
                // ]);
                // $db->query("INSERT INTO notifications
                //     select null, users.id, 'surat_peminjaman', 'surat', '0', now(), now() from users 
                //     where users.id = " . ($row->user_id ?? "''"));
                // $email = \Config\Services::email();
                // $email->setFrom('noreply-mipa@ugm.ac.id', 'FMIPAUGM');
                // $email->setTo($row->username);
                // $email->setSubject('Verifikasi Surat Baru');
                // $email->setMessage('Surat <a href="' . base_url("surattugas") . "?preview_id=$id" . '">' . $row->nama_surat . '</a> sudah terverifikasi.');
                // if (!$email->send())
                //     echo $email->printDebugger(['headers']);
                // break;
                default:
                    break;
            }
        }

        if ($this->request->getPost('action') == 'assign') {
            $verifikator_ids = $this->request->getPost('verifikator_ids');
            if (empty($verifikator_ids)) {
                $curr = $this->getCurrentVerifikator();
                $next = $curr ? $this->getNextVerifikator($curr->golongan) : null;
                if ($next) {
                    $verifikator_ids = [(string) $next->pegawai_id];
                }
            }
            if (!empty($verifikator_ids)) {
                $verifikator_ids = array_values(array_map('strval', (array) $verifikator_ids));
                $this->surat_peminjaman->update($id, [
                    'tembusan_ids' => json_encode($verifikator_ids),
                    'komentar'     => $data['komentar'] ?? ($row->komentar ?? null),
                ]);
                $this->recordVerifikasiLog(
                    $id,
                    'teruskan',
                    (int) $verifikator_ids[0],
                    $data['komentar'] ?? null
                );

                // delete notification from previous verifikator
                // change the status to 1
                $db->query("UPDATE notifications SET status = 1 WHERE notification_message = ?", [$id]);

                // insert notification to new verifikator
                foreach ($verifikator_ids as $verifikator_id) {
                    $user = $db->query("SELECT user_id FROM pegawais WHERE id = ?", [$verifikator_id])->getRow();
                    if ($user && $user->user_id) {
                        $db->query("INSERT INTO notifications
                            (id, user_id, notification_type, notification_message, status, created_at)
                            VALUES (null, ?, 'surat_peminjaman', ?, '0', now())", [$user->user_id, $id]);
                    }
                }

                session()->setFlashdata('success', 'Surat berhasil diteruskan ke verifikator lanjutan');
            } else {
                session()->setFlashdata('error', 'Pilih verifikator tujuan terlebih dahulu');
            }
            $redirectUrl = $this->request->getPost('redirect_to') === 'dashboard'
                ? site_url('suratpeminjaman/dashboard')
                : site_url('suratpeminjaman?tab=tabel');
            return redirect()->to($redirectUrl);
        }

        if (isset($data['biaya_total'])) {
            if ($data['biaya_total'] > 0) {
                $user = (new \App\Models\UserModel())->find($row->id);

                if ($user) {
                    $email = \Config\Services::email();
                    $email->setFrom('noreply-mipa@ugm.ac.id', 'FMIPAUGM');
                    $email->setTo($user->username);
                    $email->setMailType('html');
                    $email->setSubject('[PENTING/IMPORTANT] Pembayaran untuk Peminjaman Ruang / Payment for Room Booking: ' . $data['nama_surat']);
                    $email->setMessage('
                    <html>
                    <body style="font-family: Arial, sans-serif; line-height: 1.6;">
                        <h2 style="color: #1a3566;">FAKULTAS MATEMATIKA DAN ILMU PENGETAHUAN ALAM</h2>
                        <h3 style="color: #1a3566;">UNIVERSITAS GADJAH MADA</h3>
                        <hr>
                        
                        <h3>PEMBAYARAN PEMINJAMAN RUANG</h3>
                        
                        <p><strong>Yth. ' . $user->nama . ',</strong></p>
                        
                        <div style="background-color: #f9f9f9; padding: 15px; margin-bottom: 20px; border-left: 4px solid #1a3566;">
                            <p>Permintaan peminjaman ruang Anda dengan nomor "<strong>' . $data['no_surat'] . '</strong>" terkait "<strong>' . $data['perihal'] . '</strong>" untuk kegiatan "<strong>' . $data['nama_kegiatan'] . '</strong>" memerlukan pembayaran sebesar <strong>Rp ' . number_format($data['biaya_total'], 0, ',', '.') . '</strong>.</p>
                            
                            <p>Silakan selesaikan pembayaran untuk menyelesaikan proses peminjaman ruang. Dengan cara menghubungi:</p>
                            <ul>
                                <li>mipa@ugm.ac.id</li>
                            </ul>
                            <p>Alur pembayaran dan konfirmasi dapat dilakukan dengan menghubungi email di atas.</p>
                        </div>
                        
                        <hr style="border-top: 1px dashed #cccccc; margin: 30px 0;">
                        
                        <h3>ROOM BOOKING PAYMENT</h3>
                        <p><strong>Dear ' . $user->nama . ',</strong></p>
                                                
                        <div style="background-color: #f9f9f9; padding: 15px; margin-bottom: 20px; border-left: 4px solid #1a3566;">
                            <p>Your room booking request with number "<strong>' . $data['no_surat'] . '</strong>" related to "<strong>' . $data['perihal'] . '</strong>" for the activity "<strong>' . $data['nama_kegiatan'] . '</strong>" requires payment of <strong>Rp ' . number_format($data['biaya_total'], 0, ',', '.') . '</strong>.</p>
                            
                            <p>Please complete the payment to finalize your room booking process. Please contact:</p>
                            <ul>
                                <li>mipa@ugm.ac.id</li>
                            </ul>
                            <p>Payment procedures and confirmation can be done by contacting the email above.</p>
                        </div>
                        </div>
                        
                        <p style="margin-top: 20px;">Terima kasih / Thank you,<br>
                        <strong>FMIPA UGM</strong><br>
                        Sekip Utara BLS 21 Yogyakarta 55281<br>
                        Telp. (0274) 513339<br>
                        http://mipa.ugm.ac.id</p>
                    </body>
                    </html>
                    ');
                    $email->send();
                    $this->surat_peminjaman->update($id, ['status' => 5]);
                }
            }
        }
        session()->setFlashdata('success', 'Data berhasil disimpan');
        // if (isset($data['status'])) {
        //     if ($data['status'] == 'preview')
        //         session()->setFlashdata('preview', $id);
        // }
        $redirectUrl = $this->request->getPost('redirect_to') === 'dashboard'
            ? site_url('suratpeminjaman/dashboard')
            : site_url('suratpeminjaman?tab=tabel');
        return $this->response->redirect($redirectUrl);
    }

    public function approveWithoutNomor()
    {
        if (!session('logged_in')) {
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        $id = $this->request->getPost('surat_id');
        if (empty($id)) {
            session()->setFlashdata('error', 'ID surat tidak valid');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        $isVerifikator = in_array(session('id'), array_column($this->verifikator_users, 'id'));
        if (!$isVerifikator) {
            return view('errors/html/error_403');
        }

        $row = $this->surat_peminjaman->where('id', $id)->first();
        if (!$row) {
            session()->setFlashdata('error', 'Data surat tidak ditemukan');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        if (!in_array((int)$row->status, [1, 5], true)) {
            session()->setFlashdata('error', 'Status surat tidak dapat disetujui tanpa nomor');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        $currentVerifikator = null;
        foreach ($this->verifikator_users as $verifikatorUser) {
            if ((int)$verifikatorUser->id === (int)session('id')) {
                $currentVerifikator = $verifikatorUser;
                break;
            }
        }

        if (!$currentVerifikator) {
            return view('errors/html/error_403');
        }

        $db = \Config\Database::connect();
        $jadwal = $db->table('surat_peminjaman_jadwal spj')
            ->select('r.gedung_id')
            ->join('ruang r', 'r.id = spj.ruang_id', 'left')
            ->where('spj.surat_peminjaman_id', $id)
            ->orderBy('spj.id', 'ASC')
            ->get()
            ->getFirstRow();

        $allowedGedungIds = \App\Libraries\PeminjamanGedung::idsForDepartemen($currentVerifikator->departemen_id);

        $gedungMatch = !$jadwal || empty($jadwal->gedung_id) || in_array((int)$jadwal->gedung_id, $allowedGedungIds, true);

        $tembusanIds = [];
        if (!empty($row->tembusan_ids)) {
            $decodedTembusan = json_decode($row->tembusan_ids, true);
            if (is_array($decodedTembusan)) {
                $tembusanIds = array_values(array_filter(array_map('intval', $decodedTembusan)));
            }
        }

        $myPegawaiId = (int) (session('pegawai_id') ?: $currentVerifikator->pegawai_id);

        $canApprove = $gedungMatch && (
            ((int)$currentVerifikator->golongan === 1 && empty($tembusanIds)) ||
            (!empty($tembusanIds) && in_array($myPegawaiId, $tembusanIds, true))
        );

        if (!$canApprove) {
            return view('errors/html/error_403');
        }

        $komentar = $this->request->getPost('komentar');
        $updateData = [
            'status' => 2,
            'verifikasi_verifikator' => $myPegawaiId,
        ];
        if ($komentar !== null) {
            $updateData['komentar'] = $komentar;
        }

        $this->surat_peminjaman->update($id, $updateData);
        $this->recordVerifikasiLog($id, 'setujui_tanpa_nomor', null, $komentar);
        $db->query("UPDATE notifications SET status = 1 WHERE notification_message = ?", [$id]);

        // Ensure this quick-approval path never stores a generated validation PDF.
        (new ValidasiModel())->where('id', $id)->delete();

        session()->setFlashdata('success', 'Surat berhasil disetujui tanpa nomor surat jawaban');
        $redirectUrl = $this->request->getPost('redirect_to') === 'dashboard'
            ? site_url('suratpeminjaman/dashboard')
            : site_url('suratpeminjaman?tab=tabel');
        return redirect()->to($redirectUrl);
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

    public function delete($id)
    {
        if (!session('logged_in'))
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        $isPengelola = session('jenis_user') === 'admin'
            || in_array(session('id'), array_column($this->verifikator_users, 'id'));
        if (!$isPengelola && !$this->bolehUbahSendiri($this->surat_peminjaman->find($id))) {
            return $this->tolakAkses();
        }
        $db = \Config\Database::connect();
        // Mark related notifications as read/removed
        $db->query("UPDATE notifications SET status = 1 WHERE notification_message = ?", [$id]);
        $db->query("DELETE FROM mrbs_repeat WHERE id IN (SELECT repeat_id FROM surat_peminjaman_jadwal WHERE surat_peminjaman_id = ?)", [$id]);
        $this->jadwal->where('surat_peminjaman_id', $id)->delete();
        $this->surat_peminjaman->where('id', $id)->delete();
        $validasi = (new ValidasiModel())->where('id', $id)->first();
        if ($validasi) {
            (new ValidasiModel())->delete($id);
        }
        session()->setFlashdata('success', 'Data berhasil terhapus');
        $redirectUrl = $this->request->getPost('redirect_to') === 'dashboard'
            ? site_url('suratpeminjaman/dashboard')
            : site_url('suratpeminjaman?tab=tabel');
        return $this->response->redirect($redirectUrl);
    }

    private function bolehUbahSendiri($surat): bool
    {
        // status: -2 revisi, -1 ditolak, 0 draft, 1 diajukan, 2 ke atas sudah diverifikasi
        return $surat && ($surat->user->id ?? null) == session('id') && (int) $surat->status <= 1;
    }

    private function tolakAkses()
    {
        return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403'));
    }

    public function hapusDataKelas()
    {
        set_time_limit(300);

        $tanggal_hapus = $this->request->getPost('tanggal_hapus');

        if (empty($tanggal_hapus)) {
            session()->setFlashdata('danger', 'Tanggal harus dipilih');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        $db = \Config\Database::connect();

        $dateStart = $tanggal_hapus . ' 00:00:00';
        $dateEnd   = $tanggal_hapus . ' 23:59:59';

        $jadwalRows = $db->query("
            SELECT spj.id AS jadwal_id, spj.surat_peminjaman_id, spj.repeat_id
            FROM surat_peminjaman_jadwal spj
            INNER JOIN surat_peminjaman sp ON sp.id = spj.surat_peminjaman_id
            WHERE sp.status = 2
              AND (sp.no_surat_jawaban IS NULL OR sp.no_surat_jawaban = '')
              AND spj.tanggal_mulai_pinjam >= ?
              AND spj.tanggal_mulai_pinjam <= ?
        ", [$dateStart, $dateEnd])->getResult();

        if (empty($jadwalRows)) {
            session()->setFlashdata('danger', 'Tidak ada jadwal kelas yang memenuhi syarat untuk dihapus pada tanggal ' . $tanggal_hapus);
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        $jadwalIds = array_map(fn($r) => $r->jadwal_id, $jadwalRows);
        $deletedCount = count($jadwalIds);
        $escapedJadwalIds = implode(',', array_map(fn($id) => $db->escape($id), $jadwalIds));

        $db->query("DELETE FROM surat_peminjaman_jadwal WHERE id IN ($escapedJadwalIds)");

        $repeatIds = array_unique(array_filter(array_map(fn($r) => $r->repeat_id, $jadwalRows)));
        if (!empty($repeatIds)) {
            $escapedRepeatIds = implode(',', array_map(fn($id) => $db->escape($id), $repeatIds));
            $db->query("DELETE FROM mrbs_repeat WHERE id IN ($escapedRepeatIds)
                AND id NOT IN (SELECT repeat_id FROM surat_peminjaman_jadwal WHERE repeat_id IN ($escapedRepeatIds))");
        }

        $suratIds = array_unique(array_map(fn($r) => $r->surat_peminjaman_id, $jadwalRows));
        $escapedSuratIds = implode(',', array_map(fn($id) => $db->escape($id), $suratIds));
        $orphanedSurat = $db->query("
            SELECT sp.id FROM surat_peminjaman sp
            WHERE sp.id IN ($escapedSuratIds)
              AND NOT EXISTS (SELECT 1 FROM surat_peminjaman_jadwal spj WHERE spj.surat_peminjaman_id = sp.id)
        ")->getResult();

        $orphanCount = 0;
        if (!empty($orphanedSurat)) {
            $orphanIds = array_map(fn($r) => $r->id, $orphanedSurat);
            $escapedOrphanIds = implode(',', array_map(fn($id) => $db->escape($id), $orphanIds));
            $db->query("UPDATE notifications SET status = 1 WHERE notification_message IN ($escapedOrphanIds)");
            $db->query("DELETE FROM validasi WHERE id IN ($escapedOrphanIds)");
            $db->query("DELETE FROM surat_peminjaman WHERE id IN ($escapedOrphanIds)");
            $orphanCount = count($orphanIds);
        }

        $msg = "Berhasil menghapus {$deletedCount} jadwal pada tanggal {$tanggal_hapus}";
        if ($orphanCount > 0) {
            $msg .= " ({$orphanCount} peminjaman tanpa jadwal tersisa ikut dihapus)";
        }
        session()->setFlashdata('success', $msg);
        return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
    }

    public function suratpengajuan($id)
    {
        $row = $this->surat_peminjaman->find($id);
        if (!$row) {
            return $this->response->setStatusCode(404, 'Not Found');
        }
        $pdfBlobData = $row->surat_pengajuan;
        header('Content-Type: application/pdf');
        echo $pdfBlobData;
        exit;
    }

    public function suratjawaban($id)
    {
        $validasi = $this->validasi->where('id', $id)->first();
        if (!$validasi || empty($validasi->pdf)) {
            return $this->response->setStatusCode(404, 'Not Found');
        }
        header('Content-Type: application/pdf');
        echo $validasi->pdf;
        exit;
    }

    public function generatebooking($data)
    {
        $id = $data['id'];
        $ruang_id = $data['ruang_id'];
        $start_time = new \DateTime($data['tanggal_mulai_pinjam']);
        $end_time = new \DateTime($data['tanggal_selesai_pinjam']);
        $rep_opt = $data['rep_opt'] ?? '0000000';
        $end_date = new \DateTime($data['rep_end_date'] . '23:59:59');
        $rep_interval = $data['rep_interval'];
        $rep_type = $data['rep_type'];
        $repeat_id = $data['repeat_id'];

        $bookings = [];
        switch ($rep_type) {
            case '1':
                while ($start_time <= $end_date) {
                    // Add the current start and end times to the bookings array
                    $bookings[] = [
                        'surat_peminjaman_id'  => $id,
                        'ruang_id'             => $ruang_id,
                        'tanggal_mulai_pinjam' => $start_time->format('Y-m-d H:i'),
                        'tanggal_selesai_pinjam' => $end_time->format('Y-m-d H:i'),
                        'jam_mulai_pinjam' => $start_time->format('H:i'),
                        'jam_selesai_pinjam' => $end_time->format('H:i'),
                        'repeat_id' => $repeat_id,
                    ];

                    // Move the start and end times forward by the repeat interval (e.g., 2 days)
                    $start_time->modify('+' . $rep_interval . ' days');
                    $end_time->modify('+' . $rep_interval . ' days');
                }
                break;
            case '2':
                while ($start_time <= $end_date) {
                    $day_of_week = $start_time->format('w'); // 0 for Sunday, 6 for Saturday

                    // Check if the current day is a repeat day based on $rep_opt
                    if ($rep_opt[$day_of_week] == '1') {
                        $bookings[] = [
                            'surat_peminjaman_id'  => $id,
                            'ruang_id'             => $ruang_id,
                            'tanggal_mulai_pinjam' => $start_time->format('Y-m-d H:i'),
                            'tanggal_selesai_pinjam' => $end_time->format('Y-m-d H:i'),
                            'jam_mulai_pinjam' => $start_time->format('H:i'),
                            'jam_selesai_pinjam' => $end_time->format('H:i'),
                            'repeat_id' => $repeat_id,
                        ];
                    }

                    // Move the start and end times forward by 1 day
                    $start_time->modify('+1 day');
                    $end_time->modify('+1 day');

                    // If we've gone through a whole week, move forward by the repeat interval (e.g., 2 weeks)
                    if ($day_of_week == 6) { // If it's Saturday, jump to the next interval
                        $start_time->modify('+' . ($rep_interval - 1) . ' weeks');
                        $end_time->modify('+' . ($rep_interval - 1) . ' weeks');
                    }
                }
                break;
            case '3':
                $month_absolute = $data['month_absolute'];
                $month_relative = $data['month_relative'];
                while ($start_time <= $end_date) {
                    if (!empty($month_absolute)) {
                        // Opsi "Setiap tanggal"
                        if ($start_time->format('d') == $month_absolute) {
                            $bookings[] = [
                                'surat_peminjaman_id' => $id,
                                'ruang_id' => $ruang_id,
                                'tanggal_mulai_pinjam' => $start_time->format('Y-m-d H:i'),
                                'tanggal_selesai_pinjam' => $end_time->format('Y-m-d H:i'),
                                'jam_mulai_pinjam' => $start_time->format('H:i'),
                                'jam_selesai_pinjam' => $end_time->format('H:i'),
                                'repeat_id' => $repeat_id,
                            ];
                        }
                    } elseif (!empty($month_relative)) {
                        // Pisahkan nilai minggu relatif dan hari dari $month_relative
                        $relative_week = (int)$month_relative;  // Ambil bagian minggu relatif sebagai integer
                        $day_of_week = substr($month_relative, -2);  // Ambil bagian hari (SU, MO, dll.)
                        $days = [
                            'MO' => 'Mon',
                            'TU' => 'Tue',
                            'WE' => 'Wed',
                            'TH' => 'Thu',
                            'FR' => 'Fri',
                            'SA' => 'Sat',
                            'SU' => 'Sun'
                        ];
                        $day_of_week = $days[$day_of_week];

                        // Opsi "Setiap hari"
                        $current_month = $start_time->format('Y-m');
                        // Tentukan tanggal berdasarkan minggu relatif positif atau negatif
                        if ($relative_week > 0) {
                            // Minggu relatif positif (misal: 2SU)
                            $week_day_check = new \DateTime("first day of {$current_month}"); // Ambil hari pertama bulan ini
                            $week_day_check->modify("next {$day_of_week}"); // Pindah ke hari yang ditentukan
                            $week_day_check->modify("+" . ($relative_week - 1) . " weeks"); // Tambahkan jumlah minggu
                        } else {
                            // Minggu relatif negatif (misal: -2SU)
                            $week_day_check = new \DateTime("last day of {$current_month}"); // Ambil hari terakhir bulan ini
                            $week_day_check->modify("last {$day_of_week}"); // Pindah ke hari yang ditentukan
                            $week_day_check->modify("{$relative_week} weeks"); // Kurangi jumlah minggu
                        }

                        // Hitung minggu relatifnya
                        $week_day_check->modify(($relative_week - ($relative_week > 0 ? 1 : 0)) . " week");


                        // Pastikan tanggal tersebut ada di bulan yang sama
                        if ($week_day_check->format('m') == $start_time->format('m') && $start_time->format('Y-m-d') == $week_day_check->format('Y-m-d')) {
                            $bookings[] = [
                                'surat_peminjaman_id' => $id,
                                'ruang_id' => $ruang_id,
                                'tanggal_mulai_pinjam' => $start_time->format('Y-m-d H:i'),
                                'tanggal_selesai_pinjam' => $end_time->format('Y-m-d H:i'),
                                'jam_mulai_pinjam' => $start_time->format('H:i'),
                                'jam_selesai_pinjam' => $end_time->format('H:i'),
                                'repeat_id' => $repeat_id,
                            ];
                        }
                    }

                    // Tambahkan 1 hari untuk lanjut ke hari berikutnya
                    $start_time->modify('+1 day');
                    $end_time->modify('+1 day');

                    // Jika sudah mencapai akhir bulan, lompat ke interval berikutnya
                    if ($start_time->format('d') == '01') {
                        $start_time->modify("+" . ($rep_interval - 1) . " month");
                        $end_time->modify("+" . ($rep_interval - 1) . " month");
                    }
                }
                break;
            case '4':
                while ($start_time <= $end_date) {
                    // Add the current start and end times to the bookings array
                    $bookings[] = [
                        'surat_peminjaman_id'  => $id,
                        'ruang_id'             => $ruang_id,
                        'tanggal_mulai_pinjam' => $start_time->format('Y-m-d H:i'),
                        'tanggal_selesai_pinjam' => $end_time->format('Y-m-d H:i'),
                        'jam_mulai_pinjam' => $start_time->format('H:i'),
                        'jam_selesai_pinjam' => $end_time->format('H:i'),
                        'repeat_id' => $repeat_id,
                    ];

                    // Move the start and end times forward by the repeat interval (e.g., 2 years)
                    $start_time->modify('+' . $rep_interval . ' years');
                    $end_time->modify('+' . $rep_interval . ' years');
                }
                break;
            default:
                $bookings[] = [
                    'surat_peminjaman_id'  => $id,
                    'ruang_id'             => $ruang_id,
                    'tanggal_mulai_pinjam' => $start_time->format('Y-m-d H:i'),
                    'tanggal_selesai_pinjam' => $end_time->format('Y-m-d H:i'),
                    'jam_mulai_pinjam' => $start_time->format('H:i'),
                    'jam_selesai_pinjam' => $end_time->format('H:i'),
                    'repeat_id' => null,
                ];
                break;
        }
        return $bookings;
    }

    public function cekbentrok()
    {
        $data = $this->request->getPost();
        if (empty($data)) {
            $data = $this->request->getGet();
        }

        $ruang_ids = [];
        if (!empty($data['ruang_ids']) && is_array($data['ruang_ids'])) {
            $ruang_ids = $data['ruang_ids'];
        } elseif (!empty($data['ruang_id'])) {
            $ruang_ids = is_array($data['ruang_id']) ? $data['ruang_id'] : [$data['ruang_id']];
        }

        $tanggal_mulai = $data['tanggal_mulai'] ?? null;
        $tanggal_selesai = $data['tanggal_selesai'] ?? null;
        $jam_mulai = $data['jam_mulai'] ?? null;
        $jam_selesai = $data['jam_selesai'] ?? null;
        $rep_type = $data['rep_type'] ?? '0';
        $rep_opt = $data['rep_opt'] ?? '0000000';
        $rep_end_date = $data['rep_end_date'] ?? null;
        $rep_interval = $data['rep_interval'] ?? 1;
        $month_absolute = $data['month_absolute'] ?? '';
        $month_relative = $data['month_relative'] ?? '';

        $bentrok = [];
        $db = \Config\Database::connect();

        foreach ($ruang_ids as $ruang_id) {
            // Generate all dates based on repetition type
            $dates_to_check = $this->generateRepetitionDates(
                $tanggal_mulai,
                $tanggal_selesai,
                $jam_mulai,
                $jam_selesai,
                $rep_type,
                $rep_opt,
                $rep_end_date,
                $rep_interval,
                $month_absolute,
                $month_relative
            );

            // Check each date for conflicts
            foreach ($dates_to_check as $date_range) {
                $start_time = $date_range['start_time'];
                $end_time = $date_range['end_time'];

                $sql = "
                    SELECT COUNT(1) AS count
                    FROM entry e
                    JOIN surat_peminjaman_jadwal spj ON e.id = spj.id
                    JOIN surat_peminjaman sp ON spj.surat_peminjaman_id = sp.id
                    WHERE e.room_id = ?
                    AND (
                        (? < e.end_time AND ? > e.start_time)
                    )
                    AND sp.status >= 0
                ";
                $query = $db->query($sql, [$ruang_id, $start_time, $end_time]);
                $count = (int) $query->getRow()->count;
                if ($count > 0) {
                    $ruang = $db->query("SELECT nama_ruang FROM ruang WHERE id = ?", [$ruang_id])->getRow();
                    $ruang_name = $ruang && isset($ruang->nama_ruang) ? $ruang->nama_ruang : $ruang_id;
                    if (!in_array($ruang_name, $bentrok)) {
                        $bentrok[] = $ruang_name;
                    }
                    break; // No need to check further dates for this room
                }
            }
        }

        if (count($bentrok) > 0) return $this->response->setJSON([
            'bentrok' => $bentrok,
        ]);
        else return $this->response->setJSON(false);
    }

    private function generateRepetitionDates($tanggal_mulai, $tanggal_selesai, $jam_mulai, $jam_selesai, $rep_type, $rep_opt, $rep_end_date, $rep_interval, $month_absolute, $month_relative)
    {
        $dates = [];
        
        // If no repetition, just return the single date
        if ($rep_type == '0' || empty($rep_end_date)) {
            $start = $tanggal_mulai . ' ' . $jam_mulai;
            $end = $tanggal_selesai . ' ' . $jam_selesai;
            return [[
                'start_time' => strtotime($start),
                'end_time' => strtotime($end)
            ]];
        }

        $start_time = new \DateTime($tanggal_mulai . ' ' . $jam_mulai);
        $end_time = new \DateTime($tanggal_selesai . ' ' . $jam_selesai);
        $end_date = new \DateTime($rep_end_date . ' 23:59:59');
        $duration = $start_time->diff($end_time);

        switch ($rep_type) {
            case '1': // Daily repetition
                while ($start_time <= $end_date) {
                    $dates[] = [
                        'start_time' => $start_time->getTimestamp(),
                        'end_time' => $end_time->getTimestamp()
                    ];
                    $start_time->modify('+' . $rep_interval . ' days');
                    $end_time->modify('+' . $rep_interval . ' days');
                }
                break;

            case '2': // Weekly repetition
                while ($start_time <= $end_date) {
                    $day_of_week = $start_time->format('w'); // 0 for Sunday, 6 for Saturday

                    // Check if the current day is a repeat day based on $rep_opt
                    if ($rep_opt[$day_of_week] == '1') {
                        $dates[] = [
                            'start_time' => $start_time->getTimestamp(),
                            'end_time' => $end_time->getTimestamp()
                        ];
                    }

                    // Move forward by 1 day
                    $start_time->modify('+1 day');
                    $end_time->modify('+1 day');

                    // If we've gone through a whole week, jump to next interval
                    if ($day_of_week == 6 && $rep_interval > 1) {
                        $start_time->modify('+' . ($rep_interval - 1) . ' weeks');
                        $end_time->modify('+' . ($rep_interval - 1) . ' weeks');
                    }
                }
                break;

            case '3': // Monthly repetition
                while ($start_time <= $end_date) {
                    if (!empty($month_absolute)) {
                        // Specific date of month
                        if ($start_time->format('d') == $month_absolute) {
                            $dates[] = [
                                'start_time' => $start_time->getTimestamp(),
                                'end_time' => $end_time->getTimestamp()
                            ];
                        }
                    } elseif (!empty($month_relative)) {
                        // Relative day (e.g., 2nd Monday)
                        $relative_week = (int)$month_relative;
                        $day_of_week = substr($month_relative, -2);
                        $days = ['MO' => 'Mon', 'TU' => 'Tue', 'WE' => 'Wed', 'TH' => 'Thu', 'FR' => 'Fri', 'SA' => 'Sat', 'SU' => 'Sun'];
                        $day_of_week = $days[$day_of_week] ?? 'Mon';

                        $current_month = $start_time->format('Y-m');
                        if ($relative_week > 0) {
                            $week_day_check = new \DateTime("first day of {$current_month}");
                            $week_day_check->modify("next {$day_of_week}");
                            $week_day_check->modify("+" . ($relative_week - 1) . " weeks");
                        } else {
                            $week_day_check = new \DateTime("last day of {$current_month}");
                            $week_day_check->modify("last {$day_of_week}");
                            $week_day_check->modify("{$relative_week} weeks");
                        }

                        if ($week_day_check->format('m') == $start_time->format('m') && 
                            $start_time->format('Y-m-d') == $week_day_check->format('Y-m-d')) {
                            $dates[] = [
                                'start_time' => $start_time->getTimestamp(),
                                'end_time' => $end_time->getTimestamp()
                            ];
                        }
                    }

                    $start_time->modify('+1 day');
                    $end_time->modify('+1 day');

                    // Jump to next month interval if we hit day 1
                    if ($start_time->format('d') == '01' && $rep_interval > 1) {
                        $start_time->modify("+" . ($rep_interval - 1) . " month");
                        $end_time->modify("+" . ($rep_interval - 1) . " month");
                    }
                }
                break;

            case '4': // Yearly repetition
                while ($start_time <= $end_date) {
                    $dates[] = [
                        'start_time' => $start_time->getTimestamp(),
                        'end_time' => $end_time->getTimestamp()
                    ];
                    $start_time->modify('+' . $rep_interval . ' years');
                    $end_time->modify('+' . $rep_interval . ' years');
                }
                break;
        }

        return $dates;
    }

    public function getImageUrls()
    {
        $penandatangan = $this->penandatangan->getGambarUrl();
        return array_column($penandatangan, 'gambar_url');
    }
    public function getRandomImage($imageUrls)
    {
        if (empty($imageUrls)) {
            return null; // Jika tidak ada URL gambar
        }

        // Memilih URL gambar secara acak dari daftar URL gambar
        $randomImageUrl = $imageUrls[array_rand($imageUrls)];

        // Mengambil data gambar dan mengonversinya menjadi base64
        $imageData = base64_encode(file_get_contents($randomImageUrl));

        // Membuat URL gambar dari data base64
        $imageSrc = 'data:image/jpeg;base64,' . $imageData;

        return $imageSrc;
    }
    public function getTandaTangan($pegawai_id)
    {
        $basePath = FCPATH . 'img/';

        // Determine which subfolder to use based on pegawai_id
        switch ($pegawai_id) {
            case 43:
                $folder = 'kuwatTTD';
                break;
            case 129:
                $folder = 'rotoTTD';
                break;
            case 73:
                $folder = 'rezaTTD';
                break;
            case 200:
                $folder = 'wiwitTTD';
                break;
            case 162:
                $folder = 'fajarTTD';
                break;
            case 379:
                $folder = 'choliqTTD';
                break;
            default:
                $folder = 'choliqTTD';
                break;
        }
        $imagePattern = $basePath . $folder . '/*.{jpg,jpeg,png,gif}';
        $imageUrls = glob($imagePattern, GLOB_BRACE);

        if (empty($imageUrls)) {
            log_message('error', 'No images found in ' . $folder);
            return null;
        }

        // Select a random image
        $randomImage = $imageUrls[array_rand($imageUrls)];

        // Convert the image to a data URL
        try {
            $imageData = base64_encode(file_get_contents($randomImage));
            $extension = pathinfo($randomImage, PATHINFO_EXTENSION);
            $imageSrc = 'data:image/' . $extension . ';base64,' . $imageData;
            return $imageSrc;
        } catch (\Exception $e) {
            log_message('error', 'Failed to read image: ' . $e->getMessage());
            return null;
        }
    }

    public function topdf($id, $download = false, $returnBinary = false)
    {
        ini_set('memory_limit', '128M');
        $document = $this->surat_peminjaman->where('id', $id)->first();
        if (!$document || $document->status != 2) {
            // Return a clear error message instead of the PDF
            return '';
        }

        $existingValidasi = $this->validasi->where('id', $id)->first();
        if ($existingValidasi && !empty($existingValidasi->pdf)) {
            if ($returnBinary) {
                return $existingValidasi->pdf;
            }
            $this->response->setHeader('Content-Type', 'application/pdf');
            if ($download) {
                $this->response->setHeader('Content-Disposition', 'attachment; filename="surat_peminjaman_' . $id . '.pdf"');
            }
            echo $existingValidasi->pdf;
            exit;
        }

        $filename = date('y-m-d_H.i.s') . '-surat_peminjaman';

        $dompdf  = new Dompdf();
        $d       = "Untuk cek validasi surat, silakah buka alamat berikut:\nhttps://mipa.ugm.ac.id/validasi-surat/\n\nKode surat: " . $id;
        $qr      = (new QRCode)->render($d);
        $qr_note = "<br><i><b>Dokumen ini telah ditandatangani secara elektronik. Verifikasi keabsahan dokumen dapat dilakukan dengan scan QR code berikut.</b></i>";

        // // load HTML content
        $data['row'] = $this->surat_peminjaman->where('id', $id)->first();
        $data['jadwals'] = $this->jadwal->join('ruang', 'ruang.id = ruang_id')->where('surat_peminjaman_id', $id)->findAll();

        // if (count($data['penandatangan']) > 0) {
        //     $data['penandatangan'] = $data['penandatangan'][0];
        // } else {
        //     $data['penandatangan'] = [];
        // }

        // Get penandatangan data with nama_publikasi from JabatanModel
        try {
            if (!empty($data['row']->verifikasi_verifikator)) {
                $db = \Config\Database::connect();
                if ($db->tableExists('jabatan')) {
                    $isExist = $db->table('penandatangan')
                        ->where('pegawai_id', $data['row']->verifikasi_verifikator)
                        ->countAllResults() > 0;

                    $pegawai_user_id = $db->table('jabatan')
                        ->select('jabatan.pegawai_user_id')
                        ->where('jabatan.pegawai_jabatan_id', $data['row']->verifikasi_verifikator)
                        ->get()
                        ->getRow();

                    if (!$isExist) {
                        $penandatanganMap = [
                            '1' => '385',
                            '2' => '386',
                            '3' => '387',
                            '4' => '388',
                            '5' => '379',
                            '6' => '379',
                            '7' => '379',
                            '8' => '379',
                        ];
                        $verifikatorPertama = $db->table('pegawais')
                            ->select('pegawais.departemen_id')
                            ->where('pegawais.id', $data['row']->verifikasi_verifikator)
                            ->get()
                            ->getRow();

                        $pegawai_user_id = $db->table('jabatan')
                            ->select('jabatan.pegawai_user_id')
                            ->where('jabatan.pegawai_jabatan_id', $penandatanganMap[$verifikatorPertama->departemen_id ?? '5'] ?? '379')
                            ->get()
                            ->getRow();
                    }
                    $verifikator = $db->table('jabatan')
                        ->select('jabatan.*, pegawais.nama_publikasi, pegawais.nip')
                        ->join('pegawais', 'pegawais.id = jabatan.pegawai_user_id', 'left')
                        ->where('jabatan.pegawai_user_id', $pegawai_user_id->pegawai_user_id ?? 0)
                        ->get()
                        ->getRow();
                    $data['penandatangan'] = (object)[
                        'label' => $verifikator->nama_jabatan ?? '',
                        'nama_publikasi' => $verifikator->nama_publikasi ?? '',
                        'nip' => $verifikator->nip ?? '',
                        'ttd' => $this->getTandaTangan($verifikator->pegawai_jabatan_id ?? ''),
                    ];
                } else {
                    $pegawaiVerif = $db->table('pegawais')
                        ->select('pegawais.*, users.nama')
                        ->join('users', 'users.id = pegawais.user_id', 'left')
                        ->where('pegawais.id', $data['row']->verifikasi_verifikator)
                        ->get()
                        ->getRow();
                    $data['penandatangan'] = (object)[
                        'label' => $pegawaiVerif->jabatan ?? 'Verifikator',
                        'nama_publikasi' => $pegawaiVerif->nama_publikasi ?? ($pegawaiVerif->nama ?? ''),
                        'nip' => $pegawaiVerif->nip ?? '',
                        'ttd' => $this->getTandaTangan($data['row']->verifikasi_verifikator),
                    ];
                }
            } else {
                $data['penandatangan'] = (object)[
                    'label' => '',
                    'nama_publikasi' => 'TIDAK DIKETAHUI',
                    'nip' => '',
                    'ttd' => '',
                ];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching penandatangan data: ' . $e->getMessage());
            $data['penandatangan'] = (object)[
                'label' => '',
                'nama_publikasi' => 'TIDAK DIKETAHUI',
                'nip' => '',
                'ttd' => '',
            ];
        }

        $data['qr']      = $qr;
        $data['qr_note'] = $qr_note;

        $dompdf->getOptions()->setChroot(FCPATH);


        // return view('surat-tugas/print', $data);
        // exit;

        $dompdf->loadHtml(view('surat-peminjaman/print', $data));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        if ($returnBinary) {
            $pdf = $dompdf->output();
            $this->saveValidatedPdfIfMissing($id, $pdf);
            return $pdf;
        }

        $this->saveValidatedPdfIfMissing($id, $dompdf->output());
        $dompdf->stream("$filename.pdf", ['Attachment' => $download]);
        exit;
    }

    protected function saveValidatedPdfIfMissing(string $id, string $pdf): void
    {
        $existing = $this->validasi->find($id);
        if (!$existing) {
            $this->validasi->insert([
                'id'  => $id,
                'pdf' => $pdf,
            ]);
        } elseif (empty($existing->pdf)) {
            $this->validasi->update($id, ['pdf' => $pdf]);
        }
    }

    public function download($id)
    {
        $document = $this->surat_peminjaman->where('id', $id)->first();
        if (!$document || $document->status != 2) {
            return;
        }

        $validasi = (new \App\Models\ValidasiModel())->find($id);
        if ($validasi && !empty($validasi->pdf)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $id . '-surat_jawaban.pdf"');
            echo $validasi->pdf;
            exit;
        }
        
        // If no validasi PDF exists, generate from topdf
        $this->topdf($id, true);
    }

    public function importjadwalujian()
    {
        set_time_limit(300);
        $file = $this->request->getFile('exam_schedule_file');
        if (!$file || !$file->isValid()) {
            session()->setFlashdata('error', 'File Excel harus diupload');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }
        $extension = $file->getClientExtension();
        if (!in_array($extension, ['xls', 'xlsx'])) {
            session()->setFlashdata('error', 'File harus berformat .xls atau .xlsx');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        try {
            $excelData = $this->parseExcelJadwalUjian($file->getTempName());

            if (empty($excelData)) {
                session()->setFlashdata('error', 'Tidak ada data jadwal ujian yang valid ditemukan dalam file Excel');
                return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
            }
            
            // Process and save the exam schedule data
            return $this->processImportExamData($excelData);
            
        } catch (\Exception $e) {
            session()->setFlashdata('error', 'Gagal membaca file Excel: ' . $e->getMessage());
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }
    }

    public function importjadwalkelas()
    {
        set_time_limit(300);
        if ($this->request->getMethod() === 'post') {
            $tahun = $this->request->getPost('tahun');
            $semester = $this->request->getPost('semester');
            $file = $this->request->getFile('excel_file');

            if (!$tahun || !$semester) {
                session()->setFlashdata('error', 'Tahun dan semester harus dipilih');
                return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
            }

            if (!$file || !$file->isValid()) {
                session()->setFlashdata('error', 'File Excel harus diupload');
                return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
            }

            $extension = $file->getClientExtension();
            if (!in_array($extension, ['xls', 'xlsx'])) {
                session()->setFlashdata('error', 'File harus berformat .xls atau .xlsx');
                return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
            }

            $tahun_semester = $tahun . $semester;
            
            // Determine date range based on semester
            if ($semester == '1') {
                $start_date = new \DateTime("$tahun-08-01");
                $end_date = new \DateTime("$tahun-12-31");
            } else {
                $next_year = (int)$tahun + 1;
                $start_date = new \DateTime("$next_year-02-01");
                $end_date = new \DateTime("$next_year-06-30");
            }

            // Delete existing imported data
            $db = \Config\Database::connect();
            $deleted_count = $this->surat_peminjaman
                ->like('no_surat', 'IMPORT-KELAS-' . $tahun_semester)
                ->countAllResults(false);

            $db->query("
                DELETE mrbs_repeat, surat_peminjaman_jadwal, surat_peminjaman 
                FROM surat_peminjaman
                LEFT JOIN surat_peminjaman_jadwal ON surat_peminjaman.id = surat_peminjaman_jadwal.surat_peminjaman_id
                LEFT JOIN mrbs_repeat ON surat_peminjaman_jadwal.repeat_id = mrbs_repeat.id
                WHERE surat_peminjaman.no_surat LIKE ?
            ", ['IMPORT-KELAS-' . $db->escapeLikeString($tahun_semester) . '%']);

            // Parse Excel
            try {
                $excelData = $this->parseExcelJadwal($file->getTempName());
            } catch (\Exception $e) {
                session()->setFlashdata('error', 'Gagal membaca file Excel: ' . $e->getMessage());
                return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
            }

            return $this->processImportData($excelData, $tahun_semester, $start_date, $end_date, $deleted_count, true);
        }

        // Handle database import (GET request)
        $tahun_semester = $this->request->getGet('tahun_semester');

        if (empty($tahun_semester)) {
            session()->setFlashdata('error', 'Tahun semester harus dipilih');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        if (!class_exists(\App\Models\ApiMengajarRawModel::class)) {
            session()->setFlashdata('error', 'Impor jadwal kelas dari sistem akademik belum tersedia. Gunakan impor berkas Excel.');
            return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
        }

        // Parse tahun_semester: 20241 = 2024/2025 Gasal, 20252 = 2025/2026 Genap
        $year = substr($tahun_semester, 0, 4);
        $semester = substr($tahun_semester, 4, 1);

        // Determine date range based on semester
        if ($semester == '1') {
            // Gasal: August to December
            $start_date = new \DateTime("$year-08-01");
            $end_date = new \DateTime("$year-12-31");
        } else {
            // Genap: February to June (next year)
            $next_year = (int)$year + 1;
            $start_date = new \DateTime("$next_year-02-01");
            $end_date = new \DateTime("$next_year-06-30");
        }

        // Delete existing imported data for this semester (batch operation)
        $db = \Config\Database::connect();

        // Get count of existing imports for reporting
        $deleted_count = $this->surat_peminjaman
            ->like('no_surat', 'IMPORT-KELAS-' . $tahun_semester)
            ->countAllResults(false);

        // Batch delete all related data in one query
        $db->query("
            DELETE mrbs_repeat, surat_peminjaman_jadwal, surat_peminjaman 
            FROM surat_peminjaman
            LEFT JOIN surat_peminjaman_jadwal ON surat_peminjaman.id = surat_peminjaman_jadwal.surat_peminjaman_id
            LEFT JOIN mrbs_repeat ON surat_peminjaman_jadwal.repeat_id = mrbs_repeat.id
            WHERE surat_peminjaman.no_surat LIKE ?
        ", ['IMPORT-KELAS-' . $db->escapeLikeString($tahun_semester) . '%']);

        // Get all class schedules for this semester
        $jadwal_kelas_list = (new \App\Models\ApiMengajarRawModel())
            ->select('matkul, kelas, jadwal_kuliah')
            ->distinct()
            ->where('tahun_semester', $tahun_semester)
            ->where('rumpun_nama', '[GABUNG] S1 MIPA')
            ->where('jadwal_kuliah IS NOT NULL')
            ->asObject()
            ->findAll();

        return $this->processImportData($jadwal_kelas_list, $tahun_semester, $start_date, $end_date, $deleted_count, false);
    }

    private function parseJadwalKuliah($schedule)
    {
        // Pattern: "Senin, 11:30 - 14:00 Ruang S1.202"
        $pattern = '/^(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu),?\s*(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})\s*(?:Ruang\s+)?(.+)$/i';

        if (preg_match($pattern, $schedule, $matches)) {
            $hari_map = [
                'Minggu' => 0,
                'Senin' => 1,
                'Selasa' => 2,
                'Rabu' => 3,
                'Kamis' => 4,
                'Jumat' => 5,
                'Sabtu' => 6,
            ];

            $hari_name = ucfirst(strtolower($matches[1]));
            $hari_index = $hari_map[$hari_name] ?? null;

            if ($hari_index === null) return null;

            // Create rep_opt for weekly repeat (1 for the specific day, 0 for others)
            $rep_opt = '0000000';
            $rep_opt_array = str_split($rep_opt);
            $rep_opt_array[$hari_index] = '1';
            $rep_opt = implode('', $rep_opt_array);

            return [
                'hari' => $hari_name,
                'hari_index' => $hari_index,
                'jam_mulai' => $matches[2],
                'jam_selesai' => $matches[3],
                'ruang' => trim($matches[4]),
                'rep_opt' => $rep_opt,
            ];
        }

        return null;
    }

    private function findMatchingRuang($ruang_name, $ruangModel)
    {
        $clean_name = preg_replace('/^(Ruang\s+|R\.\s*)/i', '', trim($ruang_name));

        // Try exact match
        $ruang = $ruangModel->like('nama_ruang', $clean_name, 'both')->first();
        if ($ruang) return $ruang;

        // Try partial match
        $ruang = $ruangModel->like('nama_ruang', $clean_name)->first();
        if ($ruang) return $ruang;

        if ($ruangModel->db->fieldExists('kode_internal', 'ruang')) {
            $ruang = $ruangModel->like('kode_internal', $clean_name, 'both')->first();
            if ($ruang) return $ruang;
        }

        // Handle "Kelas XXX" -> "S1.XXX" pattern
        if (preg_match('/Kelas\s+(\d+)/i', $clean_name, $matches)) {
            foreach (['S1', 'S2', 'S3'] as $building) {
                $ruang = $ruangModel->like('nama_ruang', $building . '.' . $matches[1])->first();
                if ($ruang) return $ruang;
            }
        }

        // Try room number only
        if (preg_match('/(\d{3,})/', $clean_name, $matches)) {
            $ruang = $ruangModel->like('nama_ruang', $matches[1])->first();
            if ($ruang) return $ruang;
        }

        // Try parts separated by dots
        $parts = explode('.', $clean_name);
        if (count($parts) > 1) {
            foreach ($parts as $part) {
                if (strlen($part) >= 3) {
                    $ruang = $ruangModel->like('nama_ruang', trim($part))->first();
                    if ($ruang) return $ruang;
                }
            }
        }

        return null;
    }

    private function getFirstBookingDate($start_date, $hari_name)
    {
        $hari_map = [
            'Minggu' => 'Sunday',
            'Senin' => 'Monday',
            'Selasa' => 'Tuesday',
            'Rabu' => 'Wednesday',
            'Kamis' => 'Thursday',
            'Jumat' => 'Friday',
            'Sabtu' => 'Saturday',
        ];

        $english_day = $hari_map[$hari_name] ?? 'Monday';

        $date = clone $start_date;

        // If start_date is already on the target day, use it
        if ($date->format('l') === $english_day) {
            return $date;
        }

        // Otherwise, find the next occurrence of that day
        $date->modify("next $english_day");

        return $date;
    }

    private function parseExcelJadwalUjian($filePath)
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        $data = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $jadwal_text = trim($worksheet->getCell('A' . $row)->getValue() ?? '');
            if (empty($jadwal_text)) continue;

            if (preg_match('/(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)/i', $jadwal_text)) {
                $matkul = trim($worksheet->getCell('C' . $row)->getValue() ?? '');
                $kelas = trim($worksheet->getCell('F' . $row)->getValue() ?? '');

                $lines = explode("\n", $jadwal_text);
                $current_schedule = [];
                
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    
                    if (preg_match('/(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)/i', $line)) {
                        // If we have a previous schedule, save it
                        if (!empty($current_schedule['day_date'])) {
                            $data[] = array_merge($current_schedule, [
                                'matkul' => $matkul,
                                'kelas' => $kelas,
                            ]);
                        }
                        
                        // Start new schedule
                        $current_schedule = [
                            'day_date' => $line,
                            'time_range' => '',
                            'ruang' => '',
                            'jadwal' => $jadwal_text,
                        ];
                    }
                    // Line with time range (HH:MM-HH:MM)
                    elseif (preg_match('/\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2}/', $line)) {
                        $current_schedule['time_range'] = $line;
                    }
                    // Line with room info
                    elseif (preg_match('/ruang/i', $line)) {
                        // Extract room name from "Ruang: Ruang Kelas 101 ( 40 Mhs )"
                        if (preg_match('/ruang:\s*(.+?)(?:\s*\(|$)/i', $line, $matches)) {
                            $current_schedule['ruang'] = trim($matches[1]);
                        }
                    }
                }
                
                // Don't forget the last schedule in the cell
                if (!empty($current_schedule['day_date'])) {
                    $data[] = array_merge($current_schedule, [
                        'matkul' => $matkul,
                        'kelas' => $kelas,
                    ]);
                }
            }
        }

        return $data;
    }

    private function processImportExamData($excelData)
    {
        $db = \Config\Database::connect();
        $ruangModel = new \App\Models\RuangModel();
        $imported_count = 0;
        $error_count = 0;
        $errors = [];

        $all_surat_data = [];
        $all_booking_data = [];

        foreach ($excelData as $item) {
            try {
                // Parse date from day_date: "Jumat, 10-04-2026"
                if (empty($item['day_date']) || empty($item['time_range']) || empty($item['matkul'])) {
                    $error_count++;
                    $errors[] = "Data tidak lengkap: " . ($item['matkul'] ?? 'Unknown');
                    continue;
                }

                // Extract date from "Jumat, 10-04-2026"
                if (preg_match('/(\d{2})-(\d{2})-(\d{4})/', $item['day_date'], $date_matches)) {
                    $day = $date_matches[1];
                    $month = $date_matches[2];
                    $year = $date_matches[3];
                    $exam_date = "$year-$month-$day";
                } else {
                    $error_count++;
                    $errors[] = "Format tanggal tidak valid: " . $item['day_date'];
                    continue;
                }

                // Extract time from "07:30-09:30"
                if (preg_match('/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/', $item['time_range'], $time_matches)) {
                    $jam_mulai = $time_matches[1];
                    $jam_selesai = $time_matches[2];
                } else {
                    $error_count++;
                    $errors[] = "Format waktu tidak valid: " . $item['time_range'] . " untuk " . $item['matkul'];
                    continue;
                }

                // Find matching room
                $ruang = null;
                if (!empty($item['ruang'])) {
                    $ruang = $this->findMatchingRuang($item['ruang'], $ruangModel);
                }

                if (!$ruang) {
                    $error_count++;
                    $errors[] = "Ruang tidak ditemukan: " . ($item['ruang'] ?? 'Unknown') . " untuk " . $item['matkul'];
                    continue;
                }

                $exam_day_start = $exam_date . ' 00:00:00';
                $exam_day_end = $exam_date . ' 23:59:59';
                
                // Find all bookings for this room on the exam day
                $existing_bookings = $db->query("
                    SELECT DISTINCT sp.id, sp.user_id
                    FROM surat_peminjaman_jadwal spj
                    JOIN surat_peminjaman sp ON spj.surat_peminjaman_id = sp.id
                    WHERE spj.ruang_id = ?
                    AND spj.tanggal_mulai_pinjam >= ?
                    AND spj.tanggal_mulai_pinjam <= ?
                    AND sp.status NOT IN (-1, -2)
                ", [$ruang->id, $exam_day_start, $exam_day_end])->getResult();

                // Decline each existing booking
                foreach ($existing_bookings as $booking) {
                    $db->table('surat_peminjaman')
                        ->where('id', $booking->id)
                        ->update([
                            'status' => -2,
                            'komentar' => 'Ruangan digunakan untuk ujian',
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                    
                    $db->query("UPDATE notifications SET status = 1 WHERE notification_message = ?", [$booking->id]);
                }

                // Generate unique ID for surat_peminjaman
                $surat_id = $this->generateSuratId();

                // Create surat peminjaman data
                $kelas_info = !empty($item['kelas']) ? " - Kelas " . $item['kelas'] : "";
                $all_surat_data[] = [
                    'id' => $surat_id,
                    'nama_surat' => 'IMPORT UJIAN: ' . $item['matkul'] . $kelas_info,
                    'no_surat' => 'IMPORT-UJIAN-' . date('YmdHis'),
                    'user_id' => session('id'),
                    'tipe' => 'I',
                    'isi_surat' => $item['matkul'] . $kelas_info,
                    'status' => 2, 
                    'verifikasi_verifikator' => session('pegawai_id') ?? null,
                    'perihal' => 'Jadwal Ujian - ' . $item['matkul'] . $kelas_info,
                ];

                $all_booking_data[] = [
                    'surat_peminjaman_id' => $surat_id,
                    'ruang_id' => $ruang->id,
                    'tanggal_mulai_pinjam' => $exam_date . ' ' . $jam_mulai,
                    'tanggal_selesai_pinjam' => $exam_date . ' ' . $jam_selesai,
                    'jam_mulai_pinjam' => $jam_mulai,
                    'jam_selesai_pinjam' => $jam_selesai,
                    'repeat_id' => null, 
                ];

                $imported_count++;

            } catch (\Exception $e) {
                $error_count++;
                $errors[] = "Error processing " . ($item['matkul'] ?? 'Unknown') . ": " . $e->getMessage();
                log_message('error', 'Import exam error: ' . $e->getMessage());
            }
        }

        // Batch insert all data
        if (!empty($all_surat_data)) {
            $db->table('surat_peminjaman')->insertBatch($all_surat_data);
        }

        if (!empty($all_booking_data)) {
            $db->table('surat_peminjaman_jadwal')->insertBatch($all_booking_data);
        }

        $message = "Import jadwal ujian selesai! Berhasil: $imported_count, Gagal: $error_count";
        if (!empty($errors) && count($errors) <= 10) {
            $message .= "<br><br>Detail error:<br>- " . implode("<br>- ", array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= "<br>... dan " . (count($errors) - 10) . " error lainnya";
            }
        }

        session()->setFlashdata($error_count > 0 ? 'warning' : 'success', $message);
        return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
    }

    private function parseExcelJadwal($filePath)
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        $data = [];
        $jadwal_kuliah_col = '';
        $kode_mk_col = '';
        $nama_mk_col = '';
        $kelas_col = '';
        $header_row = 0;

        // Find header row by scanning first 10 rows
        for ($row = 1; $row <= min(10, $highestRow); $row++) {
            $cellB = strtolower(trim($worksheet->getCell('B' . $row)->getValue() ?? ''));
            $cellD = strtolower(trim($worksheet->getCell('D' . $row)->getValue() ?? ''));
            $cellE = strtolower(trim($worksheet->getCell('E' . $row)->getValue() ?? ''));
            
            // Check if this looks like a header row
            if ((stripos($cellB, 'jadwal') !== false && stripos($cellB, 'kuliah') !== false) ||
                (stripos($cellD, 'kode') !== false) ||
                (stripos($cellE, 'nama') !== false)) {
                
                // Found header, now identify columns
                for ($col = 'A'; $col <= 'L'; $col++) {
                    $headerValue = strtolower(trim($worksheet->getCell($col . $row)->getValue() ?? ''));
                    
                    if (stripos($headerValue, 'jadwal') !== false && stripos($headerValue, 'kuliah') !== false) {
                        $jadwal_kuliah_col = $col;
                    }
                    if (stripos($headerValue, 'kode') !== false && stripos($headerValue, 'mk') !== false) {
                        $kode_mk_col = $col;
                    }
                    if (stripos($headerValue, 'nama') !== false && stripos($headerValue, 'mk') !== false) {
                        $nama_mk_col = $col;
                    }
                    if ($headerValue === 'kelas') {
                        $kelas_col = $col;
                    }
                }
                
                $header_row = $row;
                break;
            }
        }

        if (empty($jadwal_kuliah_col) || $header_row == 0) {
            log_message('error', 'Excel import: Header not found');
            return $data;
        }

        // Process data rows - handle merged cells by caching values
        $last_kode_mk = '';
        $last_nama_mk = '';
        $last_kelas = '';
        
        for ($row = $header_row + 1; $row <= $highestRow; $row++) {
            $jadwal_text = trim($worksheet->getCell($jadwal_kuliah_col . $row)->getValue() ?? '');
            
            if (empty($jadwal_text)) continue;

            // Check if this row has a schedule (contains day name)
            if (preg_match('/(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)/i', $jadwal_text)) {
                // Read MK data from current row
                $kode_mk = !empty($kode_mk_col) ? trim($worksheet->getCell($kode_mk_col . $row)->getValue() ?? '') : '';
                $nama_mk = !empty($nama_mk_col) ? trim($worksheet->getCell($nama_mk_col . $row)->getValue() ?? '') : '';
                $kelas = !empty($kelas_col) ? trim($worksheet->getCell($kelas_col . $row)->getValue() ?? '') : '';
                
                // Handle merged cells: use cached values if current cell is empty
                if (empty($kode_mk) && !empty($last_kode_mk)) $kode_mk = $last_kode_mk;
                elseif (!empty($kode_mk)) $last_kode_mk = $kode_mk;
                
                if (empty($nama_mk) && !empty($last_nama_mk)) $nama_mk = $last_nama_mk;
                elseif (!empty($nama_mk)) $last_nama_mk = $nama_mk;
                
                if (empty($kelas) && !empty($last_kelas)) $kelas = $last_kelas;
                elseif (!empty($kelas)) $last_kelas = $kelas;
                
                // Next row should contain the room name
                $next_row = $row + 1;
                if ($next_row <= $highestRow) {
                    $room_text = trim($worksheet->getCell($jadwal_kuliah_col . $next_row)->getValue() ?? '');
                    
                    // Verify next row is room (not another schedule)
                    if (!empty($room_text) && !preg_match('/(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)/i', $room_text)) {
                        $room_text = preg_replace('/^Ruang\s+/i', '', $room_text);
                        $room_text = trim($room_text);
                        
                        if (!empty($room_text)) {
                            $data[] = [
                                'ruang' => $room_text,
                                'jadwal' => $jadwal_text,
                                'kode_mk' => $kode_mk,
                                'nama_mk' => $nama_mk,
                                'kelas' => $kelas,
                            ];
                        }
                        
                        $row++; // Skip the room row
                    }
                }
            }
        }

        return $data;
    }

    private function parseJadwalFromExcel($jadwal_text)
    {
        // Normalize whitespace (handle non-breaking spaces from Excel)
        $jadwal_text = preg_replace('/\xc2\xa0|\x{00a0}/u', ' ', $jadwal_text);
        $jadwal_text = preg_replace('/\s+/', ' ', trim($jadwal_text));
        
        // Parse format: "Senin, 19:15-20:55"
        $pattern = '/^(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu),?\s*(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/i';

        if (!preg_match($pattern, $jadwal_text, $matches)) {
            return null;
        }

        $hari_map = [
            'Minggu' => 0, 'Senin' => 1, 'Selasa' => 2, 'Rabu' => 3,
            'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6,
        ];

        $hari_name = ucfirst(strtolower($matches[1]));
        $hari_index = $hari_map[$hari_name] ?? null;

        if ($hari_index === null) return null;

        // Create rep_opt bitmask for weekly repeat
        $rep_opt = str_repeat('0', 7);
        $rep_opt[$hari_index] = '1';

        return [
            'hari' => $hari_name,
            'hari_index' => $hari_index,
            'jam_mulai' => $matches[2],
            'jam_selesai' => $matches[3],
            'rep_opt' => $rep_opt,
        ];
    }

    private function processImportData($dataList, $tahun_semester, $start_date, $end_date, $deleted_count, $isExcel = false)
    {
        $db = \Config\Database::connect();
        $ruangModel = new \App\Models\RuangModel();
        $imported_count = 0;
        $error_count = 0;
        $errors = [];

        $max_repeat_id = (int)$db->query("SELECT COALESCE(MAX(id), 0) as max_id FROM mrbs_repeat")->getRow()->max_id;

        $all_surat_data = [];
        $all_repeat_data = [];
        $all_booking_data = [];

        foreach ($dataList as $item) {
            if ($isExcel) {
                $ruang_name = $item['ruang'] ?? '';
                $jadwal = $item['jadwal'] ?? '';
                $matkul_code = $item['kode_mk'] ?? '';
                $matkul_name = $item['nama_mk'] ?? '';
                $kelas = $item['kelas'] ?? '';

                if (empty($ruang_name) || empty($jadwal)) {
                    $errors[] = "Baris dengan ruang/jadwal kosong dilewati";
                    $error_count++;
                    continue;
                }

                $parsed = $this->parseJadwalFromExcel($jadwal);
                if (!$parsed) {
                    $errors[] = "Gagal parse jadwal: $jadwal";
                    $error_count++;
                    continue;
                }

                $ruang = $this->findMatchingRuang($ruang_name, $ruangModel);
                if (!$ruang) {
                    $errors[] = "Ruang tidak ditemukan: {$ruang_name}";
                    $error_count++;
                    continue;
                }

                // Build display name with available data
                $display_parts = [];
                if (!empty($matkul_code)) $display_parts[] = $matkul_code;
                if (!empty($matkul_name)) $display_parts[] = $matkul_name;
                
                if (empty($display_parts)) {
                    $matkul_display = 'Jadwal Kelas';
                } else {
                    $matkul_display = implode(' - ', $display_parts);
                }
                
                // Add class info if available
                if (!empty($kelas)) {
                    $matkul_display .= ' (Kelas ' . $kelas . ')';
                }
            } else {
                // Database import
                $jadwal_kuliah = is_object($item) ? $item->jadwal_kuliah : $item['jadwal_kuliah'];
                $schedules = preg_split('/<br\s*\/?>/i', $jadwal_kuliah);

                foreach ($schedules as $schedule) {
                    $schedule = trim($schedule);
                    if (empty($schedule)) continue;

                    $parsed = $this->parseJadwalKuliah($schedule);
                    if (!$parsed) {
                        $errors[] = "Gagal parse: $schedule";
                        $error_count++;
                        continue;
                    }

                    $ruang = $this->findMatchingRuang($parsed['ruang'], $ruangModel);
                    if (!$ruang) {
                        $errors[] = "Ruang tidak ditemukan: {$parsed['ruang']}";
                        $error_count++;
                        continue;
                    }

                    $matkul_code = is_object($item) ? ($item->matkul ?? '') : ($item['matkul'] ?? '');
                    $matkul_name = $matkul_code;
                    $kelas = is_object($item) ? ($item->kelas ?? '') : ($item['kelas'] ?? '');
                    $matkul_display = $matkul_code;

                    $this->addBookingEntry($all_surat_data, $all_repeat_data, $all_booking_data, 
                        $tahun_semester, $ruang, $parsed, $start_date, $end_date, 
                        $matkul_code, $matkul_name, $kelas, $matkul_display, 
                        $max_repeat_id, $imported_count);
                    $imported_count++;
                }
                continue;
            }

            try {
                $this->addBookingEntry($all_surat_data, $all_repeat_data, $all_booking_data, 
                    $tahun_semester, $ruang, $parsed, $start_date, $end_date, 
                    $matkul_code, $matkul_name, $kelas, $matkul_display, 
                    $max_repeat_id, $imported_count);
                $imported_count++;
            } catch (\Exception $e) {
                $errors[] = "Error: " . $e->getMessage();
                $error_count++;
            }
        }

        // Batch insert all data
        if (!empty($all_surat_data)) {
            foreach (array_chunk($all_surat_data, 100) as $chunk) {
                $this->surat_peminjaman->insertBatch($chunk);
            }
        }

        if (!empty($all_repeat_data)) {
            foreach (array_chunk($all_repeat_data, 100) as $chunk) {
                $db->table('mrbs_repeat')->insertBatch($chunk);
            }
        }

        if (!empty($all_booking_data)) {
            foreach (array_chunk($all_booking_data, 500) as $chunk) {
                $this->jadwal->insertBatch($chunk);
            }
        }

        $message = "Import selesai! Data lama dihapus: $deleted_count, Berhasil: $imported_count, Gagal: $error_count";
        if (!empty($errors)) {
            $message .= "\n\nError:\n" . implode("\n", array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= "\n... dan " . (count($errors) - 10) . " error lainnya";
            }
        }

        session()->setFlashdata($error_count > 0 ? 'warning' : 'success', $message);
        return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
    }

    private function addBookingEntry(&$all_surat_data, &$all_repeat_data, &$all_booking_data, 
        $tahun_semester, $ruang, $parsed, $start_date, $end_date, 
        $matkul_code, $matkul_name, $kelas, $matkul_display, $max_repeat_id, $imported_count)
    {
        $id = $this->generateSuratId();
        $first_booking_date = $this->getFirstBookingDate($start_date, $parsed['hari']);

        $all_surat_data[] = [
            'id' => $id,
            'no_surat' => 'IMPORT-KELAS-' . $tahun_semester,
            'nama_surat' => 'Kelas - ' . $matkul_display,
            'tipe' => 'I',
            'isi_surat' => $matkul_display,
            'status' => 2,
            'user_id' => session('id') ?? 1,
            'verifikasi_verifikator' => session('pegawai_id'),
            'perihal' => 'Jadwal Kelas - ' . $matkul_display,
        ];

        $repeat_id = $max_repeat_id + 1 + $imported_count;

        $all_repeat_data[] = [
            'id' => $repeat_id,
            'start_time' => strtotime($first_booking_date->format('Y-m-d') . ' ' . $parsed['jam_mulai']),
            'end_time' => strtotime($first_booking_date->format('Y-m-d') . ' ' . $parsed['jam_selesai']),
            'rep_type' => 2,
            'end_date' => $end_date->getTimestamp(),
            'rep_opt' => $parsed['rep_opt'],
            'room_id' => $ruang->id,
            'name' => 'Kelas - ' . $matkul_display,
            'type' => 'I',
            'rep_interval' => 1,
        ];

        $bookings = $this->generatebooking([
            'id' => $id,
            'ruang_id' => $ruang->id,
            'tanggal_mulai_pinjam' => $first_booking_date->format('Y-m-d') . ' ' . $parsed['jam_mulai'],
            'tanggal_selesai_pinjam' => $first_booking_date->format('Y-m-d') . ' ' . $parsed['jam_selesai'],
            'rep_opt' => $parsed['rep_opt'],
            'rep_end_date' => $end_date->format('Y-m-d'),
            'rep_interval' => 1,
            'rep_type' => 2,
            'repeat_id' => $repeat_id,
            'month_absolute' => '',
            'month_relative' => '',
        ]);

        $all_booking_data = array_merge($all_booking_data, $bookings);
    }


    public function fixValidasi()
    {
        set_time_limit(0); // No time limit
        ini_set('memory_limit', '256M'); // Increase memory limit
        
        $suratList = $this->surat_peminjaman->where('no_surat_jawaban IS NOT NULL')->where('status !=', -2)->findAll();
        $updatedCount = 0;
        $errorCount = 0;
        
        foreach ($suratList as $surat) {
            $validasi = (new \App\Models\ValidasiModel())->find($surat->id);
            if (!$validasi) {
                try {
                    $pdfBinary = $this->topdf($surat->id, false, true);
                    if (!empty($pdfBinary)) {
                        $updatedCount++;
                    } else {
                        $errorCount++;
                    }
                } catch (\Exception $e) {
                    $errorCount++;
                    log_message('error', 'Failed to generate PDF for surat ID ' . $surat->id . ': ' . $e->getMessage());
                }
            }
        }
        
        if ($errorCount > 0) {
            session()->setFlashdata('warning', "Validasi selesai. Berhasil: {$updatedCount}, Gagal: {$errorCount}, Total: " . count($suratList));
        } else {
            session()->setFlashdata('success', "Validasi berhasil! {$updatedCount} surat berhasil divalidasi dari total " . count($suratList) . " surat.");
        }
        
        return redirect()->to(site_url('suratpeminjaman?tab=tabel'));
    }
}