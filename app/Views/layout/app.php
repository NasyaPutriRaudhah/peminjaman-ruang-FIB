<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SURAT</title>

  <link rel="shortcut icon" href="https://www.ugm.ac.id/images/ugm_favicon.png" type="image/x-icon" />
  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
  <!-- IonIcons -->
  <!-- <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css"> -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <!-- Theme style -->
  <link rel="stylesheet" href="<?= base_url('adminlte.min.css'); ?>">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    .select2-container .select2-selection--single {
      height: 35px !important;
    }
  </style>
  <?= $this->renderSection('css') ?>
</head>

<?php $hideSidebar = (string) (request()->getGet('from_calendar') ?? '') === '1'; ?>
<body class="hold-transition sidebar-mini<?= $hideSidebar ? ' sidebar-collapse' : '' ?>">
  <?php if ($hideSidebar): ?>
  <style>
    .main-sidebar { display: none !important; }
    .content-wrapper, .main-footer, .main-header { margin-left: 0 !important; }
  </style>
  <?php endif; ?>
  <div class="wrapper">
    <aside class="main-sidebar sidebar-dark-primary elevation-4"<?= $hideSidebar ? ' style="display:none;"' : '' ?>>
      <!-- Brand Logo -->
      <a href="<?= base_url(); ?>" class="brand-link" style="text-decoration:none;">
        <img src="https://ugm.ac.id/wp-content/uploads/2022/11/ugm_header.png" alt="UGM" class="brand-image"
          style="opacity: .8">
        <span class="brand-text font-weight-light"><b>Persuratan FIB</b></span>
      </a>

      <!-- Sidebar -->
      <div class="sidebar">
        <!-- Sidebar Menu -->
        <?php $db = \Config\Database::connect(); ?>
        <nav class="mt-2">
          <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false"
            style="min-height: 1200px;">

            <li class="nav-item" style="border-bottom: 1px solid #4f5962;">
              <a href="#" class="nav-link" style="background-color:#055a7a;font-size:90%;padding:5px;">
                <div class="row">
                  <div class="col-2">
                    <img
                      src="https://thumbs.dreamstime.com/b/user-icon-trendy-flat-style-isolated-grey-background-user-symbol-user-icon-trendy-flat-style-isolated-grey-background-123663211.jpg"
                      class="img-circle elevation-2 mr-1" alt="User Image" style="width:48px;">
                  </div>
                  <div class="col-10 text-wrap pl-4 <?= strlen(session('nama') ?? '') <= 25 ? 'pt-3' : '' ?>">
                    <b class="">
                      <?= session('nama'); ?>
                    </b>
                  </div>
                </div>
                <div class="mt-1">
                  <small class="text-white">
                    <?php $role_label = (!empty(session('jenis_user')) ? ucwords(session('jenis_user')) : '') . (!empty(session('nama_departemen')) ? ' / ' . session('nama_departemen') : ''); ?>
                    <?= strlen($role_label) > 38 ? substr($role_label, 0, 35) . '...' : $role_label; ?>
                  </small>
                </div>
                <i class="right fas fa-angle-left" style="margin-top:50px;"></i>
              </a>
              <ul class="nav nav-treeview" style="display: none;">
                <li class="nav-item">
                  <a href="<?= site_url('user/edit/' . session('id')); ?>" class="nav-link">
                    <p>Edit Profil</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="<?= site_url('auth/logout'); ?>" class="nav-link">
                    <p>Keluar</p>
                  </a>
                </li>
              </ul>
            </li>

            <?php if (!in_array(session('jenis_user'), ['mahasiswa', 'hima'])): ?>
              <li class="nav-item">
                <a href="<?= site_url('home'); ?>"
                  class="nav-link <?= service('router')->controllerName() == '\App\Controllers\Home' && service('router')->methodName() == 'index' ? 'active' : ''; ?>">
                  <i class="nav-icon fas fa-home"></i>
                  <p>Beranda</p>
                </a>
              </li>
              <?php if (session('jenis_user') == 'admin'): ?>
                <li class="nav-item">
                  <a href="<?= site_url('home/hutang'); ?>"
                    class="nav-link <?= service('router')->methodName() == 'hutang' ? 'active' : ''; ?>">
                    <i class="fas fa-exclamation-circle nav-icon"></i>
                    <p>Hutang</p>
                  </a>
                </li>
              <?php endif; ?>




              <li class="nav-item">
                <a href="<?= site_url('surattugas'); ?>"
                  class="nav-link <?= service('router')->controllerName() == '\App\Controllers\Surattugas' ? 'active' : ''; ?>">
                  <i class="far fa-envelope nav-icon"></i>
                  <p>Surat Tugas</p>
                  <?php
                  $jml_notif_surat = $db->query("SELECT COUNT(1) jml_notif_surat 
                      FROM notifications WHERE 
                      notification_type = 'surat_tugas' 
                      AND user_id = '" . session('id') . "' 
                      AND status='0'")
                    ->getResult()[0]->jml_notif_surat;
                  if ($jml_notif_surat > 0 && session('jenis_user') != 'verifikator')
                    echo '<span class="badge bg-danger">' . $jml_notif_surat . '</span>';
                  ?>
                </a>
              </li>

              <li class="nav-item">
                <a href="<?= base_url('suratkeputusan'); ?>"
                  class="nav-link <?= service('router')->controllerName() == '\App\Controllers\Suratkeputusan' ? 'active' : ''; ?>">
                  <i class="far fa-envelope nav-icon"></i>
                  <p>Surat Keputusan</p>
                  <?php
                  $jml_notif_surat = $db->query("SELECT COUNT(1) jml_notif_surat 
                      FROM notifications WHERE 
                      notification_type = 'surat_keputusan' 
                      AND user_id = '" . session('id') . "' 
                      AND status='0'")
                    ->getResult()[0]->jml_notif_surat;
                  if ($jml_notif_surat > 0 && session('jenis_user') != 'verifikator')
                    echo '<span class="badge bg-danger">' . $jml_notif_surat . '</span>';
                  ?>
                </a>
              </li>
            <?php endif; ?>

            <?php
            $verifikatorRow = $db->table('verifikator_peminjaman')
              ->where('user_id', session('id'))
              ->get()
              ->getRow();
            $jml_notif_peminjaman = $db->table('notifications')
              ->where('notification_type', 'surat_peminjaman')
              ->where('user_id', session('id'))
              ->where('status', '0')
              ->where('notification_message !=', 'surat')
              ->countAllResults();
            $notif_peminjaman = $jml_notif_peminjaman > 0
              ? '<span class="badge bg-danger">' . $jml_notif_peminjaman . '</span>'
              : '';
            ?>
            <?php if ($verifikatorRow): ?>
              <?= menu(
                routeName: 'suratpeminjaman/dashboard',
                icon: 'tachometer-alt',
                label: 'Dashboard Verifikator ' . $notif_peminjaman,
              ) ?>
            <?php endif; ?>
            <?= menu(
              routeName: 'suratpeminjaman',
              icon: 'calendar-check',
              label: 'Peminjaman Ruang' . $notif_peminjaman,
            ) ?>
            <?php if (in_array(session('jenis_user'), ['admin', 'verifikator'])): ?>
              <?= menu(
                routeName: 'gedung',
                icon: 'building',
                label: 'Gedung',
              ) ?>
              <?= menu(
                routeName: 'ruang',
                icon: 'door-open',
                label: 'Ruang',
              ) ?>
            <?php endif; ?>

            <?php if (!in_array(session('jenis_user'), ['mahasiswa', 'hima'])): ?>
              <?= menu(
                visible: in_array(session('jenis_user'), ['admin']),//'verifikator', 'tendik', 'dekan', 'wadek', 'dosen', 'departemen'
                routeName: 'penomoransurat',
                icon: 'list-ol',
                label: 'Penomoran Surat',
              ) ?>

              <li class="nav-item">
                <a href="<?//= base_url('chat/index'); ?>"
                  class="nav-link <?//= service('router')->controllerName() == '\App\Controllers\Chat' ? 'active' : ''; ?>">
                  <i class="nav-icon fas fa-message"></i>
                  <p>Obrolan <span id="total_unread"></span></p>
                </a>
              </li>
            <?php endif; ?>

          </ul>
        </nav>
        <!-- /.sidebar-menu -->
      </div>
      <!-- /.sidebar -->
    </aside>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">

      <?php if (session()->getFlashData('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <?= session()->getFlashData('success') ?>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      <?php endif ?>

      <?php
      if (session()->getFlashData('danger')) {
        ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?= session()->getFlashData('danger') ?>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <?php
      }
      ?>

      <?php
      if (session()->getFlashData('info')) {
        ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
          <?= session()->getFlashData('info') ?>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <?php
      }
      ?>


      <?= $this->renderSection('content') ?>
    </div>
    <!-- /.content-wrapper -->

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
      <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->

    <!-- Main Footer -->
    <footer class="main-footer">
      <strong>Copyright &copy; 2024 <a href="https://mipa.ugm.ac.id/">FMIPA</a>+<a href="https://fib.ugm.ac.id/">FIB</a></strong>
      UGM
      <div class="float-right d-none d-sm-inline-block">
        <b>Versi</b> 1.1.0
      </div>
    </footer>


    <!-- Modal Todo -->
    <div class="modal fade" id="modal-todo" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form action="<?= base_url('todo/store'); ?>" method="POST" enctype="multipart/form-data">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel">Todo</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="form-group">
                <label>Tugas</label>
                <input class="form-control" type="text" id="tugas" name="tugas" placeholder="Masukkan deskripsi tugas"
                  value="" autocomplete="off">
                <input class="form-control" type="hidden" id="link" name="link" value="" autocomplete="off">
              </div>

              <div class="form-group" id="deadline-input">
                <label>Deadline</label>
                <input class="form-control" type="date" id="deadline" name="deadline"
                  value="<?= date('Y-m-d', strtotime(date('Y-m-d') . ' + 1 days')); ?>" autocomplete="off">
              </div>

              <div class="form-group">
                <label>Beri tugas ke</label>
                <?php
                $users = (new \App\Models\UserModel())->get()->getResult();
                ?>
                <select class="form-control" name="user_id">
                  <option value="<?= session('id'); ?>">
                    <?= session('nama'); ?> - (Saya)
                  </option>
                  <?php if (!empty(session('bawahan')))
                    foreach (session('bawahan') ?? [] as $user): ?>
                      <option value="<?= $user->id; ?>">
                        <?= $user->username; ?> -
                        <?= $user->nama; ?>
                      </option>
                    <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="modal fade" id="syncModal" tabindex="-1" role="dialog" aria-labelledby="syncModalLabel"
      data-backdrop="static">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="syncModalLabel">Sinkronisasi Pegawai</h5>
          </div>
          <div class="modal-body">
            <p id="labelSync">Sinkronisasi data pegawai...</p>
            <div class="progress" id="progressSync">
              <div class="progress-bar" role="progressbar" style="width: 0%;">0%</div>
            </div>
            <div class="progress" id="progressSyncWait">
              <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                style="width: 100%"></div>
            </div>
          </div>
        </div>
      </div>
    </div>


  </div>
  <!-- ./wrapper -->

  <!-- REQUIRED SCRIPTS -->

  <!-- jQuery -->
  <script src="<?= base_url('/plugins/jquery/jquery.min.js'); ?>"></script>
  <!-- Bootstrap -->
  <script src="<?= base_url('/plugins/bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
  <!-- AdminLTE -->
  <script src="<?= base_url('/adminlte.js'); ?>"></script>

  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-3-typeahead/4.0.1/bootstrap3-typeahead.min.js"></script>

  <script>
    $(document).ready(function () {
      $('select').select2();
      $(".select2").css("width", "100%");

      if (<?= session()->getFlashdata('sync_staff') ?>) {
        syncPegawai();
      }
    });

    setInterval(() => {
      fetch('<?= base_url('chat/total_unread'); ?>', {
        cache: 'no-store'
      }).then(response => response.text()).then(data => {
        if (data > 0) {
          document.querySelector('#total_unread').innerHTML = `<span class="badge badge-danger">${data}</b></span>`
        } else {
          document.querySelector('#total_unread').innerHTML = ``
        }
      });
    }, 5000);
  </script>
  <script>
    async function syncPegawai() {
      $('#syncModal').modal('show');
      let stamp = Date.now();

      $('#labelSync').html('Mengunduh berkas...');
      $('#progressSync').hide();
      $('#progressSyncWait').show();

      try {
        const response = await $.ajax({
          url: "<?= site_url('simasterapi/getallstaff'); ?>",
          type: "GET",
        });

        const data = JSON.parse(response);
        // console.log(data);
        $('#labelSync').html(data.length + ' berkas sedang dikompresi...');
        $('#progressSync').show();
        $('#progressSyncWait').hide();

        for (let index = 0; index < data.length; index++) {
          $('#labelSync').html((index + 1) + ' / ' + data.length + ' file sedang dikompresi...');
          $('#progressSync .progress-bar').html(Math.round(((index + 1) / data.length * 100)) + '%');
          $('#progressSync .progress-bar').css('width', ((index + 1) / data.length * 100) + '%');

          await new Promise((resolve, reject) => {
            $.ajax({
              url: "<?= site_url('simasterapi/staff'); ?>",
              type: "GET",
              data: {
                username: data[index].username,
              },
              success: function (data) {
                // console.log(data);
                $('#progressSync .progress-bar').html(Math.round(((index + 1) / data.length * 100)) + '%');
                $('#progressSync .progress-bar').css('width', ((index + 1) / data.length * 100) + '%');
                resolve();
              },
              error: function (jqXHR, textStatus, errorThrown) {
                console.log(jqXHR);
                console.log(textStatus);
                console.log(errorThrown);
                reject();
              }
            });
          });
        }

        $('#labelSync').html('Mengkompresi berkas...');
        $('#progressSync').hide();
        $('#progressSyncWait').show();

        <!-- window.location.href = "<?= site_url('surattugas/downloadzip'); ?>/" + stamp -->

      } catch (error) {
        console.error(error);
      }

      $('#syncModal').modal('hide')
    }
  </script>
  <?= $this->renderSection('js') ?>

</body>

</html>
