<?php
function convertDays($daysString) {
  // Array of day names corresponding to the string indexes
  $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  
  // Initialize an empty array to hold the selected days
  $selectedDays = [];
  
  // Iterate over the daysString and push the corresponding day name if the value is '1'
  for ($i = 0; $i < strlen($daysString); $i++) {
      if ($daysString[$i] === '1') {
          $selectedDays[] = $days[$i];
      }
  }
  
  // Join the selected days with commas and return the result
  return implode(', ', $selectedDays);
}
?>
<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<style>
  .btn-group-toggle>.btn:hover {
    background-color: #bfb;
    color: green;
  }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="card">
  <div class="card-header">
    <h4>
      <?= $action == 'update' ? 'Edit' : 'Tambah'; ?> Surat Peminjaman
    </h4>
  </div>
  <div class="card-body">

    <form action="<?= site_url('suratpeminjaman/' . $action) . ($action == 'update' ? '/' . $row->id : '') ?>" method="post" enctype="multipart/form-data">
    <div class="row">
      <div class="col-6">
        <div class="form-group">
          <label>No Surat <span style="color: red;">*</span></label>
          <input required type="text" class="form-control" name="no_surat" value="<?= $row->no_surat; ?>">
        </div>
        <div class="form-group">
          <label>Perihal <span style="color: red;">*</span></label>
          <input required type="text" class="form-control" name="perihal" value="<?= $row->perihal; ?>">
        </div>
        <div class="form-group">
          <label>Nama Kegiatan <span style="color: red;">*</span></label>
          <input required type="text" class="form-control" name="nama_surat" value="<?= $row->nama_surat; ?>">
        </div>
        <div class="form-group">
          <label>Tanggal Surat <span style="color: red;">*</span></label>
          <input required type="date" class="form-control" name="tanggal_surat" value="<?$row->tanggal_surat ? date('Y-m-d', strtotime($row->tanggal_surat)) : ''; ?>">
        </div>
      </div>
      <div class="col-6">
        <div class="form-group">
          <label>Kontak yang bisa dihubungi<span style="color: red;">*</span></label>
          <input placeholder="Nama pemilik kontak (0812xxxxxx)" required type="text" class="form-control" name="no_kontak" value="<?= $row->no_kontak; ?>">
        </div>
        <div class="form-group">
          <label>Nama/Jabatan Ketua/Pimpinan Kegiatan <span style="color: red;">*</span></label>
          <input required type="text" class="form-control" name="ketua_kegiatan" value="<?= $row->ketua_kegiatan; ?>">
        </div>
        <div class="form-group">
          <label>Surat Pengajuan</label>
          <!-- maksimal 9 MB -->
          <span class="">(Max 9 MB)</span>
          <div class="input-group mb-3">
            <div class="custom-file">
              <input type="file" id="surat_pengajuan" name="surat_pengajuan" class="custom-file-input" accept=".pdf">
              <label class="custom-file-label" for="surat_pengajuan">Pilih file</label>
            </div>
          </div>
        </div>
      </div>
    </div>
      <div class="form-group">
        <label>Deskripsi<span style="color: red;">*</span></label>
        <textarea placeholder="Jumlah peserta, layout ruangan, kebutuhan jumlah meja dan kursi tambahan, kebutuhan personil kebersihan, PIC, dll." required class="form-control" name="isi_surat"><?= $row->isi_surat; ?></textarea>
      </div>
      <?php if($isVerifikator): ?>
      <div hidden class="form-group">
        <label>Perlu surat jawaban</label>
        <select class="form-control" name="perlu_surat_jawaban">
          <option value="1" <?= $row->perlu_surat_jawaban == 1 ? 'selected' : '' ?>>Ya</option>
        </select>
      </div>
      <div class="form-group">
        <label>Biaya Total</label>
        <input type="number" class="form-control" name="biaya_total" value="<?= $row->biaya_total; ?>">
      </div>
      <?php endif ?>

      <div class="form-group">
        <label>Pemilik Kegiatan <span style="color: red;">*</span></label>
        <select class="form-control" name="tipe" required>
          <option value="A" <?= $row->tipe == "A" ? 'selected' : '' ?>>Mahasiswa MIPA</option>
          <option value="I" <?= $row->tipe == "I" ? 'selected' : '' ?>>Fakultas</option>
          <option value="C" <?= $row->tipe == "C" ? 'selected' : '' ?>>Departemen Matematika</option>
          <option value="D" <?= $row->tipe == "D" ? 'selected' : '' ?>>Departemen IKE</option>
          <option value="G" <?= $row->tipe == "G" ? 'selected' : '' ?>>Departemen Fisika</option>
          <option value="F" <?= $row->tipe == "F" ? 'selected' : '' ?>>Departemen Kimia</option>
          <option value="E" <?= $row->tipe == "E" ? 'selected' : '' ?>>Umum</option>
        </select>
      </div>
      <div class="form-group">
        <label>Ruang yang akan dipinjam <span style="color: red;">*</span></label>
        <div class="">
          <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#reservationModal">
            Reservasi ruang...
          </button>
          <table class="table table-sm">
            <thead>
              <tr>
                <th scope="col">Nama Gedung</th>
                <th scope="col">Nama Ruang</th>
                <th scope="col">Waktu Mulai</th>
                <th scope="col">Waktu Selesai</th>
                <th scope="col">Perulangan</th>
              </tr>
            </thead>
            <tbody id="selectedTimeRanges">
              <?php $repeat_id = -1; ?>
              <?php foreach ($jadwals as $jadwal) : ?>
              <?php if (empty($jadwal->repeat_id) ||$repeat_id != $jadwal->repeat_id ?? 0) : ?>
                <tr>
                  <td>
                      <input type="hidden" name="ruang_id[]" value="<?= $jadwal->ruang->id ?>" />
                      <?php if (empty($jadwal->repeat_id)) : ?>
                        <input required type="hidden" name="tanggal_mulai_pinjam[]" value="<?= $jadwal->tanggal_mulai_pinjam ?>" />
                        <input required type="hidden" name="tanggal_selesai_pinjam[]" value="<?= $jadwal->tanggal_selesai_pinjam ?>" />
                        <input required type="hidden" name="jam_mulai_pinjam[]" value="<?= $jadwal->jam_mulai_pinjam ?>" />
                        <input required type="hidden" name="jam_selesai_pinjam[]" value="<?= $jadwal->jam_selesai_pinjam ?>" />
                      <?php else: ?>
                        <input type="hidden" name="tanggal_mulai_pinjam[]" value="<?= date('Y-m-d H:i', $jadwal->start_time) ?>" />
                        <input type="hidden" name="tanggal_selesai_pinjam[]" value="<?= date('Y-m-d H:i', $jadwal->end_time) ?>" />
                        <input type="hidden" name="jam_mulai_pinjam[]" value="<?= date('H:i', $jadwal->start_time) ?>" />
                        <input type="hidden" name="jam_selesai_pinjam[]" value="<?= date('H:i', $jadwal->end_time) ?>" />
                        <input type="hidden" name="month_absolute[]" value="<?= $jadwal->month_absolute ?>" />
                        <input type="hidden" name="month_relative[]" value="<?= $jadwal->month_relative ?>" />
                      <?php endif ?>
                      <input type="hidden" name="rep_type[]" value="<?= $jadwal->rep_type ?>" />
                      <input type="hidden" name="rep_opt[]" value="<?= $jadwal->rep_opt ?>" />
                      <input type="hidden" name="rep_end_date[]" value="<?= !empty($jadwal->end_date) ? date('Y-m-d', (int)$jadwal->end_date) : '' ?>" />
                      <input type="hidden" name="rep_interval[]" value="<?= $jadwal->rep_interval ?>" />
                    <?= $jadwal->nama_gedung ?>
                  </td>
                  <td><?= $jadwal->nama_ruang ?></td>
                  <td><?= date('Y-m-d H:i', strtotime($jadwal->tanggal_mulai_pinjam)) ?></td>
                  <td><?= date('Y-m-d H:i', strtotime($jadwal->tanggal_selesai_pinjam)) ?></td>
                  <!-- <td><?= date('H:i', strtotime($jadwal->jam_mulai_pinjam)) ?></td>
                  <td><?= date('H:i', strtotime($jadwal->jam_selesai_pinjam)) ?></td> -->
                  <td>
                    <?php
                      switch ($jadwal->rep_type) {
                        case 1:
                          echo "Setiap " . ($jadwal->rep_interval == 1 ? '' : $jadwal->rep_interval . ' ') . "hari, 
                          Hingga: " . date('Y-m-d', $jadwal->end_date);
                          break; 
                        case 2:
                          echo "Setiap " . ($jadwal->rep_interval == 1 ? '' : $jadwal->rep_interval . ' ') . "minggu, 
                          Hari: " . convertDays($jadwal->rep_opt) . "<br />
                          Hingga: " . date('Y-m-d', $jadwal->end_date);
                          break; 
                        case 3:
                          $setiap = '';
                          if(!empty($jadwal->month_absolute)) {
                              $setiap = `tanggal $jadwal->month_absolute`;
                          } elseif (!empty($jadwal->month_relative)){
                              $relative_week = (int)$jadwal->month_relative;  // Ambil bagian minggu relatif sebagai integer
                              $day_of_week = substr($jadwal->month_relative, -2);  // Ambil bagian hari (SU, MO, dll.)
                              $monthRelativeOrdLabel = [
                                  '1' => 'Minggu pertama',
                                  '2' => 'Minggu kedua',
                                  '3' => 'Minggu ketiga',
                                  '4' => 'Minggu keempat',
                                  '5' => 'Minggu kelima',
                                  '-1' => 'Minggu terakhir',
                                  '-2' => 'Minggu kedua terakhir',
                                  '-3' => 'Minggu ketiga terakhir',
                                  '-4' => 'Minggu keempat terakhir',
                                  '-5' => 'Minggu kelima terakhir'
                              ];
                              
                              $monthRelativeDayLabel = [
                                  'SU' => 'Minggu',
                                  'MO' => 'Senin',
                                  'TU' => 'Selasa',
                                  'WE' => 'Rabu',
                                  'TH' => 'Kamis',
                                  'FR' => 'Jumat',
                                  'SA' => 'Sabtu'
                              ];
                              $setiap = $monthRelativeDayLabel[$day_of_week] . ' ' . $monthRelativeOrdLabel[$relative_week];
                          }
                          echo "Setiap " . ($jadwal->rep_interval == 1 ? '' : $jadwal->rep_interval . ' ') . "bulan, 
                          $setiap<br />
                          Hingga: " . date('Y-m-d', $jadwal->end_date);
                          break; 
                        case 4:
                          # code...
                          break;                        
                        default:
                          # code...
                          break;
                      }
                    ?>
                  </td>
                  <td>
                    <button type="button" class="btn btn-sm btn-danger delete-btn">
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php if (!empty($jadwal->repeat_id)) $repeat_id = $jadwal->repeat_id; ?>
              <?php endif ?>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php
        $fasilitasTambahan = [];
        if (!empty($row->fasilitas_tambahan)) {
          $decoded = json_decode((string) $row->fasilitas_tambahan, true);
          if (is_array($decoded)) {
            $fasilitasTambahan = $decoded;
          }
        }
        $ftChecked = function(string $group, string $item) use ($fasilitasTambahan): string {
          return in_array($item, $fasilitasTambahan[$group] ?? [], true) ? 'checked' : '';
        };
        $ftQty = function(string $item) use ($fasilitasTambahan): string {
          return esc($fasilitasTambahan['qty'][$item] ?? '');
        };
      ?>
      <div class="form-group">
        <label>Fasilitas Tambahan (Opsional)</label>
        <input type="hidden" name="fasilitas_tambahan" id="fasilitas_tambahan" value="<?= esc(json_encode($fasilitasTambahan, JSON_UNESCAPED_UNICODE)) ?>">
        <div class="border rounded p-3">
          <div class="mb-2"><strong>A. Ruang/Area</strong></div>
          <div class="form-check">
            <input class="form-check-input ft-check" type="checkbox" data-group="ruang_area" value="Plaza Margono Lt. 1" id="ft_ruang_plaza_margono" <?= $ftChecked('ruang_area', 'Plaza Margono Lt. 1') ?>>
            <label class="form-check-label" for="ft_ruang_plaza_margono">Plaza Margono Lt. 1</label>
          </div>
          <div class="form-check">
            <input class="form-check-input ft-check" type="checkbox" data-group="ruang_area" value="Plaza Poerbatiaraka Lt. 1" id="ft_ruang_plaza_poerbatiaraka" <?= $ftChecked('ruang_area', 'Plaza Poerbatiaraka Lt. 1') ?>>
            <label class="form-check-label" for="ft_ruang_plaza_poerbatiaraka">Plaza Poerbatiaraka Lt. 1</label>
          </div>
          <div class="form-check">
            <input class="form-check-input ft-check" type="checkbox" data-group="ruang_area" value="Bangku Hitam" id="ft_ruang_bangku_hitam" <?= $ftChecked('ruang_area', 'Bangku Hitam') ?>>
            <label class="form-check-label" for="ft_ruang_bangku_hitam">Bangku Hitam</label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input ft-check" type="checkbox" data-group="ruang_area" value="Bangku Coklat" id="ft_ruang_bangku_coklat" <?= $ftChecked('ruang_area', 'Bangku Coklat') ?>>
            <label class="form-check-label" for="ft_ruang_bangku_coklat">Bangku Coklat</label>
          </div>

          <div class="mb-2 mt-2"><strong>B. Perlengkapan</strong></div>
          <?php
            $perlengkapan = ['Meja', 'Kursi', 'Layar', 'Sound Portable', 'Standmic', 'Level'];
            foreach ($perlengkapan as $idx => $item):
              $id = 'ft_perlengkapan_' . $idx;
              $isQty = in_array($item, ['Meja', 'Kursi', 'Standmic', 'Level'], true);
          ?>
          <div class="form-row align-items-center mb-1">
            <div class="col-auto">
              <div class="form-check">
                <input class="form-check-input ft-check" type="checkbox" data-group="perlengkapan" value="<?= esc($item) ?>" id="<?= $id ?>" <?= $ftChecked('perlengkapan', $item) ?>>
                <label class="form-check-label" for="<?= $id ?>"><?= esc($item) ?></label>
              </div>
            </div>
            <?php if ($isQty): ?>
            <div class="col-auto">
              <input type="number" min="1" class="form-control form-control-sm ft-qty" data-item="<?= esc($item) ?>" placeholder="Jumlah (bh)" style="width:130px;" value="<?= $ftQty($item) ?>">
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>

          <div class="mb-2 mt-2"><strong>C. Peralatan</strong></div>
          <?php
            $peralatan = ['LCD', 'Kamera', 'Microphone', 'Mimbar', 'Kain Backdrop', 'Gamelan'];
            foreach ($peralatan as $idx => $item):
              $id = 'ft_peralatan_' . $idx;
              $isQty = in_array($item, ['LCD', 'Microphone', 'Mimbar', 'Kain Backdrop'], true);
          ?>
          <div class="form-row align-items-center mb-1">
            <div class="col-auto">
              <div class="form-check">
                <input class="form-check-input ft-check" type="checkbox" data-group="peralatan" value="<?= esc($item) ?>" id="<?= $id ?>" <?= $ftChecked('peralatan', $item) ?>>
                <label class="form-check-label" for="<?= $id ?>"><?= esc($item) ?></label>
              </div>
            </div>
            <?php if ($isQty): ?>
            <div class="col-auto">
              <input type="number" min="1" class="form-control form-control-sm ft-qty" data-item="<?= esc($item) ?>" placeholder="Jumlah (bh)" style="width:130px;" value="<?= $ftQty($item) ?>">
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>

          <div class="mb-2 mt-2"><strong>D. Tempat/Ruang</strong></div>
          <?php
            $tempat = ['Studio Musik', 'Multimedia', 'Halaman Margono'];
            foreach ($tempat as $idx => $item):
              $id = 'ft_tempat_' . $idx;
          ?>
          <div class="form-check">
            <input class="form-check-input ft-check" type="checkbox" data-group="tempat" value="<?= esc($item) ?>" id="<?= $id ?>" <?= $ftChecked('tempat', $item) ?>>
            <label class="form-check-label" for="<?= $id ?>"><?= esc($item) ?></label>
          </div>
          <?php endforeach; ?>
          <small class="text-muted d-block mt-2">Centang item yang dibutuhkan. Isi jumlah bila tersedia.</small>
        </div>
      </div>
      <div class="form-group">
        <button type="reset" class="btn btn-warning" id="resetBtn">Reset</button>
        <button type="submit" class="btn btn-success" id="simpanDraftBtn" name="status" value="preview">
          <span class="spinner-border spinner-border-sm mr-1 d-none" id="spinnerDraft" role="status" aria-hidden="true"></span>
          Simpan Draft
        </button>
        <button type="submit" class="btn btn-primary" id="ajukanBtn" name="status" value="1">
          <span class="spinner-border spinner-border-sm mr-1 d-none" id="spinnerAjukan" role="status" aria-hidden="true"></span>
          Ajukan
        </button>
      </div>
    </form>
  </div>
