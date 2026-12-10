<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        $is_maintenance = $this->config->item('maintenance_mode');
        if ($is_maintenance) {
            redirect('/'); //DEFAULT ROOM MAINTENANCE = TRUE
        }
        $this->load->model('M_login');
        $this->load->model('M_register');
        // if (count($this->db->get_where('users', ['akses' => 1])->result()) == 0) {
        //     redirect('reg');
        // }
    }

    // VIEWS
    public function index()
    {
        $this->data['title'] = 'Login';
        $this->template->load('template/auth/template', 'auth/login', $this->data);
    }

    /**
     * Generate and render the current login CAPTCHA as a PNG image.
     */
    public function captcha()
    {
        $code = $this->createCaptchaChallenge();
        $width = 300;
        $height = 82;
        $image = imagecreatetruecolor($width, $height);

        $background = imagecolorallocate($image, 248, 250, 252);
        $border = imagecolorallocate($image, 210, 220, 228);
        imagefill($image, 0, 0, $background);
        imagerectangle($image, 0, 0, $width - 1, $height - 1, $border);

        // Add moderate noise so the code remains readable while resisting simple OCR.
        for ($i = 0; $i < 120; $i++) {
            $noise = imagecolorallocate($image, random_int(120, 205), random_int(120, 205), random_int(120, 205));
            $noiseX = random_int(4, $width - 5);
            $noiseY = random_int(4, $height - 5);
            imagesetpixel($image, $noiseX, $noiseY, $noise);
            if (random_int(0, 3) === 0) {
                imagesetpixel($image, min($width - 5, $noiseX + 1), $noiseY, $noise);
            }
        }

        for ($i = 0; $i < 4; $i++) {
            $line = imagecolorallocate($image, random_int(110, 175), random_int(110, 175), random_int(110, 175));
            imageline($image, random_int(0, 45), random_int(8, $height - 8), random_int($width - 45, $width), random_int(8, $height - 8), $line);
        }

        // Scale GD's built-in font so the CAPTCHA remains readable without relying
        // on a font file that may not exist on every server.
        // Center the four-digit code in the 300px-wide image.
        $x = 72;
        for ($i = 0; $i < strlen($code); $i++) {
            $textColor = imagecolorallocate($image, random_int(15, 60), random_int(15, 60), random_int(15, 60));
            $digitImage = imagecreatetruecolor(12, 20);
            imagefill($digitImage, 0, 0, $background);
            imagestring($digitImage, 5, 1, 2, $code[$i], $textColor);
            $rotatedDigit = imagerotate($digitImage, random_int(-10, 10), $background);
            imagecopyresampled(
                $image,
                $rotatedDigit,
                $x,
                random_int(17, 28),
                0,
                0,
                34,
                48,
                imagesx($rotatedDigit),
                imagesy($rotatedDigit)
            );
            imagedestroy($rotatedDigit);
            imagedestroy($digitImage);
            $x += 39;
        }

        // Draw a lighter interference layer over the digits so they are less
        // obvious to automated readers while remaining readable to people.
        for ($i = 0; $i < 35; $i++) {
            $overlayNoise = imagecolorallocatealpha($image, random_int(100, 170), random_int(100, 170), random_int(100, 170), 45);
            imagesetpixel($image, random_int(55, $width - 55), random_int(12, $height - 12), $overlayNoise);
        }

        for ($i = 0; $i < 6; $i++) {
            $overlayLine = imagecolorallocatealpha($image, random_int(90, 150), random_int(90, 150), random_int(90, 150), 55);
            imageline($image, random_int(45, 70), random_int(10, $height - 10), random_int($width - 70, $width - 45), random_int(10, $height - 10), $overlayLine);
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        imagepng($image);
        imagedestroy($image);
        exit;
    }

    private function createCaptchaChallenge()
    {
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $this->session->set_userdata(array(
            'auth_captcha_hash' => hash('sha256', $code),
            'auth_captcha_expires_at' => time() + 180,
            'auth_captcha_used' => false,
        ));

        return $code;
    }

    private function validateCaptcha($submittedCode)
    {
        $storedHash = (string) $this->session->userdata('auth_captcha_hash');
        $expiresAt = (int) $this->session->userdata('auth_captcha_expires_at');
        $isUsed = (bool) $this->session->userdata('auth_captcha_used');

        // Consume the challenge before checking it: every submit is one attempt.
        $this->session->unset_userdata(array(
            'auth_captcha_hash',
            'auth_captcha_expires_at',
            'auth_captcha_used',
        ));

        if ($submittedCode === '') {
            return 'CAPTCHA wajib diisi.';
        }

        if ($isUsed || $storedHash === '' || $expiresAt < time()) {
            return 'CAPTCHA sudah kedaluwarsa. Silakan muat ulang CAPTCHA.';
        }

        if (!preg_match('/^[0-9]{4}$/', $submittedCode) || !hash_equals($storedHash, hash('sha256', $submittedCode))) {
            return 'CAPTCHA salah. Silakan muat ulang CAPTCHA.';
        }

        return true;
    }

    public function register()
    {
        $this->data['title'] = 'Regsiter';
        $this->template->load('template/auth/template', 'auth/register', $this->data);
    }

    // PROSES
    public function ProsesLogin()
    {
        $this->data['username'] = $this->input->post('username');
        $this->data['password'] = $this->input->post('password');

        $captchaResult = $this->validateCaptcha((string) $this->input->post('captcha'));
        if ($captchaResult !== true) {
            $this->session->set_flashdata('pesan', "
            <script>
               Swal.fire({
                    icon: 'error',
                    title: 'Oops..! ',
                    text: '" . $captchaResult . "',
                    })
            </script>
            ");
            redirect('/');
        }

        $getUser = $this->M_login->getUser($this->data['username']);

        // kondisi ketika login

        if (count($getUser) == 1) {
            if (password_verify($this->data['password'], $getUser[0]->password)) {

                $dataSession = array(
                    "id_user"  => $getUser[0]->id_user,
                    "username"  => $getUser[0]->username,
                    "is_role"   => $getUser[0]->is_role,
                    "is_active"   => $getUser[0]->is_active,
                    "is_Loggin" => true
                    // true = 1
                );
                $this->session->set_userdata($dataSession);

                if ($getUser[0]->is_active == 1) {
                    if ($getUser[0]->is_role == 1) {
                        redirect('users/superadmin');
                    } elseif ($getUser[0]->is_role == 2) {
                        redirect('users/admin');
                    } elseif ($getUser[0]->is_role == 3) {
                        redirect('users/perawat');
                    } elseif ($getUser[0]->is_role == 4) {
                        redirect('users/farmasi');
                    } elseif ($getUser[0]->is_role == 5) {
                        redirect('users/manajemen');
                    }
                } else {
                    $this->session->set_flashdata('error', 'Akun Belum Aktif. Silahkan hubungi administrator!');
                    $this->session->set_flashdata('pesan', "
                    <script>
                       Swal.fire({
                            icon: 'error',
                            title: 'Oops..!',
                            text: 'Akun Belum Aktif. Silahkan hubungi administrator!',
                            })
                    </script>
                    ");
                    redirect('/');
                }
            } else {
                $data['title'] = 'Login';
                $this->session->set_flashdata('pesan', "
                <script>
                   Swal.fire({
                        icon: 'error',
                        title: 'Oops..!',
                        text: 'Password Salah!',
                        })
                </script>
                ");
                redirect('/');
            }
        } elseif (count($getUser) == 0) {
            $data['title'] = 'Login';
            $this->session->set_flashdata('pesan', "
            <script>
               Swal.fire({
                    icon: 'error',
                    title: 'Oops..!',
                    text: 'Akun Tidak ditemukan!',
                    })
            </script>
            ");
            redirect('/');
        } else {
            $this->session->set_flashdata('pesan', "
            <script>
               Swal.fire({
                    icon: 'error',
                    title: 'Oops..!',
                    text: 'Username Tidak ditemukan!',
                    })
            </script>
            ");
            redirect('/');
        }
    }

    public function submitRegister()
    {
        // Rules
        $this->form_validation->set_rules('username', 'Username', 'required|is_unique[tbl_user.username]', [
            'is_unique' => 'Username Sudah digunakan!'
        ]);

        if ($this->form_validation->run() == false) {
            redirect('auth/register');
        } else {
            $data['username']       = $this->input->post('username');
            $password               = $this->input->post('password1');
            $password2              = $this->input->post('password2');
            $data['is_role']        = 0; //1 > SUPERADMIN | 2 > ADMIN | 3 > PERAWAT | 4 > FARMASI | 5 > MANAJEMEN
            $data['is_active']      = 0;
            $data['created_at']     = date('Y-m-d H:i:s');

            // validasi
            if ($password == $password2) {
                $data['password'] = password_hash($password, PASSWORD_DEFAULT);
                $this->M_register->insertUser($data);
                $this->session->set_flashdata('pesan', "
                    <script>
                    Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: 'Anda Berhasil Mendaftar.',
                            })
                    </script>
                    ");
                redirect('/');
            } else {
                $this->session->set_flashdata('pesan', "
                    <script>
                    Swal.fire({
                            icon: 'error',
                            title: 'Ooppss...!',
                            text: 'Password tidak sama!',
                            })
                    </script>
                    ");
                redirect('auth/register');
            }
        }
    }

    public function logout()
    {
        $this->session->sess_destroy();
        $this->session->unset_userdata('id_users');
        $this->session->unset_userdata('username');
        $this->session->unset_userdata('is_role');
        $this->session->unset_userdata('is_Loggin');
        redirect('/');
    }
}
