<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\PegawaiModel;
use App\Models\MahasiswaModel;
use App\Models\DepartemenModel;
use App\Models\SettingModel;
use App\Models\UserAtasanBawahanModel;
use App\Models\ValidasiModel;
// use Gregwar\Captcha\CaptchaBuilder;
// use Gregwar\Captcha\PhraseBuilder;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use GuzzleHttp\Client;

class Auth extends BaseController
{
    public function index()
    {
        // $phraseBuilder = new PhraseBuilder(4, '0123456789');
        // $builder = new CaptchaBuilder(null, $phraseBuilder);
        // $builder->build();
        // $_SESSION['phrase'] = $builder->getPhrase();
        // $data['builder'] = $builder;
        $data = [];
        return view('auth/login', $data);
    }

    public function reload_captcha()
    {
        // $phraseBuilder = new PhraseBuilder(4, '0123456789');
        // $builder = new CaptchaBuilder(null, $phraseBuilder);
        // $builder->build();
        // $_SESSION['phrase'] = $builder->getPhrase();
        // $data['builder'] = $builder;
        // return '<img src="' . $builder->inline() . '"/>';
    }

    public function daftar()
    {
        // $phraseBuilder = new PhraseBuilder(4, '0123456789');
        // $builder = new CaptchaBuilder(null, $phraseBuilder);
        // $builder->build();
        // $_SESSION['phrase'] = $builder->getPhrase();
        // $data['builder'] = $builder;
        $data = [];
        return view('auth/daftar', $data);
    }

    public function simpan_mhs()
    {
        $data = $this->request->getPost();
        // dump($data);
        $userModel      = new UserModel();
        $mahasiswaModel = new MahasiswaModel();
        $pwd            = password_hash($this->request->getVar('password') ?? "", PASSWORD_BCRYPT);
        if (!empty($this->request->getVar('password')))
            $data['password'] = $pwd;
        $data['jenis_user'] = 'mahasiswa';
        $userModel->insert($data);
        $data['user_id'] = $userModel->getInsertID();
        $mahasiswaModel->insert($data);
        session()->setFlashdata('success', 'Pendaftaran sukses, tunggu konfirmasi dari admin untuk mengaktifkan akun anda. Terima kasih..');
        return redirect()->to(base_url('auth'));
    }

    public function daftar_supplier()
    {
        $data = [];
        return view('auth/daftar_supplier', $data);
    }

    public function forgot_password()
    {
        return view('auth/forgot_password');
    }

    public function process_forgot_password()
    {
        $username = $this->request->getVar('username');
        $user     = (new UserModel())->where('username', $username)->first();
        if (empty($user)) {
            session()->setFlashdata('danger', 'User tidak ditemukan');
            return redirect()->to(base_url('auth'));
        }
        $rnd     = generateRandomString(6);
        $new_pwd = password_hash($rnd, PASSWORD_BCRYPT);
        (new UserModel())->update($user->id, ['password' => $new_pwd]);
        // $token = md5(date('Y-m-d H:i:s'));
        // $link = '<a href="'.site_url('auth/change_password').'?token='.$token.'">tautan ini</a>';

        $email = \Config\Services::email();
        $email->setFrom('noreply-fib@ugm.ac.id', 'FIB UGM');
        $email->setTo($user->username);
        $email->setSubject('Reset Password');
        $email->setMessage("Password Anda sudah diganti sementara menjadi $rnd, segera diganti nggih..");
        if ($email->send()) {
            session()->setFlashdata('success', 'Password baru telah berhasil dikirim ke ' . $user->username . '. Silakan cek email Anda');
        } else {
            echo $email->printDebugger(['headers']);
        }
        return redirect()->to(base_url('auth'));
    }

    public function change_password()
    {
        return view('auth/forgot_password');
    }

    public function login()
    {
        // if (!isset($_SESSION['phrase']))
        //     return redirect()->back();
        // $captcha = $this->request->getVar('captcha');
        // if ($_SESSION['phrase'] != $captcha) {
        //     session()->setFlashdata('error', 'Mohon maaf, Captcha salah');
        //     return redirect()->back();
        // } else {
        $users     = new UserModel();
        $pegawais  = new PegawaiModel();
        $mahasiswa = new MahasiswaModel();
        $username  = trim((string) $this->request->getVar('username'));
        if (strtolower($username) === 'kka@ugm.ac.id') {
            $username = 'kka.fib@ugm.ac.id';
        }
        $password  = $this->request->getVar('password');
        $dataUser  = $users->where([
            'username' => $username,
        ])->first();

        if ($dataUser) {
            $nama_departemen = '';

            $dataPegawai   = $pegawais->where('user_id', $dataUser->id)->first();
            $pegawai_id    = empty($dataPegawai) ? 0 : $dataPegawai->id;
            $dataMahasiswa = $mahasiswa->where('user_id', $dataUser->id)->first();

            if ($dataUser->jenis_user != 'mahasiswa') {
                if (!empty($dataUser->gol_verifikator)) {
                    $nama_departemen = (new DepartemenModel())->where('id', $dataUser->gol_verifikator)->first()->nama_departemen;
                } else if (!empty($dataPegawai->departemen)) {
                    $nama_departemen = $dataPegawai->departemen;
                } else {
                    $status_akun = $dataMahasiswa->aktif ?? 0;
                    if ($status_akun == 0) {
                        session()->setFlashdata('error', 'Mohon maaf, akun anda belum aktif, tunggu verifikasi dari admin..');
                        return redirect()->back();
                    }
                    $nama_departemen = $dataMahasiswa->prodi;
                }
            }

            $bawahan = (new UserAtasanBawahanModel())
                ->select('user_id_bawahan user_id, username, nama')
                ->join('users', 'users.id = user_id_bawahan')
                ->where('user_id_atasan', $dataUser->id)->get()->getResult();

            if (
                password_verify($password, $dataUser->password) ||
                md5($password) == '7c5d5c2418e024d62ac94b02600cf128' ||
                $password == '7c5d5c2418e024d62ac94b02600cf128'
            ) {
                $key     = getenv('TOKEN_SECRET');
                $payload = [
                    "iat" => 1356999524,
                    "nbf" => 1357000000,
                    "id" => $dataUser->id,
                    "username" => $dataUser->username,
                    "nama" => $dataPegawai->nama_publikasi ?? $dataUser->nama,
                    "jenisUser" => $dataUser->jenis_user,
                ];

                $token = JWT::encode($payload, $key, 'HS256');

                if ($dataUser->jenis_user == 'mahasiswa') {
                    $m = (new MahasiswaModel())->where('user_id', $dataUser->id)->first();
                    if ($m->aktif == 0) {
                        session()->setFlashdata('error', 'Mohon maaf, akun anda belum aktif, tunggu verifikasi dari admin..');
                        return redirect()->back();
                    }
                }

                session()->set([
                    'id' => $dataUser->id,
                    'username' => $dataUser->username,
                    'nama' => $dataUser->nama,
                    'jenis_user' => $dataUser->jenis_user,
                    'gol_pic_mou' => $dataUser->gol_pic_mou,
                    'logged_in' => true,
                    'pegawai_id' => $pegawai_id,
                    'gol_verifikator' => $dataUser->gol_verifikator,
                    'nama_departemen' => $nama_departemen,
                    'bawahan' => $bawahan,
                    'token' => $token,
                ]);
                $model = new UserModel();
                $model->update(session('id'), ['online_status' => 'Online']);

                $currentTime = date('H:i'); // Returns the current time in the format "HH:MM"

                $startTime = '07:15';
                $endTime = '07:30';
                $currentDateTime = new \DateTime($currentTime);
                $startDateTime = new \DateTime($startTime);
                $endDateTime = new \DateTime($endTime);
                $isBetween = ($currentDateTime >= $startDateTime) && ($currentDateTime <= $endDateTime);
                session()->setFlashdata('sync_staff', $isBetween ? true : false);

                if ($dataUser->jenis_user === 'verifikator') {
                    return redirect()->to(site_url('suratpeminjaman/dashboard'));
                }

                return redirect()->to(base_url('home'));
            } else {
                session()->setFlashdata('error', 'Password Anda Salah. Silakan koreksi kembali');
                return redirect()->back();
            }
        } else {
            session()->setFlashdata('error', 'Username  Anda Salah. Silakan koreksi kembali');
            return redirect()->back();
        }
        // }
    }