</div>


<!-- Reservation Modal -->
<div class="modal fade" id="reservationModal" tabindex="-1" role="dialog" aria-labelledby="reservationModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:95%;">
    <div class="modal-content" style="min-height:400px">
      <div class="modal-header">
        <button type="button" class="btn btn-sm btn-outline-secondary mr-2" id="reservationBack">
          <i class="fas fa-arrow-left"></i>
        </button>
        <h5 class="modal-title" id="reservationModalLabel">Reservasi Ruang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <!-- Room reservation inputs -->
        <form id="reservationForm">
          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="q">Cari ruang</label>
              <input type="text" class="form-control" id="q" placeholder="Cari nama, kode, atau gedung" required>
            </div>
            <div hidden class="form-group col-md-3">
              <label for="checkInDate">Check-In Date</label>
              <input type="date" class="form-control" value="<?= date('Y-m-d') ?>" id="checkInDate" required>
            </div>
            <div hidden class="form-group col-md-3">
              <label for="checkOutDate">Check-Out Date</label>
              <input type="date" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" id="checkOutDate" required>
            </div>
            <div class="form-group col-md-6">
              <label for="gedung_id">Gedung</label>
              <select class="form-control" id="gedung_id">
                <!-- Populated via AJAX -->
              </select>
            </div>
            
            <!-- <div class="form-group col-md-3">
              <label for="checkInDate">Check-In Time</label>
              <input type="time" class="form-control" value="<?= date('H:i:s') ?>" id="checkInDate" required>
            </div>
            <div class="form-group col-md-3">
              <label for="checkOutDate">Check-Out Time</label>
              <input type="time" class="form-control" value="<?= date('H:i:s') ?>" id="checkOutDate" required>
            </div> -->
            <div class="form-group col-md-12">
              <button type="button" class="btn btn-sm btn-primary btn-block" id="cariButton">Cari</button>
            </div>
          </div>
          <div class="list-group" style="max-height: 600px;overflow-y: auto;" id="ruangList"></div>
                <div class="form-group mt-2">
                  <button type="button" class="btn btn-success btn-block" id="batchChooseRuangBtn">Pilih Ruang (Batch)</button>
                </div>
        </form>
        <div class="list-group" style="max-height: 600px;overflow-y: auto;" id="reservationDetail"></div>
        
        <!-- Batch Date/Time Modal -->
        <div class="modal fade" id="batchDateTimeModal" tabindex="-1" role="dialog" aria-labelledby="batchDateTimeModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="batchDateTimeModalLabel">Pilih Tanggal & Waktu untuk Ruang Terpilih</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                <form id="batchDateTimeForm">
                  <div id="batchDateTimeInputs"></div>
                  <button type="button" class="btn btn-primary mt-3" id="saveBatchDateTime">Simpan Pilihan</button>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="submitReservation()">Pulih</button>
      </div> -->
    </div>
  </div>
