<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Ujian extends MY_Controller
{

	public $mhs, $user;

	public function __construct()
	{
		parent::__construct();
		$this->wajib_login();
		$this->load->library(['datatables', 'form_validation']); // Load Library Ignited-Datatables
		$this->load->helper('my');
		$this->load->model('Master_model', 'master');
		$this->load->model('Soal_model', 'soal');
		$this->load->model('Ujian_model', 'ujian');
		$this->form_validation->set_error_delimiters('', '');

		$this->user = $this->ion_auth->user()->row();
		$this->mhs 	= $this->ujian->getIdMahasiswa($this->user->username);
	}

	public function akses_dosen()
	{
		if (!$this->ion_auth->in_group('dosen')) {
			show_error('Halaman ini khusus untuk dosen untuk membuat Test Online, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
		}
	}

	public function akses_mahasiswa()
	{
		if (!$this->ion_auth->in_group('mahasiswa')) {
			show_error('Halaman ini khusus untuk mahasiswa mengikuti ujian, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
		}
	}

	public function output_json($data, $encode = true)
	{
		if ($encode) $data = json_encode($data);
		$this->output->set_content_type('application/json')->set_output($data);
	}

	public function json($id = null)
	{
		$this->akses_dosen();

		$this->output_json($this->ujian->getDataUjian($id), false);
	}

	public function master()
	{
		$this->akses_dosen();
		$user = $this->ion_auth->user()->row();
		$data = [
			'user' => $user,
			'judul'	=> 'Ujian',
			'subjudul' => 'Data Ujian',
			'dosen' => $this->ujian->getIdDosen($user->username),
		];
		$this->load->view('_templates/dashboard/_header.php', $data);
		$this->load->view('ujian/data');
		$this->load->view('_templates/dashboard/_footer.php');
	}

	public function add()
	{
		$this->akses_dosen();

		$user = $this->ion_auth->user()->row();

		$data = [
			'user' 		=> $user,
			'judul'		=> 'Ujian',
			'subjudul'	=> 'Tambah Ujian',
			'matkul'	=> $this->soal->getMatkulDosen($user->username),
			'dosen'		=> $this->ujian->getIdDosen($user->username),
		];

		$this->load->view('_templates/dashboard/_header.php', $data);
		$this->load->view('ujian/add');
		$this->load->view('_templates/dashboard/_footer.php');
	}

	public function edit($id)
	{
		$this->akses_dosen();

		$user = $this->ion_auth->user()->row();

		$data = [
			'user' 		=> $user,
			'judul'		=> 'Ujian',
			'subjudul'	=> 'Edit Ujian',
			'matkul'	=> $this->soal->getMatkulDosen($user->username),
			'dosen'		=> $this->ujian->getIdDosen($user->username),
			'ujian'		=> $this->ujian->getUjianById($id),
		];

		$this->load->view('_templates/dashboard/_header.php', $data);
		$this->load->view('ujian/edit');
		$this->load->view('_templates/dashboard/_footer.php');
	}

	public function convert_tgl($tgl)
	{
		$this->akses_dosen();
		return date('Y-m-d H:i:s', strtotime($tgl));
	}

	public function validasi()
	{
		$this->akses_dosen();

		$user 	= $this->ion_auth->user()->row();
		$dosen 	= $this->ujian->getIdDosen($user->username);
		$jml 	= $this->ujian->getJumlahSoal($dosen->id_dosen)->jml_soal;
		$jml_a 	= $jml + 1; // Jika tidak mengerti, silahkan baca user_guide codeigniter tentang form_validation pada bagian less_than

		$this->form_validation->set_rules('nama_ujian', 'Nama Ujian', 'required|alpha_numeric_spaces|max_length[50]');
		$this->form_validation->set_rules('jumlah_soal', 'Jumlah Soal', "required|integer|less_than[{$jml_a}]|greater_than[0]", ['less_than' => "Soal tidak cukup, anda hanya punya {$jml} soal"]);
		$this->form_validation->set_rules('tgl_mulai', 'Tanggal Mulai', 'required');
		$this->form_validation->set_rules('tgl_selesai', 'Tanggal Selesai', 'required');
		$this->form_validation->set_rules('waktu', 'Waktu', 'required|integer|max_length[4]|greater_than[0]');
		$this->form_validation->set_rules('jenis', 'Acak Soal', 'required|in_list[acak,urut]');
	}

	public function save()
	{
		$this->validasi();
		$this->load->helper('string');

		$method 		= $this->input->post('method', true);
		$dosen_id 		= $this->input->post('dosen_id', true);
		$matkul_id 		= $this->input->post('matkul_id', true);
		$nama_ujian 	= $this->input->post('nama_ujian', true);
		$jumlah_soal 	= $this->input->post('jumlah_soal', true);
		$tgl_mulai 		= $this->convert_tgl($this->input->post('tgl_mulai', 	true));
		$tgl_selesai	= $this->convert_tgl($this->input->post('tgl_selesai', true));
		$waktu			= $this->input->post('waktu', true);
		$jenis			= $this->input->post('jenis', true);
		$token 			= strtoupper(random_string('alpha', 5));
		$status_essay   = $this->input->post('status_essay', true);
		$status_curang  = $this->input->post('status_curang', true);
		$status_ujian   = $this->input->post('status_ujian', true);
		// $token 			= "YZAEO";

		if ($this->form_validation->run() === FALSE) {
			$data['status'] = false;
			$data['errors'] = [
				'nama_ujian' 	=> form_error('nama_ujian'),
				'jumlah_soal' 	=> form_error('jumlah_soal'),
				'tgl_mulai' 	=> form_error('tgl_mulai'),
				'tgl_selesai' 	=> form_error('tgl_selesai'),
				'waktu' 		=> form_error('waktu'),
				'jenis' 		=> form_error('jenis'),
			];
		} else {
			$input = [
				'nama_ujian' 	=> $nama_ujian,
				'jumlah_soal' 	=> $jumlah_soal,
				'tgl_mulai' 	=> $tgl_mulai,
				'terlambat' 	=> $tgl_selesai,
				'waktu' 		=> $waktu,
				'jenis' 		=> $jenis,
				'status_essay'	=> $status_essay,
				'status_curang'	=> $status_curang,
				'status_ujian'	=> $status_ujian
			];
			if ($method === 'add') {
				$input['dosen_id']	= $dosen_id;
				$input['matkul_id'] = $matkul_id;
				$input['token']		= $token;
				$action = $this->master->create('m_ujian', $input);
			} else if ($method === 'edit') {
				$id_ujian = $this->input->post('id_ujian', true);
				$action = $this->master->update('m_ujian', $input, 'id_ujian', $id_ujian);
			}
			$data['status'] = $action ? TRUE : FALSE;
		}
		$this->output_json($data);
	}

	public function delete()
	{
		$this->akses_dosen();
		$chk = $this->input->post('checked', true);
		if (!$chk) {
			$this->output_json(['status' => false]);
		} else {
			if ($this->master->delete('m_ujian', $chk, 'id_ujian')) {
				$this->output_json(['status' => true, 'total' => count($chk)]);
			}
		}
	}

	public function refresh_token($id)
	{
		$this->akses_dosen();
		$this->wajib_post();

		$ujian = $this->ujian->getUjianById($id);
		$dosen = $this->ujian->getIdDosen($this->user->username);
		if (!$ujian || !$dosen || $ujian->dosen_id != $dosen->id_dosen) {
			return $this->output_json(['status' => false, 'msg' => 'Ujian ini bukan milik Anda']);
		}

		$this->load->helper('string');
		$data['token'] = strtoupper(random_string('alpha', 5));
		// $data['token'] = "YZAEO";
		$refresh = $this->master->update('m_ujian', $data, 'id_ujian', $id);
		$data['status'] = $refresh ? TRUE : FALSE;
		$this->output_json($data);
	}

	/**
	 * BAGIAN MAHASISWA
	 */

	public function list_json()
	{
		$this->akses_mahasiswa();

		$this->ujian->finalisasiKedaluwarsa(['mahasiswa_id' => $this->mhs->id_mahasiswa]);
		$list = $this->ujian->getListUjian($this->mhs->id_mahasiswa, $this->mhs->kelas_id);
		$this->output_json($list, false);
	}

	public function list()
	{
		$this->akses_mahasiswa();

		$user = $this->ion_auth->user()->row();

		$data = [
			'user' 		=> $user,
			'judul'		=> 'Ujian',
			'subjudul'	=> 'List Ujian',
			'mhs' 		=> $this->ujian->getIdMahasiswa($user->username),
		];
		$this->load->view('_templates/dashboard/_header.php', $data);
		$this->load->view('ujian/list');
		$this->load->view('_templates/dashboard/_footer.php');
	}

	public function token($id)
	{
		$this->akses_mahasiswa();
		$this->wajib_ujian_kelas($id);
		$user = $this->ion_auth->user()->row();

		$data = [
			'user' 		=> $user,
			'judul'		=> 'Ujian',
			'subjudul'	=> 'Token Ujian',
			'mhs' 		=> $this->ujian->getIdMahasiswa($user->username),
			'ujian'		=> $this->ujian->getUjianById($id)
		];
		$this->load->view('_templates/topnav/_header.php', $data);
		$this->load->view('ujian/token');
		$this->load->view('_templates/topnav/_footer.php');
	}

	/**
	 * Memeriksa token. Bila benar, izin mulai dicatat di session dan kunci lembar soal baru
	 * diberikan di sini (tidak lagi tertulis di HTML halaman token).
	 */
	public function cektoken()
	{
		$this->akses_mahasiswa();
		$id = (int) $this->input->post('id_ujian', true);
		$token = (string) $this->input->post('token', true);
		$this->wajib_ujian_kelas($id);
		$cek = $this->ujian->getUjianById($id);

		$alasan = $this->ujian->alasanTidakBisaMulai($cek);
		if ($alasan !== null) {
			return $this->output_json(['status' => false, 'msg' => $alasan]);
		}
		if (!hash_equals((string) $cek->token, $token)) {
			return $this->output_json(['status' => false, 'msg' => 'Token Salah']);
		}

		$izin = $this->session->userdata('izin_ujian') ?: [];
		$izin[$id] = time();
		$this->session->set_userdata('izin_ujian', $izin);

		$this->output_json(['status' => true, 'key' => urlencode($this->encryption->encrypt($id))]);
	}

	/**
	 * Ujian harus ada dan ditujukan untuk kelas siswa yang login.
	 */
	private function wajib_ujian_kelas($id)
	{
		if (!$this->mhs || !$this->ujian->ujianUntukKelas($id, $this->mhs->kelas_id)) {
			show_error('Ujian ini tidak tersedia untuk kelas Anda, <a href="' . base_url('ujian/list') . '">Kembali ke daftar ujian</a>', 403, 'Akses Terlarang');
		}
	}

	public function lanjutkanujian()
	{
		$this->akses_mahasiswa();
		$id = (int) $this->input->get('key', true);
		$key = urlencode($this->encryption->encrypt($id));
		redirect('ujian/?key=' . $key, 'refresh');
	}


	public function index()
	{
		$this->akses_mahasiswa();
		$key = $this->input->get('key', true);
		$id  = (int) $this->encryption->decrypt(rawurldecode($key));
		if (!$id) {
			redirect('ujian/list');
		}
		$this->wajib_ujian_kelas($id);

		$ujian 		= $this->ujian->getUjianById($id);

		$mhs		= $this->mhs;
		$h_ujian 	= $this->ujian->HslUjian($id, $mhs->id_mahasiswa);


		$cek_sudah_ikut = $h_ujian->num_rows();

		if ($cek_sudah_ikut < 1) {
			// Memulai ujian baru: wajib sudah lolos token & masih dalam jadwal.
			// Melanjutkan ujian yang sudah berjalan (refresh/crash) tidak perlu token lagi.
			$izin = $this->session->userdata('izin_ujian') ?: [];
			if (!isset($izin[$id])) {
				redirect('ujian/token/' . $id);
			}
			if ($this->ujian->alasanTidakBisaMulai($ujian, 300) !== null) {
				redirect('ujian/list');
			}
			unset($izin[$id]);
			$this->session->set_userdata('izin_ujian', $izin);

			$soal = $this->ujian->getSoal($id);
			$soal_urut_ok 	= array();
			$i = 0;
			foreach ($soal as $s) {
				$soal_per = new stdClass();
				$soal_per->id_soal 		= $s->id_soal;
				$soal_per->soal 		= $s->soal;
				$soal_per->file 		= $s->file;
				$soal_per->tipe_file 	= $s->tipe_file;
				$soal_per->opsi_a 		= $s->opsi_a;
				$soal_per->opsi_b 		= $s->opsi_b;
				$soal_per->opsi_c 		= $s->opsi_c;
				$soal_per->opsi_d 		= $s->opsi_d;
				$soal_per->opsi_e 		= $s->opsi_e;
				$soal_per->jawaban 		= $s->jawaban;
				$soal_urut_ok[$i] 		= $soal_per;
				$i++;
			}
			$soal_urut_ok 	= $soal_urut_ok;
			$list_id_soal	= "";
			$list_jw_soal 	= "";
			if (!empty($soal)) {
				foreach ($soal as $d) {
					$list_id_soal .= $d->id_soal . ",";
					$list_jw_soal .= $d->id_soal . "::N,";
				}
			}
			$list_id_soal 	= substr($list_id_soal, 0, -1);
			$list_jw_soal 	= substr($list_jw_soal, 0, -1);
			$waktu_selesai 	= date('Y-m-d H:i:s', strtotime("+{$ujian->waktu} minute"));
			$time_mulai		= date('Y-m-d H:i:s');

			$input = [
				'ujian_id' 		=> $id,
				'mahasiswa_id'	=> $mhs->id_mahasiswa,
				'list_soal'		=> $list_id_soal,
				'list_jawaban' 	=> $list_jw_soal,
				'jml_benar'		=> 0,
				'nilai'			=> 0,
				'nilai_bobot'	=> 0,
				'tgl_mulai'		=> $time_mulai,
				'tgl_selesai'	=> $waktu_selesai,
				'status'		=> 'Y'
			];
			$this->ujian->buatHasilUjian($input);

			// Setelah insert wajib refresh dulu
			redirect('ujian/?key=' . urlencode($key));
		}

		$soal_essay = $this->ujian->getSoalEssay($id);
		$q_soal = $h_ujian->row(); //ambil hasil ujian

		// Ujian sudah selesai / waktu habis: nilai dari jawaban tersimpan, jangan tampilkan lembar soal lagi
		if ($q_soal->status !== 'Y' || $this->ujian->waktuHabis($q_soal)) {
			if ($q_soal->status === 'Y') {
				$this->ujian->selesaikanUjian($q_soal->id);
			}
			redirect('ujian/list');
		}

		$urut_soal 		= explode(",", $q_soal->list_jawaban);
		$soal_urut_ok	= array();
		for ($i = 0; $i < sizeof($urut_soal); $i++) {
			$pc_urut_soal	= explode(":", $urut_soal[$i]);
			$jawaban_peserta = isset($pc_urut_soal[1]) ? $pc_urut_soal[1] : '';
			$ambil_soal 	= $this->ujian->ambilSoal($jawaban_peserta, $pc_urut_soal[0]);
			$soal_urut_ok[] = $ambil_soal;
		}

		$detail_tes = $q_soal;
		$soal_urut_ok = $soal_urut_ok;

		$pc_list_jawaban = explode(",", $detail_tes->list_jawaban);
		$arr_jawab = array();
		foreach ($pc_list_jawaban as $v) {
			$pc_v 	= explode(":", $v);
			$idx 	= $pc_v[0];
			$val 	= $pc_v[1];
			$rg 	= $pc_v[2];

			$arr_jawab[$idx] = array("j" => $val, "r" => $rg);
		}

		$arr_opsi = array("a", "b", "c", "d", "e");
		$html = '';
		$html2 = '';
		$no = 1;
		if (!empty($soal_urut_ok)) {
			foreach ($soal_urut_ok as $s) {
				$path = 'uploads/bank_soal/';
				$vrg = $arr_jawab[$s->id_soal]["r"] == "" ? "N" : $arr_jawab[$s->id_soal]["r"];
				$html .= '<input type="hidden" name="id_soal_' . $no . '" value="' . $s->id_soal . '">';
				$html .= '<input type="hidden" name="rg_' . $no . '" id="rg_' . $no . '" value="' . $vrg . '">';
				$html .= '<div class="step oegh" id="widget_' . $no . '">';

				$html .= '<div class="text-center"><div class="w-25">' . tampil_media($path . $s->file) . '</div></div>' . $s->soal . '<div class="funkyradio">';
				for ($j = 0; $j < $this->config->item('jml_opsi'); $j++) {
					$opsi 			= "opsi_" . $arr_opsi[$j];
					$file 			= "file_" . $arr_opsi[$j];
					$checked 		= $arr_jawab[$s->id_soal]["j"] == strtoupper($arr_opsi[$j]) ? "checked" : "";
					$pilihan_opsi 	= !empty($s->$opsi) ? $s->$opsi : "";
					$tampil_media_opsi = (is_file(base_url() . $path . $s->$file) || $s->$file != "") ? tampil_media($path . $s->$file) : "";
					$html .= '<div class="funkyradio-success" onclick="return simpan_sementara();">
						<input type="radio" id="opsi_' . strtolower($arr_opsi[$j]) . '_' . $s->id_soal . '" name="opsi_' . $no . '" value="' . strtoupper($arr_opsi[$j]) . '" ' . $checked . '> <label for="opsi_' . strtolower($arr_opsi[$j]) . '_' . $s->id_soal . '"><div class="huruf_opsi">' . $arr_opsi[$j] . '</div> <p>' . $pilihan_opsi . '</p><div class="w-25">' . $tampil_media_opsi . '</div></label></div>';
				}
				$html .= '</div></div>';
				$no++;
			}

			if ($ujian->status_essay == "1") {
				if (!empty($soal_essay)) {
					// $no++;
					$path  = 'uploads/soalessay/';
					$html2 .= '<div class="step hallo" id="widget_' . $no . '">';
					$numb = 1;
					foreach ($soal_essay as $se) {
						$html2 .= '<div class="text-center"><div class="w-25">' . tampil_media($path . $se->file_essay) . '</div></div>' . $numb . '. ' . $se->essay_soal . '<br><br>';
						$numb++;
					}
					$html2 .= '</div></div>';
				}
			}
		}



		// Enkripsi Id Tes
		$id_tes = $this->encryption->encrypt($detail_tes->id);

		$data = [
			'user' 		=> $this->user,
			'mhs'		=> $this->mhs,
			'judul'		=> 'Ujian',
			'subjudul'	=> 'Lembar Ujian',
			'soal'		=> $detail_tes,
			'no' 		=> $no,
			'html' 		=> $html,
			'html2'		=> $html2,
			'id_tes'	=> $id_tes,
			'sisa_detik' => max(0, strtotime($detail_tes->tgl_selesai) - time()),
			'status_essay' => $ujian->status_essay
		];
		$this->load->view('_templates/topnav/_header.php', $data);
		$this->load->view('ujian/sheet');
		$this->load->view('_templates/topnav/_footer.php');
	}

	/**
	 * Ambil data tes (h_ujian) dari id terenkripsi, hanya jika milik mahasiswa yang login.
	 */
	private function tes_milik_mahasiswa($id_terenkripsi)
	{
		$id_tes = $this->encryption->decrypt($id_terenkripsi);
		if (!$id_tes || !$this->mhs) {
			return null;
		}
		$tes = $this->ujian->getTesById($id_tes);
		if (!$tes || $tes->mahasiswa_id != $this->mhs->id_mahasiswa) {
			return null;
		}
		return $tes;
	}

	public function simpan_satu()
	{
		$this->akses_mahasiswa();

		$tes = $this->tes_milik_mahasiswa($this->input->post('id', true));
		if (!$tes) {
			return $this->output_json(['status' => false, 'msg' => 'Data ujian tidak ditemukan']);
		}

		// Jawaban dikunci setelah ujian selesai atau waktu habis
		if ($tes->status !== 'Y' || $this->ujian->waktuHabis($tes)) {
			if ($tes->status === 'Y') {
				$this->ujian->selesaikanUjian($tes->id);
			}
			return $this->output_json(['status' => false, 'selesai' => true, 'msg' => 'Waktu ujian sudah habis. Jawaban yang sudah tersimpan sebelumnya telah dinilai.']);
		}

		$input = $this->input->post(null, true);
		$jml_soal = isset($input['jml_soal']) ? (int) $input['jml_soal'] : 0;

		$jawaban_baru = [];
		for ($i = 1; $i < $jml_soal; $i++) {
			if (!isset($input['id_soal_' . $i])) {
				continue;
			}
			$jawaban_ = isset($input['opsi_' . $i]) ? strtoupper($input['opsi_' . $i]) : '';
			$ragu_    = isset($input['rg_' . $i]) && $input['rg_' . $i] === 'Y' ? 'Y' : 'N';
			$jawaban_baru[$input['id_soal_' . $i]] = [
				in_array($jawaban_, ['A', 'B', 'C', 'D', 'E'], true) ? $jawaban_ : '',
				$ragu_
			];
		}

		// Susun ulang mengikuti urutan soal milik peserta; id soal di luar daftar diabaikan
		$list_jawaban = [];
		foreach (explode(',', $tes->list_jawaban) as $item) {
			$pc = explode(':', $item);
			$id_soal = $pc[0];
			$jawaban_lama = isset($pc[1]) ? $pc[1] : '';
			list($jawaban_, $ragu_) = isset($jawaban_baru[$id_soal])
				? $jawaban_baru[$id_soal]
				: [$jawaban_lama, isset($pc[2]) ? $pc[2] : 'N'];
			// Pilihan ganda tidak bisa dikosongkan dari UI, jadi jawaban kosong tidak boleh
			// menimpa jawaban tersimpan (mis. dari tab/perangkat lain yang tampilannya belum ter-update)
			if ($jawaban_ === '') {
				$jawaban_ = $jawaban_lama;
			}
			$list_jawaban[] = $id_soal . ':' . $jawaban_ . ':' . $ragu_;
		}

		// Simpan jawaban
		$this->master->update('h_ujian', ['list_jawaban' => implode(',', $list_jawaban)], 'id', $tes->id);
		$this->output_json(['status' => true]);
	}

	public function simpan_akhir()
	{
		$this->akses_mahasiswa();

		$tes = $this->tes_milik_mahasiswa($this->input->post('id', true));
		if (!$tes) {
			return $this->output_json(['status' => false, 'msg' => 'Data ujian tidak ditemukan']);
		}

		// Sudah selesai sebelumnya (mis. timer terpanggil dua kali): jangan dihitung ulang
		if ($tes->status !== 'Y') {
			return $this->output_json(['status' => TRUE, 'id' => $tes->id]);
		}

		$d_update = $this->ujian->selesaikanUjian($tes->id);
		$this->output_json(['status' => TRUE, 'data' => $d_update, 'id' => $tes->id]);
	}

	public function akumulasikan()
	{
		$this->wajib_peran('admin', 'dosen');
		$this->wajib_post();

		$tes = $this->ujian->getTesById((int) $this->input->post('ujianid', true));
		if (!$tes) {
			return $this->output_json(['status' => false, 'msg' => 'Data ujian tidak ditemukan']);
		}

		if (!$this->ion_auth->is_admin()) {
			$dosen = $this->ujian->getIdDosen($this->user->username);
			$ujian = $this->ujian->getUjianById($tes->ujian_id);
			if (!$dosen || !$ujian || $ujian->dosen_id != $dosen->id_dosen) {
				return $this->output_json(['status' => false, 'msg' => 'Ujian ini bukan milik Anda']);
			}
		}

		if ($tes->status === 'Y' && !$this->ujian->waktuHabis($tes)) {
			return $this->output_json(['status' => false, 'msg' => 'Ujian peserta masih berlangsung']);
		}

		$d_update = $this->ujian->selesaikanUjian($tes->id);
		$this->output_json(['status' => TRUE, 'data' => $d_update, 'id' => $tes->id]);
	}
}
