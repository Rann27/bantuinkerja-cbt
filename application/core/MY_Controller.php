<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller dasar: satu tempat untuk cek login, peran, dan metode request.
 */
class MY_Controller extends CI_Controller
{
	protected function wajib_login()
	{
		if (!$this->ion_auth->logged_in()) {
			redirect('auth');
		}
	}

	/**
	 * Hanya pengguna dengan salah satu peran yang disebut yang boleh lanjut.
	 * Contoh: $this->wajib_peran('admin', 'dosen');
	 */
	protected function wajib_peran(...$peran)
	{
		$this->wajib_login();
		if (!$this->ion_auth->in_group($peran)) {
			show_error('Anda tidak memiliki hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
		}
	}

	/**
	 * Aksi yang mengubah data hanya lewat POST, supaya terlindungi token CSRF.
	 */
	protected function wajib_post()
	{
		if ($this->input->method() !== 'post') {
			show_error('Aksi ini hanya bisa dilakukan lewat POST.', 405, 'Metode Tidak Diizinkan');
		}
	}
}