</div>
<?= $this->endSection() ?>


<?= $this->section('js') ?>
<script>
  function collectFasilitasTambahan() {
    const data = { ruang_area: [], perlengkapan: [], peralatan: [], tempat: [], qty: {} };
    document.querySelectorAll('.ft-check').forEach(function(cb) {
      if (cb.checked) {
        const g = cb.getAttribute('data-group');
        if (data[g]) data[g].push(cb.value);
      }
    });
    document.querySelectorAll('.ft-qty').forEach(function(inp) {
      const v = (inp.value || '').trim();
      const item = inp.getAttribute('data-item');
      if (v !== '' && item) data.qty[item] = v;
    });
    const hasAny = data.ruang_area.length || data.perlengkapan.length || data.peralatan.length || data.tempat.length || Object.keys(data.qty).length;
    const el = document.getElementById('fasilitas_tambahan');
    if (el) el.value = hasAny ? JSON.stringify(data) : '';
  }

  $(function() {
    let lastSubmitBtn = null;
    $(document).on('change input', '.ft-check, .ft-qty', collectFasilitasTambahan);
    collectFasilitasTambahan();
    $('#simpanDraftBtn, #ajukanBtn').on('click', function() {
      lastSubmitBtn = this.id;
      if (this.id === 'simpanDraftBtn') {
        $('#spinnerDraft').removeClass('d-none');
      } else if (this.id === 'ajukanBtn') {
        $('#spinnerAjukan').removeClass('d-none');
      }
    });
    $('form').not('#reservationForm').not('#batchDateTimeForm').on('submit', function() {
      collectFasilitasTambahan();
      setTimeout(function() {
        $('#simpanDraftBtn, #ajukanBtn, #resetBtn').prop('disabled', true);
      }, 100);
    });
    $('form').not('#reservationForm').not('#batchDateTimeForm').on('reset', function() {
      $('#spinnerDraft, #spinnerAjukan').addClass('d-none');
      $('#simpanDraftBtn, #ajukanBtn, #resetBtn').prop('disabled', false);
    });
  });
  $(document).ready(function() {
    let batchSelectedRuang = [];
    let hasBentrok = false;
    
    $(document).on('change', '.ruang-checkbox', function() {
      const ruangId = $(this).val();
      if ($(this).is(':checked')) {
        if (!batchSelectedRuang.includes(ruangId)) batchSelectedRuang.push(ruangId);
      } else {
        batchSelectedRuang = batchSelectedRuang.filter(id => id !== ruangId);
      }
    });

    $('#batchChooseRuangBtn').on('click', function() {
      if (batchSelectedRuang.length === 0) {
        alert('Pilih minimal satu ruang terlebih dahulu!');
        return;
      }
      hasBentrok = false;
      let html = '';
      let timeOptions = '';
      for (let h = 6; h <= 21; h++) {
        let hour = h < 10 ? '0' + h : h;
        timeOptions += `<option value="${hour}:00:00">${hour}:00</option>`;
        timeOptions += `<option value="${hour}:30:00">${hour}:30</option>`;
      }
      html += `<div class="card mb-2"><div class="card-body p-2">
        <strong>Semua ruang terpilih (${batchSelectedRuang.length} ruang)</strong><br>
        <label>Tanggal Mulai:</label>
        <input type="date" id="batch_tanggal_mulai" class="form-control form-control-sm" required>
        <label>Jam Mulai:</label>
        <select id="batch_jam_mulai" class="form-control form-control-sm" required>${timeOptions}</select>
        <label>Tanggal Selesai:</label>
        <input type="date" id="batch_tanggal_selesai" class="form-control form-control-sm" required>
        <label>Jam Selesai:</label>
        <select id="batch_jam_selesai" class="form-control form-control-sm" required>${timeOptions}</select>
        <div id="batchBentrokInfo" class="mt-2"></div>
      </div></div>`;
      $('#batchDateTimeInputs').html(html);
      $('#batchDateTimeModal').modal('show');
      $('#saveBatchDateTime').prop('disabled', true);
    });

    $(document).on('change', '#batch_tanggal_mulai, #batch_jam_mulai, #batch_tanggal_selesai, #batch_jam_selesai', function() {
      if (batchSelectedRuang.length === 0) return;
      const tanggalMulai = $('#batch_tanggal_mulai').val();
      const jamMulai = $('#batch_jam_mulai').val();
      const tanggalSelesai = $('#batch_tanggal_selesai').val();
      const jamSelesai = $('#batch_jam_selesai').val();
      if (!tanggalMulai || !jamMulai || !tanggalSelesai || !jamSelesai) {
        $('#saveBatchDateTime').prop('disabled', true);
        return;
      }
      
      $('#saveBatchDateTime').prop('disabled', true);
      $('#batchBentrokInfo').html('<span style="color:blue">Memeriksa bentrok...</span>');
      
      $.ajax({
        url: '<?= site_url('suratpeminjaman/cekbentrok') ?>',
        method: 'POST',
        data: {
          ruang_ids: batchSelectedRuang,
          tanggal_mulai: tanggalMulai,
          jam_mulai: jamMulai,
          tanggal_selesai: tanggalSelesai,
          jam_selesai: jamSelesai
        },
        success: function(resp) {
          let info = '';
          if (resp && resp.bentrok && resp.bentrok.length > 0) {
            hasBentrok = true;
            info = '<span style="color:red"><strong>Ã¢Å¡Â Ã¯Â¸Â Bentrok pada ruang: ' + resp.bentrok.join(', ') + '</strong></span>';
            $('#saveBatchDateTime').prop('disabled', true);
          } else {
            hasBentrok = false;
            info = '<span style="color:green"><strong>Ã¢Å“â€œ Tidak ada bentrok</strong></span>';
            $('#saveBatchDateTime').prop('disabled', false);
          }
          $('#batchBentrokInfo').html(info);
        },
        error: function() {
          hasBentrok = true;
          $('#batchBentrokInfo').html('<span style="color:red">Gagal cek bentrok</span>');
          $('#saveBatchDateTime').prop('disabled', true);
        }
      });
    });

    $('#saveBatchDateTime').on('click', function() {
      // Check for conflict before saving
      if (hasBentrok) {
        alert('Tidak dapat menyimpan! Ada bentrok pada ruang yang dipilih. Silakan pilih waktu lain.');
        return;
      }
      
      const tglMulai = $('#batch_tanggal_mulai').val();
      const jamMulai = $('#batch_jam_mulai').val();
      const tglSelesai = $('#batch_tanggal_selesai').val();
      const jamSelesai = $('#batch_jam_selesai').val();
      if (!tglMulai || !jamMulai || !tglSelesai || !jamSelesai) {
        alert('Mohon lengkapi semua field tanggal dan waktu!');
        return;
      }

      // Combine date and time into datetime string (YYYY-MM-DD HH:mm:ss)
      function combineDateTime(date, time) {
        return date + ' ' + time;
      }

      $('#ruangList .ruang-checkbox:checked').each(function() {
        const ruangId = $(this).val();
        const ruangName = $(this).closest('.list-group-item').find('h5').text().split(' - ')[1];
        const gedungName = $(this).closest('.list-group-item').find('h5').text().split(' - ')[0];
        const repType = 0;
        const repOpt = '';
        const repEndDate = '';
        const repInterval = 1;
        const monthAbsolute = '';
        const monthRelative = '';
        const mulaiDatetime = combineDateTime(tglMulai, jamMulai); // e.g. 2026-01-23 08:00:00
        const selesaiDatetime = combineDateTime(tglSelesai, jamSelesai);
        $('#selectedTimeRanges').append(`
          <tr>
            <td>
              <input type="hidden" name="ruang_id[]" value="${ruangId}" />
              <input type="hidden" name="tanggal_mulai_pinjam[]" value="${mulaiDatetime}" />
              <input type="hidden" name="tanggal_selesai_pinjam[]" value="${selesaiDatetime}" />
              <input type="hidden" name="jam_mulai_pinjam[]" value="${jamMulai}" />
              <input type="hidden" name="jam_selesai_pinjam[]" value="${jamSelesai}" />
              <input type="hidden" name="rep_type[]" value="${repType}" />
              <input type="hidden" name="rep_opt[]" value="${repOpt}" />
              <input type="hidden" name="rep_end_date[]" value="${repEndDate}" />
              <input type="hidden" name="rep_interval[]" value="${repInterval}" />
              <input type="hidden" name="month_absolute[]" value="${monthAbsolute}" />
              <input type="hidden" name="month_relative[]" value="${monthRelative}" />
              ${ruangName}
            </td>
            <td>${gedungName}</td>
            <td>${mulaiDatetime.substring(0,16)}</td>
            <td>${selesaiDatetime.substring(0,16)}</td>
            <td>-</td>
            <td><button type="button" class="btn btn-sm btn-danger delete-btn"><i class="fas fa-trash"></i></button></td>
          </tr>
        `);
      });
      $('#batchDateTimeModal').modal('hide');
      $('#reservationModal').modal('hide');
      // Clear selection
      $('#ruangList .ruang-checkbox').prop('checked', false);
      batchSelectedRuang = [];
    });
    $("input[type='checkbox']").click(function() {
      if ($(this).is(":checked")) {
        $(this).parent().removeClass("btn-outline-success").addClass("btn-success");
      } else {
        $(this).parent().removeClass("btn-success").addClass("btn-outline-success");
      }
    });
  });

  document.querySelector('.custom-file-input').addEventListener('change', function(e) {
    var fileName = document.getElementById("surat_pengajuan").files[0].name;
    var nextSibling = e.target.nextElementSibling
    nextSibling.innerText = fileName
  })