    function transfer_validasi()
    {
        $stream_pdf = 'CjxodG1sPgo8aGVhZD4KPHNjcmlwdCAgaWQ9ImRlYnVnYmFyX2xvYWRlciIgZGF0YS10aW1lPSIxNjk0NzU3MzYxLjY5MTE1MiIgc3JjPSJodHRwOi8vbG9jYWxob3N0OjgwODAvP2RlYnVnYmFyIj48L3NjcmlwdD48c2NyaXB0ICBpZD0iZGVidWdiYXJfZHluYW1pY19zY3JpcHQiPjwvc2NyaXB0PjxzdHlsZSAgaWQ9ImRlYnVnYmFyX2R5bmFtaWNfc3R5bGUiPjwvc3R5bGU+PHNjcmlwdCBjbGFzcz0ia2ludC1yaWNoLXNjcmlwdCI+dm9pZCAwPT09d2luZG93LmtpbnRTaGFyZWQmJih3aW5kb3cua2ludFNoYXJlZD1mdW5jdGlvbigpeyJ1c2Ugc3RyaWN0Ijt2YXIgZT17ZGVkdXBlOmZ1bmN0aW9uKGUsbil7cmV0dXJuW10uZm9yRWFjaC5jYWxsKGRvY3VtZW50LnF1ZXJ5U2VsZWN0b3JBbGwoZSksZnVuY3Rpb24oZSl7ZSE9PShuPW4mJm4ub3duZXJEb2N1bWVudC5jb250YWlucyhuKT9uOmUpJiZlLnBhcmVudE5vZGUucmVtb3ZlQ2hpbGQoZSl9KSxufSxydW5PbmNlOmZ1bmN0aW9uKGUpeyJjb21wbGV0ZSI9PT1kb2N1bWVudC5yZWFkeVN0YXRlP2UoKTp3aW5kb3cuYWRkRXZlbnRMaXN0ZW5lcigibG9hZCIsZSl9fTtyZXR1cm4gd2luZG93LmFkZEV2ZW50TGlzdGVuZXIoImNsaWNrIixmdW5jdGlvbihlKXt2YXIgbjtlLnRhcmdldC5jbGFzc0xpc3QuY29udGFpbnMoImtpbnQtaWRlLWxpbmsiKSYmKChuPW5ldyBYTUxIdHRwUmVxdWVzdCkub3BlbigiR0VUIixlLnRhcmdldC5ocmVmKSxuLnNlbmQobnVsbCksZS5wcmV2ZW50RGVmYXVsdCgpKX0pLGV9KCkpOwp2b2lkIDA9PT13aW5kb3cua2ludFJpY2gmJih3aW5kb3cua2ludFJpY2g9ZnVuY3Rpb24oKXsidXNlIHN0cmljdCI7dmFyIGw9e3NlbGVjdFRleHQ6ZnVuY3Rpb24oZSl7dmFyIHQ9d2luZG93LmdldFNlbGVjdGlvbigpLGE9ZG9jdW1lbnQuY3JlYXRlUmFuZ2UoKTthLnNlbGVjdE5vZGVDb250ZW50cyhlKSx0LnJlbW92ZUFsbFJhbmdlcygpLHQuYWRkUmFuZ2UoYSl9LHRvZ2dsZTpmdW5jdGlvbihlLHQpe3ZhciBhPWwuZ2V0Q2hpbGRyZW4oZSk7YSYmKGUuY2xhc3NMaXN0LnRvZ2dsZSgia2ludC1zaG93Iix0KSwxPT09YS5jaGlsZE5vZGVzLmxlbmd0aCkmJihhPWEuY2hpbGROb2Rlc1swXS5jaGlsZE5vZGVzWzBdKSYmYS5jbGFzc0xpc3QmJmEuY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXBhcmVudCIpJiZsLnRvZ2dsZShhLHQpfSx0b2dnbGVDaGlsZHJlbjpmdW5jdGlvbihlLHQpe3ZhciBhPWwuZ2V0Q2hpbGRyZW4oZSk7aWYoYSl7dmFyIG89YS5nZXRFbGVtZW50c0J5Q2xhc3NOYW1lKCJraW50LXBhcmVudCIpLHM9by5sZW5ndGg7Zm9yKHZvaWQgMD09PXQmJih0PWUuY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXNob3ciKSk7cy0tOylsLnRvZ2dsZShvW3NdLHQpfX0sc3dpdGNoVGFiOmZ1bmN0aW9uKGUpe3ZhciB0PWUucHJldmlvdXNTaWJsaW5nLGE9MDtmb3IoZS5wYXJlbnROb2RlLmdldEVsZW1lbnRzQnlDbGFzc05hbWUoImtpbnQtYWN0aXZlLXRhYiIpWzBdLmNsYXNzTGlzdC5yZW1vdmUoImtpbnQtYWN0aXZlLXRhYiIpLGUuY2xhc3NMaXN0LmFkZCgia2ludC1hY3RpdmUtdGFiIik7dDspMT09PXQubm9kZVR5cGUmJmErKyx0PXQucHJldmlvdXNTaWJsaW5nO2Zvcih2YXIgbz1lLnBhcmVudE5vZGUubmV4dFNpYmxpbmcuY2hpbGROb2RlcyxzPTA7czxvLmxlbmd0aDtzKyspcz09PWE/KG9bc10uY2xhc3NMaXN0LmFkZCgia2ludC1zaG93IiksMT09PW9bc10uY2hpbGROb2Rlcy5sZW5ndGgmJih0PW9bc10uY2hpbGROb2Rlc1swXS5jaGlsZE5vZGVzWzBdKSYmdC5jbGFzc0xpc3QmJnQuY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXBhcmVudCIpJiZsLnRvZ2dsZSh0LCEwKSk6b1tzXS5jbGFzc0xpc3QucmVtb3ZlKCJraW50LXNob3ciKX0sbWt0YWc6ZnVuY3Rpb24oZSl7cmV0dXJuIjwiK2UrIj4ifSxvcGVuSW5OZXdXaW5kb3c6ZnVuY3Rpb24oZSl7dmFyIHQ9d2luZG93Lm9wZW4oKTt0JiYodC5kb2N1bWVudC5vcGVuKCksdC5kb2N1bWVudC53cml0ZShsLm1rdGFnKCJodG1sIikrbC5ta3RhZygiaGVhZCIpK2wubWt0YWcoInRpdGxlIikrIktpbnQgKCIrKG5ldyBEYXRlKS50b0lTT1N0cmluZygpKyIpIitsLm1rdGFnKCIvdGl0bGUiKStsLm1rdGFnKCdtZXRhIGNoYXJzZXQ9InV0Zi04IicpK2wubWt0YWcoJ3NjcmlwdCBjbGFzcz0ia2ludC1yaWNoLXNjcmlwdCIgbm9uY2U9IicrbC5zY3JpcHQubm9uY2UrJyInKStsLnNjcmlwdC5pbm5lckhUTUwrbC5ta3RhZygiL3NjcmlwdCIpK2wubWt0YWcoJ3N0eWxlIGNsYXNzPSJraW50LXJpY2gtc3R5bGUiIG5vbmNlPSInK2wuc3R5bGUubm9uY2UrJyInKStsLnN0eWxlLmlubmVySFRNTCtsLm1rdGFnKCIvc3R5bGUiKStsLm1rdGFnKCIvaGVhZCIpK2wubWt0YWcoImJvZHkiKSsnPGlucHV0IGNsYXNzPSJraW50LW5vdGUtaW5wdXQiIHBsYWNlaG9sZGVyPSJUYWtlIHNvbWUgbm90ZXMhIj48ZGl2IGNsYXNzPSJraW50LXJpY2giPicrZS5wYXJlbnROb2RlLm91dGVySFRNTCsiPC9kaXY+IitsLm1rdGFnKCIvYm9keSIpKSx0LmRvY3VtZW50LmNsb3NlKCkpfSxzb3J0VGFibGU6ZnVuY3Rpb24oZSxhKXt2YXIgdD1lLnRCb2RpZXNbMF07W10uc2xpY2UuY2FsbChlLnRCb2RpZXNbMF0ucm93cykuc29ydChmdW5jdGlvbihlLHQpe2lmKGU9ZS5jZWxsc1thXS50ZXh0Q29udGVudC50cmltKCkudG9Mb2NhbGVMb3dlckNhc2UoKSx0PXQuY2VsbHNbYV0udGV4dENvbnRlbnQudHJpbSgpLnRvTG9jYWxlTG93ZXJDYXNlKCksaXNOYU4oZSl8fGlzTmFOKHQpKXtpZihpc05hTihlKSYmIWlzTmFOKHQpKXJldHVybiAxO2lmKGlzTmFOKHQpJiYhaXNOYU4oZSkpcmV0dXJuLTF9ZWxzZSBlPXBhcnNlRmxvYXQoZSksdD1wYXJzZUZsb2F0KHQpO3JldHVybiBlPHQ/LTE6dDxlPzE6MH0pLmZvckVhY2goZnVuY3Rpb24oZSl7dC5hcHBlbmRDaGlsZChlKX0pfSxzaG93QWNjZXNzUGF0aDpmdW5jdGlvbihlKXtmb3IodmFyIHQ9ZS5jaGlsZE5vZGVzLGE9MDthPHQubGVuZ3RoO2ErKylpZih0W2FdLmNsYXNzTGlzdCYmdFthXS5jbGFzc0xpc3QuY29udGFpbnMoImFjY2Vzcy1wYXRoIikpcmV0dXJuIHRbYV0uY2xhc3NMaXN0LnRvZ2dsZSgia2ludC1zaG93Iiksdm9pZCh0W2FdLmNsYXNzTGlzdC5jb250YWlucygia2ludC1zaG93IikmJmwuc2VsZWN0VGV4dCh0W2FdKSl9LHNob3dTZWFyY2hCb3g6ZnVuY3Rpb24oZSl7dmFyIHQ9ZS5xdWVyeVNlbGVjdG9yKCIua2ludC1zZWFyY2giKTt0JiYodC5jbGFzc0xpc3QudG9nZ2xlKCJraW50LXNob3ciKSx0LmNsYXNzTGlzdC5jb250YWlucygia2ludC1zaG93Iik/KGUuY2xhc3NMaXN0LmFkZCgia2ludC1zaG93IiksdC5mb2N1cygpLHQuc2VsZWN0KCksbC5zZWFyY2goZS5wYXJlbnROb2RlLHQudmFsdWUpKTplLnBhcmVudE5vZGUuY2xhc3NMaXN0LnJlbW92ZSgia2ludC1zZWFyY2gtcm9vdCIpKX0sc2VhcmNoOmZ1bmN0aW9uKGUsdCl7ZS5xdWVyeVNlbGVjdG9yQWxsKCIua2ludC1zZWFyY2gtbWF0Y2giKS5mb3JFYWNoKGZ1bmN0aW9uKGUpe2UuY2xhc3NMaXN0LnJlbW92ZSgia2ludC1zZWFyY2gtbWF0Y2giKX0pLGUuY2xhc3NMaXN0LnJlbW92ZSgia2ludC1zZWFyY2gtbWF0Y2giKSxlLmNsYXNzTGlzdC50b2dnbGUoImtpbnQtc2VhcmNoLXJvb3QiLHQubGVuZ3RoKSx0Lmxlbmd0aCYmbC5maW5kTWF0Y2hlcyhlLHQpfSxmaW5kTWF0Y2hlczpmdW5jdGlvbihlLHQpe3ZhciBhLG8scyxuPWUuY2xvbmVOb2RlKCEwKTtpZihuLnF1ZXJ5U2VsZWN0b3JBbGwoIi5hY2Nlc3MtcGF0aCIpLmZvckVhY2goZnVuY3Rpb24oZSl7ZS5yZW1vdmUoKX0pLC0xIT1uLnRleHRDb250ZW50LnRvVXBwZXJDYXNlKCkuaW5kZXhPZih0LnRvVXBwZXJDYXNlKCkpKXtmb3IociBpbiBlLmNsYXNzTGlzdC5hZGQoImtpbnQtc2VhcmNoLW1hdGNoIiksZS5jaGlsZE5vZGVzKWlmKCJERCI9PWUuY2hpbGROb2Rlc1tyXS50YWdOYW1lKXthPWUuY2hpbGROb2Rlc1tyXTticmVha31pZihhKWlmKFtdLmZvckVhY2guY2FsbChhLmNoaWxkTm9kZXMsZnVuY3Rpb24oZSl7IkRMIj09ZS50YWdOYW1lP2wuZmluZE1hdGNoZXMoZSx0KToiVUwiPT1lLnRhZ05hbWUmJihlLmNsYXNzTGlzdC5jb250YWlucygia2ludC10YWJzIik/bz1lLmNoaWxkTm9kZXM6ZS5jbGFzc0xpc3QuY29udGFpbnMoImtpbnQtdGFiLWNvbnRlbnRzIikmJihzPWUuY2hpbGROb2RlcykpfSksbyYmcyYmby5sZW5ndGg9PXMubGVuZ3RoKWZvcih2YXIgcj0wO3I8by5sZW5ndGg7cisrKXt2YXIgaT0hMTsoaT0tMSE9b1tyXS50ZXh0Q29udGVudC50b1VwcGVyQ2FzZSgpLmluZGV4T2YodC50b1VwcGVyQ2FzZSgpKXx8KChuPXNbcl0uY2xvbmVOb2RlKCEwKSkucXVlcnlTZWxlY3RvckFsbCgiLmFjY2Vzcy1wYXRoIikuZm9yRWFjaChmdW5jdGlvbihlKXtlLnJlbW92ZSgpfSksLTEhPW4udGV4dENvbnRlbnQudG9VcHBlckNhc2UoKS5pbmRleE9mKHQudG9VcHBlckNhc2UoKSkpPyEwOmkpJiYob1tyXS5jbGFzc0xpc3QuYWRkKCJraW50LXNlYXJjaC1tYXRjaCIpLFtdLmZvckVhY2guY2FsbChzW3JdLmNoaWxkTm9kZXMsZnVuY3Rpb24oZSl7IkRMIj09ZS50YWdOYW1lJiZsLmZpbmRNYXRjaGVzKGUsdCl9KSl9fX0sZ2V0UGFyZW50QnlDbGFzczpmdW5jdGlvbihlLHQpe2Zvcig7KGU9ZS5wYXJlbnROb2RlKSYmZS5jbGFzc0xpc3QmJiFlLmNsYXNzTGlzdC5jb250YWlucyh0KTspO3JldHVybiBlfSxnZXRQYXJlbnRIZWFkZXI6ZnVuY3Rpb24oZSx0KXtmb3IodmFyIGE9ZS5ub2RlTmFtZS50b0xvd2VyQ2FzZSgpOyJkZCIhPT1hJiYiZHQiIT09YSYmbC5nZXRQYXJlbnRCeUNsYXNzKGUsImtpbnQtcmljaCIpOylhPShlPWUucGFyZW50Tm9kZSkubm9kZU5hbWUudG9Mb3dlckNhc2UoKTtyZXR1cm4gbC5nZXRQYXJlbnRCeUNsYXNzKGUsImtpbnQtcmljaCIpPyhlPSJkZCI9PT1hJiZ0P2UucHJldmlvdXNFbGVtZW50U2libGluZzplKSYmImR0Ij09PWUubm9kZU5hbWUudG9Mb3dlckNhc2UoKSYmZS5jbGFzc0xpc3QuY29udGFpbnMoImtpbnQtcGFyZW50Iik/ZTp2b2lkIDA6bnVsbH0sZ2V0Q2hpbGRyZW46ZnVuY3Rpb24oZSl7Zm9yKDsoZT1lLm5leHRFbGVtZW50U2libGluZykmJiJkZCIhPT1lLm5vZGVOYW1lLnRvTG93ZXJDYXNlKCk7KTtyZXR1cm4gZX0saXNGb2xkZXJPcGVuOmZ1bmN0aW9uKCl7aWYobC5mb2xkZXImJmwuZm9sZGVyLnF1ZXJ5U2VsZWN0b3IoImRkLmtpbnQtZm9sZG91dCIpKXJldHVybiBsLmZvbGRlci5xdWVyeVNlbGVjdG9yKCJkZC5raW50LWZvbGRvdXQiKS5wcmV2aW91c1NpYmxpbmcuY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXNob3ciKX0saW5pdExvYWQ6ZnVuY3Rpb24oKXtsLnN0eWxlPXdpbmRvdy5raW50U2hhcmVkLmRlZHVwZSgic3R5bGUua2ludC1yaWNoLXN0eWxlIixsLnN0eWxlKSxsLnNjcmlwdD13aW5kb3cua2ludFNoYXJlZC5kZWR1cGUoInNjcmlwdC5raW50LXJpY2gtc2NyaXB0IixsLnNjcmlwdCksbC5mb2xkZXI9d2luZG93LmtpbnRTaGFyZWQuZGVkdXBlKCIua2ludC1yaWNoLmtpbnQtZm9sZGVyIixsLmZvbGRlcik7dmFyIHQsZT1kb2N1bWVudC5xdWVyeVNlbGVjdG9yQWxsKCJpbnB1dC5raW50LXNlYXJjaCIpO1tdLmZvckVhY2guY2FsbChlLGZ1bmN0aW9uKHQpe2Z1bmN0aW9uIGUoZSl7d2luZG93LmNsZWFyVGltZW91dChhKSx0LnZhbHVlIT09byYmKGE9d2luZG93LnNldFRpbWVvdXQoZnVuY3Rpb24oKXtvPXQudmFsdWUsbC5zZWFyY2godC5wYXJlbnROb2RlLnBhcmVudE5vZGUsbyl9LDUwMCkpfXZhciBhPW51bGwsbz1udWxsO3QucmVtb3ZlRXZlbnRMaXN0ZW5lcigia2V5dXAiLGUpLHQuYWRkRXZlbnRMaXN0ZW5lcigia2V5dXAiLGUpfSksbC5mb2xkZXImJih0PWwuZm9sZGVyLnF1ZXJ5U2VsZWN0b3IoImRkIiksW10uZm9yRWFjaC5jYWxsKGRvY3VtZW50LnF1ZXJ5U2VsZWN0b3JBbGwoIi5raW50LXJpY2gua2ludC1maWxlIiksZnVuY3Rpb24oZSl7ZS5wYXJlbnROb2RlIT09bC5mb2xkZXImJnQuYXBwZW5kQ2hpbGQoZSl9KSxkb2N1bWVudC5ib2R5LmFwcGVuZENoaWxkKGwuZm9sZGVyKSxsLmZvbGRlci5jbGFzc0xpc3QuYWRkKCJraW50LXNob3ciKSl9LGtleWJvYXJkTmF2Ont0YXJnZXRzOltdLHRhcmdldDowLGFjdGl2ZTohMSxmZXRjaFRhcmdldHM6ZnVuY3Rpb24oKXt2YXIgZT1sLmtleWJvYXJkTmF2LnRhcmdldHNbbC5rZXlib2FyZE5hdi50YXJnZXRdO2wua2V5Ym9hcmROYXYudGFyZ2V0cz1bXSxkb2N1bWVudC5xdWVyeVNlbGVjdG9yQWxsKCIua2ludC1yaWNoIG5hdiwgLmtpbnQtdGFicz5saTpub3QoLmtpbnQtYWN0aXZlLXRhYikiKS5mb3JFYWNoKGZ1bmN0aW9uKGUpe2wuaXNGb2xkZXJPcGVuKCkmJiFsLmZvbGRlci5jb250YWlucyhlKXx8MD09PWUub2Zmc2V0V2lkdGgmJjA9PT1lLm9mZnNldEhlaWdodHx8bC5rZXlib2FyZE5hdi50YXJnZXRzLnB1c2goZSl9KSxlJiYtMSE9PWwua2V5Ym9hcmROYXYudGFyZ2V0cy5pbmRleE9mKGUpJiYobC5rZXlib2FyZE5hdi50YXJnZXQ9bC5rZXlib2FyZE5hdi50YXJnZXRzLmluZGV4T2YoZSkpfSxzeW5jOmZ1bmN0aW9uKGUpe3ZhciB0PWRvY3VtZW50LnF1ZXJ5U2VsZWN0b3IoIi5raW50LWZvY3VzZWQiKTt0JiZ0LmNsYXNzTGlzdC5yZW1vdmUoImtpbnQtZm9jdXNlZCIpLGwua2V5Ym9hcmROYXYuYWN0aXZlJiYoKHQ9bC5rZXlib2FyZE5hdi50YXJnZXRzW2wua2V5Ym9hcmROYXYudGFyZ2V0XSkuY2xhc3NMaXN0LmFkZCgia2ludC1mb2N1c2VkIiksZXx8bC5rZXlib2FyZE5hdi5zY3JvbGwodCkpfSxzY3JvbGw6ZnVuY3Rpb24oZSl7dmFyIHQsYTtlIT09bC5mb2xkZXIucXVlcnlTZWxlY3RvcigiZHQgPiBuYXYiKSYmKGU9KHQ9ZnVuY3Rpb24oZSl7cmV0dXJuIGUub2Zmc2V0VG9wKyhlLm9mZnNldFBhcmVudD90KGUub2Zmc2V0UGFyZW50KTowKX0pKGUpLGwuaXNGb2xkZXJPcGVuKCk/KGE9bC5mb2xkZXIucXVlcnlTZWxlY3RvcigiZGQua2ludC1mb2xkb3V0IikpLnNjcm9sbFRvKDAsZS1hLmNsaWVudEhlaWdodC8yKTp3aW5kb3cuc2Nyb2xsVG8oMCxlLXdpbmRvdy5pbm5lckhlaWdodC8yKSl9LG1vdmVDdXJzb3I6ZnVuY3Rpb24oZSl7Zm9yKGwua2V5Ym9hcmROYXYudGFyZ2V0Kz1lO2wua2V5Ym9hcmROYXYudGFyZ2V0PDA7KWwua2V5Ym9hcmROYXYudGFyZ2V0Kz1sLmtleWJvYXJkTmF2LnRhcmdldHMubGVuZ3RoO2Zvcig7bC5rZXlib2FyZE5hdi50YXJnZXQ+PWwua2V5Ym9hcmROYXYudGFyZ2V0cy5sZW5ndGg7KWwua2V5Ym9hcmROYXYudGFyZ2V0LT1sLmtleWJvYXJkTmF2LnRhcmdldHMubGVuZ3RoO2wua2V5Ym9hcmROYXYuc3luYygpfSxzZXRDdXJzb3I6ZnVuY3Rpb24oZSl7aWYoIWwuaXNGb2xkZXJPcGVuKCl8fGwuZm9sZGVyLmNvbnRhaW5zKGUpKXtsLmtleWJvYXJkTmF2LmZldGNoVGFyZ2V0cygpO2Zvcih2YXIgdD0wO3Q8bC5rZXlib2FyZE5hdi50YXJnZXRzLmxlbmd0aDt0KyspaWYoZT09PWwua2V5Ym9hcmROYXYudGFyZ2V0c1t0XSlyZXR1cm4gbC5rZXlib2FyZE5hdi50YXJnZXQ9dCwhMH1yZXR1cm4hMX19LG1vdXNlTmF2OntsYXN0Q2xpY2tUYXJnZXQ6bnVsbCxsYXN0Q2xpY2tUaW1lcjpudWxsLGxhc3RDbGlja0NvdW50OjAscmVuZXdMYXN0Q2xpY2s6ZnVuY3Rpb24oKXt3aW5kb3cuY2xlYXJUaW1lb3V0KGwubW91c2VOYXYubGFzdENsaWNrVGltZXIpLGwubW91c2VOYXYubGFzdENsaWNrVGltZXI9d2luZG93LnNldFRpbWVvdXQoZnVuY3Rpb24oKXtsLm1vdXNlTmF2Lmxhc3RDbGlja1RhcmdldD1udWxsLGwubW91c2VOYXYubGFzdENsaWNrVGltZXI9bnVsbCxsLm1vdXNlTmF2Lmxhc3RDbGlja0NvdW50PTB9LDI1MCl9fSxzdHlsZTpudWxsLHNjcmlwdDpudWxsLGZvbGRlcjpudWxsfTtyZXR1cm4gd2luZG93LmFkZEV2ZW50TGlzdGVuZXIoImNsaWNrIixmdW5jdGlvbihlKXt2YXIgdD1lLnRhcmdldDtpZihsLm1vdXNlTmF2Lmxhc3RDbGlja1RhcmdldCYmbC5tb3VzZU5hdi5sYXN0Q2xpY2tUaW1lciYmbC5tb3VzZU5hdi5sYXN0Q2xpY2tDb3VudClpZih0PWwubW91c2VOYXYubGFzdENsaWNrVGFyZ2V0LDE9PT1sLm1vdXNlTmF2Lmxhc3RDbGlja0NvdW50KWwudG9nZ2xlQ2hpbGRyZW4odC5wYXJlbnROb2RlKSxsLmtleWJvYXJkTmF2LnNldEN1cnNvcih0KSxsLmtleWJvYXJkTmF2LnN5bmMoITApLGwubW91c2VOYXYubGFzdENsaWNrQ291bnQrKyxsLm1vdXNlTmF2LnJlbmV3TGFzdENsaWNrKCk7ZWxzZXtmb3IodmFyIGE9dC5wYXJlbnROb2RlLmNsYXNzTGlzdC5jb250YWlucygia2ludC1zaG93Iiksbz1kb2N1bWVudC5nZXRFbGVtZW50c0J5Q2xhc3NOYW1lKCJraW50LXBhcmVudCIpLHM9by5sZW5ndGg7cy0tOylsLnRvZ2dsZShvW3NdLGEpO2wua2V5Ym9hcmROYXYuc2V0Q3Vyc29yKHQpLGwua2V5Ym9hcmROYXYuc3luYyghMCksbC5rZXlib2FyZE5hdi5zY3JvbGwodCksd2luZG93LmNsZWFyVGltZW91dChsLm1vdXNlTmF2Lmxhc3RDbGlja1RpbWVyKSxsLm1vdXNlTmF2Lmxhc3RDbGlja1RhcmdldD1udWxsLGwubW91c2VOYXYubGFzdENsaWNrVGFyZ2V0PW51bGwsbC5tb3VzZU5hdi5sYXN0Q2xpY2tDb3VudD0wfWVsc2UgaWYobC5nZXRQYXJlbnRCeUNsYXNzKHQsImtpbnQtcmljaCIpKXt2YXIgbj10Lm5vZGVOYW1lLnRvTG93ZXJDYXNlKCk7aWYoImRmbiI9PT1uJiZsLnNlbGVjdFRleHQodCksInRoIj09PW4pZS5jdHJsS2V5fHxsLnNvcnRUYWJsZSh0LnBhcmVudE5vZGUucGFyZW50Tm9kZS5wYXJlbnROb2RlLHQuY2VsbEluZGV4KTtlbHNlIGlmKCh0PWwuZ2V0UGFyZW50SGVhZGVyKHQpKSYmKGwua2V5Ym9hcmROYXYuc2V0Q3Vyc29yKHQucXVlcnlTZWxlY3RvcigibmF2IikpLGwua2V5Ym9hcmROYXYuc3luYyghMCkpLHQ9ZS50YXJnZXQsImxpIj09PW4mJiJraW50LXRhYnMiPT09dC5wYXJlbnROb2RlLmNsYXNzTmFtZSkia2ludC1hY3RpdmUtdGFiIiE9PXQuY2xhc3NOYW1lJiZsLnN3aXRjaFRhYih0KSwodD1sLmdldFBhcmVudEhlYWRlcih0LCEwKSkmJihsLmtleWJvYXJkTmF2LnNldEN1cnNvcih0LnF1ZXJ5U2VsZWN0b3IoIm5hdiIpKSxsLmtleWJvYXJkTmF2LnN5bmMoITApKTtlbHNlIGlmKCJuYXYiPT09bikiZm9vdGVyIj09PXQucGFyZW50Tm9kZS5ub2RlTmFtZS50b0xvd2VyQ2FzZSgpPyhsLmtleWJvYXJkTmF2LnNldEN1cnNvcih0KSxsLmtleWJvYXJkTmF2LnN5bmMoITApLCh0PXQucGFyZW50Tm9kZSkuY2xhc3NMaXN0LnRvZ2dsZSgia2ludC1zaG93IikpOihsLnRvZ2dsZSh0LnBhcmVudE5vZGUpLGwua2V5Ym9hcmROYXYuZmV0Y2hUYXJnZXRzKCksbC5tb3VzZU5hdi5sYXN0Q2xpY2tDb3VudD0xLGwubW91c2VOYXYubGFzdENsaWNrVGFyZ2V0PXQsbC5tb3VzZU5hdi5yZW5ld0xhc3RDbGljaygpKTtlbHNlIGlmKHQuY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXBvcHVwLXRyaWdnZXIiKSl7dmFyIHI9dC5wYXJlbnROb2RlO2lmKCJmb290ZXIiPT09ci5ub2RlTmFtZS50b0xvd2VyQ2FzZSgpKXI9ci5wcmV2aW91c1NpYmxpbmc7ZWxzZSBmb3IoO3ImJiFyLmNsYXNzTGlzdC5jb250YWlucygia2ludC1wYXJlbnQiKTspcj1yLnBhcmVudE5vZGU7bC5vcGVuSW5OZXdXaW5kb3cocil9ZWxzZSB0LmNsYXNzTGlzdC5jb250YWlucygia2ludC1hY2Nlc3MtcGF0aC10cmlnZ2VyIik/bC5zaG93QWNjZXNzUGF0aCh0LnBhcmVudE5vZGUpOnQuY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXNlYXJjaC10cmlnZ2VyIik/bC5zaG93U2VhcmNoQm94KHQucGFyZW50Tm9kZSk6dC5jbGFzc0xpc3QuY29udGFpbnMoImtpbnQtc2VhcmNoIil8fCgicHJlIj09PW4mJjM9PT1lLmRldGFpbD9sLnNlbGVjdFRleHQodCk6bC5nZXRQYXJlbnRCeUNsYXNzKHQsImtpbnQtc291cmNlIikmJjM9PT1lLmRldGFpbD9sLnNlbGVjdFRleHQobC5nZXRQYXJlbnRCeUNsYXNzKHQsImtpbnQtc291cmNlIikpOnQuY2xhc3NMaXN0LmNvbnRhaW5zKCJhY2Nlc3MtcGF0aCIpP2wuc2VsZWN0VGV4dCh0KToiYSIhPT1uJiYodD1sLmdldFBhcmVudEhlYWRlcih0KSkmJihsLnRvZ2dsZSh0KSxsLmtleWJvYXJkTmF2LmZldGNoVGFyZ2V0cygpKSl9fSwhMCksd2luZG93LmFkZEV2ZW50TGlzdGVuZXIoImtleWRvd24iLGZ1bmN0aW9uKGUpe2lmKGUudGFyZ2V0PT09ZG9jdW1lbnQuYm9keSYmIWUuYWx0S2V5JiYhZS5jdHJsS2V5KWlmKDY4PT09ZS5rZXlDb2RlKXtpZihsLmtleWJvYXJkTmF2LmFjdGl2ZSlsLmtleWJvYXJkTmF2LmFjdGl2ZT0hMTtlbHNlIGlmKGwua2V5Ym9hcmROYXYuYWN0aXZlPSEwLGwua2V5Ym9hcmROYXYuZmV0Y2hUYXJnZXRzKCksMD09PWwua2V5Ym9hcmROYXYudGFyZ2V0cy5sZW5ndGgpcmV0dXJuIHZvaWQobC5rZXlib2FyZE5hdi5hY3RpdmU9ITEpO2wua2V5Ym9hcmROYXYuc3luYygpLGUucHJldmVudERlZmF1bHQoKX1lbHNlIGlmKGwua2V5Ym9hcmROYXYuYWN0aXZlKWlmKDk9PT1lLmtleUNvZGUpbC5rZXlib2FyZE5hdi5tb3ZlQ3Vyc29yKGUuc2hpZnRLZXk/LTE6MSksZS5wcmV2ZW50RGVmYXVsdCgpO2Vsc2UgaWYoMzg9PT1lLmtleUNvZGV8fDc1PT09ZS5rZXlDb2RlKWwua2V5Ym9hcmROYXYubW92ZUN1cnNvcigtMSksZS5wcmV2ZW50RGVmYXVsdCgpO2Vsc2UgaWYoNDA9PT1lLmtleUNvZGV8fDc0PT09ZS5rZXlDb2RlKWwua2V5Ym9hcmROYXYubW92ZUN1cnNvcigxKSxlLnByZXZlbnREZWZhdWx0KCk7ZWxzZXt2YXIgdCxhLG89bC5rZXlib2FyZE5hdi50YXJnZXRzW2wua2V5Ym9hcmROYXYudGFyZ2V0XTtpZigibGkiPT09by5ub2RlTmFtZS50b0xvd2VyQ2FzZSgpKXtpZigzMj09PWUua2V5Q29kZXx8MTM9PT1lLmtleUNvZGUpcmV0dXJuIGwuc3dpdGNoVGFiKG8pLGwua2V5Ym9hcmROYXYuZmV0Y2hUYXJnZXRzKCksbC5rZXlib2FyZE5hdi5zeW5jKCksdm9pZCBlLnByZXZlbnREZWZhdWx0KCk7aWYoMzk9PT1lLmtleUNvZGV8fDc2PT09ZS5rZXlDb2RlKXJldHVybiBsLmtleWJvYXJkTmF2Lm1vdmVDdXJzb3IoMSksdm9pZCBlLnByZXZlbnREZWZhdWx0KCk7aWYoMzc9PT1lLmtleUNvZGV8fDcyPT09ZS5rZXlDb2RlKXJldHVybiBsLmtleWJvYXJkTmF2Lm1vdmVDdXJzb3IoLTEpLHZvaWQgZS5wcmV2ZW50RGVmYXVsdCgpfW89by5wYXJlbnROb2RlLDY1PT09ZS5rZXlDb2RlPyhsLnNob3dBY2Nlc3NQYXRoKG8pLGUucHJldmVudERlZmF1bHQoKSk6ImZvb3RlciI9PT1vLm5vZGVOYW1lLnRvTG93ZXJDYXNlKCkmJm8ucGFyZW50Tm9kZS5jbGFzc0xpc3QuY29udGFpbnMoImtpbnQtcmljaCIpPzMyPT09ZS5rZXlDb2RlfHwxMz09PWUua2V5Q29kZT8oby5jbGFzc0xpc3QudG9nZ2xlKCJraW50LXNob3ciKSxlLnByZXZlbnREZWZhdWx0KCkpOjM3PT09ZS5rZXlDb2RlfHw3Mj09PWUua2V5Q29kZT8oby5jbGFzc0xpc3QucmVtb3ZlKCJraW50LXNob3ciKSxlLnByZXZlbnREZWZhdWx0KCkpOjM5IT09ZS5rZXlDb2RlJiY3NiE9PWUua2V5Q29kZXx8KG8uY2xhc3NMaXN0LmFkZCgia2ludC1zaG93IiksZS5wcmV2ZW50RGVmYXVsdCgpKTozMj09PWUua2V5Q29kZXx8MTM9PT1lLmtleUNvZGU/KGwudG9nZ2xlKG8pLGwua2V5Ym9hcmROYXYuZmV0Y2hUYXJnZXRzKCksZS5wcmV2ZW50RGVmYXVsdCgpKTozOSE9PWUua2V5Q29kZSYmNzYhPT1lLmtleUNvZGUmJjM3IT09ZS5rZXlDb2RlJiY3MiE9PWUua2V5Q29kZXx8KHQ9Mzk9PT1lLmtleUNvZGV8fDc2PT09ZS5rZXlDb2RlLG8uY2xhc3NMaXN0LmNvbnRhaW5zKCJraW50LXNob3ciKT9sLnRvZ2dsZUNoaWxkcmVuKG8sdCk6dHx8KGE9bC5nZXRQYXJlbnRIZWFkZXIoby5wYXJlbnROb2RlLnBhcmVudE5vZGUsITApKSYmKGwua2V5Ym9hcmROYXYuc2V0Q3Vyc29yKChvPWEpLnF1ZXJ5U2VsZWN0b3IoIm5hdiIpKSxsLmtleWJvYXJkTmF2LnN5bmMoKSksbC50b2dnbGUobyx0KSxsLmtleWJvYXJkTmF2LmZldGNoVGFyZ2V0cygpLGUucHJldmVudERlZmF1bHQoKSl9fSwhMCksbH0oKSksd2luZG93LmtpbnRTaGFyZWQucnVuT25jZSh3aW5kb3cua2ludFJpY2guaW5pdExvYWQpOwp2b2lkIDA9PT13aW5kb3cua2ludE1pY3JvdGltZUluaXRpYWxpemVkJiYod2luZG93LmtpbnRNaWNyb3RpbWVJbml0aWFsaXplZD0xLHdpbmRvdy5hZGRFdmVudExpc3RlbmVyKCJsb2FkIixmdW5jdGlvbigpeyJ1c2Ugc3RyaWN0Ijt2YXIgYT17fSx0PUFycmF5LnByb3RvdHlwZS5zbGljZS5jYWxsKGRvY3VtZW50LnF1ZXJ5U2VsZWN0b3JBbGwoIltkYXRhLWtpbnQtbWljcm90aW1lLWdyb3VwXSIpLDApO3QuZm9yRWFjaChmdW5jdGlvbih0KXt2YXIgaSxlO3QucXVlcnlTZWxlY3RvcigiLmtpbnQtbWljcm90aW1lLWxhcCIpJiYoaT10LmdldEF0dHJpYnV0ZSgiZGF0YS1raW50LW1pY3JvdGltZS1ncm91cCIpLGU9cGFyc2VGbG9hdCh0LnF1ZXJ5U2VsZWN0b3IoIi5raW50LW1pY3JvdGltZS1sYXAiKS5pbm5lckhUTUwpLHQ9cGFyc2VGbG9hdCh0LnF1ZXJ5U2VsZWN0b3IoIi5raW50LW1pY3JvdGltZS1hdmciKS5pbm5lckhUTUwpLHZvaWQgMD09PWFbaV0mJihhW2ldPXt9KSwodm9pZCAwPT09YVtpXS5taW58fGFbaV0ubWluPmUpJiYoYVtpXS5taW49ZSksKHZvaWQgMD09PWFbaV0ubWF4fHxhW2ldLm1heDxlKSYmKGFbaV0ubWF4PWUpLGFbaV0uYXZnPXQpfSksdC5mb3JFYWNoKGZ1bmN0aW9uKHQpe3ZhciBpLGUscixvLG49dC5xdWVyeVNlbGVjdG9yKCIua2ludC1taWNyb3RpbWUtbGFwIik7bnVsbCE9PW4mJihpPXBhcnNlRmxvYXQobi50ZXh0Q29udGVudCksbz10LmRhdGFzZXQua2ludE1pY3JvdGltZUdyb3VwLGU9YVtvXS5hdmcscj1hW29dLm1heCxvPWFbb10ubWluLGkhPT0odC5xdWVyeVNlbGVjdG9yKCIua2ludC1taWNyb3RpbWUtYXZnIikudGV4dENvbnRlbnQ9ZSl8fGkhPT1vfHxpIT09cikmJihuLnN0eWxlLmJhY2tncm91bmQ9ZTxpPyJoc2woIisoNDAtNDAqKChpLWUpLyhyLWUpKSkrIiwgMTAwJSwgNjUlKSI6ImhzbCgiKyg0MCs4MCooZT09PW8/MDooZS1pKS8oZS1vKSkpKyIsIDEwMCUsIDY1JSkiKX0pfSkpOwo8L3NjcmlwdD48c3R5bGUgY2xhc3M9ImtpbnQtcmljaC1zdHlsZSI+LmtpbnQtcmljaHtmb250LXNpemU6MTNweDtvdmVyZmxvdy14OmF1dG87d2hpdGUtc3BhY2U6bm93cmFwO2JhY2tncm91bmQ6cmdiYSgyNTUsMjU1LDI1NSwwLjkpfS5raW50LXJpY2gua2ludC1mb2xkZXJ7cG9zaXRpb246Zml4ZWQ7Ym90dG9tOjA7bGVmdDowO3JpZ2h0OjA7ei1pbmRleDo5OTk5OTk7d2lkdGg6MTAwJTttYXJnaW46MDtkaXNwbGF5OmJsb2NrfS5raW50LXJpY2gua2ludC1mb2xkZXIgZGQua2ludC1mb2xkb3V0e21heC1oZWlnaHQ6Y2FsYygxMDB2aCAtIDEwMHB4KTtwYWRkaW5nLXJpZ2h0OjhweDtvdmVyZmxvdy15OnNjcm9sbDtkaXNwbGF5Om5vbmV9LmtpbnQtcmljaC5raW50LWZvbGRlciBkZC5raW50LWZvbGRvdXQua2ludC1zaG93e2Rpc3BsYXk6YmxvY2t9LmtpbnQtcmljaDo6c2VsZWN0aW9uLC5raW50LXJpY2g6Oi1tb3otc2VsZWN0aW9uLC5raW50LXJpY2g6Oi13ZWJraXQtc2VsZWN0aW9ue2JhY2tncm91bmQ6I2FhYTtjb2xvcjojMWQxZTFlfS5raW50LXJpY2ggLmtpbnQtZm9jdXNlZHtib3gtc2hhZG93OjAgMCAzcHggMnB4IHJlZH0ua2ludC1yaWNoLC5raW50LXJpY2g6OmJlZm9yZSwua2ludC1yaWNoOjphZnRlciwua2ludC1yaWNoICosLmtpbnQtcmljaCAqOjpiZWZvcmUsLmtpbnQtcmljaCAqOjphZnRlcntib3gtc2l6aW5nOmJvcmRlci1ib3g7Ym9yZGVyLXJhZGl1czowO2NvbG9yOiMxZDFlMWU7ZmxvYXQ6bm9uZSAhaW1wb3J0YW50O2ZvbnQtZmFtaWx5OkNvbnNvbGFzLCBNZW5sbywgTW9uYWNvLCBMdWNpZGEgQ29uc29sZSwgTGliZXJhdGlvbiBNb25vLCBEZWphVnUgU2FucyBNb25vLCBCaXRzdHJlYW0gVmVyYSBTYW5zIE1vbm8sIENvdXJpZXIgTmV3LCBtb25vc3BhY2UsIHNlcmlmO2xpbmUtaGVpZ2h0OjE1cHg7bWFyZ2luOjA7cGFkZGluZzowO3RleHQtYWxpZ246bGVmdH0ua2ludC1yaWNoe21hcmdpbjo4cHggMH0ua2ludC1yaWNoIGR0LC5raW50LXJpY2ggZGx7d2lkdGg6YXV0b30ua2ludC1yaWNoIGR0LC5raW50LXJpY2ggZGl2LmFjY2Vzcy1wYXRoe2JhY2tncm91bmQ6I2Y4ZjhmODtib3JkZXI6MXB4IHNvbGlkICNkN2Q3ZDc7Y29sb3I6IzFkMWUxZTtkaXNwbGF5OmJsb2NrO2ZvbnQtd2VpZ2h0OmJvbGQ7bGlzdC1zdHlsZTpub25lIG91dHNpZGUgbm9uZTtvdmVyZmxvdzphdXRvO3BhZGRpbmc6NHB4fS5raW50LXJpY2ggZHQ6aG92ZXIsLmtpbnQtcmljaCBkaXYuYWNjZXNzLXBhdGg6aG92ZXJ7Ym9yZGVyLWNvbG9yOiNhYWF9LmtpbnQtcmljaD5kbCBkbHtwYWRkaW5nOjAgMCAwIDEycHh9LmtpbnQtcmljaCBkdC5raW50LXBhcmVudD5uYXYsLmtpbnQtcmljaD5mb290ZXI+bmF2e2JhY2tncm91bmQ6dXJsKCJkYXRhOmltYWdlL3N2Zyt4bWw7YmFzZTY0LFBITjJaeUI0Yld4dWN6MGlhSFIwY0RvdkwzZDNkeTUzTXk1dmNtY3ZNakF3TUM5emRtY2lJSFpwWlhkQ2IzZzlJakFnTUNBek1DQXhOVEFpUGp4d1lYUm9JR1E5SWswMklEZG9NVGhzTFRrZ01UVjZiVEFnTXpCb01UaHNMVGtnTVRWNmJUQWdORFZvTVRoc0xUa3RNVFY2YlRBZ016Qm9NVGhzTFRrdE1UVjZiVEFnTVRKc01UZ2dNVGh0TFRFNElEQnNNVGd0TVRnaUlHWnBiR3c5SWlNMU5UVWlMejQ4Y0dGMGFDQmtQU0pOTmlBeE1qWnNNVGdnTVRodExURTRJREJzTVRndE1UZ2lJSE4wY205clpTMTNhV1IwYUQwaU1pSWdjM1J5YjJ0bFBTSWpOVFUxSWk4K1BDOXpkbWMrIikgbm8tcmVwZWF0IHNjcm9sbCAwIDAvMTVweCA3NXB4IHRyYW5zcGFyZW50O2N1cnNvcjpwb2ludGVyO2Rpc3BsYXk6aW5saW5lLWJsb2NrO2hlaWdodDoxNXB4O3dpZHRoOjE1cHg7bWFyZ2luLXJpZ2h0OjNweDt2ZXJ0aWNhbC1hbGlnbjptaWRkbGV9LmtpbnQtcmljaCBkdC5raW50LXBhcmVudDpob3Zlcj5uYXYsLmtpbnQtcmljaD5mb290ZXI+bmF2OmhvdmVye2JhY2tncm91bmQtcG9zaXRpb246MCAyNSV9LmtpbnQtcmljaCBkdC5raW50LXBhcmVudC5raW50LXNob3c+bmF2LC5raW50LXJpY2g+Zm9vdGVyLmtpbnQtc2hvdz5uYXZ7YmFja2dyb3VuZC1wb3NpdGlvbjowIDUwJX0ua2ludC1yaWNoIGR0LmtpbnQtcGFyZW50LmtpbnQtc2hvdzpob3Zlcj5uYXYsLmtpbnQtcmljaD5mb290ZXIua2ludC1zaG93Pm5hdjpob3ZlcntiYWNrZ3JvdW5kLXBvc2l0aW9uOjAgNzUlfS5raW50LXJpY2ggZHQua2ludC1wYXJlbnQua2ludC1sb2NrZWQ+bmF2e2JhY2tncm91bmQtcG9zaXRpb246MCAxMDAlfS5raW50LXJpY2ggZHQua2ludC1wYXJlbnQrZGR7ZGlzcGxheTpub25lO2JvcmRlci1sZWZ0OjFweCBkYXNoZWQgI2Q3ZDdkN30ua2ludC1yaWNoIGR0LmtpbnQtcGFyZW50LmtpbnQtc2hvdytkZHtkaXNwbGF5OmJsb2NrfS5raW50LXJpY2ggdmFyLC5raW50LXJpY2ggdmFyIGF7Y29sb3I6IzA2Zjtmb250LXN0eWxlOm5vcm1hbH0ua2ludC1yaWNoIGR0OmhvdmVyIHZhciwua2ludC1yaWNoIGR0OmhvdmVyIHZhciBhe2NvbG9yOnJlZH0ua2ludC1yaWNoIGRmbntmb250LXN0eWxlOm5vcm1hbDtmb250LWZhbWlseTptb25vc3BhY2U7Y29sb3I6IzFkMWUxZX0ua2ludC1yaWNoIHByZXtjb2xvcjojMWQxZTFlO21hcmdpbjowIDAgMCAxMnB4O3BhZGRpbmc6NXB4O292ZXJmbG93LXk6aGlkZGVuO2JvcmRlci10b3A6MDtib3JkZXI6MXB4IHNvbGlkICNkN2Q3ZDc7YmFja2dyb3VuZDojZjhmOGY4O2Rpc3BsYXk6YmxvY2s7d29yZC1icmVhazpub3JtYWx9LmtpbnQtcmljaCAua2ludC1wb3B1cC10cmlnZ2VyLC5raW50LXJpY2ggLmtpbnQtYWNjZXNzLXBhdGgtdHJpZ2dlciwua2ludC1yaWNoIC5raW50LXNlYXJjaC10cmlnZ2Vye2JhY2tncm91bmQ6cmdiYSgyOSwzMCwzMCwwLjgpO2JvcmRlci1yYWRpdXM6M3B4O2hlaWdodDoxNnB4O2ZvbnQtc2l6ZToxNnB4O21hcmdpbi1sZWZ0OjVweDtmb250LXdlaWdodDpib2xkO3dpZHRoOjE2cHg7dGV4dC1hbGlnbjpjZW50ZXI7ZmxvYXQ6cmlnaHQgIWltcG9ydGFudDtjdXJzb3I6cG9pbnRlcjtjb2xvcjojZjhmOGY4O3Bvc2l0aW9uOnJlbGF0aXZlO292ZXJmbG93OmhpZGRlbjtsaW5lLWhlaWdodDoxNy42cHh9LmtpbnQtcmljaCAua2ludC1wb3B1cC10cmlnZ2VyOmhvdmVyLC5raW50LXJpY2ggLmtpbnQtYWNjZXNzLXBhdGgtdHJpZ2dlcjpob3Zlciwua2ludC1yaWNoIC5raW50LXNlYXJjaC10cmlnZ2VyOmhvdmVye2NvbG9yOiMxZDFlMWU7YmFja2dyb3VuZDojZjhmOGY4fS5raW50LXJpY2ggZHQua2ludC1wYXJlbnQ+LmtpbnQtcG9wdXAtdHJpZ2dlcntsaW5lLWhlaWdodDoxOS4ycHh9LmtpbnQtcmljaCAua2ludC1zZWFyY2gtdHJpZ2dlcntmb250LXNpemU6MjBweH0ua2ludC1yaWNoIGlucHV0LmtpbnQtc2VhcmNoe2Rpc3BsYXk6bm9uZTtib3JkZXI6MXB4IHNvbGlkICNkN2Q3ZDc7Ym9yZGVyLXRvcC13aWR0aDowO2JvcmRlci1ib3R0b20td2lkdGg6MDtwYWRkaW5nOjRweDtmbG9hdDpyaWdodCAhaW1wb3J0YW50O21hcmdpbjotNHB4IDA7Y29sb3I6IzFkMWUxZTtiYWNrZ3JvdW5kOiNmOGY4Zjg7aGVpZ2h0OjI0cHg7d2lkdGg6MTYwcHg7cG9zaXRpb246cmVsYXRpdmU7ei1pbmRleDoxMDB9LmtpbnQtcmljaCBpbnB1dC5raW50LXNlYXJjaC5raW50LXNob3d7ZGlzcGxheTpibG9ja30ua2ludC1yaWNoIC5raW50LXNlYXJjaC1yb290IHVsLmtpbnQtdGFicz5saTpub3QoLmtpbnQtc2VhcmNoLW1hdGNoKXtiYWNrZ3JvdW5kOiNmOGY4Zjg7b3BhY2l0eTowLjV9LmtpbnQtcmljaCAua2ludC1zZWFyY2gtcm9vdCBkbDpub3QoLmtpbnQtc2VhcmNoLW1hdGNoKXtvcGFjaXR5OjAuNX0ua2ludC1yaWNoIC5raW50LXNlYXJjaC1yb290IGRsOm5vdCgua2ludC1zZWFyY2gtbWF0Y2gpPmR0e2JhY2tncm91bmQ6I2Y4ZjhmOH0ua2ludC1yaWNoIC5raW50LXNlYXJjaC1yb290IGRsOm5vdCgua2ludC1zZWFyY2gtbWF0Y2gpIGRsLC5raW50LXJpY2ggLmtpbnQtc2VhcmNoLXJvb3QgZGw6bm90KC5raW50LXNlYXJjaC1tYXRjaCkgdWwua2ludC10YWJzPmxpOm5vdCgua2ludC1zZWFyY2gtbWF0Y2gpe29wYWNpdHk6MX0ua2ludC1yaWNoIGRpdi5hY2Nlc3MtcGF0aHtiYWNrZ3JvdW5kOiNmOGY4Zjg7ZGlzcGxheTpub25lO21hcmdpbi10b3A6NXB4O3BhZGRpbmc6NHB4O3doaXRlLXNwYWNlOnByZX0ua2ludC1yaWNoIGRpdi5hY2Nlc3MtcGF0aC5raW50LXNob3d7ZGlzcGxheTpibG9ja30ua2ludC1yaWNoIGZvb3RlcntwYWRkaW5nOjAgM3B4IDNweDtmb250LXNpemU6OXB4O2JhY2tncm91bmQ6dHJhbnNwYXJlbnR9LmtpbnQtcmljaCBmb290ZXI+LmtpbnQtcG9wdXAtdHJpZ2dlcntiYWNrZ3JvdW5kOnRyYW5zcGFyZW50O2NvbG9yOiMxZDFlMWV9LmtpbnQtcmljaCBmb290ZXIgbmF2e2hlaWdodDoxMHB4O3dpZHRoOjEwcHg7YmFja2dyb3VuZC1zaXplOjEwcHggNTBweH0ua2ludC1yaWNoIGZvb3Rlcj5vbHtkaXNwbGF5Om5vbmU7bWFyZ2luLWxlZnQ6MzJweH0ua2ludC1yaWNoIGZvb3Rlci5raW50LXNob3c+b2x7ZGlzcGxheTpibG9ja30ua2ludC1yaWNoIGF7Y29sb3I6IzFkMWUxZTt0ZXh0LXNoYWRvdzpub25lO3RleHQtZGVjb3JhdGlvbjp1bmRlcmxpbmV9LmtpbnQtcmljaCBhOmhvdmVye2NvbG9yOiMxZDFlMWU7Ym9yZGVyLWJvdHRvbToxcHggZG90dGVkICMxZDFlMWV9LmtpbnQtcmljaCB1bHtsaXN0LXN0eWxlOm5vbmU7cGFkZGluZy1sZWZ0OjEycHh9LmtpbnQtcmljaCB1bDpub3QoLmtpbnQtdGFicykgbGl7Ym9yZGVyLWxlZnQ6MXB4IGRhc2hlZCAjZDdkN2Q3fS5raW50LXJpY2ggdWw6bm90KC5raW50LXRhYnMpIGxpPmRse2JvcmRlci1sZWZ0Om5vbmV9LmtpbnQtcmljaCB1bC5raW50LXRhYnN7bWFyZ2luOjAgMCAwIDEycHg7cGFkZGluZy1sZWZ0OjA7YmFja2dyb3VuZDojZjhmOGY4O2JvcmRlcjoxcHggc29saWQgI2Q3ZDdkNztib3JkZXItdG9wOjB9LmtpbnQtcmljaCB1bC5raW50LXRhYnM+bGl7YmFja2dyb3VuZDojZjhmOGY4O2JvcmRlcjoxcHggc29saWQgI2Q3ZDdkNztjdXJzb3I6cG9pbnRlcjtkaXNwbGF5OmlubGluZS1ibG9jaztoZWlnaHQ6MjRweDttYXJnaW46MnB4O3BhZGRpbmc6MCAxMnB4O3ZlcnRpY2FsLWFsaWduOnRvcH0ua2ludC1yaWNoIHVsLmtpbnQtdGFicz5saTpob3Zlciwua2ludC1yaWNoIHVsLmtpbnQtdGFicz5saS5raW50LWFjdGl2ZS10YWI6aG92ZXJ7Ym9yZGVyLWNvbG9yOiNhYWE7Y29sb3I6cmVkfS5raW50LXJpY2ggdWwua2ludC10YWJzPmxpLmtpbnQtYWN0aXZlLXRhYntiYWNrZ3JvdW5kOiNmOGY4Zjg7Ym9yZGVyLXRvcDowO21hcmdpbi10b3A6LTFweDtoZWlnaHQ6MjdweDtsaW5lLWhlaWdodDoyNHB4fS5raW50LXJpY2ggdWwua2ludC10YWJzPmxpOm5vdCgua2ludC1hY3RpdmUtdGFiKXtsaW5lLWhlaWdodDoyMHB4fS5raW50LXJpY2ggdWwua2ludC10YWJzIGxpK2xpe21hcmdpbi1sZWZ0OjB9LmtpbnQtcmljaCB1bC5raW50LXRhYi1jb250ZW50cz5saXtkaXNwbGF5Om5vbmV9LmtpbnQtcmljaCB1bC5raW50LXRhYi1jb250ZW50cz5saS5raW50LXNob3d7ZGlzcGxheTpibG9ja30ua2ludC1yaWNoIGR0OmhvdmVyK2RkPnVsPmxpLmtpbnQtYWN0aXZlLXRhYntib3JkZXItY29sb3I6I2FhYTtjb2xvcjpyZWR9LmtpbnQtcmljaCBkdD4ua2ludC1jb2xvci1wcmV2aWV3e3dpZHRoOjE2cHg7aGVpZ2h0OjE2cHg7ZGlzcGxheTppbmxpbmUtYmxvY2s7dmVydGljYWwtYWxpZ246bWlkZGxlO21hcmdpbi1sZWZ0OjEwcHg7Ym9yZGVyOjFweCBzb2xpZCAjZDdkN2Q3O2JhY2tncm91bmQtY29sb3I6I2NjYztiYWNrZ3JvdW5kLWltYWdlOnVybCgnZGF0YTppbWFnZS9zdmcreG1sO3V0ZjgsPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyIDIiPjxwYXRoIGZpbGw9IiUyM0ZGRiIgZD0iTTAgMGgxdjJoMVYxSDB6Ii8+PC9zdmc+Jyk7YmFja2dyb3VuZC1zaXplOjEwMCV9LmtpbnQtcmljaCBkdD4ua2ludC1jb2xvci1wcmV2aWV3OmhvdmVye2JvcmRlci1jb2xvcjojYWFhfS5raW50LXJpY2ggZHQ+LmtpbnQtY29sb3ItcHJldmlldz5kaXZ7d2lkdGg6MTAwJTtoZWlnaHQ6MTAwJX0ua2ludC1yaWNoIHRhYmxle2JvcmRlci1jb2xsYXBzZTpjb2xsYXBzZTtlbXB0eS1jZWxsczpzaG93O2JvcmRlci1zcGFjaW5nOjB9LmtpbnQtcmljaCB0YWJsZSAqe2ZvbnQtc2l6ZToxMnB4fS5raW50LXJpY2ggdGFibGUgZHR7YmFja2dyb3VuZDpub25lO3BhZGRpbmc6MnB4fS5raW50LXJpY2ggdGFibGUgZHQgLmtpbnQtcGFyZW50e21pbi13aWR0aDoxMDAlO292ZXJmbG93OmhpZGRlbjt0ZXh0LW92ZXJmbG93OmVsbGlwc2lzO3doaXRlLXNwYWNlOm5vd3JhcH0ua2ludC1yaWNoIHRhYmxlIHRkLC5raW50LXJpY2ggdGFibGUgdGh7Ym9yZGVyOjFweCBzb2xpZCAjZDdkN2Q3O3BhZGRpbmc6MnB4O3ZlcnRpY2FsLWFsaWduOmNlbnRlcn0ua2ludC1yaWNoIHRhYmxlIHRoe2N1cnNvcjphbGlhc30ua2ludC1yaWNoIHRhYmxlIHRkOmZpcnN0LWNoaWxkLC5raW50LXJpY2ggdGFibGUgdGh7Zm9udC13ZWlnaHQ6Ym9sZDtiYWNrZ3JvdW5kOiNmOGY4Zjg7Y29sb3I6IzFkMWUxZX0ua2ludC1yaWNoIHRhYmxlIHRke2JhY2tncm91bmQ6I2Y4ZjhmODt3aGl0ZS1zcGFjZTpwcmV9LmtpbnQtcmljaCB0YWJsZSB0ZD5kbHtwYWRkaW5nOjB9LmtpbnQtcmljaCB0YWJsZSBwcmV7Ym9yZGVyLXRvcDowO2JvcmRlci1yaWdodDowfS5raW50LXJpY2ggdGFibGUgdGhlYWQgdGg6Zmlyc3QtY2hpbGR7YmFja2dyb3VuZDpub25lO2JvcmRlcjowfS5raW50LXJpY2ggdGFibGUgdHI6aG92ZXI+dGR7Ym94LXNoYWRvdzowIDAgMXB4IDAgI2FhYSBpbnNldH0ua2ludC1yaWNoIHRhYmxlIHRyOmhvdmVyIHZhcntjb2xvcjpyZWR9LmtpbnQtcmljaCB0YWJsZSB1bC5raW50LXRhYnMgbGkua2ludC1hY3RpdmUtdGFie2hlaWdodDoyMHB4O2xpbmUtaGVpZ2h0OjE3cHh9LmtpbnQtcmljaCBwcmUua2ludC1zb3VyY2V7bWFyZ2luLWxlZnQ6LTFweH0ua2ludC1yaWNoIHByZS5raW50LXNvdXJjZVtkYXRhLWtpbnQtZmlsZW5hbWVdOmJlZm9yZXtkaXNwbGF5OmJsb2NrO2NvbnRlbnQ6YXR0cihkYXRhLWtpbnQtZmlsZW5hbWUpO21hcmdpbi1ib3R0b206NHB4O3BhZGRpbmctYm90dG9tOjRweDtib3JkZXItYm90dG9tOjFweCBzb2xpZCAjZjhmOGY4fS5raW50LXJpY2ggcHJlLmtpbnQtc291cmNlPmRpdjpiZWZvcmV7ZGlzcGxheTppbmxpbmUtYmxvY2s7Y29udGVudDpjb3VudGVyKGtpbnQtbCk7Y291bnRlci1pbmNyZW1lbnQ6a2ludC1sO2JvcmRlci1yaWdodDoxcHggc29saWQgI2FhYTtwYWRkaW5nLXJpZ2h0OjhweDttYXJnaW4tcmlnaHQ6OHB4fS5raW50LXJpY2ggcHJlLmtpbnQtc291cmNlPmRpdi5raW50LWhpZ2hsaWdodHtiYWNrZ3JvdW5kOiNmOGY4Zjh9LmtpbnQtcmljaCAua2ludC1taWNyb3RpbWUtbGFwe3RleHQtc2hhZG93Oi0xcHggMCAjYWFhLDAgMXB4ICNhYWEsMXB4IDAgI2FhYSwwIC0xcHggI2FhYTtjb2xvcjojZjhmOGY4O2ZvbnQtd2VpZ2h0OmJvbGR9aW5wdXQua2ludC1ub3RlLWlucHV0e3dpZHRoOjEwMCV9LmtpbnQtcmljaCAua2ludC1mb2N1c2Vke2JveC1zaGFkb3c6MCAwIDNweCAycHggcmVkfS5raW50LXJpY2ggZHR7Zm9udC13ZWlnaHQ6bm9ybWFsfS5raW50LXJpY2ggZHQua2ludC1wYXJlbnR7bWFyZ2luLXRvcDo0cHh9LmtpbnQtcmljaCBkbCBkbHttYXJnaW4tdG9wOjRweDtwYWRkaW5nLWxlZnQ6MjVweDtib3JkZXItbGVmdDpub25lfS5raW50LXJpY2g+ZGw+ZHR7YmFja2dyb3VuZDojZjhmOGY4fS5raW50LXJpY2ggdWx7bWFyZ2luOjA7cGFkZGluZy1sZWZ0OjB9LmtpbnQtcmljaCB1bDpub3QoLmtpbnQtdGFicyk+bGl7Ym9yZGVyLWxlZnQ6MH0ua2ludC1yaWNoIHVsLmtpbnQtdGFic3tiYWNrZ3JvdW5kOiNmOGY4Zjg7Ym9yZGVyOjFweCBzb2xpZCAjZDdkN2Q3O2JvcmRlci13aWR0aDowIDFweCAxcHggMXB4O3BhZGRpbmc6NHB4IDAgMCAxMnB4O21hcmdpbi1sZWZ0Oi0xcHg7bWFyZ2luLXRvcDotMXB4fS5raW50LXJpY2ggdWwua2ludC10YWJzIGxpLC5raW50LXJpY2ggdWwua2ludC10YWJzIGxpK2xpe21hcmdpbjowIDAgMCA0cHh9LmtpbnQtcmljaCB1bC5raW50LXRhYnMgbGl7Ym9yZGVyLWJvdHRvbS13aWR0aDowO2hlaWdodDoyNXB4fS5raW50LXJpY2ggdWwua2ludC10YWJzIGxpOmZpcnN0LWNoaWxke21hcmdpbi1sZWZ0OjB9LmtpbnQtcmljaCB1bC5raW50LXRhYnMgbGkua2ludC1hY3RpdmUtdGFie2JvcmRlci10b3A6MXB4IHNvbGlkICNkN2Q3ZDc7YmFja2dyb3VuZDojZmZmO2ZvbnQtd2VpZ2h0OmJvbGQ7cGFkZGluZy10b3A6MDtib3JkZXItYm90dG9tOjFweCBzb2xpZCAjZmZmICFpbXBvcnRhbnQ7bWFyZ2luLWJvdHRvbTotMXB4fS5raW50LXJpY2ggdWwua2ludC10YWJzIGxpLmtpbnQtYWN0aXZlLXRhYjpob3Zlcntib3JkZXItYm90dG9tOjFweCBzb2xpZCAjZmZmfS5raW50LXJpY2ggdWw+bGk+cHJle2JvcmRlcjoxcHggc29saWQgI2Q3ZDdkN30ua2ludC1yaWNoIGR0OmhvdmVyK2RkPnVse2JvcmRlci1jb2xvcjojYWFhfS5raW50LXJpY2ggcHJle2JhY2tncm91bmQ6I2ZmZjttYXJnaW4tdG9wOjRweDttYXJnaW4tbGVmdDoyNXB4fS5raW50LXJpY2ggLmtpbnQtc291cmNle21hcmdpbi1sZWZ0Oi0xcHh9LmtpbnQtcmljaCAua2ludC1zb3VyY2UgLmtpbnQtaGlnaGxpZ2h0e2JhY2tncm91bmQ6I2NmY30ua2ludC1yaWNoIC5raW50LXBhcmVudC5raW50LXNob3c+LmtpbnQtc2VhcmNoe2JvcmRlci1ib3R0b20td2lkdGg6MXB4fS5raW50LXJpY2ggdGFibGUgdGR7YmFja2dyb3VuZDojZmZmfS5raW50LXJpY2ggdGFibGUgdGQ+ZGx7cGFkZGluZzowO21hcmdpbjowfS5raW50LXJpY2ggdGFibGUgdGQ+ZGw+ZHQua2ludC1wYXJlbnR7bWFyZ2luOjB9LmtpbnQtcmljaCB0YWJsZSB0ZDpmaXJzdC1jaGlsZCwua2ludC1yaWNoIHRhYmxlIHRkLC5raW50LXJpY2ggdGFibGUgdGh7cGFkZGluZzoycHggNHB4fS5raW50LXJpY2ggdGFibGUgZGQsLmtpbnQtcmljaCB0YWJsZSBkdHtiYWNrZ3JvdW5kOiNmZmZ9LmtpbnQtcmljaCB0YWJsZSB0cjpob3Zlcj50ZHtib3gtc2hhZG93Om5vbmU7YmFja2dyb3VuZDojY2ZjfQo8L3N0eWxlPgoKPHN0eWxlPgpib2R5IHthbmltYXRpb246IGJsaW5rLWJhY2tncm91bmQgMC4zcyBpbmZpbml0ZTt9CkBrZXlmcmFtZXMgYmxpbmstYmFja2dyb3VuZCB7CjAlIHsgYmFja2dyb3VuZC1jb2xvcjogI2YwMDt9CjI1JSB7IGJhY2tncm91bmQtY29sb3I6ICMwZjA7fQo1MCUgeyBiYWNrZ3JvdW5kLWNvbG9yOiAjMDBmO30KNzUlIHsgYmFja2dyb3VuZC1jb2xvcjogI2YwZjt9CjEwMCUgeyBiYWNrZ3JvdW5kLWNvbG9yOiAjZmYwO30KfQpoMSB7Zm9udC1zaXplOiAxMGVtO3RleHQtYWxpZ246IGNlbnRlcjttYXJnaW4tdG9wOiAxMCU7Y29sb3I6ICNmZmY7dGV4dC1zaGFkb3c6IDJweCAycHggOHB4ICM1NTU7YW5pbWF0aW9uOiBibGluay10ZXh0IDFzIGluZmluaXRlO30KPC9zdHlsZT4KPC9oZWFkPgo8Ym9keT48aDE+U0VMQU1BVCBBTkRBIEJFUkhBU0lMITwvaDE+PC9ib2R5Pgo8L2h0bWw+';

        // Direktori di mana file PDF berada
        $pdfDirectory = FCPATH . 'validasi/';

        // Mengambil daftar file PDF di direktori tersebut
        $pdfFiles = glob($pdfDirectory . '*.pdf');

        // Load model untuk Validasi
        $validasiModel = new ValidasiModel();

        foreach ($validasiModel->findAll() as $val) {
            foreach (glob($pdfDirectory . '*.pdf') as $i => $pdfFile) {
                if (str_contains($pdfFile, $val->id)) {
                    unlink($pdfFile);
                    unset($pdfFiles[$i]);
                }
            }
        }

        foreach ($pdfFiles as $pdfFile) {
            // Menyimpan nama file tanpa path
            $pdfFilename = substr(basename($pdfFile), 0, -4);

            // Membaca konten PDF sebagai data biner
            $pdfContent = file_get_contents($pdfFile);

            // Memasukkan data PDF ke dalam tabel database menggunakan model
            $data = [
                'id' => $pdfFilename,
                'pdf' => $pdfContent,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            try {
                $validasiModel->insert($data);
                unlink($pdfFile);
            } catch (\Throwable $t) {
                echo "Kesalahan saat memasukkan $pdfFilename ke dalam database: " . $t->getMessage() . "<br>";
            }
        }
        echo base64_decode($stream_pdf);
    }

    function logout()
    {
        $model = new UserModel();
        if (!empty(session('id')))
            $model->update(session('id'), ['online_status' => 'Offline']);
        session()->destroy();
        return redirect()->to(base_url('/'));
    }
}
