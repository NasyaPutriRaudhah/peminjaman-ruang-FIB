<?php

namespace App\Controllers;

use App\Models\PeraturanModel;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Hashids\Hashids;
use App\Models\Pegawai;
use App\Models\Mahasiswa;

class Simasterapi extends BaseController
{
    public $peraturan;

    function __construct()
    {
        $this->peraturan = new PeraturanModel();
    }

    public function mahasiswa($sync = 1)
    {
        $data = $this->request->getGet();
        $username = $data['username'];
        $client = new Client();
        $headers = [
            'token1' => env('SIMASTER_TOKEN1'),
            'token2' => env('SIMASTER_TOKEN2'),
        ];
        $request = new Request('GET', "http://api.simaster.ugm/trans/data/student/get_mahasiswa_biodata_sa_by_username?param=$username", $headers);
        $res = $client->sendAsync($request)->wait();
        $body = json_decode($res->getBody(), true);
        // $body = json_decode('[
        //     {
        //         "nim": "16/403666/PPA/05183",
        //         "nama": "Ariefan Dipokusumo Wibowo",
        //         "prodi": "MAGISTER ILMU KOMPUTER",
        //         "angkatan": "2016",
        //         "agama": "Islam",
        //         "status_akhir": "MENGUNDURKAN DIRI",
        //         "email": "ariefan.dipokusumo.wibowo@mail.ugm.ac.id",
        //         "email_alternatif": null,
        //         "no_hp": "085640636357",
        //         "total_poin_nilai": "123",
        //         "total_sks": "38",
        //         "riwayat": "20161|AKTIF,20162|AKTIF,20171|AKTIF,20172|AKTIF,20181|AKTIF,20182|AKTIF,20191|MENGUNDURKAN DIRI"
        //     },
        //     {
        //         "nim": "23/525137/PPA/06592",
        //         "nama": "Ariefan Dipokusumo Wibowo",
        //         "prodi": "MAGISTER ILMU KOMPUTER",
        //         "angkatan": "2023",
        //         "agama": "Islam",
        //         "status_akhir": "AKTIF",
        //         "email": "ariefan.dipokusumo.wibowo@mail.ugm.ac.id",
        //         "email_alternatif": "ariefandw@gmail.com",
        //         "no_hp": "6285640636357",
        //         "total_poin_nilai": "72",
        //         "total_sks": "18",
        //         "riwayat": "20231|AKTIF"
        //     }
        // ]', true);
        if (count($body) > 0) {
            $data = $body[count($body) - 1];
            if ($sync) {
                foreach ($data as $key => $value) {
                    if (is_null($value)) {
                        unset($data[$key]);
                    }
                }
                $existing = (new Mahasiswa())->select('mahasiswa.*')->join('users', 'users.id = mahasiswa.user_id')->where('username', $username)->first();
                if ($existing) {
                    (new Mahasiswa())->update($existing->id, $data);
                } else {
                    (new Mahasiswa())->insert($data);
                }
            }
            echo json_encode($data);
        } else {
            echo "Data tidak ditemukan";
        }
    }

    public function getallstaff()
    {
        return json_encode((new Pegawai())->join('users', 'users.id = user_id')->select('pegawais.id, username')->limit(10)->findAll());
    }

    public function staff($sync = 1)
    {
        $data = $this->request->getGet();
        $username = $data['username'];
        $client = new Client();
        $headers = [
            'token1' => env('SIMASTER_TOKEN1'),
            'token2' => env('SIMASTER_TOKEN2'),
        ];
        $request = new Request('GET', "http://api.simaster.ugm/trans/data/staff/get_staff_biodata_sa_by_username?param=$username", $headers);
        $res = $client->sendAsync($request)->wait();
        $body = json_decode($res->getBody(), true);
        // $body = json_decode('{
        //     "staff_email": "faizal_makhrus@ugm.ac.id",
        //     "nama_kepegawaian": "Faizal Makhrus, S.Kom., M.Sc.",
        //     "nama_publikasi": "Faizal Makhrus, S.Kom., M.Sc., Ph.D.",
        //     "nama_lengkap": "Faizal Makhrus",
        //     "unit_kerja": "Fakultas Matematika dan Ilmu Pengetahuan Alam",
        //     "nip": "111198407201401101",
        //     "nidn": "0006078405",
        //     "nik": "3404120607840006",
        //     "kategori_staff": "Dosen",
        //     "email_ugm": "faizal_makhrus@ugm.ac.id",
        //     "no_hp": "081212901203",
        //     "ttl": "Surakarta, 6 Juli 1984",
        //     "jenis_kelamin": "Laki - Laki",
        //     "pangkat": "Penata Muda Tingkat I",
        //     "golongan": "(Gol. III/b)-Penata Muda Tingkat I",
        //     "golongan_tmt": "(Gol. III/b-Penata Muda Tingkat I) TMT. 01-01-2014",
        //     "agama": "Islam",
        //     "jabatan": null,
        //     "departemen": "Ilmu Komputer dan Elektronika"
        // }', true);
        if (count($body) > 0) {
            $data = $body[count($body) - 1];
            if ($sync) {
                $data['tmt'] = $data['golongan_tmt'];
                unset($data['golongan_tmt']);
                $data['jabatan'] = $data['jabatan_fungsional'];
                unset($data['jabatan_fungsional']);
                foreach ($data as $key => $value) {
                    if (is_null($value)) {
                        unset($data[$key]);
                    }
                }
                $existing = (new Pegawai())->select('pegawais.*')->join('users', 'users.id = pegawais.user_id')->where('username', $username)->first();
                if ($existing) {
                    (new Pegawai())->update($existing->id, $data);
                } else {
                    (new Pegawai())->insert($data);
                }
            }
            echo json_encode($data);
        } else {
            echo "Data tidak ditemukan";
        }

        // [
        //     {
        //         "staff_email": "faizal_makhrus@ugm.ac.id",
        //         "nama_kepegawaian": "Faizal Makhrus, S.Kom., M.Sc.",
        //         "nama_publikasi": "Faizal Makhrus, S.Kom., M.Sc., Ph.D.",
        //         "nama_lengkap": "Faizal Makhrus",
        //         "unit_kerja": "Fakultas Matematika dan Ilmu Pengetahuan Alam",
        //         "nip": "111198407201401101",
        //         "nidn": "0006078405",
        //         "nik": "3404120607840006",
        //         "kategori_staff": "Dosen",
        //         "email_ugm": "faizal_makhrus@ugm.ac.id",
        //         "no_hp": "081212901203",
        //         "ttl": "Surakarta, 6 Juli 1984",
        //         "jenis_kelamin": "Laki - Laki",
        //         "pangkat": "Penata Muda Tingkat I",
        //         "golongan": "(Gol. III/b)-Penata Muda Tingkat I",
        //         "golongan_tmt": "(Gol. III/b-Penata Muda Tingkat I) TMT. 01-01-2014",
        //         "agama": "Islam",
        //         "jabatan": null,
        //         "departemen": "Ilmu Komputer dan Elektronika"
        //     }
        // ]
    }
}