</script>
<script src="<?= base_url('/plugins/tinymce/tinymce.min.js'); ?>"></script>
<script>
  // tinymce.init({
  //   selector: 'textarea',
  //   plugins: 'preview importcss searchreplace autolink autosave save directionality code visualblocks visualchars fullscreen image link media template codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists help charmap quickbars emoticons',
  //   menubar: '',
  //   toolbar: 'undo redo table numlist bullist alignleft aligncenter alignright alignjustify',
  //   toolbar_sticky: true,
  //   content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }'
  // });

  $(document).ready(function() {

    $("#reservationBack").hide();
    let checkInDate = $("#checkInDate").val();
    let checkOutDate = $("#checkOutDate").val();

     // Load buildings for dropdown
    let gedungMap = {};
    $.ajax({
      url: "<?= site_url('/gedung/getJson') ?>",
      method: "GET",
      dataType: "json",
      success: function(response) {
        $("#gedung_id").empty().append('<option value="">Semua Gedung</option>');
        $.each(response.data, function(index, gedung) {
          $("#gedung_id").append(`<option value="${gedung.id}">${gedung.nama_gedung}</option>`);
          gedungMap[gedung.id] = gedung;
        });
        $("#cariButton").click();
      }
    });

    // Attach a click event to the "Cari" button
    $("#cariButton").click(function() {
      checkInDate = $("#checkInDate").val();
      checkOutDate = $("#checkOutDate").val();
      var gedungId = $("#gedung_id").val();
      
      $('#ruangList .ruang-checkbox').prop('checked', false);
      batchSelectedRuang = [];
      // Perform an AJAX request to load data from the API
      $.ajax({
        url: "<?= base_url('api/ruang') ?>",
        method: "GET",
        data: {
            q: $("#q").val(),
            gedung_id: gedungId,
        },
        beforeSend: function() {
            $("#ruangList").html("Sedang memuat...");
        },
        success: function(data) {
          // Clear the existing content
          $("#ruangList").empty();

          if (data.data.length == 0) {
            $("#ruangList").html("Tidak ada data ruang");
            return;
          }
          // Simplified loop
          for (var i = 0; i < data.data.length; i++) {
            if (gedungId && gedungId != data.data[i].gedung.id) {
              continue;
            }
            var ruang = data.data[i];
            var foto = (ruang.foto && ruang.foto[0]) ? `upload/foto_ruang/${ruang.foto[0]}` : 'img/ruang.jpg';

            var gedungName = ruang.gedung.nama_gedung || "Tidak ada nama";

            var listItem = `
              <div class="list-group-item list-group-item-action d-flex align-items-center ruang-list-item" style="cursor:pointer;">
                <input type="checkbox" class="mr-2 ruang-checkbox" value="${ruang.id}" onclick="event.stopPropagation();" />
                <div class="media">
                    <img src="<?= base_url() ?>${foto}" style="height:100px;" class="mr-3" alt="...">
                    <div class="media-body">
                        <h5 class="mt-0">${ruang.nama_ruang} - ${gedungName}</h5>
                        <input type="hidden" value="${ruang.id}">
                        <p>
                          Kapasitas: ${ruang.kapasitas || '-'}<br />
                          Lantai: ${ruang.lokasi || '-'}<br />
                          Tipe: ${ruang.fasilitas || '-'}<br />
                          ${ruang.catatan ? 'Catatan: ' + ruang.catatan + '<br />' : ''}
                          Harga Sewa: Rp ${parseInt(ruang.harga_sewa_bawaan || 0).toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ".")} / hari
                        </p>
                    </div>
                </div>
              </div>
            `;
            $("#ruangList").append(listItem);
          }
        },
        error: function() {
          
            alert("Failed to load data from the API.");
        }
      });
    });

    // Live search for ruang as user types in the #q input
    $('#q').on('keyup', function() {
      let searchVal = $(this).val();
      let gedungId = $('#gedung_id').val();
      $('#ruangList .ruang-checkbox').prop('checked', false);
      batchSelectedRuang = [];
      $.ajax({
        url: "<?= base_url('api/ruang') ?>",
        method: "GET",
        data: {
          q: searchVal,
          gedung_id: gedungId,
        },
        beforeSend: function() {
          $("#ruangList").html("Sedang memuat...");
        },
        success: function(data) {
          $("#ruangList").empty();
          if (data.data.length == 0) {
            $("#ruangList").html("Tidak ada data ruang");
            return;
          }
          for (var i = 0; i < data.data.length; i++) {
            if (gedungId && gedungId != data.data[i].gedung.id) {
              continue;
            }
            var ruang = data.data[i];
            var foto = (ruang.foto && ruang.foto[0]) ? `upload/foto_ruang/${ruang.foto[0]}` : 'img/ruang.jpg';
            var gedungName = ruang.gedung.nama_gedung || "Tidak ada nama";
            var listItem = `
              <div class="list-group-item list-group-item-action d-flex align-items-center ruang-list-item" style="cursor:pointer;">
                <input type="checkbox" class="mr-2 ruang-checkbox" value="${ruang.id}" onclick="event.stopPropagation();" />
                <div class="media">
                    <img src="<?= base_url() ?>${foto}" style="height:100px;" class="mr-3" alt="...">
                    <div class="media-body">
                        <h5 class="mt-0">${ruang.nama_ruang} - ${gedungName}</h5>
                        <input type="hidden" value="${ruang.id}">
                        <p>
                          Kapasitas: ${ruang.kapasitas || '-'}<br />
                          Lantai: ${ruang.lokasi || '-'}<br />
                          Tipe: ${ruang.fasilitas || '-'}<br />
                          ${ruang.catatan ? 'Catatan: ' + ruang.catatan + '<br />' : ''}
                          Harga Sewa: Rp ${parseInt(ruang.harga_sewa_bawaan || 0).toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ".")} / hari
                        </p>
                    </div>
                </div>
              </div>
            `;
            $("#ruangList").append(listItem);
          }
        },
        error: function() {
          $("#ruangList").html('<span style="color:red">Gagal memuat data ruang</span>');
        }
      });
    });

    $("#reservationBack").click(function() {
      $("#reservationDetail").hide();
      $("#reservationForm").show();
      $("#reservationBack").hide();
    });

    // Single room booking: click on list item (not checkbox) opens modal for that room
    $("#ruangList").on("click", ".ruang-list-item", function(e) {
      if ($(e.target).hasClass('ruang-checkbox')) return;
      var namaRuang = $(this).find(".media-body h5").text().split(" - ")[0];
      var idRuang = $(this).find('.media-body input[type="hidden"]').val();
      let checkInDate = $("#checkInDate").val();
      let checkOutDate = $("#checkOutDate").val();
      $.ajax({
        url: "<?= getenv('app.baseURL') ?>ruang/jadwal/" + idRuang,
        method: "GET",
        data: {
          checkInDate: checkInDate,
          checkOutDate: checkOutDate,
        },
        success: function(data) {
          $("#reservationDetail").empty().append(data).show();
          $("#reservationForm").hide();
          $("#reservationBack").show();
        },
        error: function() {
          alert("Failed to load data from the API.");
        }
      });
    });



    // Add a click event handler for the delete button
    // $('.delete-btn').on('click', function () {
    //   alert('wow');
    //   $(this).closest('tr').remove();
    // });

    $('#selectedTimeRanges').on('click', '.delete-btn', function() {
      $(this).closest('tr').remove();
    });


    // Add a click event handler for the add button
    $('#add-row').on('click', function() {
      var newRow = $('tbody tr:first').clone();
      $('tbody').append(newRow);
      newRow.find('input').val('');
    });


    // var $gedung = $('.gedung-select');
    // // Make an AJAX request to retrieve data from the API
    // $.ajax({
    //   url: '<?= site_url('api/gedung') ?>', // Replace with the actual API endpoint URL
    //   method: 'GET',
    //   dataType: 'json',
    //   success: function(response) {
    //     // Iterate through the received data and add options to the <select> element
    //     $.each(response.data, function(index, item) {
    //       $gedung.append($('<option>', {
    //         value: item.id, // Replace with the actual value property from your API response
    //         text: item.nama_gedung, // Replace with the actual text property from your API response
    //       }));
    //     });
    //   },
    //   error: function(xhr, status, error) {
    //     console.error('Error fetching data from API:', error);
    //   }
    // });

    var $ruang = $('.ruang-select');
    // Make an AJAX request to retrieve data from the API
    $.ajax({
      url: '<?= site_url('api/ruang') ?>', // Replace with the actual API endpoint URL
      method: 'GET',
      dataType: 'json',
      success: function(response) {
        // Iterate through the received data and add options to the <select> element
        $.each(response.data, function(index, item) {
          $ruang.append($('<option>', {
            value: item.id, // Replace with the actual value property from your API response
            text: item.nama_ruang, // Replace with the actual text property from your API response
          }));
        });
      },
      error: function(xhr, status, error) {
        console.error('Error fetching data from API:', error);
      }
    });

    $('#cariButton').on('click', function() {
      $('#ruangList .ruang-checkbox').prop('checked', false);
      batchSelectedRuang = [];
      var checkboxes = $('input[name="waktu[]"]:checked');
      var values = [];
      checkboxes.each(function() {
        values.push($(this).val());
      });
      var json = JSON.stringify(values);
    });

     
  });

document.getElementById('surat_pengajuan').addEventListener('change', function (e) {
  const input = e.target;
  const file = input.files[0];

  if (file && file.size > 9 * 1024 * 1024) {
    alert('Ukuran file terlalu besar! Harap kompres file atau gunakan file berisi link drive');
    input.value = '';
    const label = input.nextElementSibling;
    label.textContent = 'Pilih file';
  }
});

</script>

<?= $this->endSection() ?>



